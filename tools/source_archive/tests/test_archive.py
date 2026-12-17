import hashlib
import io
import json
import os
import stat
import tempfile
import unittest
import warnings
import zipfile
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
from unittest.mock import patch

from tools.source_archive.archive import (INTERNAL_MANIFEST, Candidate, generate,
                                          verify_candidate, verify_zip, write_zip)
from tools.source_archive.security import SelectionError
from tools.source_archive.selection import Limits, Omission, SelectedFile, Selection


def fixture(name, data, executable=False):
    return SelectedFile(name, "git", name, None, data, hashlib.sha256(data).hexdigest(),
                        executable)


class ArchiveTests(unittest.TestCase):
    def setUp(self):
        temp = tempfile.TemporaryDirectory()
        self.addCleanup(temp.cleanup)
        self.output = Path(temp.name)
        self.version = Candidate("synthetic-v1", "a" * 40, "v1", "browser")
        self.selection = Selection(
            (fixture("z.sh", b"caf\xc3\xa9\r\n\x00", True), fixture("a.txt", b"alpha\n")),
            (Omission("review_required", "review.txt", "Synthetic review"),),
            ({"code": "scope_pending", "blocks": "publication", "detail": "Synthetic scope"},),
        )

    def zip_bytes(self):
        stream = io.BytesIO()
        write_zip(stream, self.version, self.selection)
        return stream.getvalue()

    def test_candidate_exact_content_order_mode_and_report(self):
        report = generate(self.output, self.version, self.selection)
        self.assertEqual(report["status"], "candidate")
        self.assertFalse(report["publication_authorized"])
        self.assertEqual(report["archive"]["sha256"], hashlib.sha256(self.zip_bytes()).hexdigest())
        self.assertEqual(report["archive"]["size"], len(self.zip_bytes()))
        self.assertEqual(report["file_count"], 2)
        self.assertEqual(report["uncompressed_bytes"], 14)
        report_path = next(self.output.glob("*.json"))
        self.assertEqual(json.loads(report_path.read_bytes()), report)
        path = self.output / report["archive"]["name"]
        self.assertIn("candidate", path.name)
        with zipfile.ZipFile(path) as archive:
            self.assertEqual(archive.namelist(), [INTERNAL_MANIFEST, "a.txt", "z.sh"])
            self.assertEqual(archive.read("z.sh"), self.selection.files[0].data)
            self.assertEqual(archive.getinfo("z.sh").external_attr >> 16, stat.S_IFREG | 0o755)
            self.assertTrue(all(info.date_time == (1980, 1, 1, 0, 0, 0) for info in archive.infolist()))
            manifest = json.loads(archive.read(INTERNAL_MANIFEST))
        self.assertEqual(manifest["omissions"], report["omissions"])
        self.assertEqual(manifest["reservations"], report["reservations"])
        self.assertIn("incomplet", manifest["warning"])
        self.assertNotIn(str(self.output), report_path.read_text(encoding="utf-8"))
        verify_zip(path, self.version, self.selection)

    def rewrite(self, change):
        target = io.BytesIO()
        with zipfile.ZipFile(io.BytesIO(self.zip_bytes())) as original:
            entries = [(info, original.read(info)) for info in original.infolist()]
        with warnings.catch_warnings(), zipfile.ZipFile(target, "w") as archive:
            warnings.simplefilter("ignore", UserWarning)
            for info, data in change(entries):
                archive.writestr(info, data)
        target.seek(0)
        return target

    def replace(self, entries, *, name="a.txt", data=None, mode=None):
        for info, content in entries:
            if info.filename == name:
                if mode is not None:
                    info.external_attr = mode << 16
                if data is not None:
                    content = data
            yield info, content

    def test_detects_tampering(self):
        cases = [
            ("digest_mismatch", lambda e: self.replace(e, data=b"omega\n")),
            ("zip_size_mismatch", lambda e: self.replace(e, data=b"short")),
            ("zip_inventory_mismatch", lambda e: e[:-1]),
            ("zip_inventory_mismatch", lambda e: e + [("extra", b"x")]),
            ("zip_duplicate", lambda e: e + [e[-1]]),
            ("zip_mode_mismatch", lambda e: self.replace(e, mode=stat.S_IFREG | 0o755)),
            ("zip_mode_mismatch", lambda e: self.replace(e, mode=stat.S_IFLNK | 0o777)),
            ("manifest_mismatch", lambda e: self.replace(e, name=INTERNAL_MANIFEST, data=b"{}")),
        ]
        for code, change in cases:
            with self.subTest(code=code), self.assertRaisesRegex(SelectionError, code):
                verify_zip(self.rewrite(change), self.version, self.selection)
        with self.assertRaisesRegex(SelectionError, "zip_invalid"):
            verify_zip(io.BytesIO(self.zip_bytes()[:-12]), self.version, self.selection)

    def test_invalid_selection_limits_reserved_and_absolute(self):
        for name in ("/root/file", "__SOURCE_ARCHIVE__/entry", "C:/file"):
            with self.subTest(name=name), self.assertRaises(SelectionError):
                write_zip(io.BytesIO(), self.version, Selection((fixture(name, b"x"),), (), ()))
        with self.assertRaisesRegex(SelectionError, "file_limit"):
            verify_zip(io.BytesIO(self.zip_bytes()), self.version, self.selection,
                       limits=Limits(max_file_bytes=1))
        with self.assertRaisesRegex(SelectionError, "count_limit"):
            write_zip(io.BytesIO(), self.version, self.selection, limits=Limits(max_files=1))

    def test_parallel_reuses_neither_destination(self):
        with ThreadPoolExecutor(max_workers=2) as pool:
            reports = list(pool.map(lambda _: generate(self.output, self.version, self.selection),
                                    range(2)))
        self.assertCountEqual([r["status"] for r in reports], ["failed", "candidate"])
        self.assertEqual(len(list(self.output.glob("*.zip"))), 1)
        self.assertEqual(len(list(self.output.glob("*.json"))), 2)
        self.assertFalse(any(p.is_dir() for p in self.output.iterdir()))

    def test_existing_orphan_and_report_preserved(self):
        archive = self.output / "synthetic-v1-browser-candidate.zip"
        report = self.output / "synthetic-v1-browser-candidate.json"
        for path in (archive, report):
            with self.subTest(path=path.name):
                path.write_bytes(b"pre-existing")
                result = generate(self.output, self.version, self.selection)
                self.assertEqual(result["status"], "failed")
                self.assertEqual(path.read_bytes(), b"pre-existing")
                path.unlink()
        self.assertFalse(list(self.output.glob("*.zip")))

    def test_failure_at_each_stage_cleans_only_own_files(self):
        existing = self.output / "keep.txt"
        existing.write_bytes(b"keep")
        for name, stage in (("write_zip", "construction"), ("verify_zip", "verification"),
                            ("_write_report", "report")):
            with self.subTest(stage=stage), patch("tools.source_archive.archive." + name,
                                                 side_effect=OSError("sensitive absolute path")):
                report = generate(self.output, self.version, self.selection)
                self.assertEqual(report["status"], "failed")
                self.assertEqual(report["diagnostics"][0]["stage"], stage)
                self.assertNotIn("sensitive", json.dumps(report))
                self.assertFalse(report["publication_authorized"])
                self.assertEqual(report["reservations"][0]["blocks"], "publication")
                self.assertFalse(list(self.output.glob("*.zip")))
                self.assertFalse(any(p.is_dir() for p in self.output.iterdir()))
                self.assertEqual(existing.read_bytes(), b"keep")

    def test_interruption_after_zip_placement(self):
        link = os.link

        def interrupt(source, destination):
            if Path(destination).suffix == ".json":
                self.assertTrue(list(self.output.glob("*.zip")))
                raise KeyboardInterrupt
            link(source, destination)

        with patch("tools.source_archive.archive.os.link", side_effect=interrupt):
            with self.assertRaises(KeyboardInterrupt):
                generate(self.output, self.version, self.selection)
        self.assertEqual(list(self.output.iterdir()), [])

    def test_completion_requires_a_matching_final_report(self):
        report = generate(self.output, self.version, self.selection)
        self.assertEqual(verify_candidate(self.output, self.version, self.selection), report)
        path = self.output / "synthetic-v1-browser-candidate.json"
        report["archive"]["sha256"] = "0" * 64
        path.write_text(json.dumps(report), encoding="utf-8")
        with self.assertRaisesRegex(SelectionError, "candidate_report_mismatch"):
            verify_candidate(self.output, self.version, self.selection)
        path.unlink()
        with self.assertRaisesRegex(SelectionError, "candidate_report_invalid"):
            verify_candidate(self.output, self.version, self.selection)

    def test_public_output_and_sensitive_metadata(self):
        public = self.output / "public"
        public.mkdir()
        with self.assertRaisesRegex(SelectionError, "output_forbidden"):
            generate(public, self.version, self.selection)
        selection = Selection(self.selection.files, (),
                              ({"code": "scope_pending", "blocks": "publication",
                                "detail": "Read C:\\Users\\Synthetic\\private.txt"},))
        report = generate(self.output, self.version, selection)
        self.assertEqual(report["status"], "failed")
        self.assertNotIn("private.txt", json.dumps(report))

    def test_redirected_output_is_rejected(self):
        target = self.output / "target"
        target.mkdir()
        redirect = self.output / "redirect"
        if os.name == "nt":
            import _winapi

            _winapi.CreateJunction(str(target), str(redirect))
        else:
            redirect.symlink_to(target, target_is_directory=True)
        with self.assertRaisesRegex(SelectionError, "output_forbidden"):
            generate(redirect, self.version, self.selection)
        self.assertEqual(list(target.iterdir()), [])

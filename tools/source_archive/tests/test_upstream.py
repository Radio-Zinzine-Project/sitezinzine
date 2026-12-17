import gzip
import hashlib
import io
import stat
import tarfile
import tempfile
import unittest
import warnings
import zipfile
from pathlib import Path

from tools.source_archive.archive import Candidate, verify_candidate, generate
from tools.source_archive.security import SelectionError
from tools.source_archive.selection import Limits, resolve
from tools.source_archive.sources import HistoricalBlob
from tools.source_archive.upstream import ArchiveLimits


def zip_bytes(entries):
    buffer = io.BytesIO()
    with warnings.catch_warnings(), zipfile.ZipFile(buffer, "w") as archive:
        warnings.simplefilter("ignore", UserWarning)
        for name, data, mode in entries:
            info = zipfile.ZipInfo(name)
            info.create_system = 3
            info.external_attr = mode << 16
            archive.writestr(info, data, compress_type=zipfile.ZIP_DEFLATED)
    return buffer.getvalue()


FILE = stat.S_IFREG | 0o644
DIR = stat.S_IFDIR | 0o755
BYTES = b"caf\xc3\xa9\r\n\x00"


def tar_bytes(entries, *, pax=None):
    buffer = io.BytesIO()
    with tarfile.open(fileobj=buffer, mode="w") as archive:
        for name, data, kind in entries:
            info = tarfile.TarInfo(name)
            info.type, info.mode, info.size = kind, 0o755, len(data)
            info.pax_headers = pax or {}
            if kind in (tarfile.SYMTYPE, tarfile.LNKTYPE):
                info.linkname = "target"
            archive.addfile(info, io.BytesIO(data))
    return gzip.compress(buffer.getvalue(), mtime=0)


class FixtureGit:
    commit = "a" * 40

    def read(self, path, *, max_bytes=None):
        return HistoricalBlob(b"synthetic", False)


class UpstreamTests(unittest.TestCase):
    def setUp(self):
        temp = tempfile.TemporaryDirectory()
        self.addCleanup(temp.cleanup)
        self.root = Path(temp.name)
        self.record = {
            "application": {"commit": FixtureGit.commit},
            "reservations": [{"code": "tinymce_source_mapping_unproven",
                              "blocks": "publication", "detail": "Synthetic"}],
        }

    def source(self, data, *, name="fixture.zip", format="zip", identifier="fixture", rules=None):
        (self.root / name).write_bytes(data)
        return {"id": identifier, "candidate_scope": "included",
                "archive": {"path": name, "format": format, "revision": "synthetic-v1",
                            "provenance": "Synthetic fixture",
                            "sha256": hashlib.sha256(data).hexdigest(),
                            "members": rules if rules is not None else [
                                {"kind": "file", "path": "root/a.txt", "destination": "vendor/a.txt"}]}}

    def resolve(self, sources, *, entries=(), limits=Limits(), archive_limits=ArchiveLimits()):
        return resolve(self.record, {"entries": entries, "path_base": "app",
                                     "commit": FixtureGit.commit, "external_sources": sources},
                       git=FixtureGit(), metadata_root=self.root,
                       upstream_roots={item["id"]: self.root for item in sources},
                       limits=limits, archive_limits=archive_limits)

    def test_explicit_member_bytes_mode_and_provenance(self):
        source = self.source(zip_bytes([("root/", b"", DIR), ("root/a.txt", BYTES, FILE | 0o111),
                                        ("root/ignored.txt", b"unselected", FILE)]))
        result = self.resolve([source])
        selected, = result.files
        self.assertEqual((selected.destination, selected.data, selected.executable),
                         ("vendor/a.txt", BYTES, True))
        self.assertEqual((selected.source_id, selected.source_path, selected.source_revision),
                         ("fixture", "root/a.txt", "synthetic-v1"))
        (self.root / "fixture.zip").unlink()
        candidate = Candidate("synthetic-v1", FixtureGit.commit, None, "browser")
        report = generate(self.root, candidate, result)
        self.assertEqual(report["status"], "candidate")
        self.assertEqual(report["files"][0]["origin"]["revision"], "synthetic-v1")
        self.assertEqual(verify_candidate(self.root, candidate, result), report)
        self.assertEqual(result.reservations, tuple(self.record["reservations"]))

    def test_tar_gzip_tree_and_prefix(self):
        data = tar_bytes([("root", b"", tarfile.DIRTYPE), ("root/src/a.txt", BYTES, tarfile.REGTYPE),
                          ("root/src/nested/b.txt", b"b", tarfile.REGTYPE),
                          ("root/outside.txt", b"x", tarfile.REGTYPE)])
        rule = {"kind": "tree", "path": "root/src", "destination": "vendor/src"}
        for name in ("fixture.tgz", "fixture.tar.gz"):
            with self.subTest(name=name):
                source = self.source(data, name=name, format="tar.gz", rules=[rule])
                files = self.resolve([source]).files
                self.assertEqual([x.destination for x in files], ["vendor/src/a.txt", "vendor/src/nested/b.txt"])
                self.assertEqual(files[0].data, BYTES)
                self.assertTrue(files[0].executable)

    def test_invalid_missing_modified_and_mismatched_archives(self):
        data = zip_bytes([("root/a.txt", BYTES, FILE)])
        for name, actual, declared, code in (
            ("bad.zip", b"PK\x03\x04broken", "zip", "archive_invalid"),
            ("truncated.zip", data[:-12], "zip", "archive_invalid"),
            ("wrong.tgz", data, "tar.gz", "archive_format_mismatch"),
            ("unsupported.zip", data, "rar", "archive_format_unsupported"),
            ("gzip.tgz", gzip.compress(b"not tar"), "tar.gz", "archive_invalid"),
        ):
            with self.subTest(name=name):
                source = self.source(actual, name=name, format=declared)
                with self.assertRaisesRegex(SelectionError, code):
                    self.resolve([source])
        source = self.source(data)
        (self.root / "fixture.zip").write_bytes(data + b"x")
        with self.assertRaisesRegex(SelectionError, "digest_mismatch"):
            self.resolve([source])
        del source["archive"]["sha256"]
        with self.assertRaisesRegex(SelectionError, "missing_digest"):
            self.resolve([source])
        source = self.source(data)
        (self.root / "fixture.zip").unlink()
        with self.assertRaisesRegex(SelectionError, "local_missing"):
            self.resolve([source])

    def test_all_members_checked_for_paths_types_and_collisions(self):
        ordinary = ("root/a.txt", BYTES, FILE)
        for name in ("../escape", "/absolute", "root/NUL.txt", "root/a:stream", "root/a\x01"):
            with self.subTest(name=name), self.assertRaisesRegex(SelectionError, "invalid_path"):
                self.resolve([self.source(zip_bytes([ordinary, (name, b"x", FILE)]))])
        for entries in [[ordinary, ordinary], [ordinary, ("ROOT/a.txt", b"x", FILE)],
                        [("é", b"x", FILE), ("e\u0301", b"x", FILE)],
                        [ordinary, ("root/a.txt/nested", b"x", FILE)]]:
            with self.subTest(entries=entries), self.assertRaisesRegex(SelectionError, "path_collision"):
                self.resolve([self.source(zip_bytes(entries))])
        with self.assertRaisesRegex(SelectionError, "archive_member_type"):
            self.resolve([self.source(zip_bytes([ordinary, ("link", b"target", stat.S_IFLNK | 0o777)]))])
        for kind in (tarfile.SYMTYPE, tarfile.LNKTYPE, tarfile.FIFOTYPE, tarfile.CHRTYPE):
            with self.subTest(kind=kind), self.assertRaisesRegex(SelectionError, "archive_member_type"):
                self.resolve([self.source(tar_bytes([("root/a.txt", b"", kind)]), format="tar.gz")])
        with self.assertRaisesRegex(SelectionError, "invalid_path"):
            data = tar_bytes([("safe", BYTES, tarfile.REGTYPE)], pax={"path": "../" + "x" * 110})
            self.resolve([self.source(data, format="tar.gz")])

    def test_nested_and_sensitive_and_required_member(self):
        cases = [(b"PK\x03\x04nested", "archive_requires_inspection"),
                 (b"-----BEGIN OPENSSH PRIVATE KEY-----", "private_key")]
        for data, code in cases:
            with self.subTest(code=code), self.assertRaisesRegex(SelectionError, code):
                self.resolve([self.source(zip_bytes([("root/a.txt", data, FILE)]))])
        with self.assertRaisesRegex(SelectionError, "archive_member_missing"):
            self.resolve([self.source(zip_bytes([("other.txt", BYTES, FILE)]))])

    def test_limits_and_false_zip_size(self):
        data = zip_bytes([("root/a.txt", b"a" * 16, FILE), ("root/b.txt", b"b" * 16, FILE)])
        source = self.source(data)
        for limits, code in [(ArchiveLimits(max_compressed_bytes=10), "file_limit"),
                             (ArchiveLimits(max_members=1), "archive_member_limit"),
                             (ArchiveLimits(max_member_bytes=8), "archive_member_size_limit"),
                             (ArchiveLimits(max_expanded_bytes=20), "archive_expanded_limit")]:
            with self.subTest(code=code), self.assertRaisesRegex(SelectionError, code):
                self.resolve([source], archive_limits=limits)
        with self.assertRaisesRegex(SelectionError, "total_limit"):
            self.resolve([source], limits=Limits(max_total_bytes=10))
        forged = bytearray(zip_bytes([("root/a.txt", b"longer", FILE)]))
        central = forged.index(b"PK\x01\x02")
        forged[central + 24:central + 28] = (2).to_bytes(4, "little")
        with self.assertRaisesRegex(SelectionError, "archive_size_mismatch"):
            self.resolve([self.source(bytes(forged))])

    def test_member_digest_collision_and_explicit_omission(self):
        data = zip_bytes([("root/a.txt", BYTES, FILE), ("root/b.txt", b"x", FILE)])
        rules = [{"kind": "file", "path": "root/a.txt", "destination": "vendor/a.txt",
                  "sha256": "0" * 64}]
        with self.assertRaisesRegex(SelectionError, "digest_mismatch"):
            self.resolve([self.source(data, rules=rules)])
        rules[0].pop("sha256")
        rules.append({"kind": "file", "path": "root/b.txt", "destination": "vendor/A.txt"})
        with self.assertRaisesRegex(SelectionError, "path_collision"):
            self.resolve([self.source(data, rules=rules)])
        first = self.source(data)
        second = self.source(data, identifier="second", name="second.zip")
        with self.assertRaisesRegex(SelectionError, "path_collision"):
            self.resolve([first, second])
        (self.root / "fixture.zip").unlink()
        first.update(candidate_scope="excluded", reason="Synthetic exclusion")
        result = self.resolve([first])
        self.assertEqual(result.files, ())
        self.assertEqual(result.omissions[0].code, "upstream_omitted")

    def test_collisions_with_git_metadata_and_reserved_namespace(self):
        data = zip_bytes([("root/a.txt", BYTES, FILE)])
        source = self.source(data)
        digest = hashlib.sha256(b"synthetic").hexdigest()
        (self.root / "notice.txt").write_bytes(b"synthetic")
        for kind in ("git", "publication_metadata"):
            entry = {"origin": {"kind": kind, "path": "notice.txt"},
                     "destination": "vendor/A.txt", "selection": "required", "sha256": digest}
            with self.subTest(kind=kind), self.assertRaisesRegex(SelectionError, "path_collision"):
                self.resolve([source], entries=[entry])
        source["archive"]["members"][0]["destination"] = "__source_archive__/manifest.json"
        with self.assertRaisesRegex(SelectionError, "path_collision"):
            self.resolve([source])

    def test_ratio_encryption_and_truncated_gzip(self):
        data = zip_bytes([("root/a.txt", b"a" * (65 * 1024), FILE)])
        self.assertEqual(len(self.resolve([self.source(data)]).files[0].data), 65 * 1024)
        with self.assertRaisesRegex(SelectionError, "archive_ratio_limit"):
            self.resolve([self.source(data)], archive_limits=ArchiveLimits(max_ratio=2))
        flags = bytearray(zip_bytes([("root/a.txt", BYTES, FILE)]))
        central = flags.index(b"PK\x01\x02")
        flags[central + 8] |= 1
        with self.assertRaisesRegex(SelectionError, "archive_encrypted"):
            self.resolve([self.source(bytes(flags))])
        data = tar_bytes([("root/a.txt", BYTES, tarfile.REGTYPE)])
        with self.assertRaisesRegex(SelectionError, "archive_invalid"):
            self.resolve([self.source(data[:-4], format="tar.gz")])
        with self.assertRaisesRegex(SelectionError, "archive_expanded_limit"):
            self.resolve([self.source(data, format="tar.gz")],
                         archive_limits=ArchiveLimits(max_expanded_bytes=512))

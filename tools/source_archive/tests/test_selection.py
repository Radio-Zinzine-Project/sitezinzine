import base64
import hashlib
import os
import tempfile
import unittest
from pathlib import Path

from tools.source_archive.security import SelectionError, check_content, validate_path
from tools.source_archive.selection import Limits, resolve, verify_local_package
from tools.source_archive.sources import HistoricalBlob


def entry(path="input.txt", *, kind="upstream", destination=None, data=b"source"):
    return {
        "origin": {"kind": kind, "path": path, "source_id": "editor"},
        "selection": "required", "destination": destination or path,
        "sha256": hashlib.sha256(data).hexdigest(),
    }


class FixtureGit:
    commit = "a" * 40

    def read(self, path, *, max_bytes=None):
        return HistoricalBlob(b"source", True)


class SelectionTests(unittest.TestCase):
    def setUp(self):
        temp = tempfile.TemporaryDirectory()
        self.addCleanup(temp.cleanup)
        self.base = Path(temp.name)
        self.root = self.base / "allowed"
        self.root.mkdir()
        (self.root / "input.txt").write_bytes(b"source")
        self.record = {"application": {"commit": FixtureGit.commit},
                       "reservations": [{"code": "tinymce_source_mapping_unproven",
                                         "blocks": "publication", "detail": "Synthetic"}]}

    def resolve(self, entries, *, sources=None, limits=Limits()):
        return resolve(self.record, {"entries": entries, "path_base": "app",
                                     "commit": FixtureGit.commit,
                                     "external_sources": sources or []},
                       git=FixtureGit(), metadata_root=self.root,
                       upstream_roots={"editor": self.root}, limits=limits)

    def test_exact_verified_bytes_and_git_mode(self):
        result = self.resolve([entry(), entry(kind="git", destination="run.sh")])
        (self.root / "input.txt").write_bytes(b"changed")
        self.assertEqual(result.files[0].data, b"source")
        self.assertTrue(result.files[1].executable)
        self.assertEqual(result.reservations[0]["code"], "tinymce_source_mapping_unproven")

    def test_metadata_uses_designated_root(self):
        self.assertEqual(self.resolve([entry(kind="publication_metadata")]).files[0].data, b"source")

    def test_git_reader_must_match_selected_commit(self):
        self.record["application"]["commit"] = "b" * 40
        with self.assertRaisesRegex(SelectionError, "commit_mismatch"):
            self.resolve([entry(kind="git")])

    @unittest.skipUnless(os.name == "nt", "Windows junction test")
    def test_junction_parent_and_authorized_root(self):
        import _winapi

        link = self.root / "junction"
        _winapi.CreateJunction(str(self.base), str(link))
        with self.assertRaisesRegex(SelectionError, "local_redirect"):
            self.resolve([entry("junction/allowed/input.txt")])
        integrity = "sha256-" + base64.b64encode(hashlib.sha256(b"source").digest()).decode()
        with self.assertRaisesRegex(SelectionError, "local_redirect"):
            verify_local_package(link / "allowed", "input.txt", integrity)

    def test_opaque_packages_cannot_enter_source_selection(self):
        data = b"PK\x03\x04synthetic"
        (self.root / "input.txt").write_bytes(data)
        with self.assertRaisesRegex(SelectionError, "archive_requires_inspection"):
            self.resolve([entry(data=data)])

    def test_missing_and_changed_and_unpinned(self):
        e = entry()
        (self.root / "input.txt").write_bytes(b"changed")
        with self.assertRaisesRegex(SelectionError, "digest_mismatch"):
            self.resolve([e])
        e["sha256"] = None
        with self.assertRaisesRegex(SelectionError, "missing_digest"):
            self.resolve([e])
        with self.assertRaisesRegex(SelectionError, "local_missing"):
            self.resolve([entry("missing.txt")])

    def test_outside_root_and_unmapped_source(self):
        (self.base / "outside.txt").write_bytes(b"source")
        with self.assertRaisesRegex(SelectionError, "invalid_path"):
            self.resolve([entry("../outside.txt", destination="safe.txt")])
        e = entry()
        e["origin"]["source_id"] = "elsewhere"
        with self.assertRaisesRegex(SelectionError, "upstream_unavailable"):
            self.resolve([e])

    def test_links_and_redirected_parents(self):
        outside = self.base / "outside"
        outside.mkdir()
        (outside / "input.txt").write_bytes(b"source")
        try:
            (self.root / "link.txt").symlink_to(outside / "input.txt")
            (self.root / "redirect").symlink_to(outside, target_is_directory=True)
        except OSError as error:
            if getattr(error, "winerror", None) == 1314:
                self.skipTest("Windows symlink privilege unavailable")
            raise
        for path in ("link.txt", "redirect/input.txt"):
            with self.subTest(path=path), self.assertRaisesRegex(SelectionError, "local_redirect"):
                self.resolve([entry(path)])

    def test_directory_and_hard_link_are_rejected(self):
        (self.root / "directory").mkdir()
        with self.assertRaisesRegex(SelectionError, "local_not_regular"):
            self.resolve([entry("directory")])
        target = self.base / "outside.txt"
        target.write_bytes(b"source")
        os.link(target, self.root / "hard.txt")
        with self.assertRaisesRegex(SelectionError, "local_redirect"):
            self.resolve([entry("hard.txt")])

    def test_limits(self):
        for limits, code in [(Limits(max_file_bytes=5), "file_limit"),
                             (Limits(max_files=1), "count_limit"),
                             (Limits(max_total_bytes=10), "total_limit")]:
            with self.subTest(code=code), self.assertRaisesRegex(SelectionError, code):
                self.resolve([entry(), entry(kind="git", destination="copy.txt")], limits=limits)

    def test_explicit_omission_and_review(self):
        review = entry("missing.txt")
        review["selection"] = "review"
        source = {"id": "missing", "candidate_scope": "excluded", "reason": "Synthetic"}
        result = self.resolve([review], sources=[source])
        self.assertEqual(result.files, ())
        self.assertEqual([x.code for x in result.omissions], ["review_required", "upstream_omitted"])
        self.assertEqual(result.reservations[-1]["blocks"], "publication")
        source.pop("candidate_scope")
        with self.assertRaisesRegex(SelectionError, "upstream_unavailable"):
            self.resolve([], sources=[source])

    def test_paths_and_cross_origin_collisions(self):
        self.assertEqual(validate_path("docs/é.txt"), "docs/é.txt")
        for path in ("/a", "../a", "C:/a", "//host/a", "a//b", "a/./b", "a\\b",
                     "NUL.txt", "COM¹", "a:stream", "a?", "a/dir.", "a/dir ", "a\x01"):
            with self.subTest(path=path), self.assertRaisesRegex(SelectionError, "invalid_path"):
                validate_path(path)
        for a, b in (("x", "x"), ("X", "x"), ("é", "e\u0301"), ("x", "x/y"),
                     ("Dir/a", "dir/b"), ("__source_archive__", "x")):
            with self.subTest(a=a,b=b), self.assertRaisesRegex(SelectionError, "path_collision"):
                self.resolve([entry(destination=a), entry(kind="git", destination=b)])

    def test_confidentiality_does_not_echo_detected_value(self):
        secret = b"password = 'synthetic-very-private'"
        (self.root / "input.txt").write_bytes(secret)
        with self.assertRaisesRegex(SelectionError, "credential") as caught:
            self.resolve([entry(data=secret)])
        self.assertNotIn("synthetic-very-private", str(caught.exception))
        for path in (".env.local", "media/demo.mp3", "public/uploads/demo", ".git/config",
                     "data/dump.sql", "editorial/demo.html"):
            with self.subTest(path=path), self.assertRaisesRegex(SelectionError, "private_path"):
                self.resolve([entry(path)])

    def test_content_patterns_and_safe_example(self):
        for data, code in [(b"-----BEGIN OPENSSH PRIVATE KEY-----", "private_key"),
                           (b"-- MySQL dump\nCREATE TABLE example (id int);", "sql_dump"),
                           (b'{"email":"person@example.invalid","birth_date":"1990-01-02"}', "personal_data"),
                           (b"ghp_" + b"A" * 36, "credential")]:
            with self.subTest(code=code), self.assertRaisesRegex(SelectionError, code):
                check_content(data, "example.txt")
        check_content(b"API_KEY=CHANGE_ME\n# contact docs@example.invalid", ".env.example")
        check_content(b"Copyright Example <docs@example.invalid>", "LICENSE")

    def test_opaque_package_integrity_algorithms(self):
        for algorithm in ("sha256", "sha384", "sha512", "sha1"):
            digest = hashlib.new(algorithm, b"source").digest()
            sri = algorithm + "-" + base64.b64encode(digest).decode()
            with self.subTest(algorithm=algorithm):
                self.assertEqual(verify_local_package(self.root, "input.txt", sri),
                                 hashlib.sha256(b"source").hexdigest())
        with self.assertRaisesRegex(SelectionError, "digest_mismatch"):
            verify_local_package(self.root, "input.txt", "sha256-" + "A" * 43 + "=")

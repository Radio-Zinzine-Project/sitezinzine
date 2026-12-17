import os
import subprocess
import tempfile
import unittest
from pathlib import Path

from tools.source_archive.sources import GitError, GitSources


class GitSourceTests(unittest.TestCase):
    def git(self, *args, data=None):
        return subprocess.run(
            ["git", "-C", str(self.repo), *args], input=data, capture_output=True,
            check=True, env=self.env,
        ).stdout

    def setUp(self):
        directory = tempfile.TemporaryDirectory()
        self.addCleanup(directory.cleanup)
        self.repo = Path(directory.name)
        self.env = {**os.environ, "GIT_CONFIG_GLOBAL": os.devnull, "GIT_CONFIG_NOSYSTEM": "1"}
        self.git("init", "--quiet")
        self.original = b"caf\xc3\xa9\r\nline\n\x00"
        (self.repo / "source.txt").write_bytes(self.original)
        (self.repo / "run.sh").write_bytes(b"#!/bin/sh\n")
        self.git("-c", "core.autocrlf=false", "add", "source.txt", "run.sh")
        self.git("update-index", "--chmod=+x", "run.sh")
        link = self.git("hash-object", "-w", "--stdin", data=b"source.txt").strip().decode()
        self.git("update-index", "--add", "--cacheinfo", f"120000,{link},link")
        self.commit_changes()
        first = self.git("rev-parse", "HEAD").strip().decode()
        self.git("update-index", "--add", "--cacheinfo", f"160000,{first},submodule")
        self.commit_changes()
        self.commit = self.git("rev-parse", "HEAD").strip().decode()
        self.git("tag", "matching", self.commit)
        self.git("tag", "other", first)
        self.source = GitSources(self.repo, self.commit, "matching")

    def commit_changes(self):
        self.git("-c", "user.name=Fixture", "-c", "user.email=fixture@example.invalid",
                 "-c", "commit.gpgSign=false", "commit", "--quiet", "-m", "fixture")

    def test_exact_historical_bytes_even_after_edit_and_deletion(self):
        self.assertEqual(self.source.read("source.txt").data, self.original)
        (self.repo / "source.txt").write_bytes(b"worktree")
        self.assertEqual(self.source.read("source.txt").data, self.original)
        (self.repo / "source.txt").unlink()
        self.assertEqual(self.source.read("source.txt").data, self.original)

    def test_missing_and_untracked_paths(self):
        (self.repo / "untracked").write_bytes(b"synthetic")
        for path in ("missing", "untracked"):
            with self.subTest(path=path), self.assertRaisesRegex(GitError, "missing"):
                self.source.read(path)

    def test_executable_bit(self):
        self.assertTrue(self.source.read("run.sh").executable)
        self.assertFalse(self.source.read("source.txt").executable)

    def test_link_and_submodule_rejected(self):
        for path in ("link", "submodule"):
            with self.subTest(path=path), self.assertRaisesRegex(GitError, "mode"):
                self.source.read(path)

    def test_bad_path_rejected(self):
        for path in ("/source.txt", "../source.txt", "a/../source.txt", "C:/source.txt", "a\\b"):
            with self.subTest(path=path), self.assertRaisesRegex(GitError, "path"):
                self.source.read(path)

    def test_missing_commit(self):
        with self.assertRaisesRegex(GitError, "commit"):
            GitSources(self.repo, "f" * 40)

    def test_tag_mismatch(self):
        with self.assertRaisesRegex(GitError, "tag"):
            GitSources(self.repo, self.commit, "other")

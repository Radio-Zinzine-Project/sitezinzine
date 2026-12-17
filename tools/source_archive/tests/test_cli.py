import hashlib
import json
import os
import subprocess
import sys
import tarfile
import tempfile
import unittest
from pathlib import Path

from test_upstream import FILE, tar_bytes, zip_bytes


def digest(data):
    return hashlib.sha256(data).hexdigest()


class CliTests(unittest.TestCase):
    def setUp(self):
        temp = tempfile.TemporaryDirectory()
        self.addCleanup(temp.cleanup)
        self.root = Path(temp.name)
        self.repo = self.root / "repo"
        self.metadata = self.root / "metadata"
        self.upstream = self.root / "upstream"
        self.output = self.root / "output"
        self.proofs = self.root / "proofs"
        for directory in (self.repo, self.metadata, self.upstream, self.output, self.proofs):
            directory.mkdir()
        self.env = {**os.environ, "GIT_CONFIG_GLOBAL": os.devnull, "GIT_CONFIG_NOSYSTEM": "1"}
        self.git("init", "--quiet")
        (self.repo / "app").mkdir()
        self.historical = b"fixture caf\xc3\xa9\r\n"
        (self.repo / "app" / "app.js").write_bytes(self.historical)
        self.git("-c", "core.autocrlf=false", "add", "app/app.js")
        self.git("-c", "user.name=Fixture", "-c", "user.email=fixture@example.invalid",
                 "-c", "commit.gpgSign=false", "commit", "--quiet", "-m", "fixture")
        self.commit = self.git("rev-parse", "HEAD").strip().decode()
        self.git("tag", "v1", self.commit)
        (self.repo / "app" / "app.js").write_bytes(b"worktree fixture")
        self.provenance = self.root / "provenance.json"
        self.allowlist = self.root / "allowlist.json"
        self.validation = self.root / "validation.json"
        self.registry = self.root / "registry.json"
        self.archive = self.output / "synthetic-browser-candidate.zip"
        self.report = self.archive.with_suffix(".json")
        self.write(self.provenance, {"schema_version": 2, "records": [
            {"id": "synthetic", "kind": "historical_deployment",
             "application": {"commit": self.commit, "tag": "v1", "status": "verified_local_git"},
             "reservations": [{"code": "tinymce_source_mapping_unproven", "blocks": "publication",
                               "detail": "Synthetic source correspondence"}]},
        ]})
        entries = [{"selection": "required", "origin": {"kind": "git", "path": "app.js"},
                    "destination": "app.js", "sha256": digest(self.historical)}]
        for name in ("LICENSE", "NOTICE"):
            data = ("Synthetic " + name).encode()
            (self.metadata / name).write_bytes(data)
            entries.append({"selection": "required",
                            "origin": {"kind": "publication_metadata", "path": name,
                                       "created_at": None, "introduced_after_commit": self.commit},
                            "destination": name, "sha256": digest(data)})
        sources = []
        for identifier, name, format, data in (
            ("zip-source", "source.zip", "zip", zip_bytes([("root/a.js", b"ZIP fixture", FILE)])),
            ("tar-source", "source.tgz", "tar.gz", tar_bytes([("root/a.js", b"TAR fixture", tarfile.REGTYPE)])),
        ):
            (self.upstream / name).write_bytes(data)
            sources.append({"id": identifier, "component": "Synthetic fixture",
                            "status": "unproven", "candidate_scope": "included",
                            "archive": {"path": name, "format": format, "revision": "v1",
                                        "provenance": "Synthetic fixture", "sha256": digest(data),
                                        "members": [{"kind": "tree", "path": "root",
                                                     "destination": identifier}]}})
        self.selection = {"schema_version": 2, "record_id": "synthetic", "commit": self.commit,
                          "path_base": "app", "entries": entries, "external_sources": sources}
        self.write(self.allowlist, self.selection)

    @staticmethod
    def write(path, data):
        path.write_text(json.dumps(data), encoding="utf-8")

    def git(self, *args):
        return subprocess.run(["git", "-C", str(self.repo), *args], env=self.env,
                              capture_output=True, check=True).stdout

    def cli(self, *args):
        return subprocess.run([sys.executable, "-B", "-m", "tools.source_archive", *map(str, args)],
                              env=self.env, capture_output=True, encoding="utf-8", check=False)

    def run_command(self, command, *args):
        options = ["--repository", self.repo, "--provenance", self.provenance,
                   "--allowlist", self.allowlist, "--version", "synthetic", "--scope", "browser",
                   "--metadata-root", self.metadata, "--upstream-root", f"zip-source={self.upstream}",
                   "--upstream-root", f"tar-source={self.upstream}"]
        if command == "generate":
            options += ["--output", self.output]
        else:
            options += ["--zip", self.archive, "--report", self.report]
        if command == "evaluate":
            options += ["--validation", self.validation, "--registry", self.registry,
                        "--evidence-root", self.proofs]
        return self.cli(command, *options, *args)

    def assert_code(self, expected, result):
        self.assertEqual(result.returncode, expected, (result.stdout, result.stderr))
        return json.loads(result.stdout or result.stderr)

    def approvals(self):
        report = json.loads(self.report.read_bytes())
        archive_hash = report["archive"]["sha256"]
        document = {"schema_version": 1, "validation_id": "fixture",
                    "generation_id": report["generation_id"], "application_version": "synthetic",
                    "commit": self.commit, "scope": "browser", "zip_sha256": archive_hash,
                    "report_sha256": digest(self.report.read_bytes()), "validator": "Synthetic Reviewer",
                    "validated_at": "2026-01-02T03:04:05Z",
                    "resolutions": [], "approved_omissions": []}
        entries = []
        for kind, subject, name in (
            ("scope_completeness", "browser", "scope"),
            ("redistribution_rights", "browser", "rights"),
            ("source_correspondence", "tinymce_source_mapping_unproven", "mapping"),
        ):
            data = ("Synthetic proof " + name).encode()
            (self.proofs / name).write_bytes(data)
            entries.append({"id": name, "kind": kind, "subject": subject, "scope": "browser",
                            "path": name, "sha256": digest(data), "zip_sha256": archive_hash,
                            "generation_id": report["generation_id"]})
            approval = {"decision": "approved", "evidence": [{"id": name, "sha256": digest(data)}]}
            if name == "mapping":
                mapping = {"code": subject, **approval}
            else:
                document[f"{name}_decision"] = approval
        registry = {"schema_version": 1, "evidence": entries}
        self.write(self.registry, registry)
        self.write(self.validation, document)
        return document, registry, mapping

    def test_help_unknown_and_missing_arguments(self):
        result = self.cli("--help")
        self.assertEqual(result.returncode, 0)
        self.assertIn("generate", result.stdout)
        for args in (("generate",), ("synthetic-secret-command",)):
            self.assertEqual(self.assert_code(2, self.cli(*args))["code"], "invalid_arguments")

    def test_contract_invalid_and_generation_blocked_without_secret(self):
        self.allowlist.write_bytes(b'{"synthetic-sensitive-content":')
        result = self.run_command("generate")
        self.assertEqual(self.assert_code(2, result)["code"], "invalid_contract")
        self.assertNotIn("synthetic-sensitive-content", result.stderr)
        self.write(self.allowlist, self.selection)
        (self.upstream / "source.zip").write_bytes(b"synthetic-sensitive-content")
        result = self.run_command("generate")
        self.assertEqual(self.assert_code(3, result)["code"], "digest_mismatch")
        self.assertNotIn(str(self.root), result.stderr)
        self.assertNotIn("synthetic-sensitive-content", result.stderr)
        self.assertFalse(self.archive.exists())

    def test_end_to_end_and_tampering(self):
        import zipfile

        report = self.assert_code(0, self.run_command("generate"))
        self.assertFalse(report["publication_authorized"])
        with zipfile.ZipFile(self.archive) as archive:
            self.assertEqual(archive.read("app.js"), self.historical)
            self.assertEqual(archive.read("zip-source/a.js"), b"ZIP fixture")
            self.assertEqual(archive.read("tar-source/a.js"), b"TAR fixture")
        before = self.archive.read_bytes(), self.report.read_bytes()
        self.assertEqual(self.assert_code(0, self.run_command("verify"))["status"], "verified")
        document, _, mapping = self.approvals()
        decision = self.assert_code(4, self.run_command("evaluate"))
        self.assertIn("reservation_unresolved", [item["code"] for item in decision["findings"]])
        document["resolutions"] = [mapping]
        self.write(self.validation, document)
        self.assertEqual(self.assert_code(0, self.run_command("evaluate"))["status"], "publishable")
        self.assertEqual((self.archive.read_bytes(), self.report.read_bytes()), before)
        for file in (self.archive, self.report):
            with self.subTest(file=file.name):
                initial = file.read_bytes()
                file.write_bytes(b"synthetic tampering")
                self.assert_code(3, self.run_command("verify"))
                self.assert_code(3, self.run_command("evaluate"))
                file.write_bytes(initial)
        self.report.unlink()
        self.assert_code(3, self.run_command("verify"))
        self.assertEqual(self.archive.read_bytes(), before[0])

    def test_invalid_registry_duplicate_substitution_and_piece_changes(self):
        self.assert_code(0, self.run_command("generate"))
        document, registry, _ = self.approvals()
        for invalid in ({"schema_version": 99, "evidence": []},
                        {**registry, "evidence": registry["evidence"] + registry["evidence"][:1]},
                        {**registry, "evidence": [{**registry["evidence"][0], "kind": "unknown"}]},
                        {**registry, "evidence": [{**registry["evidence"][0], "path": "../outside"}]}):
            with self.subTest(invalid=invalid):
                self.write(self.registry, invalid)
                self.assert_code(2, self.run_command("evaluate"))
        self.write(self.registry, registry)
        self.assert_code(2, self.run_command("evaluate", "--registry", self.validation))
        self.assert_code(2, self.run_command("evaluate", "--validation", self.registry))
        document["trusted_evidence"] = registry
        self.write(self.validation, document)
        self.assert_code(2, self.run_command("evaluate"))
        del document["trusted_evidence"]
        self.write(self.validation, document)
        piece = self.proofs / "mapping"
        piece.write_bytes(b"synthetic altered proof")
        self.assert_code(2, self.run_command("evaluate"))
        piece.unlink()
        self.assert_code(2, self.run_command("evaluate"))
        os.link(self.proofs / "scope", piece)
        self.assertEqual(self.assert_code(2, self.run_command("evaluate"))["code"],
                         "evidence_local_redirect")

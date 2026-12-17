import hashlib
import json
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

import prepare


class PreparationTests(unittest.TestCase):
    def setUp(self):
        temporary = tempfile.TemporaryDirectory()
        self.addCleanup(temporary.cleanup)
        self.root = Path(temporary.name)
        self.repository = self.root / "repository"
        self.repository.mkdir()
        self.output = self.root / "output"
        self.output.mkdir()
        self.git("init", "--quiet")
        for path in ("sitezinzine/composer.lock", "sitezinzine/yarn.lock",
                     "tools/source_archive/__init__.py"):
            self.write(path, b"fixture\n")
        self.commit = self.snapshot()

    def git(self, *args):
        return subprocess.check_output(
            ["git", "-C", str(self.repository), "-c", "user.name=Fixture",
             "-c", "user.email=fixture@example.invalid", "-c", "core.autocrlf=false", *args],
            stderr=subprocess.PIPE, text=True,
        ).strip()

    def write(self, path, data):
        target = self.repository / path
        target.parent.mkdir(parents=True, exist_ok=True)
        target.write_bytes(data)

    def snapshot(self):
        self.git("add", ".")
        self.git("-c", "commit.gpgsign=false", "commit", "--quiet", "-m", "Fixture")
        self.git("tag", "-f", "-a", "v0.0.0", "-m", "Fixture")
        return self.git("rev-parse", "HEAD")

    def test_build_evidence_requires_the_checked_out_tag(self):
        evidence = prepare.build_evidence(self.repository, "refs/tags/v0.0.0",
                                          self.git("rev-parse", "refs/tags/v0.0.0"), "42", "2")
        self.assertEqual(evidence["git"]["commit"], self.commit)
        self.assertEqual(evidence["lockfiles"]["composer.lock"], hashlib.sha256(b"fixture\n").hexdigest())
        self.assertIn("tools/source_archive/__init__.py", evidence["generator"])
        self.assertIn("Python", evidence["tools"]["measured"]["python"])
        for ref, sha in (("refs/heads/v0.0.0", self.commit), ("refs/tags/v0.0.0", "0" * 40)):
            with self.assertRaises((ValueError, subprocess.CalledProcessError)):
                prepare.build_evidence(self.repository, ref, sha, "42", "2")

    def test_deterministic_inventory(self):
        build = self.root / "build"
        build.mkdir()
        for name in ("z.js", "manifest.json", "entrypoints.json", "a.js"):
            (build / name).write_bytes(b"{}")
        files = prepare.inventory(build, self.output)
        self.assertEqual([item["path"] for item in files],
                         ["a.js", "entrypoints.json", "manifest.json", "z.js"])
        self.assertEqual(files[0], {"path": "a.js", "size": 2, "sha256": hashlib.sha256(b"{}").hexdigest()})
        self.assertEqual((self.output / "entrypoints.json").read_bytes(), b"{}")

    def test_collection_uses_the_loaded_config_and_cleans_up_on_copy_failure(self):
        digest, config = "sha256:" + "a" * 64, "sha256:" + "b" * 64
        metadata = {"containerimage.digest": digest, "containerimage.config.digest": config,
                    "containerimage.descriptor": {"digest": digest,
                                                  "mediaType": "application/vnd.oci.image.manifest.v1+json"}}
        (self.output / "build-evidence.json").write_text("{}", encoding="utf-8")
        calls = []

        def docker(*args):
            calls.append(args)
            if args[1] == "image":
                return json.dumps([{"Id": config, "Os": "linux", "Architecture": "amd64"}]).encode()
            if args[1] == "create":
                return b"fixture-container\n"
            if args[1] == "cp":
                raise subprocess.CalledProcessError(1, args)
            return b""

        with patch.object(prepare, "command", side_effect=docker):
            with self.assertRaises(subprocess.CalledProcessError):
                prepare.collect_image(metadata, self.output)
            metadata["containerimage.descriptor"]["digest"] = config
            with self.assertRaises(ValueError):
                prepare.collect_image(metadata, self.output)
        self.assertEqual(calls[:2], [("docker", "image", "inspect", config),
                                    ("docker", "create", "--pull=never", config)])
        self.assertEqual(calls[2][2], "fixture-container:/var/www/html/public/build")
        self.assertEqual(calls[3:], [("docker", "rm", "-v", "fixture-container")])
        self.assertFalse(Path(calls[2][3]).parent.exists())
        self.assertFalse((self.output / "frontend-inventory.json").exists())
        record = json.loads((self.output / "build-evidence.json").read_bytes())
        self.assertEqual(record["image"]["platform_manifest_digest"], digest)

    def evidence(self):
        return {"git": {"tag": "v0.0.0", "commit": self.commit}, "github": {"run_attempt": "1"}}

    def candidate(self):
        with tempfile.TemporaryDirectory(dir=self.root) as output:
            return prepare.candidate(self.repository, self.evidence(), Path(output))

    def declaration(self, *, bad=False, missing=False):
        selection = {"schema_version": 2, "path_base": "sitezinzine", "external_sources": [],
                     "entries": [{"origin": {"kind": "git", "path": "absent" if missing else "yarn.lock"},
                                  "destination": "yarn.lock", "selection": "required",
                                  "sha256": None if missing else hashlib.sha256(b"fixture\n").hexdigest()}]}
        if bad:
            selection["commit"] = self.commit
        declaration = {"schema_version": 1, "scope": "browser", "allowlist": selection,
                       "record": {"kind": "historical_deployment", "reservations": [
                           {"code": "scope_pending", "blocks": "publication", "detail": "Fixture"}]}}
        self.write("release-sources/v0.0.0/declaration.json", json.dumps(declaration).encode())
        self.commit = self.snapshot()

    def test_absence_invalid_missing_and_verified_candidate(self):
        self.assertEqual(self.candidate(), "declarations_absent")
        self.declaration(bad=True)
        self.assertEqual(self.candidate(), "invalid_contract")
        self.declaration(missing=True)
        self.assertEqual(self.candidate(), "required_sources_missing")
        self.declaration()
        self.assertEqual(prepare.candidate(self.repository, self.evidence(), self.output),
                         "candidate_verified")
        provenance = json.loads((self.output / "contracts/provenance.json").read_bytes())
        self.assertEqual(provenance["records"][0]["ci_build"], self.evidence())
        report = json.loads((self.output / "candidate/v0.0.0-browser-candidate.json").read_bytes())
        self.assertFalse(report["publication_authorized"])
        self.assertEqual(report["reservations"][0]["code"], "scope_pending")

    def test_generate_and_verify_failures_keep_candidate_out_of_upload(self):
        self.declaration()
        original = prepare.run_cli
        for command, status in (("generate", "generation_failed"), ("verify", "verification_failed")):
            with self.subTest(command=command), tempfile.TemporaryDirectory(dir=self.root) as output, patch.object(
                prepare, "run_cli", side_effect=lambda phase, args: (3, {"code": "fixture"})
                if phase == command else original(phase, args),
            ):
                self.assertEqual(prepare.candidate(self.repository, self.evidence(), Path(output)),
                                 status)
                self.assertFalse((Path(output) / "candidate").exists())

    def test_pinned_metadata_and_upstream_use_only_committed_bytes(self):
        relative = "release-sources/v0.0.0/"
        self.declaration()
        declaration = json.loads((self.repository / relative / "declaration.json").read_bytes())
        selection = declaration["allowlist"]
        selection["external_sources"] = [{"id": "fixture-upstream", "component": "Fixture",
                                          "status": "verified", "candidate_scope": "included"}]
        for origin, path, value in (
            ({"kind": "publication_metadata", "path": "notice.txt", "created_at": None},
             "metadata/notice.txt", b"fixture notice"),
            ({"kind": "upstream", "path": "source.txt", "source_id": "fixture-upstream"},
             "upstream/fixture-upstream/source.txt", b"fixture upstream source"),
        ):
            selection["entries"].append({"origin": origin, "destination": origin["path"],
                                         "selection": "required", "sha256": hashlib.sha256(value).hexdigest()})
            self.write(relative + "inputs/" + path, value)
        self.write(relative + "declaration.json", json.dumps(declaration).encode())
        self.commit = self.snapshot()
        self.write(relative + "inputs/metadata/notice.txt", b"uncommitted")
        self.assertEqual(self.candidate(), "candidate_verified")
        (self.repository / relative / "inputs/upstream/fixture-upstream/source.txt").unlink()
        self.commit = self.snapshot()
        self.assertEqual(self.candidate(), "required_sources_missing")


if __name__ == "__main__":
    unittest.main()

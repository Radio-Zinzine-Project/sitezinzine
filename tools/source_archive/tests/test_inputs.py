import json
import tempfile
import unittest
from pathlib import Path

from tools.source_archive.inputs import InputError, load_inputs


class InputTests(unittest.TestCase):
    def setUp(self):
        directory = tempfile.TemporaryDirectory()
        self.addCleanup(directory.cleanup)
        self.provenance = Path(directory.name) / "provenance.json"
        self.allowlist = Path(directory.name) / "allowlist.json"
        self.record = {
            "id": "historical", "kind": "historical_deployment",
            "application": {"commit": "a" * 40, "tag": None, "status": "verified_local_git"},
            "oci": {"digest": None, "status": "unknown"},
            "reservations": [{"code": "served_artifacts_incomplete", "blocks": "publication",
                              "detail": "Inventaire incomplet."}],
        }
        self.p = {"schema_version": 2, "records": [self.record]}
        self.entry = {"origin": {"kind": "git", "path": "app.js"},
                      "destination": "app.js", "selection": "required", "sha256": None}
        self.a = {"schema_version": 2, "record_id": "historical", "commit": "a" * 40,
                  "path_base": "app", "entries": [self.entry], "external_sources": []}

    def load(self, record="historical", raw=None):
        self.provenance.write_bytes(json.dumps(self.p).encode() if raw is None else raw)
        self.allowlist.write_text(json.dumps(self.a), encoding="utf-8")
        return load_inputs(self.provenance, self.allowlist, record)

    def test_valid_contract_preserves_null_and_reservations(self):
        record, selection = self.load()
        self.assertIsNone(record["oci"]["digest"])
        self.assertEqual(record["reservations"], self.record["reservations"])
        self.assertEqual(selection["entries"], [self.entry])

    def test_invalid_json_bytes(self):
        for raw, message in [(b"{", "JSON"), (b"\xff", "UTF-8"),
                             (b'{"x": 1, "x": 2}', "duplicate key"),
                             (b'{"x": NaN}', "JSON")]:
            with self.subTest(message=message), self.assertRaisesRegex(InputError, message):
                self.load(raw=raw)

    def test_invalid_schema_or_field(self):
        for obj, key, value in [(self.p, "schema_version", 99),
                                (self.a, "path_base", None),
                                (self.record, "kind", "unexpected"),
                                (self.record["application"], "commit", "abc"),
                                (self.record["application"], "status", "unexpected"),
                                (self.entry, "sha256", "bad")]:
            with self.subTest(key=key):
                previous = obj[key]
                obj[key] = value
                try:
                    with self.assertRaisesRegex(InputError, key):
                        self.load()
                finally:
                    obj[key] = previous
        del self.entry["destination"]
        with self.assertRaisesRegex(InputError, "destination"):
            self.load()

    def test_duplicate_record(self):
        self.p["records"].append(self.record)
        with self.assertRaisesRegex(InputError, "duplicate record"):
            self.load()

    def test_commit_mismatch(self):
        self.a["commit"] = "b" * 40
        with self.assertRaisesRegex(InputError, "commit mismatch"):
            self.load()

    def test_lock_digest_mismatch_between_documents(self):
        self.record["lockfiles"] = {"app.js": {"sha256": "a" * 64, "status": "verified_git_blob"}}
        self.entry["sha256"] = "b" * 64
        with self.assertRaisesRegex(InputError, "sha256 mismatch"):
            self.load()

    def test_external_evidence_must_resolve(self):
        self.a["external_sources"] = [{"id": "editor", "component": "Editor",
                                       "status": "unproven", "evidence_field": "tinymce.source"}]
        with self.assertRaisesRegex(InputError, "evidence_field"):
            self.load()

    def test_record_not_found(self):
        with self.assertRaisesRegex(InputError, "record not found"):
            self.load("missing")

    def test_existing_mixed_case_record_identifier(self):
        self.record["id"] = self.a["record_id"] = "working-tree-4.4.3A"
        self.load("working-tree-4.4.3A")

    def test_unknown_reservation_scope(self):
        self.record["reservations"][0]["blocks"] = "maybe"
        with self.assertRaisesRegex(InputError, "blocks"):
            self.load()

    def test_publication_metadata_requires_pinned_digest(self):
        self.entry["origin"] = {"kind": "publication_metadata", "path": "LICENSE",
                                "created_at": None, "introduced_after_commit": "a" * 40}
        with self.assertRaisesRegex(InputError, "sha256"):
            self.load()

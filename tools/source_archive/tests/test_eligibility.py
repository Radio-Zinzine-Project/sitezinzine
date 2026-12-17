import hashlib
import json
import tempfile
import unittest
from pathlib import Path

from tools.source_archive.archive import Candidate, generate
from tools.source_archive.eligibility import Evidence, evaluate
from tools.source_archive.selection import Omission, SelectedFile, Selection


class EligibilityTests(unittest.TestCase):
    def setUp(self):
        temp = tempfile.TemporaryDirectory()
        self.addCleanup(temp.cleanup)
        self.root = Path(temp.name)
        self.output = self.root / "output"
        self.output.mkdir()
        self.validation = self.root / "validation.json"
        self.context = Candidate("synthetic-v1", "a" * 40, "v1", "browser")
        self.evidence = {}

    def candidate(self, reservations=(), omissions=(), *, scope="browser"):
        self.context = Candidate("synthetic-v1", "a" * 40, "v1", scope)
        data = b"synthetic source"
        file = SelectedFile("app.js", "git", "app.js", None, data,
                            hashlib.sha256(data).hexdigest(), False)
        self.selection = Selection((file,), tuple(omissions), tuple(reservations))
        report = generate(self.output, self.context, self.selection)
        self.assertEqual(report["status"], "candidate")
        self.zip = self.output / report["archive"]["name"]
        self.report = self.zip.with_suffix(".json")
        self.document = {
            "schema_version": 1, "validation_id": "validation-fixture",
            "generation_id": report["generation_id"], "application_version": self.context.version,
            "commit": self.context.commit, "scope": scope, "zip_sha256": report["archive"]["sha256"],
            "report_sha256": hashlib.sha256(self.report.read_bytes()).hexdigest(),
            "validator": "Synthetic Reviewer", "validated_at": "2026-01-02T03:04:05Z",
            "scope_decision": self.approve("scope_completeness", scope),
            "rights_decision": self.approve("redistribution_rights", scope),
            "resolutions": [], "approved_omissions": [],
        }

    def approve(self, kind, subject):
        key = f"evidence-{len(self.evidence)}"
        data = f"Synthetic evidence for {kind}".encode()
        candidate_sha256 = hashlib.sha256(self.zip.read_bytes()).hexdigest()
        self.evidence[key] = Evidence(kind, subject, candidate_sha256, data)
        return {"decision": "approved",
                "evidence": [{"id": key, "sha256": hashlib.sha256(data).hexdigest()}]}

    def decision(self, *, write=True, evidence=None):
        if write:
            self.validation.write_text(json.dumps(self.document), encoding="utf-8")
        return evaluate(self.output, self.context, self.selection, self.validation,
                        trusted_evidence=self.evidence if evidence is None else evidence)

    def assert_blocked(self, code, **kwargs):
        result = self.decision(**kwargs)
        self.assertFalse(result.eligible)
        self.assertIn(code, [finding.code for finding in result.findings])

    @staticmethod
    def reserve(code, blocks="publication"):
        return {"code": code, "blocks": blocks, "detail": "Synthetic reservation"}

    def test_complete_validation_eligible_without_mutating_candidate(self):
        self.candidate()
        before = self.zip.read_bytes(), self.report.read_bytes()
        decision = self.decision()
        self.assertTrue(decision.eligible)
        self.assertEqual(decision.status, "publishable")
        self.assertEqual((self.zip.read_bytes(), self.report.read_bytes()), before)
        self.assertFalse(json.loads(before[1])["publication_authorized"])

    def test_absence_and_malformed_validation(self):
        self.candidate()
        self.assert_blocked("validation_missing", write=False)
        for raw in (b"{", b'{"a":1,"a":2}', b"\xff", b'{"a":NaN}'):
            with self.subTest(raw=raw):
                self.validation.write_bytes(raw)
                self.assert_blocked("validation_invalid", write=False)

    def test_contract_missing_and_invalid_fields(self):
        self.candidate()
        cases = {"schema_version": 99, "validator": " ", "validated_at": "2026-02-31T12:00:00Z",
                 "commit": "abc", "validation_id": None}
        original = self.document.copy()
        for field, value in cases.items():
            with self.subTest(field=field):
                self.document = {**original, field: value}
                self.assert_blocked("validation_invalid")
        for field in ("validator", "scope_decision", "rights_decision", "resolutions"):
            with self.subTest(field=field):
                self.document = original.copy()
                del self.document[field]
                self.assert_blocked("validation_invalid")
        self.document = {**original, "validated_at": "2026-01-02T03:04:05+00:99"}
        self.assert_blocked("validation_invalid")

    def test_exact_candidate_binding(self):
        self.candidate()
        original = self.document.copy()
        for field, value in {"commit": "b" * 40, "scope": "oci", "zip_sha256": "b" * 64,
                             "report_sha256": "b" * 64, "application_version": "other",
                             "generation_id": "b" * 32}.items():
            with self.subTest(field=field):
                self.document = {**original, field: value}
                self.assert_blocked("candidate_binding_mismatch")

    def test_candidate_tampering_and_orphan(self):
        self.candidate()
        for path in (self.zip, self.report):
            with self.subTest(path=path.name):
                original = path.read_bytes()
                path.write_bytes(b"synthetic tampering")
                self.assert_blocked("candidate_invalid")
                path.write_bytes(original)
        self.report.unlink()
        self.assert_blocked("candidate_invalid")

    def test_validation_from_an_older_generation(self):
        self.candidate()
        older = self.document.copy()
        self.zip.unlink()
        self.report.unlink()
        self.candidate()
        self.document = older
        self.assert_blocked("candidate_binding_mismatch")

    def test_browser_common_undetermined_and_unknown_reservations(self):
        self.candidate([self.reserve(code) for code in (
            "tinymce_source_mapping_unproven", "distribution_rights_pending", "scope_pending",
            "unknown_fixture", "oci_workflow_evidence_missing",
        )])
        result = self.decision()
        self.assertFalse(result.eligible)
        self.assertCountEqual([item.subject for item in result.findings], [
            "tinymce_source_mapping_unproven", "distribution_rights_pending", "scope_pending",
            "unknown_fixture", "oci_workflow_evidence_missing",
        ])

    def test_oci_and_information_do_not_block_independent_browser(self):
        self.candidate([self.reserve("oci_digest_missing"), self.reserve("historical_license_differs", "none")])
        self.assertTrue(self.decision().eligible)

    def test_oci_reservation_blocks_oci_offer(self):
        self.candidate([self.reserve("oci_digest_missing")], scope="oci")
        self.assert_blocked("reservation_unresolved")

    def test_mixed_legacy_reservation_needs_browser_build_evidence(self):
        code = "oci_workflow_evidence_missing"
        self.candidate([self.reserve(code)])
        self.document["resolutions"] = [{"code": code, **self.approve("oci_build_identity", code)}]
        self.assert_blocked("evidence_insufficient")
        self.document["resolutions"] = [{"code": code, **self.approve("browser_build_identity", code)}]
        self.assertTrue(self.decision().eligible)

    def test_source_mapping_requires_typed_trusted_evidence(self):
        code = "tinymce_source_mapping_unproven"
        self.candidate([self.reserve(code)])
        self.document["resolutions"] = [{"code": code, **self.approve("npm_integrity", code)}]
        self.assert_blocked("evidence_insufficient")
        self.document["resolutions"] = [{"code": code, **self.approve("source_correspondence", code)}]
        self.assertTrue(self.decision().eligible)
        self.assert_blocked("evidence_insufficient", evidence={})
        reference = self.document["resolutions"][0]["evidence"][0]
        original = self.evidence[reference["id"]]
        self.evidence[reference["id"]] = Evidence(original.kind, original.subject,
                                                   original.zip_sha256, b"synthetic changed")
        self.assert_blocked("evidence_insufficient")

    def test_scope_and_rights_each_require_affirmative_decision(self):
        self.candidate()
        original = self.document.copy()
        for field in ("scope_decision", "rights_decision"):
            with self.subTest(field=field):
                self.document = {**original, field: {"decision": "denied", "evidence": []}}
                self.assert_blocked("decision_not_approved")

    def test_omission_must_be_explicitly_outside_scope(self):
        omission = Omission("review_required", "template.twig", "Synthetic review")
        self.candidate([{"code": "review_required", "blocks": "publication",
                         "detail": omission.subject}], [omission])
        self.assert_blocked("omission_unresolved")
        approval = self.approve("omission_outside_scope", omission.subject)
        self.document["approved_omissions"] = [{"code": omission.code, "subject": omission.subject,
                                                 **approval, "decision": "outside_scope"}]
        self.assertTrue(self.decision().eligible)

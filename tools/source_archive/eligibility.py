"""Evaluate a local, explicitly approved candidate without changing its files."""

import hashlib
import re
from dataclasses import dataclass
from datetime import datetime
from pathlib import Path

from .archive import verify_candidate
from .inputs import InputError, _choice, _field, _identifier, _load
from .report import json_bytes
from .security import SelectionError
from .selection import Limits
from .sources import valid_commit


@dataclass(frozen=True)
class Evidence:
    """Bytes and meaning attested by a separately trusted evidence provider."""

    kind: str
    subject: str
    zip_sha256: str
    data: bytes
    scope: str | None = None
    generation_id: str | None = None


@dataclass(frozen=True)
class Finding:
    code: str
    subject: str | None = None


@dataclass(frozen=True)
class Eligibility:
    status: str
    findings: tuple[Finding, ...]
    validation_id: str | None = None
    generation_id: str | None = None
    zip_sha256: str | None = None
    report_sha256: str | None = None

    @property
    def eligible(self):
        return self.status == "publishable"


@dataclass(frozen=True)
class ReservationRule:
    blocks: str
    scope: str
    evidence: str | None = None

    def applies(self, scope):
        return self.scope in {scope, "common", "undetermined"}


RESERVATIONS = {
    "migration_not_performed": ReservationRule("generation", "common"),
    "required_source_missing": ReservationRule("generation", "undetermined"),
    "historical_license_differs": ReservationRule("none", "common"),
    "oci_digest_missing": ReservationRule("publication", "oci", "oci_identity"),
    "browser_build_evidence_missing": ReservationRule("publication", "browser", "browser_build_identity"),
    "oci_workflow_evidence_missing": ReservationRule("publication", "undetermined"),
    "scope_pending": ReservationRule("publication", "undetermined", "scope_analysis"),
    "served_artifacts_incomplete": ReservationRule("publication", "browser", "served_inventory"),
    "tinymce_source_mapping_unproven": ReservationRule("publication", "common", "source_correspondence"),
    "language_pack_unresolved": ReservationRule("publication", "browser", "language_pack_provenance"),
    "distribution_rights_pending": ReservationRule("publication", "common", "rights_clearance"),
    "release_build_unidentified": ReservationRule("publication", "common", "release_build_identity"),
    "review_required": ReservationRule("publication", "undetermined"),
    "upstream_omitted": ReservationRule("publication", "undetermined"),
}
SCOPES = {"browser", "oci"}
OMISSION_CODES = {"review_required", "upstream_omitted", "excluded"}
EVIDENCE_KINDS = {rule.evidence for rule in RESERVATIONS.values() if rule.evidence} | {
    "scope_completeness", "redistribution_rights", "omission_outside_scope", "oci_build_identity",
}
VALIDATION_FIELDS = {
    "schema_version", "validation_id", "generation_id", "application_version", "commit",
    "scope", "zip_sha256", "report_sha256", "validator", "validated_at", "scope_decision",
    "rights_decision", "resolutions", "approved_omissions",
}


def _hex(obj, key, digits):
    value = _field(obj, key, str)
    if not re.fullmatch(rf"[0-9a-f]{{{digits}}}", value):
        raise InputError(f"invalid {key}")
    return value


def _references(decision):
    result = {}
    for reference in _field(decision, "evidence", list):
        identifier = _identifier(reference, "id")
        if identifier in result:
            raise InputError("duplicate evidence reference")
        result[identifier] = _hex(reference, "sha256", 64)
    return result


def _decisions(document, key, *, omissions=False):
    decisions = {}
    for item in _field(document, key, list):
        code = _identifier(item, "code")
        subject = (code, _field(item, "subject", str)) if omissions else code
        if subject in decisions:
            raise InputError("duplicate decision")
        _choice(item, "decision", {"outside_scope"} if omissions else {"approved"})
        decisions[subject] = _references(item)
    return decisions


def _validation(path):
    document = _load(path, schema_version=1)
    if document.keys() != VALIDATION_FIELDS:
        raise InputError("invalid validation fields")
    for key in ("validation_id", "application_version"):
        _identifier(document, key)
    _hex(document, "generation_id", 32)
    _hex(document, "zip_sha256", 64)
    _hex(document, "report_sha256", 64)
    if not valid_commit(_field(document, "commit", str)):
        raise InputError("invalid commit")
    _choice(document, "scope", SCOPES)
    _field(document, "validator", str)
    date = _field(document, "validated_at", str)
    if not re.fullmatch(
        r"[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}"
        r"(?:Z|[+-](?:[01][0-9]|2[0-3]):[0-5][0-9])", date
    ):
        raise InputError("invalid validation date")
    datetime.fromisoformat(date)
    approvals = {}
    for key in ("scope_decision", "rights_decision"):
        item = _field(document, key, dict)
        approvals[key] = (_choice(item, "decision", {"approved", "denied"}), _references(item))
    return document, approvals, _decisions(document, "resolutions"), _decisions(
        document, "approved_omissions", omissions=True
    )


def _check_evidence(references, required_kind, subject, binding, catalogue):
    matched = False
    for identifier, digest in references.items():
        entry = catalogue.get(identifier)
        if (
            not isinstance(entry, Evidence) or entry.subject != subject
            or entry.zip_sha256 != binding["zip_sha256"] or not isinstance(entry.data, bytes)
            or entry.scope not in (None, binding["scope"])
            or entry.generation_id not in (None, binding["generation_id"])
            or not entry.data or hashlib.sha256(entry.data).hexdigest() != digest
        ):
            return False
        matched |= entry.kind == required_kind
    return matched


def _check_omissions(selection, approved, has_evidence, findings):
    accepted = set()
    actual = {(item.code, item.subject) for item in selection.omissions}
    if approved.keys() - actual:
        findings.append(Finding("unexpected_omission_decision"))
    if len(actual) != len(selection.omissions):
        findings.append(Finding("ambiguous_omission"))
    for code, subject in sorted(actual):
        if code not in OMISSION_CODES or (code, subject) not in approved:
            findings.append(Finding("omission_unresolved", code))
        elif has_evidence(approved[code, subject], "omission_outside_scope", subject):
            accepted.add((code, subject))
        else:
            findings.append(Finding("evidence_insufficient", code))
    return accepted


def _check_reservations(selection, scope, resolutions, accepted, has_evidence, findings):
    used = set()
    archive_omission_codes = {"review_required", "upstream_omitted"}
    for reservation in selection.reservations:
        code = reservation["code"]
        rule = RESERVATIONS.get(code)
        if rule is None:
            findings.append(Finding("unknown_reservation", code))
            continue
        if reservation["blocks"] != rule.blocks:
            findings.append(Finding("reservation_classification_mismatch", code))
            continue
        if not rule.applies(scope) or rule.blocks == "none":
            continue
        if rule.blocks == "generation":
            findings.append(Finding("generation_blocked", code))
            continue
        if code in archive_omission_codes:
            if (code, reservation["detail"]) not in accepted:
                findings.append(Finding("reservation_unresolved", code))
            continue
        if code in used:
            findings.append(Finding("ambiguous_reservation", code))
            continue
        used.add(code)
        kind = rule.evidence
        if code == "oci_workflow_evidence_missing":
            kind = "browser_build_identity" if scope == "browser" else "oci_build_identity"
        if code not in resolutions:
            findings.append(Finding("reservation_unresolved", code))
        elif not has_evidence(resolutions[code], kind, code):
            findings.append(Finding("evidence_insufficient", code))
    if resolutions.keys() - used:
        findings.append(Finding("unexpected_reservation_resolution"))


def evaluate(output, context, selection, validation_path, *, trusted_evidence=None, limits=Limits()):
    """Return a separate eligibility decision. Default trust is empty."""
    if context.scope not in SCOPES:
        return Eligibility("ineligible", (Finding("unknown_scope"),))
    try:
        report = verify_candidate(output, context, selection, limits=limits)
    except SelectionError:
        return Eligibility("ineligible", (Finding("candidate_invalid"),))
    try:
        if validation_path is None:
            raise FileNotFoundError
        path = Path(validation_path)
        path.stat()
        document, approvals, resolutions, omissions = _validation(path)
    except FileNotFoundError:
        return Eligibility("ineligible", (Finding("validation_missing"),))
    except (InputError, TypeError, ValueError, OSError):
        return Eligibility("ineligible", (Finding("validation_invalid"),))
    binding = {key: report[key] for key in ("generation_id", "application_version", "commit", "scope")}
    binding.update(zip_sha256=report["archive"]["sha256"],
                   report_sha256=hashlib.sha256(json_bytes(report)).hexdigest())
    mismatches = tuple(Finding("candidate_binding_mismatch", key)
                       for key, value in binding.items() if document[key] != value)
    if mismatches:
        return Eligibility("ineligible", mismatches)

    catalogue = {} if trusted_evidence is None else trusted_evidence

    def has_evidence(references, kind, subject):
        return _check_evidence(references, kind, subject, binding, catalogue)

    findings = []
    for key, kind in (("scope_decision", "scope_completeness"), ("rights_decision", "redistribution_rights")):
        decision, references = approvals[key]
        if decision != "approved":
            findings.append(Finding("decision_not_approved", key))
        elif not has_evidence(references, kind, context.scope):
            findings.append(Finding("evidence_insufficient", key))
    accepted = _check_omissions(selection, omissions, has_evidence, findings)
    _check_reservations(selection, context.scope, resolutions, accepted, has_evidence, findings)
    return Eligibility(
        "ineligible" if findings else "publishable", tuple(findings),
        document["validation_id"], binding["generation_id"], binding["zip_sha256"], binding["report_sha256"],
    )

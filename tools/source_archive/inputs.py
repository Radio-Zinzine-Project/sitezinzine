"""Validate local provenance and source selection contracts."""

import json
import re
from pathlib import Path

from .security import SelectionError, check_destinations, validate_path
from .sources import valid_commit
from .upstream import validate_contract


class InputError(ValueError):
    """Invalid source archive input."""


RECORD_KINDS = {"historical_deployment", "local_uncommitted_state", "planned_migration"}
RESERVATION_CODES = {
    "served_artifacts_incomplete", "oci_workflow_evidence_missing",
    "tinymce_source_mapping_unproven", "historical_license_differs",
    "release_build_unidentified", "migration_not_performed", "language_pack_unresolved",
    "distribution_rights_pending", "scope_pending", "required_source_missing",
    "oci_digest_missing", "browser_build_evidence_missing",
}
STATUSES = {
    "verified_local_git", "pending", "unknown", "path_verified_run_id_unknown",
    "match_reported_by_developer_digest_not_provided", "verified_git_blob",
    "configured_exact_runtime_not_recorded", "not_inventoried", "not_generated",
    "verified_tarball", "not_resolved_in_public_source_repository", "not_published",
    "verified_all_npm_files", "version_verified_in_distributed_code", "unproven",
    "blocked_on_source_mapping", "review_patch_and_include_sources",
    "resolve_exact_modules_and_notices_from_release", "review_effective_bytes_source_and_license",
    "confirmed_by_developer", "verified",
}


def _pairs(pairs):
    result = {}
    for key, value in pairs:
        if key in result:
            raise InputError("duplicate key in JSON")
        result[key] = value
    return result


def _bad_constant(_):
    raise InputError("invalid constant in JSON")


def _load(path, *, schema_version=2):
    try:
        data = Path(path).read_bytes()
    except OSError:
        raise InputError("cannot read JSON input") from None
    return parse_json(data, schema_version=schema_version)


def parse_json(data, *, schema_version):
    try:
        content = data.decode("utf-8")
    except UnicodeError:
        raise InputError("invalid UTF-8 input") from None
    try:
        obj = json.loads(content, object_pairs_hook=_pairs, parse_constant=_bad_constant)
    except json.JSONDecodeError as error:
        raise InputError(f"invalid JSON at line {error.lineno}, column {error.colno}") from None
    if (not isinstance(obj, dict) or type(obj.get("schema_version")) is not int
            or obj["schema_version"] != schema_version):
        raise InputError("unsupported schema_version")
    return obj


def _field(obj, key, kind, *, nullable=False):
    if not isinstance(obj, dict) or key not in obj:
        raise InputError(f"missing field {key}")
    value = obj[key]
    if nullable and value is None:
        return value
    if type(value) is not kind or (kind is str and not value.strip()):
        raise InputError(f"invalid type or value for {key}")
    return value


def _choice(obj, key, values):
    value = _field(obj, key, str)
    if value not in values:
        raise InputError(f"unknown {key}")
    return value


def _identifier(obj, key):
    value = _field(obj, key, str)
    if not re.fullmatch(r"[A-Za-z0-9][A-Za-z0-9._-]*", value):
        raise InputError(f"invalid {key}")
    return value


def _path(obj, key):
    value = _field(obj, key, str)
    try:
        return validate_path(value)
    except SelectionError:
        raise InputError(f"invalid relative path in {key}") from None


def _evidence(value):
    if isinstance(value, dict):
        for key, child in value.items():
            if key == "status" or key.endswith("_status"):
                _choice(value, key, STATUSES)
            if key == "sha256" or key.endswith("_sha256"):
                digest = _field(value, key, str, nullable=True)
                if digest is not None and not re.fullmatch(r"[a-f0-9]{64}", digest):
                    raise InputError(f"invalid {key}")
            _evidence(child)
    elif isinstance(value, list):
        for item in value:
            _evidence(item)


def _records(provenance):
    records = {}
    for record in _field(provenance, "records", list):
        identifier = _identifier(record, "id")
        if identifier in records:
            raise InputError("duplicate record identifier")
        kind = _choice(record, "kind", RECORD_KINDS)
        app = _field(record, "application", dict)
        commit = _field(app, "commit", str, nullable=kind == "planned_migration")
        if commit is not None and not valid_commit(commit):
            raise InputError("invalid full commit")
        _field(app, "tag", str, nullable=True)
        _choice(app, "status", {"verified_local_git", "pending"})
        for reservation in _field(record, "reservations", list):
            _choice(reservation, "code", RESERVATION_CODES)
            _choice(reservation, "blocks", {"generation", "publication", "none"})
            _field(reservation, "detail", str)
        records[identifier] = record
    return records


def _selection(selection, record):
    _path(selection, "path_base")
    entries = _field(selection, "entries", list)
    if not entries:
        raise InputError("entries must not be empty")
    for entry in entries:
        origin = _field(entry, "origin", dict)
        kind = _choice(origin, "kind", {"git", "publication_metadata", "upstream"})
        path = _path(origin, "path")
        _path(entry, "destination")
        choice = _choice(entry, "selection", {"required", "review", "excluded"})
        digest = _field(entry, "sha256", str, nullable=kind == "git")
        lockfiles = record.get("lockfiles") or {}
        if kind == "git" and path in lockfiles:
            if digest != _field(lockfiles[path], "sha256", str):
                raise InputError("lockfile sha256 mismatch")
        if kind == "publication_metadata":
            _field(origin, "created_at", str, nullable=True)
            if _field(origin, "introduced_after_commit", str) != selection["commit"]:
                raise InputError("invalid introduced_after_commit")
        if kind == "upstream":
            _identifier(origin, "source_id")
        if choice == "excluded":
            _field(entry, "reason", str)
    sources = set()
    for source in _field(selection, "external_sources", list):
        identifier = _identifier(source, "id")
        if identifier in sources:
            raise InputError("duplicate external source identifier")
        sources.add(identifier)
        _field(source, "component", str)
        _choice(source, "status", STATUSES)
        if "candidate_scope" in source:
            if _choice(source, "candidate_scope", {"included", "excluded"}) == "excluded":
                _field(source, "reason", str)
        if "archive" in source:
            try:
                validate_contract(source["archive"])
            except SelectionError as error:
                raise InputError(str(error)) from None
        if "evidence_field" in source:
            reference = _field(source, "evidence_field", str, nullable=True)
            if reference is not None:
                evidence = record
                for segment in reference.split("."):
                    evidence = evidence.get(segment)
                    if not isinstance(evidence, dict):
                        raise InputError("unresolved external evidence_field")
    for entry in entries:
        origin = entry["origin"]
        if origin["kind"] == "upstream" and origin["source_id"] not in sources:
            raise InputError("unknown upstream source_id")
    try:
        check_destinations(entry["destination"] for entry in entries)
    except SelectionError as error:
        raise InputError(str(error)) from None


def load_inputs(provenance_path, allowlist_path, record_id):
    """Return the chosen record and its validated, commit-bound selection."""
    provenance, selection = _load(provenance_path), _load(allowlist_path)
    records = _records(provenance)
    if not isinstance(record_id, str) or record_id not in records:
        raise InputError("record not found")
    record = records[record_id]
    if _identifier(selection, "record_id") != record_id:
        raise InputError("allowlist record mismatch")
    commit = _field(selection, "commit", str)
    if not valid_commit(commit) or commit != record["application"]["commit"]:
        raise InputError("allowlist commit mismatch")
    if "lockfiles" in record:
        _field(record, "lockfiles", dict, nullable=True)
    _selection(selection, record)
    _evidence(provenance)
    _evidence(selection)
    return record, selection

"""Load a separately supplied, locally pinned evidence catalogue."""

import hashlib
import os
from pathlib import Path

from .eligibility import EVIDENCE_KINDS, SCOPES, Evidence, _hex
from .inputs import InputError, _choice, _field, _identifier, parse_json
from .security import SelectionError, validate_path
from .selection import _read_local


_FIELDS = {"id", "kind", "subject", "scope", "path", "sha256", "zip_sha256", "generation_id"}
MAX_PIECES = 1000
MAX_PIECE_BYTES = 16 * 1024 * 1024
MAX_TOTAL_BYTES = 64 * 1024 * 1024
MAX_REGISTRY_BYTES = 2 * 1024 * 1024


class EvidenceError(InputError):
    def __init__(self, code):
        self.code = code
        super().__init__(code)


def _same_file(first, second):
    try:
        return os.path.samefile(first, second)
    except FileNotFoundError:
        return False


def load_registry(path, root, *, validation_path):
    """Return checked pieces. Entry admission and attribution remain external."""
    registry = {}
    total = 0
    try:
        path = Path(path)
        document_bytes, _ = _read_local(path.parent, path.name, MAX_REGISTRY_BYTES)
        if _same_file(path, validation_path):
            raise EvidenceError("registry_not_independent")
        document = parse_json(document_bytes, schema_version=1)
        if document.keys() != {"schema_version", "evidence"}:
            raise EvidenceError("invalid_registry")
        pieces = _field(document, "evidence", list)
        if len(pieces) > MAX_PIECES:
            raise EvidenceError("evidence_count_limit")
        for item in pieces:
            identifier = _identifier(item, "id")
            if item.keys() != _FIELDS:
                raise EvidenceError("invalid_registry")
            if identifier in registry:
                raise EvidenceError("duplicate_evidence_id")
            kind = _choice(item, "kind", EVIDENCE_KINDS)
            subject = validate_path(_field(item, "subject", str))
            scope = _choice(item, "scope", SCOPES)
            if kind in {"scope_completeness", "redistribution_rights"} and subject != scope:
                raise EvidenceError("evidence_subject_mismatch")
            if ((kind in {"oci_identity", "oci_build_identity"} and scope != "oci")
                    or (kind in {"browser_build_identity", "served_inventory",
                                 "language_pack_provenance"} and scope != "browser")):
                raise EvidenceError("evidence_scope_mismatch")
            sha256 = _hex(item, "sha256", 64)
            zip_sha256 = _hex(item, "zip_sha256", 64)
            generation_id = _field(item, "generation_id", str, nullable=True)
            if generation_id is not None:
                _hex(item, "generation_id", 32)
            if kind in {"scope_completeness", "redistribution_rights", "omission_outside_scope"} and generation_id is None:
                raise EvidenceError("evidence_generation_missing")
            relative = validate_path(_field(item, "path", str))
            data, _ = _read_local(root, relative, min(MAX_PIECE_BYTES, MAX_TOTAL_BYTES - total))
            piece = Path(root).joinpath(*relative.split("/"))
            if _same_file(piece, validation_path) or _same_file(piece, path):
                raise EvidenceError("evidence_not_independent")
            if not data or hashlib.sha256(data).hexdigest() != sha256:
                raise EvidenceError("evidence_digest_mismatch")
            total += len(data)
            registry[identifier] = Evidence(kind, subject, zip_sha256, data, scope, generation_id)
    except EvidenceError:
        raise
    except SelectionError as error:
        raise EvidenceError(f"evidence_{error.code}") from None
    except (InputError, OSError):
        raise EvidenceError("invalid_registry") from None
    return registry

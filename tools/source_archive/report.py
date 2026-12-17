"""Shared inventory and external generation reports."""

import json
import re
from dataclasses import asdict

from .security import SelectionError, check_content


_LOCAL_PATH = re.compile(r"""(?<![\w/])(?:[A-Za-z]:[\\/]|\\\\|(?<!:)//|/(?!/)[^\s'"])""")
WARNING = "Le source correspondant peut être incomplet. Cette archive candidate est réservée à la vérification locale."


def json_bytes(value):
    return (json.dumps(value, ensure_ascii=False, sort_keys=True, indent=2) + "\n").encode("utf-8")


def _safe(value):
    if not isinstance(value, str) or _LOCAL_PATH.search(value) or any(
        ord(character) < 32 or ord(character) == 127 for character in value
    ):
        return "[masqué]"
    try:
        check_content(value.encode("utf-8"), "report")
    except (SelectionError, UnicodeError):
        return "[masqué]"
    return value


def _structured(items, keys, *, redact):
    result = []
    for item in items:
        fields = {key: _safe(item[key]) for key in keys}
        if not redact and any(fields[key] != item[key] for key in keys):
            raise SelectionError("unsafe_metadata")
        result.append(fields)
    return result


def manifest(context, selection, inventory, *, redact=False):
    return {
        "schema_version": 1,
        "application_version": context.version,
        "commit": context.commit,
        "tag": context.tag,
        "scope": context.scope,
        "status": "candidate",
        "warning": WARNING,
        "files": inventory,
        "omissions": _structured(
            (asdict(item) for item in selection.omissions), ("code", "subject", "reason"), redact=redact,
        ),
        "reservations": _structured(selection.reservations, ("code", "blocks", "detail"), redact=redact),
    }


def generation_report(context, selection, generation_id, inventory, checks, *,
                      archive=None, diagnostic=None):
    data = manifest(context, selection, inventory, redact=diagnostic is not None)
    return {
        **data,
        "generation_id": generation_id,
        "status": "failed" if diagnostic is not None else "candidate",
        "publication_authorized": False,
        "archive": archive,
        "file_count": len(inventory),
        "uncompressed_bytes": sum(item["size"] for item in inventory),
        "checks": dict(checks),
        "diagnostics": [diagnostic] if diagnostic is not None else [],
    }

"""Build and verify a local ZIP candidate without rereading selected inputs."""

import hashlib
import io
import json
import os
import re
import stat
import tempfile
import uuid
import zipfile
import zlib
from dataclasses import dataclass
from pathlib import Path

from .report import generation_report, json_bytes, manifest
from .security import INTERNAL_NAMESPACE, SelectionError, check_destinations, validate_path
from .selection import Limits, _identity, _read_local, _redirected
from .sources import valid_commit


INTERNAL_MANIFEST = f"{INTERNAL_NAMESPACE}/manifest.json"
ZIP_TIMESTAMP = (1980, 1, 1, 0, 0, 0)
MANIFEST_LIMIT = 8 * 1024 * 1024
PASSED_CHECKS = dict.fromkeys(("construction", "verification", "report", "finalization"), "passed")


@dataclass(frozen=True)
class Candidate:
    version: str
    commit: str
    tag: str | None
    scope: str

    def __post_init__(self):
        for value in (self.version, self.scope):
            if not isinstance(value, str) or not re.fullmatch(r"[A-Za-z0-9][A-Za-z0-9._-]{0,79}", value):
                raise SelectionError("invalid_candidate_identity")
            validate_path(value)
        if not valid_commit(self.commit):
            raise SelectionError("invalid_candidate_commit")
        if self.tag is not None:
            validate_path(self.tag)

    @property
    def stem(self):
        return f"{self.version}-{self.scope}-candidate"


def _plan(context, selection, limits):
    if any(item["blocks"] == "generation" for item in selection.reservations):
        raise SelectionError("generation_blocked")
    files = selection.files
    if len(files) > limits.max_files:
        raise SelectionError("count_limit")
    check_destinations(item.destination for item in files)
    payloads, inventory = {}, []
    size = 0
    for item in sorted(files, key=lambda item: item.destination):
        validate_path(item.source_path)
        if item.source_id is not None:
            validate_path(item.source_id)
        if item.origin_kind not in {"git", "publication_metadata", "upstream"}:
            raise SelectionError("invalid_origin")
        if not isinstance(item.data, bytes) or type(item.executable) is not bool:
            raise SelectionError("invalid_selected_file")
        length = len(item.data)
        if length > limits.max_file_bytes:
            raise SelectionError("file_limit")
        size += length
        if size > limits.max_total_bytes:
            raise SelectionError("total_limit")
        if hashlib.sha256(item.data).hexdigest() != item.sha256:
            raise SelectionError("digest_mismatch")
        if len(item.destination.encode("utf-8")) > 4096:
            raise SelectionError("invalid_path")
        payloads[item.destination] = (item.data, 0o755 if item.executable else 0o644)
        inventory.append({
            "destination": item.destination,
            "origin": {"kind": item.origin_kind, "path": item.source_path, "source_id": item.source_id},
            "size": length, "sha256": item.sha256, "executable": item.executable,
        })
        if item.source_revision is not None:
            validate_path(item.source_revision)
            if not isinstance(item.archive_sha256, str) or not re.fullmatch(r"[a-f0-9]{64}", item.archive_sha256):
                raise SelectionError("invalid_archive_digest")
            inventory[-1]["origin"].update(revision=item.source_revision, archive_sha256=item.archive_sha256)
    internal = json_bytes(manifest(context, selection, inventory))
    if len(internal) > MANIFEST_LIMIT:
        raise SelectionError("manifest_limit")
    payloads[INTERNAL_MANIFEST] = (internal, 0o644)
    return payloads, inventory


def write_zip(target, context, selection, *, limits=Limits()):
    """Write to a caller-controlled stream. Final paths are managed by generate."""
    entries, inventory = _plan(context, selection, limits)
    with zipfile.ZipFile(target, "w", compression=zipfile.ZIP_DEFLATED) as archive:
        for name, (data, permissions) in sorted(entries.items()):
            info = zipfile.ZipInfo(name, ZIP_TIMESTAMP)
            info.create_system = 3
            info.external_attr = (stat.S_IFREG | permissions) << 16
            archive.writestr(info, data, compress_type=zipfile.ZIP_DEFLATED, compresslevel=6)
    return inventory


def verify_zip(target, context, selection, *, limits=Limits()):
    expected, _ = _plan(context, selection, limits)
    try:
        with zipfile.ZipFile(target) as archive:
            infos = archive.infolist()
            names = [info.filename for info in infos]
            if len(set(names)) != len(names):
                raise SelectionError("zip_duplicate")
            if len(infos) > limits.max_files + 1:
                raise SelectionError("count_limit")
            if names != sorted(expected) or archive.comment:
                raise SelectionError("zip_inventory_mismatch")
            for info in infos:
                _verify_entry(archive, info, *expected[info.filename])
    except (OSError, EOFError, ValueError, RuntimeError, NotImplementedError, zipfile.BadZipFile,
            zlib.error) as error:
        if isinstance(error, SelectionError):
            raise
        raise SelectionError("zip_invalid") from None


def _verify_entry(archive, info, data, mode):
    if info.create_system != 3 or info.external_attr != (stat.S_IFREG | mode) << 16:
        raise SelectionError("zip_mode_mismatch")
    if (info.date_time != ZIP_TIMESTAMP or info.orig_filename != info.filename or info.extra
            or info.comment or info.compress_type != zipfile.ZIP_DEFLATED or info.flag_bits & 1):
        raise SelectionError("zip_metadata_mismatch")
    internal = info.filename == INTERNAL_MANIFEST
    if info.file_size != len(data):
        raise SelectionError("manifest_mismatch" if internal else "zip_size_mismatch")
    digest = hashlib.sha256()
    size = 0
    with archive.open(info) as stream:
        for block in iter(lambda: stream.read(1024 * 1024), b""):
            size += len(block)
            if size > len(data):
                raise SelectionError("zip_size_mismatch")
            digest.update(block)
    if size != len(data):
        raise SelectionError("zip_size_mismatch")
    if digest.digest() != hashlib.sha256(data).digest():
        raise SelectionError("manifest_mismatch" if internal else "digest_mismatch")


def _output_identity(output):
    if str(output).startswith(("\\\\", "//")) or any(part.casefold() == "public" for part in output.parts):
        raise SelectionError("output_forbidden")
    identities = []
    try:
        for directory in (*reversed(output.parents), output):
            info = directory.lstat()
            if _redirected(info) or not stat.S_ISDIR(info.st_mode):
                raise SelectionError("output_forbidden")
            identities.append(_identity(info))
    except OSError:
        raise SelectionError("output_unavailable") from None
    return identities


def _write_report(path, report):
    with path.open("xb") as stream:
        stream.write(json_bytes(report))
        stream.flush()
        os.fsync(stream.fileno())


def _archive_info(stream, name):
    stream.seek(0)
    return {"name": name, "size": os.fstat(stream.fileno()).st_size,
            "sha256": hashlib.file_digest(stream, "sha256").hexdigest()}


def verify_candidate(output_directory, context, selection, *, limits=Limits()):
    """Require the final sidecar and revalidate the ZIP and sidecar together."""
    output = Path(os.path.abspath(output_directory))
    _output_identity(output)
    report_name = f"{context.stem}.json"
    archive_name = f"{context.stem}.zip"
    try:
        report_bytes, _ = _read_local(output, report_name, MANIFEST_LIMIT + 4096)
        report = json.loads(report_bytes.decode("utf-8"))
    except (SelectionError, UnicodeError, json.JSONDecodeError):
        raise SelectionError("candidate_report_invalid") from None
    generation_id = report.get("generation_id") if isinstance(report, dict) else None
    if not isinstance(generation_id, str) or not re.fullmatch(r"[a-f0-9]{32}", generation_id):
        raise SelectionError("candidate_report_invalid")
    _, inventory = _plan(context, selection, limits)
    # Bound central-directory parsing, including both copies of every path and ZIP metadata.
    max_zip = limits.max_total_bytes * 2 + MANIFEST_LIMIT * 2 + (limits.max_files + 1) * 8500
    archive_bytes, _ = _read_local(output, archive_name, max_zip)
    verify_zip(io.BytesIO(archive_bytes), context, selection, limits=limits)
    expected = generation_report(
        context, selection, generation_id, inventory, PASSED_CHECKS,
        archive={"name": archive_name, "size": len(archive_bytes),
                 "sha256": hashlib.sha256(archive_bytes).hexdigest()},
    )
    if report_bytes != json_bytes(expected):
        raise SelectionError("candidate_report_mismatch")
    return expected


def _rollback_zip(final, temporary):
    try:
        if os.path.samestat(final.lstat(), temporary.lstat()):
            final.unlink()
    except FileNotFoundError:
        pass


def generate(output_directory, context, selection, *, limits=Limits()):
    """Return a local report. A candidate is complete only with its matching report."""
    output = Path(os.path.abspath(output_directory))
    identity = _output_identity(output)
    generation_id = uuid.uuid4().hex
    final_zip = output / f"{context.stem}.zip"
    final_report = output / f"{context.stem}.json"
    inventory, checks = [], {}
    with tempfile.TemporaryDirectory(prefix=".source-candidate-", dir=output) as directory:
        workspace = Path(directory)
        temporary_zip = workspace / "candidate.zip"
        stage = "construction"
        try:
            with temporary_zip.open("xb") as stream:
                inventory = write_zip(stream, context, selection, limits=limits)
                stream.flush()
                os.fsync(stream.fileno())
            checks[stage] = "passed"
            stage = "verification"
            with temporary_zip.open("rb") as stream:
                verify_zip(stream, context, selection, limits=limits)
                archive_info = _archive_info(stream, final_zip.name)
            checks[stage] = "passed"
            stage = "report"
            report = generation_report(
                context, selection, generation_id, inventory,
                PASSED_CHECKS, archive=archive_info,
            )
            temporary_report = workspace / "candidate.json"
            _write_report(temporary_report, report)
            checks[stage] = "passed"
            stage = "finalization"
            if identity != _output_identity(output):
                raise SelectionError("output_changed")
            if os.path.lexists(final_report):
                raise FileExistsError
            try:
                os.link(temporary_zip, final_zip)
                os.link(temporary_report, final_report)
            finally:
                # The matching sidecar is the completion marker, even if interrupted after linking it.
                try:
                    complete = os.path.samestat(final_report.lstat(), temporary_report.lstat())
                except FileNotFoundError:
                    complete = False
                if not complete:
                    _rollback_zip(final_zip, temporary_zip)
            return report
        except (OSError, SelectionError) as error:
            code = (error.code if isinstance(error, SelectionError) else
                    "destination_exists" if isinstance(error, FileExistsError) else "io_error")
            failure = generation_report(
                context, selection, generation_id, inventory, {**checks, stage: "failed"},
                diagnostic={"stage": stage, "code": code},
            )
            try:
                if identity == _output_identity(output):
                    temporary_failure = workspace / "failed.json"
                    # Preserve the diagnostic if writing the candidate sidecar was the failed step.
                    with temporary_failure.open("xb") as stream:
                        stream.write(json_bytes(failure))
                    os.link(temporary_failure, output / f"{context.stem}-{generation_id}-failed.json")
            except (OSError, SelectionError):
                pass
            return failure

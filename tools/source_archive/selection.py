"""Resolve explicit inputs into immutable bytes for a future archive writer."""

import base64
import binascii
import hashlib
import hmac
import os
import re
import stat
from dataclasses import dataclass
from pathlib import Path

from .security import (SelectionError, check_content, check_destinations,
                       check_private_path, validate_path)
from .sources import GitError
from .upstream import ArchiveLimits, inspect_archive, validate_contract


@dataclass(frozen=True)
class Limits:
    max_file_bytes: int = 32 * 1024 * 1024
    max_total_bytes: int = 128 * 1024 * 1024
    max_files: int = 10_000

    def __post_init__(self):
        if any(type(value) is not int or value < 1 for value in
               (self.max_file_bytes, self.max_total_bytes, self.max_files)):
            raise ValueError("limits must be positive integers")


@dataclass(frozen=True)
class SelectedFile:
    destination: str
    origin_kind: str
    source_path: str
    source_id: str | None
    data: bytes
    sha256: str
    executable: bool
    source_revision: str | None = None
    archive_sha256: str | None = None


@dataclass(frozen=True)
class Omission:
    code: str
    subject: str
    reason: str


@dataclass(frozen=True)
class Selection:
    files: tuple[SelectedFile, ...]
    omissions: tuple[Omission, ...]
    reservations: tuple[dict, ...]


def _redirected(info):
    return stat.S_ISLNK(info.st_mode) or bool(
        getattr(info, "st_file_attributes", 0) & stat.FILE_ATTRIBUTE_REPARSE_POINT
    )


def _identity(info):
    return info.st_dev, info.st_ino, stat.S_IFMT(info.st_mode)


def _regular(info, path):
    if _redirected(info):
        raise SelectionError("local_redirect", path)
    if not stat.S_ISREG(info.st_mode):
        raise SelectionError("local_not_regular", path)
    if info.st_nlink > 1:
        raise SelectionError("local_redirect", path)


def _snapshot(target, root, path):
    identity = []
    root_device = None
    for parent in reversed(target.parents):
        info = parent.lstat()
        if _redirected(info):
            raise SelectionError("local_redirect", path)
        if not stat.S_ISDIR(info.st_mode):
            raise SelectionError("local_not_regular", path)
        if parent == root:
            root_device = info.st_dev
        elif root_device is not None and (info.st_dev != root_device or parent.is_mount()):
            raise SelectionError("local_redirect", path)
        identity.append(_identity(info))
    file_info = target.lstat()
    _regular(file_info, path)
    if file_info.st_dev != root_device:
        raise SelectionError("local_redirect", path)
    return identity, file_info


def _version(info):
    return _identity(info), info.st_size, info.st_mtime_ns, info.st_ctime_ns


def _read_local(root, path, limit):
    validate_path(path)
    root = Path(os.path.abspath(root))
    if str(root).startswith(("\\\\", "//")):
        raise SelectionError("local_redirect", path)
    target = root.joinpath(*path.split("/"))
    try:
        parents, expected = _snapshot(target, root, path)
        if expected.st_size > limit:
            raise SelectionError("file_limit", path)
        flags = os.O_RDONLY | getattr(os, "O_BINARY", 0) | getattr(os, "O_NOFOLLOW", 0)
        flags |= getattr(os, "O_NONBLOCK", 0)
        fd = os.open(target, flags)
        with os.fdopen(fd, "rb") as stream:
            opened = os.fstat(stream.fileno())
            _regular(opened, path)
            current_parents, current = _snapshot(target, root, path)
            if parents != current_parents or _identity(expected) != _identity(current) or (
                _identity(opened) != _identity(expected)
            ):
                raise SelectionError("local_changed", path)
            if opened.st_size > limit:
                raise SelectionError("file_limit", path)
            data = stream.read(limit + 1)
            if len(data) > limit:
                raise SelectionError("file_limit", path)
            current_parents, current = _snapshot(target, root, path)
            if (parents != current_parents or _identity(current) != _identity(opened)
                or _version(os.fstat(stream.fileno())) != _version(opened)):
                raise SelectionError("local_changed", path)
    except FileNotFoundError:
        raise SelectionError("local_missing", path) from None
    except OSError:
        raise SelectionError("local_unreadable", path) from None
    return data, bool(opened.st_mode & stat.S_IXUSR) if os.name != "nt" else False


def _sha256(data, expected, path):
    actual = hashlib.sha256(data).hexdigest()
    if expected is not None:
        if not isinstance(expected, str) or not re.fullmatch(r"[a-f0-9]{64}", expected):
            raise SelectionError("invalid_digest", path)
        if not hmac.compare_digest(actual, expected):
            raise SelectionError("digest_mismatch", path)
    return actual


def verify_local_package(root, path, integrity=None, *, expected_sha256=None, limits=Limits()):
    """Verify opaque package bytes, without opening or selecting its members."""
    validate_path(path)
    check_private_path(path)
    if integrity is None and expected_sha256 is None:
        raise SelectionError("missing_digest", path)
    data, _ = _read_local(root, path, min(limits.max_file_bytes, limits.max_total_bytes))
    digest = _sha256(data, expected_sha256, path)
    if integrity is not None:
        try:
            algorithm, encoded = integrity.split("-", 1)
            if algorithm not in {"sha1", "sha256", "sha384", "sha512"}:
                raise ValueError
            expected = base64.b64decode(encoded, validate=True)
            actual = hashlib.new(algorithm, data).digest()
            if len(expected) != len(actual):
                raise ValueError
        except (AttributeError, ValueError, binascii.Error):
            raise SelectionError("invalid_digest", path) from None
        if not hmac.compare_digest(actual, expected):
            raise SelectionError("digest_mismatch", path)
    return digest


def _check_archive(path, data):
    if path.lower().endswith((".zip", ".tar", ".gz", ".tgz", ".bz2", ".xz", ".7z", ".rar")) or (
        data.startswith((b"PK\x03\x04", b"PK\x05\x06", b"PK\x07\x08", b"\x1f\x8b", b"7z\xbc\xaf\x27\x1c",
                         b"Rar!", b"BZh", b"\xfd7zXZ\x00")) or data[257:262] == b"ustar"
    ):
        raise SelectionError("archive_requires_inspection", path)


def _select(entry, path_base, git, metadata_root, upstream_roots, limit):
    origin = entry["origin"]
    kind, path = origin["kind"], origin["path"]
    destination = entry["destination"]
    source_id = origin.get("source_id") if kind == "upstream" else None
    check_private_path(path)
    check_private_path(destination)
    expected = entry["sha256"]
    if kind == "git":
        historical_path = f"{path_base}/{path}"
        check_private_path(historical_path)
        try:
            blob = git.read(historical_path, max_bytes=limit)
        except GitError:
            raise SelectionError("historical_unavailable", path) from None
        data, executable = blob.data, blob.executable
    else:
        if expected is None:
            raise SelectionError("missing_digest", path)
        root = metadata_root if kind == "publication_metadata" else upstream_roots.get(source_id)
        if root is None:
            code = "upstream_unavailable" if kind == "upstream" else "metadata_unavailable"
            raise SelectionError(code, path)
        data, executable = _read_local(root, path, limit)
    if len(data) > limit:
        raise SelectionError("file_limit", path)
    digest = _sha256(data, expected, path)
    _check_archive(path, data)
    check_content(data, path)
    return SelectedFile(destination, kind, path, source_id, data, digest, executable)


def _select_archive(source, root, limits, archive_limits, max_files, max_total_bytes):
    contract = source["archive"]
    validate_contract(contract)
    if root is None:
        raise SelectionError("upstream_unavailable", source["id"])
    path = contract["path"]
    check_private_path(path)
    data, _ = _read_local(root, path, archive_limits.max_compressed_bytes)
    members = inspect_archive(data, contract, archive_limits, max_files=max_files,
                              max_file_bytes=limits.max_file_bytes, max_total_bytes=max_total_bytes)
    for member in members:
        check_private_path(member.path)
        check_private_path(member.destination)
        _check_archive(member.path, member.data)
        _check_archive(member.destination, member.data)
        check_content(member.data, member.path)
        yield SelectedFile(member.destination, "upstream", member.path, source["id"],
                           member.data, hashlib.sha256(member.data).hexdigest(),
                           member.executable, contract["revision"], contract["sha256"])


def resolve(record, selection, *, git, metadata_root, upstream_roots, limits=Limits(),
            archive_limits=ArchiveLimits()):
    """Resolve a validated selection. No directory discovery or output writes."""
    if record["application"]["commit"] != selection["commit"] or git.commit != selection["commit"]:
        raise SelectionError("commit_mismatch")
    path_base = validate_path(selection["path_base"])
    entries = selection["entries"]
    if len(entries) > limits.max_files:
        raise SelectionError("count_limit")
    check_destinations(entry["destination"] for entry in entries if entry["selection"] == "required")
    scoped_out = {source["id"] for source in selection["external_sources"]
                  if source.get("candidate_scope") == "excluded"}
    required_sources = {entry["origin"]["source_id"] for entry in entries
                        if entry["selection"] == "required" and entry["origin"]["kind"] == "upstream"}
    files, omissions = [], []
    reservations = [item.copy() for item in record["reservations"]]
    if any(item["blocks"] == "generation" for item in reservations):
        raise SelectionError("generation_blocked")
    total = 0
    for entry in entries:
        origin = entry["origin"]
        validate_path(origin["path"])
        validate_path(entry["destination"])
        choice = entry["selection"]
        if choice != "required":
            code = "review_required" if choice == "review" else "excluded"
            reason = entry.get("reason", "Separate scope review required")
            omissions.append(Omission(code, entry["destination"], reason))
            if choice == "review":
                reservations.append({"code": code, "blocks": "publication",
                                     "detail": entry["destination"]})
            continue
        if origin["kind"] == "upstream" and origin["source_id"] in scoped_out:
            raise SelectionError("upstream_scope_conflict", origin["path"])
        remaining = limits.max_total_bytes - total
        try:
            selected = _select(entry, path_base, git, metadata_root, upstream_roots,
                               min(limits.max_file_bytes, remaining))
        except SelectionError as error:
            if error.code == "file_limit" and remaining < limits.max_file_bytes:
                raise SelectionError("total_limit", error.path) from None
            raise
        files.append(selected)
        total += len(selected.data)
    for source in selection["external_sources"]:
        identifier = source["id"]
        if identifier in scoped_out:
            omissions.append(Omission("upstream_omitted", identifier, source["reason"]))
            reservations.append({"code": "upstream_omitted", "blocks": "publication",
                                 "detail": identifier})
        elif "archive" in source:
            for selected in _select_archive(source, upstream_roots.get(identifier), limits,
                                            archive_limits, limits.max_files - len(files),
                                            limits.max_total_bytes - total):
                files.append(selected)
                total += len(selected.data)
        elif identifier not in required_sources:
            raise SelectionError("upstream_unavailable", identifier)
    check_destinations(item.destination for item in files)
    return Selection(tuple(files), tuple(omissions), tuple(reservations))

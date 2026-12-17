"""Inspect pinned ZIP and gzip TAR bytes without extracting members."""

import gzip
import hashlib
import hmac
import io
import re
import stat
import struct
import tarfile
import tempfile
import zipfile
import zlib
from bisect import bisect_left
from dataclasses import dataclass

from .security import SelectionError, check_destinations, validate_path


_BLOCK = 64 * 1024
_TAR_METADATA = {tarfile.XHDTYPE, tarfile.XGLTYPE, tarfile.GNUTYPE_LONGNAME, tarfile.SOLARIS_XHDTYPE}
_TAR_ORDINARY = {tarfile.REGTYPE, tarfile.AREGTYPE, tarfile.DIRTYPE}


@dataclass(frozen=True)
class ArchiveLimits:
    max_compressed_bytes: int = 32 * 1024 * 1024
    max_members: int = 20_000
    max_member_bytes: int = 32 * 1024 * 1024
    max_expanded_bytes: int = 256 * 1024 * 1024
    max_ratio: int = 1000

    def __post_init__(self):
        if any(type(value) is not int or value < 1 for value in vars(self).values()):
            raise ValueError("archive limits must be positive integers")


@dataclass(frozen=True)
class Member:
    path: str
    destination: str
    data: bytes
    executable: bool


def _digest(value):
    if value is None:
        raise SelectionError("missing_digest")
    if not isinstance(value, str) or not re.fullmatch(r"[a-f0-9]{64}", value):
        raise SelectionError("invalid_digest")
    return value


def validate_contract(archive):
    if not isinstance(archive, dict):
        raise SelectionError("archive_contract_invalid")
    validate_path(archive.get("path"))
    if archive.get("format") not in ("zip", "tar.gz"):
        raise SelectionError("archive_format_unsupported")
    _digest(archive.get("sha256"))
    for key in ("revision", "provenance"):
        value = archive.get(key)
        if not isinstance(value, str) or not value.strip() or any(ord(c) < 32 for c in value):
            raise SelectionError("archive_contract_invalid")
    validate_path(archive["revision"])
    rules = archive.get("members")
    if not isinstance(rules, list) or not rules:
        raise SelectionError("archive_contract_invalid")
    for rule in rules:
        if not isinstance(rule, dict) or rule.get("kind") not in ("file", "tree"):
            raise SelectionError("archive_contract_invalid")
        validate_path(rule.get("path"))
        validate_path(rule.get("destination"))
        if "sha256" in rule:
            if rule["kind"] != "file":
                raise SelectionError("archive_contract_invalid")
            _digest(rule["sha256"])


def _choose(entries, rules, max_files):
    files = sorted(name for name, directory, *_ in entries if not directory)
    names = set(files)
    chosen = {}
    for rule in rules:
        path, target = rule["path"], rule["destination"]
        if rule["kind"] == "file":
            matches = [path] if path in names else []
        else:
            prefix = path + "/"
            # "0" is the Unicode successor of "/", so this interval is the subtree.
            matches = files[bisect_left(files, prefix):bisect_left(files, path + "0")]
        if not matches:
            raise SelectionError("archive_member_missing", path)
        for name in matches:
            if name in chosen:
                raise SelectionError("path_collision", name)
            destination = target if rule["kind"] == "file" else target + name[len(path):]
            chosen[name] = destination, rule.get("sha256")
            if len(chosen) > max_files:
                raise SelectionError("count_limit")
    check_destinations(destination for destination, _ in chosen.values())
    return chosen


def _inspect(entries, rules, limits, max_files, max_file_bytes, max_total_bytes):
    if len(entries) > limits.max_members:
        raise SelectionError("archive_member_limit")
    check_destinations((name for name, directory, *_ in entries if not directory),
                       directory_paths=(name for name, directory, *_ in entries if directory))
    chosen = _choose(entries, rules, max_files)
    inspected, selected = 0, 0
    members = []
    for name, directory, size, executable, read in entries:
        if size < 0 or (directory and size):
            raise SelectionError("archive_size_mismatch", name)
        if size > limits.max_member_bytes:
            raise SelectionError("archive_member_size_limit", name)
        if inspected + size > limits.max_expanded_bytes:
            raise SelectionError("archive_expanded_limit")
        target = chosen.get(name)
        if target is not None:
            if size > max_file_bytes:
                raise SelectionError("file_limit", name)
            if selected + size > max_total_bytes:
                raise SelectionError("total_limit")
        actual = 0
        retained = bytearray() if target is not None else None
        for chunk in read():
            actual += len(chunk)
            inspected += len(chunk)
            if actual > limits.max_member_bytes:
                raise SelectionError("archive_member_size_limit", name)
            if inspected > limits.max_expanded_bytes:
                raise SelectionError("archive_expanded_limit")
            if actual > size:
                raise SelectionError("archive_size_mismatch", name)
            if retained is not None:
                retained.extend(chunk)
        if actual != size:
            raise SelectionError("archive_size_mismatch", name)
        if target is not None:
            destination, digest = target
            data = bytes(retained)
            if digest is not None and hashlib.sha256(data).hexdigest() != digest:
                raise SelectionError("digest_mismatch", name)
            selected += actual
            members.append(Member(name, destination, data, executable))
    return sorted(members, key=lambda member: member.destination)


def _zip_chunks(data, archive, info, limits):
    # open() checks local name/header consistency and overlaps. Read raw compressed
    # bytes separately because ZipExtFile can clip output to the advertised size.
    with archive.open(info):
        header = info.header_offset
        flag, method = struct.unpack_from("<HH", data, header + 6)
        if flag & 1:
            raise SelectionError("archive_encrypted")
        if method != info.compress_type:
            raise SelectionError("archive_invalid")
        name_size, extra_size = struct.unpack_from("<HH", data, header + 26)
        start = header + 30 + name_size + extra_size
        end = start + info.compress_size
        if end > len(data):
            raise SelectionError("archive_invalid")
        inflate = zlib.decompressobj(-zlib.MAX_WBITS) if method == zipfile.ZIP_DEFLATED else None
        checksum, expanded = 0, 0
        for offset in range(start, end, _BLOCK):
            chunk = data[offset:min(offset + _BLOCK, end)]
            while chunk:
                if inflate is None:
                    output, chunk = chunk, b""
                else:
                    output = inflate.decompress(chunk, _BLOCK)
                    chunk = inflate.unconsumed_tail
                    if inflate.unused_data:
                        raise SelectionError("archive_invalid")
                expanded += len(output)
                if expanded > max(info.compress_size, 1) * limits.max_ratio:
                    raise SelectionError("archive_ratio_limit")
                checksum = zlib.crc32(output, checksum)
                yield output
        if inflate is not None and not inflate.eof:
            raise SelectionError("archive_invalid")
        if checksum != info.CRC:
            raise SelectionError("archive_crc_mismatch")


def _inspect_zip(data, rules, limits, *selection_limits):
    # Accept a single disk and bounded classic central directory. ZIP64 central
    # directories are unnecessary under the configured limits.
    eocd = data.rfind(b"PK\x05\x06", max(0, len(data) - 65557))
    if eocd < 0 or eocd + 22 > len(data):
        raise SelectionError("archive_invalid")
    disk, directory_disk, disk_count, count, size, offset, comment = struct.unpack_from(
        "<HHHHIIH", data, eocd + 4)
    if (disk or directory_disk or disk_count != count or eocd + 22 + comment != len(data)
            or offset + size != eocd or count == 65535):
        raise SelectionError("archive_invalid")
    if count > limits.max_members:
        raise SelectionError("archive_member_limit")
    # Count central headers physically before zipfile allocates one object per member.
    cursor = offset
    for _ in range(count):
        if cursor + 46 > eocd or data[cursor:cursor + 4] != b"PK\x01\x02":
            raise SelectionError("archive_invalid")
        cursor += 46 + sum(struct.unpack_from("<HHH", data, cursor + 28))
    if cursor != eocd:
        raise SelectionError("archive_invalid")
    with zipfile.ZipFile(io.BytesIO(data)) as archive:
        entries = []
        for info in archive.infolist():
            if info.flag_bits & 1:
                raise SelectionError("archive_encrypted")
            if info.compress_type not in (zipfile.ZIP_STORED, zipfile.ZIP_DEFLATED):
                raise SelectionError("archive_compression_unsupported")
            directory = info.is_dir()
            name = info.orig_filename[:-1] if directory else info.orig_filename
            validate_path(name)
            mode = info.external_attr >> 16
            kind = stat.S_IFMT(mode)
            if kind not in (0, stat.S_IFDIR if directory else stat.S_IFREG) or info.external_attr & 0x400:
                raise SelectionError("archive_member_type", name)
            entries.append((name, directory, info.file_size, bool(mode & 0o111),
                            lambda info=info: _zip_chunks(data, archive, info, limits)))
        return _inspect(entries, rules, limits, *selection_limits)


def _preflight_tar(stream, limits):
    count = 0
    while True:
        block = stream.read(512)
        if block == bytes(512):
            if stream.read(512) != bytes(512) or any(
                any(chunk) for chunk in iter(lambda: stream.read(_BLOCK), b"")
            ):
                raise SelectionError("archive_invalid")
            return
        header = tarfile.TarInfo.frombuf(block, "utf-8", "surrogateescape")
        count += 1
        if count > limits.max_members:
            raise SelectionError("archive_member_limit")
        if header.type not in _TAR_ORDINARY | _TAR_METADATA:
            raise SelectionError("archive_member_type")
        if header.size < 0 or header.size > limits.max_member_bytes:
            raise SelectionError("archive_member_size_limit")
        if header.type in _TAR_METADATA and header.size > 1024 * 1024:
            raise SelectionError("archive_metadata_limit")
        stream.seek((header.size + 511) // 512 * 512, io.SEEK_CUR)


def _tar_chunks(archive, info):
    if not info.isdir():
        with archive.extractfile(info) as stream:
            yield from iter(lambda: stream.read(_BLOCK), b"")


def _inspect_tar(data, rules, limits, *selection_limits):
    expanded = 0
    with tempfile.SpooledTemporaryFile(max_size=4 * 1024 * 1024) as spool:
        with gzip.GzipFile(fileobj=io.BytesIO(data)) as stream:
            for block in iter(lambda: stream.read(_BLOCK), b""):
                expanded += len(block)
                if expanded > limits.max_expanded_bytes:
                    raise SelectionError("archive_expanded_limit")
                if expanded > len(data) * limits.max_ratio:
                    raise SelectionError("archive_ratio_limit")
                spool.write(block)
        spool.seek(0)
        _preflight_tar(spool, limits)
        spool.seek(0)
        with tarfile.open(fileobj=spool, mode="r:", encoding="utf-8", errors="surrogateescape") as archive:
            entries = []
            for info in archive:
                if info.type not in _TAR_ORDINARY or info.sparse is not None:
                    raise SelectionError("archive_member_type")
                if "size" in info.pax_headers:
                    raise SelectionError("archive_metadata_unsupported")
                name = validate_path(info.name)
                entries.append((name, info.isdir(), info.size, bool(info.mode & 0o111),
                                lambda info=info: _tar_chunks(archive, info)))
            return _inspect(entries, rules, limits, *selection_limits)


def inspect_archive(data, archive, limits, *, max_files, max_file_bytes, max_total_bytes):
    validate_contract(archive)
    if len(archive["members"]) > limits.max_members:
        raise SelectionError("archive_member_limit")
    if len(data) > limits.max_compressed_bytes:
        raise SelectionError("file_limit")
    if not hmac.compare_digest(hashlib.sha256(data).hexdigest(), archive["sha256"]):
        raise SelectionError("digest_mismatch", archive["path"])
    if archive["format"] == "zip" and data.startswith((b"PK\x03\x04", b"PK\x05\x06")):
        inspect = _inspect_zip
    elif archive["format"] == "tar.gz" and data.startswith(b"\x1f\x8b"):
        inspect = _inspect_tar
    else:
        raise SelectionError("archive_format_mismatch")
    try:
        return inspect(data, archive["members"], limits, max_files, max_file_bytes, max_total_bytes)
    except SelectionError:
        raise
    except (OSError, EOFError, ValueError, RuntimeError, tarfile.TarError, zipfile.BadZipFile,
            zlib.error, struct.error):
        raise SelectionError("archive_invalid") from None

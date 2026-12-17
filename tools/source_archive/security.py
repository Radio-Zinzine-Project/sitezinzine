"""Portable paths and targeted, non-exhaustive confidentiality checks."""

import re
import unicodedata


class SelectionError(ValueError):
    """Selection failure with a stable code and optional safe path."""

    def __init__(self, code, path=None):
        self.code = code
        self.path = path
        super().__init__(code if path is None else f"{code}: {path}")


_RESERVED = re.compile(r"CON|PRN|AUX|NUL|CONIN\$|CONOUT\$|(?:COM|LPT)[1-9¹²³]", re.I)
INTERNAL_NAMESPACE = "__source_archive__"


def validate_path(path):
    if not isinstance(path, str):
        raise SelectionError("invalid_path")
    for part in path.split("/"):
        if (
            part in ("", ".", "..")
            or part.endswith((" ", "."))
            or _RESERVED.fullmatch(part.split(".", 1)[0].rstrip(" "))
            or any(c in '<>:"\\|?*' or unicodedata.category(c) in {"Cc", "Cf", "Cs"}
                   for c in part)
            or len(part.encode("utf-8")) > 255
        ):
            raise SelectionError("invalid_path")
    return path


def _portable_key(path):
    return tuple(unicodedata.normalize("NFC", unicodedata.normalize("NFC", part).casefold())
                 for part in validate_path(path).split("/"))


def check_destinations(paths, *, directory_paths=()):
    files = set()
    directories = {}
    explicit = set()
    internal = _portable_key(INTERNAL_NAMESPACE)[0]
    for path, is_directory in ([(name, True) for name in directory_paths]
                               + [(name, False) for name in paths]):
        key = _portable_key(path)
        parts = path.split("/")
        if key[0] == internal or key in files or key in explicit or (not is_directory and key in directories):
            raise SelectionError("path_collision", path)
        for depth in range(1, len(key)):
            parent = key[:depth]
            spelling = tuple(parts[:depth])
            if parent in files or directories.setdefault(parent, spelling) != spelling:
                raise SelectionError("path_collision", path)
        if is_directory:
            explicit.add(key)
            if directories.setdefault(key, tuple(parts)) != tuple(parts):
                raise SelectionError("path_collision", path)
        else:
            files.add(key)


_PRIVATE_PARTS = {".git", "uploads", "editorial", "editorial-content", "contenus-editoriaux", "dumps"}
_PRIVATE_SUFFIXES = (".sql", ".sql.gz", ".sqlite", ".sqlite3", ".pem", ".key", ".p12",
                     ".pfx", ".mp3", ".wav", ".ogg", ".opus", ".flac", ".m4a", ".aac", ".aiff", ".wma")


def check_private_path(path):
    parts = _portable_key(path)
    if any(part in _PRIVATE_PARTS or part.endswith(_PRIVATE_SUFFIXES) or
           (part.startswith(".env") and part not in {".env.example", ".env.sample", ".env.dist",
                                                     ".env.template"})
           or part in {"id_rsa", "id_ed25519", "id_ecdsa"} for part in parts):
        raise SelectionError("private_path", path)


_PRIVATE_KEY = re.compile(rb"-----BEGIN (?:[A-Z0-9]+ )*PRIVATE KEY(?: BLOCK)?-----")
_TOKEN = re.compile(rb"\b(?:gh[pousr]_[A-Za-z0-9]{30,}|github_pat_[A-Za-z0-9_]{40,}|"
                    rb"(?:AKIA|ASIA)[A-Z0-9]{16}|xox[baprs]-[A-Za-z0-9-]{15,})\b")
_ASSIGNMENT = re.compile(
    rb"""(?im)\b(?:[\w-]*(?:password|passwd|secret|api[_-]?key|access[_-]?token|auth[_-]?token)|token)"""
    rb"""["']?\s*[:=]\s*(?:["']([^"'\r\n]+)["']|([^\s,;{}"'#]+))"""
)
_PLACEHOLDER = re.compile(
    rb"(?:change[-_ ]?me|your[-_][\w-]+|example(?:[-_][\w-]+)?|<[^>]+>|\$\{[^}]+\}|\*+)", re.I
)
_SQL_DUMP = re.compile(rb"(?im)^(?:-- (?:MySQL dump|PostgreSQL database dump|MariaDB dump)"
                       rb"|INSERT\s+INTO\s+\S+\s+VALUES\s*\()")
_PERSONAL = re.compile(rb"""(?i)["']?(?:birth_date|date_of_birth|date_naissance|"""
                       rb"""social_security_number|numero_securite_sociale)["']?\s*[:=]\s*["']?\d""")
_EMAIL = re.compile(rb"\b[\w.+-]+@[\w.-]+\.[a-z]{2,}\b", re.I)


def check_content(data, path):
    for rule, code in ((_PRIVATE_KEY, "private_key"), (_TOKEN, "credential"),
                       (_SQL_DUMP, "sql_dump")):
        if rule.search(data):
            raise SelectionError(code, path)
    for match in _ASSIGNMENT.finditer(data):
        value = match.group(1) or match.group(2)
        if len(value) >= 8 and not _PLACEHOLDER.fullmatch(value):
            raise SelectionError("credential", path)
    if _PERSONAL.search(data) and _EMAIL.search(data):
        raise SelectionError("personal_data", path)

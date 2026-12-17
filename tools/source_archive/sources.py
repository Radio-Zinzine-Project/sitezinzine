"""Read exact, regular file blobs from an immutable Git commit."""

import os
import re
import subprocess
from dataclasses import dataclass

from .security import SelectionError, validate_path


class GitError(ValueError):
    """An object or path failed historical selection."""


def valid_commit(value):
    return isinstance(value, str) and re.fullmatch(r"[a-f0-9]{40}|[a-f0-9]{64}", value)


@dataclass(frozen=True)
class HistoricalBlob:
    data: bytes
    executable: bool


class GitSources:
    def __init__(self, repository, commit, tag=None):
        if not valid_commit(commit):
            raise GitError("invalid full commit")
        self.repository = repository
        if self._git("cat-file", "-t", commit, context="commit") != b"commit\n":
            raise GitError("requested object is not a commit")
        if tag is not None:
            if not isinstance(tag, str) or not tag:
                raise GitError("invalid tag")
            ref = f"refs/tags/{tag}"
            self._git("check-ref-format", ref, context="tag")
            result = self._git("rev-parse", "--verify", "--end-of-options",
                               f"{ref}^{{commit}}", context="tag")
            if result.strip() != commit.encode("ascii"):
                raise GitError("tag and commit mismatch")
        self.commit = commit

    def _git(self, *args, context):
        env = {**os.environ, "GIT_NO_LAZY_FETCH": "1", "GIT_NO_REPLACE_OBJECTS": "1",
               "GIT_OPTIONAL_LOCKS": "0", "GIT_TERMINAL_PROMPT": "0", "GIT_ALLOW_PROTOCOL": ""}
        try:
            result = subprocess.run(
                ["git", "-C", os.fspath(self.repository), "--literal-pathspecs", *args],
                capture_output=True, check=True, env=env,
            )
        except (OSError, subprocess.CalledProcessError):
            raise GitError(f"Git could not read {context}") from None
        return result.stdout

    def read(self, path, *, max_bytes=None):
        try:
            validate_path(path)
        except SelectionError as error:
            raise GitError("invalid relative path") from error
        target = path.encode("utf-8")
        tree = self._git("ls-tree", "-z", "--full-tree", self.commit, "--", path,
                         context="tree")
        for entry in tree.split(b"\0"):
            metadata, _, name = entry.partition(b"\t")
            if name == target:
                mode, kind, oid = metadata.split()
                if mode not in (b"100644", b"100755") or kind != b"blob":
                    raise GitError(f"unsupported Git mode for path {path}")
                if max_bytes is not None:
                    size = self._git("cat-file", "-s", oid.decode("ascii"), context="blob size")
                    if int(size) > max_bytes:
                        raise SelectionError("file_limit", path)
                data = self._git("cat-file", "blob", oid.decode("ascii"), context="blob")
                return HistoricalBlob(data, mode == b"100755")
        raise GitError(f"missing historical path {path}")

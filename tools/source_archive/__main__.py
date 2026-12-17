"""Local command line for source candidate generation and assessment."""

import argparse
import json
import os
import sys
from dataclasses import asdict
from pathlib import Path

from .archive import Candidate, generate, verify_candidate
from .eligibility import SCOPES, evaluate
from .evidence import EvidenceError, load_registry
from .inputs import InputError, load_inputs
from .security import SelectionError
from .selection import resolve
from .sources import GitError, GitSources


def _emit(data, *, error=False):
    print(json.dumps(data, sort_keys=True), file=sys.stderr if error else sys.stdout)


def _failure(code, status):
    _emit({"status": "failed", "code": code}, error=True)
    return status


class Parser(argparse.ArgumentParser):
    def __init__(self, *args, **kwargs):
        super().__init__(*args, allow_abbrev=False, **kwargs)

    def error(self, message):
        raise InputError("invalid_arguments")


def _parser():
    parser = Parser(description="Local source archive candidate tool")
    commands = parser.add_subparsers(dest="command", required=True)
    for name in ("generate", "verify", "evaluate"):
        command = commands.add_parser(name)
        for option in ("repository", "provenance", "allowlist", "version"):
            command.add_argument(f"--{option}", required=True)
        command.add_argument("--scope", choices=sorted(SCOPES), required=True)
        command.add_argument("--metadata-root")
        command.add_argument("--upstream-root", action="append", default=[], metavar="ID=PATH")
        if name == "generate":
            command.add_argument("--output", required=True)
        else:
            command.add_argument("--zip", required=True)
            command.add_argument("--report", required=True)
        if name == "evaluate":
            for option in ("validation", "registry", "evidence-root"):
                command.add_argument(f"--{option}", required=True)
    return parser


def _local(value):
    if value is None:
        return None
    if value.startswith(("\\\\", "//")) or "://" in value:
        raise InputError("local_path_required")
    return Path(os.path.abspath(value))


def _upstream_roots(values, sources):
    allowed = {source["id"] for source in sources}
    roots = {}
    for value in values:
        source_id, separator, path = value.partition("=")
        if not separator or not path or source_id not in allowed or source_id in roots:
            raise InputError("invalid_upstream_root")
        roots[source_id] = _local(path)
    return roots


def _pair(arguments, context):
    archive = _local(arguments.zip)
    report = _local(arguments.report)
    if (archive.name != f"{context.stem}.zip"
            or report != archive.parent / f"{context.stem}.json"):
        raise InputError("unexpected_candidate_paths")
    return archive.parent


def main(argv=None):
    try:
        args = _parser().parse_args(argv)
    except InputError:
        return _failure("invalid_arguments", 2)
    try:
        record, contract = load_inputs(_local(args.provenance), _local(args.allowlist), args.version)
        application = record["application"]
        context = Candidate(args.version, application["commit"], application["tag"], args.scope)
        output = _local(args.output) if args.command == "generate" else _pair(args, context)
        repository, metadata = _local(args.repository), _local(args.metadata_root)
        upstream = _upstream_roots(args.upstream_root, contract["external_sources"])
        if args.command == "evaluate":
            validation = _local(args.validation)
            registry = load_registry(_local(args.registry), _local(args.evidence_root),
                                     validation_path=validation)
    except EvidenceError as error:
        return _failure(error.code, 2)
    except (InputError, OSError, SelectionError, ValueError):
        return _failure("invalid_contract", 2)

    try:
        git = GitSources(repository, context.commit, context.tag)
        selection = resolve(record, contract, git=git, metadata_root=metadata,
                            upstream_roots=upstream)
        if args.command == "generate":
            result = generate(output, context, selection)
            _emit(result)
            return 0 if result["status"] == "candidate" else 3
        if args.command == "verify":
            result = verify_candidate(output, context, selection)
            _emit({"status": "verified", "generation_id": result["generation_id"],
                   "archive": result["archive"], "publication_authorized": False})
            return 0
        decision = evaluate(output, context, selection, validation, trusted_evidence=registry)
        _emit(asdict(decision))
        codes = {item.code for item in decision.findings}
        if "candidate_invalid" in codes:
            return 3
        if "validation_invalid" in codes or "validation_missing" in codes:
            return 2
        return 0 if decision.eligible else 4
    except GitError:
        return _failure("historical_unavailable", 3)
    except SelectionError as error:
        return _failure(error.code, 3)
    except (OSError, ValueError):
        return _failure("operation_failed", 3)


if __name__ == "__main__":
    sys.exit(main())

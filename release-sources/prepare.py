"""Prepare internal release evidence and, when declared, a source candidate."""

import argparse
import hashlib
import json
import os
import re
import shutil
import stat
import subprocess
import sys
import tempfile
from pathlib import Path

from tools.source_archive.inputs import InputError, load_inputs, parse_json
from tools.source_archive.security import SelectionError
from tools.source_archive.sources import GitError, GitSources, valid_commit


VERSION = r"v[0-9]+\.[0-9]+\.[0-9]+"
DIGEST = r"sha256:[0-9a-f]{64}"
PLATFORM = "linux/amd64"
MANIFESTS = ("entrypoints.json", "manifest.json")
LIMIT = 32 * 1024 * 1024
MISSING_SOURCE = {"historical_unavailable", "local_missing", "metadata_unavailable",
                  "upstream_unavailable"}
CLI_ROOT = Path(__file__).resolve().parents[1]


def write_json(path, value):
    path.write_text(json.dumps(value, indent=2, sort_keys=True) + "\n", encoding="utf-8")


def sha256(data):
    return hashlib.sha256(data).hexdigest()


def command(*args):
    return subprocess.run(args, capture_output=True, check=True).stdout


def build_evidence(repository, ref, event_sha, run_id, attempt):
    if (not re.fullmatch("refs/tags/" + VERSION, ref) or not valid_commit(event_sha)
            or not all(re.fullmatch(r"[1-9][0-9]*", value) for value in (run_id, attempt))):
        raise ValueError("invalid_run_identity")
    tag = ref.removeprefix("refs/tags/")
    env = {**os.environ, "GIT_NO_LAZY_FETCH": "1", "GIT_NO_REPLACE_OBJECTS": "1",
           "GIT_ALLOW_PROTOCOL": ""}

    def resolve_commit(revision):
        return subprocess.check_output(
            ["git", "-C", str(repository), "rev-parse", "--verify", "--end-of-options",
             revision + "^{commit}"], env=env, stderr=subprocess.PIPE,
        ).decode("ascii").strip()

    commit = resolve_commit("HEAD")
    if resolve_commit(event_sha) != commit:
        raise ValueError("event_checkout_mismatch")
    git = GitSources(repository, commit, tag)
    lockfiles = {}
    for name in ("composer.lock", "yarn.lock"):
        path = f"sitezinzine/{name}"
        data = git.read(path, max_bytes=LIMIT).data
        if (repository / path).read_bytes() != data:
            raise ValueError("checkout_lockfile_mismatch")
        lockfiles[name] = sha256(data)
    modules = sorted((repository / "tools/source_archive").glob("*.py"))
    if not modules:
        raise ValueError("generator_missing")
    generator = {}
    for module in modules:
        path = module.relative_to(repository).as_posix()
        data = git.read(path, max_bytes=LIMIT).data
        if module.read_bytes() != data:
            raise ValueError("checkout_generator_mismatch")
        generator[path] = sha256(data)
    declared = {}
    dockerfile = repository / "sitezinzine/docker/prod/dockerfile.prod"
    package = repository / "sitezinzine/package.json"
    if dockerfile.is_file():
        lines = git.read(dockerfile.relative_to(repository).as_posix()).data.decode().splitlines()
        declared["dockerfile_from"] = [line for line in lines if line.startswith("FROM ")]
        declared["dockerfile_copy_from"] = [line.split()[1].removeprefix("--from=")
                                            for line in lines if line.startswith("COPY --from=")]
    if package.is_file():
        declared["package_manager"] = json.loads(git.read(package.relative_to(repository).as_posix()).data).get(
            "packageManager")
    return {"schema_version": 1, "git": {"tag": tag, "commit": commit, "event_sha": event_sha,
                                         "tag_matches_checkout": True},
            "github": {"run_id": run_id, "run_attempt": attempt}, "lockfiles": lockfiles,
            "generator": generator, "tools": {
                "declared": declared, "measured": {"python": "Python " + sys.version.split()[0],
                                                   "git": command("git", "--version").decode().strip()},
                "unmeasured_in_build": ["node", "yarn", "composer", "base_image_digests"]}}


def inventory(build, output):
    root_info = build.lstat()
    if (not stat.S_ISDIR(root_info.st_mode)
            or getattr(root_info, "st_file_attributes", 0) & stat.FILE_ATTRIBUTE_REPARSE_POINT):
        raise ValueError("unsupported_frontend_root")

    def unreadable(error):
        raise error

    entries = []
    for root, directories, files in os.walk(build, onerror=unreadable):
        for name in directories + files:
            item = Path(root) / name
            info = item.lstat()
            if (not (stat.S_ISDIR(info.st_mode) or stat.S_ISREG(info.st_mode))
                    or getattr(info, "st_file_attributes", 0) & stat.FILE_ATTRIBUTE_REPARSE_POINT):
                raise ValueError("unsupported_frontend_entry")
        for name in files:
            item = Path(root) / name
            with item.open("rb") as stream:
                digest = hashlib.file_digest(stream, "sha256").hexdigest()
                size = os.fstat(stream.fileno()).st_size
            entries.append({"path": item.relative_to(build).as_posix(), "size": size, "sha256": digest})
    for name in MANIFESTS:
        if not (build / name).is_file():
            raise ValueError("frontend_manifest_missing")
    for name in MANIFESTS:
        shutil.copyfile(build / name, output / name)
    return sorted(entries, key=lambda entry: entry["path"])


def collect_image(metadata, output):
    digest = metadata.get("containerimage.digest")
    config = metadata.get("containerimage.config.digest")
    if not all(isinstance(value, str) and re.fullmatch(DIGEST, value) for value in (digest, config)):
        raise ValueError("buildx_image_digest_missing")
    descriptor = metadata.get("containerimage.descriptor")
    if descriptor is not None and (
        descriptor.get("digest") != digest or descriptor.get("mediaType") not in {
            "application/vnd.oci.image.manifest.v1+json",
            "application/vnd.docker.distribution.manifest.v2+json"}
    ):
        raise ValueError("unexpected_buildx_descriptor")
    image, = json.loads(command("docker", "image", "inspect", config))
    platform = f"{image['Os']}/{image['Architecture']}"
    if image["Id"] != config or platform != PLATFORM:
        raise ValueError("loaded_image_mismatch")
    record_path = output / "build-evidence.json"
    record = json.loads(record_path.read_bytes())
    record["image"] = {"digest": digest, "platform_manifest_digest": digest, "platform": platform,
                       "config_digest": config, "exporter": "docker"}
    write_json(record_path, record)
    with tempfile.TemporaryDirectory(dir=output.parent) as temp:
        container = command("docker", "create", "--pull=never", config).decode().strip()
        try:
            build = Path(temp) / "build"
            command("docker", "cp", container + ":/var/www/html/public/build", str(build))
            files = inventory(build, output)
            write_json(output / "frontend-inventory.json", {
                "schema_version": 1, "scope": "files_present_in_image",
                "image_digest": digest, "platform": platform, "files": files})
        finally:
            command("docker", "rm", "-v", container)


def run_cli(phase, args):
    result = subprocess.run(
        [sys.executable, "-B", "-m", "tools.source_archive", phase, *args],
        cwd=CLI_ROOT, capture_output=True,
    )
    for data in (result.stdout, result.stderr):
        try:
            summary = json.loads(data)
        except ValueError:
            continue
        if isinstance(summary, dict):
            return result.returncode, summary
    return result.returncode, {}


def status(output, value, *, phase=None, returncode=None, code=None):
    diagnostic = {"status": value, "publication_authorized": False}
    if phase is not None:
        diagnostic.update(phase=phase, returncode=returncode)
    if isinstance(code, str) and re.fullmatch(r"[a-z0-9_]{1,80}", code):
        diagnostic["code"] = code
    write_json(output / "status.json", diagnostic)
    return value


def materialize(declaration, evidence, output):
    if set(declaration) != {"schema_version", "scope", "record", "allowlist"}:
        raise InputError("invalid_declaration")
    scope = declaration["scope"]
    record, allowlist = declaration["record"], declaration["allowlist"]
    tag, commit = evidence["git"]["tag"], evidence["git"]["commit"]
    if (scope not in ("browser", "oci") or not isinstance(record, dict)
            or not isinstance(allowlist, dict) or {"id", "application", "ci_build"} & record.keys()
            or {"record_id", "commit"} & allowlist.keys()):
        raise InputError("invalid_declaration")
    record.update(id=tag, application={"tag": tag, "commit": commit, "status": "verified_local_git"})
    record["ci_build"] = evidence
    allowlist.update(record_id=tag, commit=commit)
    for entry in allowlist["entries"]:
        origin = entry["origin"]
        if origin["kind"] == "publication_metadata":
            if "introduced_after_commit" in origin:
                raise InputError("invalid_declaration")
            origin["introduced_after_commit"] = commit
    provenance = output / "provenance.json"
    selection = output / "allowlist.json"
    write_json(provenance, {"schema_version": 2, "records": [record]})
    write_json(selection, allowlist)
    _, validated = load_inputs(provenance, selection, tag)
    return scope, validated


def stage_inputs(git, base, allowlist, working):
    metadata = working / "metadata"
    upstream = working / "upstream"
    paths = set()
    for entry in allowlist["entries"]:
        if entry["selection"] != "required":
            continue
        origin = entry["origin"]
        if origin["kind"] == "publication_metadata":
            paths.add(("metadata", origin["path"]))
        elif origin["kind"] == "upstream":
            paths.add((f"upstream/{origin['source_id']}", origin["path"]))
    for source in allowlist["external_sources"]:
        if source.get("candidate_scope") != "excluded" and "archive" in source:
            paths.add((f"upstream/{source['id']}", source["archive"]["path"]))
    for root, path in sorted(paths):
        data = git.read(f"{base}/inputs/{root}/{path}", max_bytes=LIMIT).data
        target = working / root / path
        target.parent.mkdir(parents=True, exist_ok=True)
        target.write_bytes(data)
    arguments = ["--metadata-root", str(metadata)]
    for source in allowlist["external_sources"]:
        identifier = source["id"]
        arguments.extend(("--upstream-root", f"{identifier}={upstream / identifier}"))
    return arguments


def candidate(repository, evidence, output):
    tag, commit = evidence["git"]["tag"], evidence["git"]["commit"]
    git = GitSources(repository, commit, tag)
    base = f"release-sources/{tag}"
    declaration_path = f"{base}/declaration.json"
    tree = subprocess.check_output(
        ["git", "-C", str(repository), "ls-tree", "-z", commit, "--", declaration_path],
        env={**os.environ, "GIT_NO_LAZY_FETCH": "1", "GIT_NO_REPLACE_OBJECTS": "1",
             "GIT_ALLOW_PROTOCOL": ""}, stderr=subprocess.PIPE,
    )
    if not tree:
        return status(output, "declarations_absent")
    with tempfile.TemporaryDirectory(dir=output.parent) as temp:
        working = Path(temp)
        contracts = working / "contracts"
        contracts.mkdir()
        try:
            declaration = parse_json(git.read(declaration_path, max_bytes=2 * 1024 * 1024).data,
                                     schema_version=1)
            scope, allowlist = materialize(declaration, evidence, contracts)
        except (ValueError, KeyError, TypeError, SelectionError):
            return status(output, "invalid_contract")
        contracts.rename(output / "contracts")
        contracts = output / "contracts"
        try:
            inputs = stage_inputs(git, base, allowlist, working)
        except GitError as error:
            result = ("required_sources_missing" if str(error).startswith("missing historical path ")
                      else "generation_failed")
            return status(output, result)
        except SelectionError as error:
            return status(output, "generation_failed", code=error.code)
        args = ["--repository", str(repository), "--provenance", str(contracts / "provenance.json"),
                "--allowlist", str(contracts / "allowlist.json"), "--version", tag, "--scope", scope,
                *inputs]
        pair = working / "candidate"
        pair.mkdir()
        exit_code, diagnostic = run_cli("generate", [*args, "--output", str(pair)])
        if exit_code:
            code = diagnostic.get("code")
            findings = diagnostic.get("diagnostics")
            if code is None and isinstance(findings, list) and findings and isinstance(findings[0], dict):
                code = findings[0].get("code")
            result = ("invalid_contract" if exit_code == 2 else
                      "required_sources_missing" if code in MISSING_SOURCE else "generation_failed")
            return status(output, result, phase="generate", returncode=exit_code, code=code)
        stem = f"{tag}-{scope}-candidate"
        archive, report = pair / (stem + ".zip"), pair / (stem + ".json")
        exit_code, diagnostic = run_cli("verify", [*args, "--zip", str(archive), "--report", str(report)])
        if exit_code or diagnostic.get("status") != "verified":
            return status(output, "verification_failed", phase="verify", returncode=exit_code,
                          code=diagnostic.get("code"))
        if set(pair.iterdir()) != {archive, report}:
            return status(output, "verification_failed", code="unexpected_candidate_files")
        pair.rename(output / "candidate")
        return status(output, "candidate_verified")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("phase", choices=("preflight", "collect", "candidate"))
    parser.add_argument("work", type=Path)
    args = parser.parse_args()
    output = args.work.resolve() / "evidence"
    output.mkdir(parents=True, exist_ok=True)
    try:
        if args.phase == "preflight":
            status(output, "build_pending")
            evidence = build_evidence(Path.cwd(), os.environ["GITHUB_REF"], os.environ["GITHUB_SHA"],
                                      os.environ["GITHUB_RUN_ID"], os.environ["GITHUB_RUN_ATTEMPT"])
            write_json(output / "build-evidence.json", evidence)
        elif args.phase == "collect":
            collect_image(json.loads((args.work / "buildx.json").read_bytes()), output)
            status(output, "candidate_pending")
        else:
            evidence = json.loads((output / "build-evidence.json").read_bytes())
            result = candidate(Path.cwd(), evidence, output)
            return 0 if result in {"candidate_verified", "declarations_absent"} else 1
    except (OSError, ValueError, KeyError, TypeError, subprocess.SubprocessError) as error:
        status(output, args.phase + "_failed", code=type(error).__name__.lower())
        return 1
    return 0


if __name__ == "__main__":
    sys.exit(main())

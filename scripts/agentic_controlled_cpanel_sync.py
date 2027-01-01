#!/usr/bin/env python3
"""Controlled unified deploy package sync for STAGING web root (dry-run default).

Target identity (staging only): excel2.bcsrp.ir → /home3/zzflgmfd/excel2.bcsrp/
Production domain/path (excel.bcsrp) is permanently refused.

Unified package (P19): root private PHP (app/, root APIs) + Laravel tree under erpsmart/
including public/build. All Composer vendor trees under erpsmart/ (including nested
module vendor dirs) are excluded — host composer install; erpsmart/public/vendor/
committed CDN/public assets are still shipped.

Hard rules:
  - Default mode is non-mutating dry-run.
  - Never overwrite app/config.php, erpsmart/.env, or storage user data.
  - Never delete unknown destination files.
  - Never run DB migrations.
  - Worker (engine/) is out of scope — separate package.
  - Destination path must match the reviewed staging allowlist identity.
  - --apply requires explicit --i-understand-production-risk and a destination marker check
    (flag name retained for operator muscle-memory; scope remains staging identity only).

This script does NOT connect to production. Operators copy artifacts offline or to a
verified local mirror / disposable fixture first. Prefer GitHub Actions staging-deploy
+ scripts/staging_remote_apply.py when SSH secrets are configured.
"""
from __future__ import annotations

import argparse
import hashlib
import json
import os
import shutil
import sys
import time
from dataclasses import dataclass, asdict
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]

# Reviewed STAGING web root identity (do not silently retarget).
ALLOWED_DEST_MARKERS = {
    # Relative marker file written by operator on real host OR fixture.
    ".erpsmart_deploy_identity": "excel2.bcsrp:/home3/zzflgmfd/excel2.bcsrp/",
}
CANONICAL_DEST_HINT = "/home3/zzflgmfd/excel2.bcsrp/"

# Production / non-staging destinations — hard refuse on apply.
FORBIDDEN_DEST_SUBSTRINGS = (
    "/home3/zzflgmfd/excel.bcsrp",  # production document root
    "/excel.bcsrp/",  # production path fragment (excel2 is allowed separately)
)


def refuse_non_staging_dest(dest: str | Path) -> str | None:
    """Return refusal reason if dest is not the reviewed staging web root."""
    dest_s = str(dest).replace("\\", "/").rstrip("/")
    # Explicit production refuse before staging allow.
    if "/home3/zzflgmfd/excel.bcsrp" in dest_s and "/home3/zzflgmfd/excel2.bcsrp" not in dest_s:
        return "refused_production_web_root"
    if dest_s.endswith("/excel.bcsrp") or "/excel.bcsrp/" in dest_s + "/":
        if "excel2.bcsrp" not in dest_s:
            return "refused_production_path_fragment"
    canonical = CANONICAL_DEST_HINT.rstrip("/")
    # When path looks like the reviewed cPanel account, require exact staging root.
    if "zzflgmfd" in dest_s and canonical not in dest_s:
        return "refused_non_canonical_staging_dest"
    return None

# Top-level PHP/entry files allowed for sync (explicit allowlist).
ROOT_FILE_ALLOWLIST = [
    ".htaccess",
    "index.php",
    "openapi-v2.json",
    "openapi.json",
    "API_V2_SAAS_FA.md",
    "api_tokens.php",
    "api_v2.php",
    "v5_api.php",
    "accounting_api.php",
    "file_download.php",
    "v4_files.php",
    "api_docs.php",
    "api_token_admin.php",
    "api_v1.php",
    "io.php",
    "v3_2_api.php",
    "cron.php",
    "api.php",
    "ai_api.php",
    "ai_live.php",
    "copilot_api.php",
    "mcp_api.php",
    "migrate_v2.php",
    "README_FA.md",
    "INSTALL_CPanel_FA.md",
    "DEPLOY_GIT_CPanel_FA.md",
    "ERPSMART_STAGING_RELEASE.json",  # published SHA identity for health probe
]

# Never ship as public overwrite from this release sync.
ROOT_FILE_DENYLIST = {
    "install.php",  # no public installer overwrite
}

# Directory trees to sync recursively (files only; secrets filtered).
DIR_ALLOWLIST = [
    "app",
    "assets",
    "sample_import",
    "erpsmart",
]

# Unified staging package identity (manifest metadata; not a deploy claim).
PACKAGE_SCOPE = "unified_excel_dev_v1"
ERPSMART_VENDOR_POLICY = "EXCLUDED_HOST_COMPOSER_INSTALL"

# Legacy prefix hints (see should_skip_package_tree_rel for full hygiene rules).
ERPSMART_EXCLUDE_PREFIXES = (
    "erpsmart/vendor/",
    "erpsmart/node_modules/",
    "erpsmart/storage/",
)

# Public third-party assets under erpsmart/public/vendor/ (not Composer vendor/).
ERPSMART_PUBLIC_VENDOR_PREFIX = "erpsmart/public/vendor/"

# Paths that must NEVER be overwritten from package.
PRESERVE_EXACT = {
    "app/config.php",
    "erpsmart/.env",
}

# Storage: only scaffold/security files; never user uploads/logs/cache bytes.
STORAGE_SCAFFOLD_ALLOWLIST = [
    "storage/.htaccess",
    "storage/cache/.htaccess",
    "storage/uploads/.htaccess",
    "storage/exports/.gitkeep",
    "storage/imports/.gitkeep",
    "storage/logs/.gitkeep",
    "storage/maintenance/.gitkeep",
    "storage/maintenance/.gitignore",
]

SKIP_NAME_PARTS = {".git", "__pycache__", ".venv", "node_modules"}
SECRET_NAME_HINTS = (
    "config.php",
    ".env",
    "config.json",
    "config.cloud.json",
    "config.gemini.json",
    ".pem",
    ".key",
    ".pfx",
    ".sql",
)


@dataclass
class PlannedOp:
    op: str  # copy|skip_preserve|skip_missing_src|scaffold_only
    rel: str
    src_sha256: str | None = None
    dst_sha256: str | None = None
    reason: str = ""


def sha256_file(path: Path) -> str:
    h = hashlib.sha256()
    with path.open("rb") as f:
        for chunk in iter(lambda: f.read(1024 * 1024), b""):
            h.update(chunk)
    return h.hexdigest()


def posix_rel(path: Path, root: Path) -> str:
    return path.relative_to(root).as_posix()


def is_secretish(rel: str) -> bool:
    low = rel.replace("\\", "/").lower()
    if low in {p.lower() for p in PRESERVE_EXACT}:
        return True
    base = Path(low).name
    if base == "config.php" and low.startswith("app/"):
        return True
    if base == ".env":
        return True
    for hint in SECRET_NAME_HINTS:
        if hint in low and not low.endswith(".htaccess"):
            if hint in (".sql", ".pem", ".key", ".pfx"):
                return True
            if hint == ".env":
                continue
            if hint.startswith("config.") and "engine/" in low:
                return True
    return False


def is_erpsmart_composer_vendor_rel(norm: str) -> bool:
    """True if rel is a Composer vendor tree under erpsmart/, not public/vendor assets."""
    if not norm.startswith("erpsmart/"):
        return False
    if norm.startswith(ERPSMART_PUBLIC_VENDOR_PREFIX) or norm == ERPSMART_PUBLIC_VENDOR_PREFIX.rstrip("/"):
        return False
    return "vendor" in Path(norm).parts


def should_skip_package_tree_rel(rel: str) -> bool:
    """Exclude vendor dirs, node_modules, runtime storage, logs, and local debug scripts."""
    norm = rel.replace("\\", "/")

    if norm == "erpsmart/.env":
        return True

    for prefix in ERPSMART_EXCLUDE_PREFIXES:
        if norm.startswith(prefix) or norm == prefix.rstrip("/"):
            return True

    if norm.startswith("erpsmart/") and "node_modules" in Path(norm).parts:
        return True

    if is_erpsmart_composer_vendor_rel(norm):
        return True

    if Path(norm).suffix.lower() == ".log":
        return True

    if norm.startswith("erpsmart/scripts/_"):
        return True

    return False


def iter_dir_files(src_root: Path, rel_dir: str) -> list[Path]:
    base = src_root / rel_dir
    if not base.is_dir():
        return []
    out: list[Path] = []
    for p in sorted(base.rglob("*")):
        if not p.is_file():
            continue
        rel = posix_rel(p, src_root)
        if any(part in SKIP_NAME_PARTS for part in Path(rel).parts):
            continue
        if is_secretish(rel):
            continue
        if rel.replace("\\", "/") in PRESERVE_EXACT:
            continue
        if should_skip_package_tree_rel(rel):
            continue
        out.append(p)
    return out


def verify_destination_identity(dest: Path, require_marker: bool) -> dict:
    """Refuse unverified destinations. Marker content must match allowlist value."""
    marker = dest / ".erpsmart_deploy_identity"
    info = {
        "dest": str(dest.resolve()),
        "canonical_hint": CANONICAL_DEST_HINT,
        "marker_path": str(marker),
        "marker_present": marker.is_file(),
        "ok": False,
        "reason": "",
    }
    if not dest.exists():
        info["reason"] = "dest_missing"
        return info
    if not dest.is_dir():
        info["reason"] = "dest_not_directory"
        return info
    if require_marker:
        if not marker.is_file():
            info["reason"] = "missing_deploy_identity_marker"
            return info
        body = marker.read_text(encoding="utf-8").strip()
        expected = ALLOWED_DEST_MARKERS[".erpsmart_deploy_identity"]
        if body != expected:
            info["reason"] = f"identity_mismatch:got={body!r}"
            return info
        info["ok"] = True
        info["reason"] = "identity_verified"
        return info
    # Dry-run without marker: still warn; allow fixture planning only.
    info["ok"] = True
    info["reason"] = "dry_run_identity_not_enforced"
    return info


def build_plan(src_root: Path, dest: Path) -> list[PlannedOp]:
    ops: list[PlannedOp] = []

    # Preserve exact secrets if present on dest.
    for rel in sorted(PRESERVE_EXACT):
        src = src_root / rel
        dst = dest / rel
        ops.append(
            PlannedOp(
                op="skip_preserve",
                rel=rel,
                src_sha256=sha256_file(src) if src.is_file() else None,
                dst_sha256=sha256_file(dst) if dst.is_file() else None,
                reason="never_overwrite_runtime_secret",
            )
        )

    for rel in ROOT_FILE_ALLOWLIST:
        if rel in ROOT_FILE_DENYLIST:
            continue
        src = src_root / rel
        dst = dest / rel
        if not src.is_file():
            ops.append(PlannedOp(op="skip_missing_src", rel=rel, reason="source_absent"))
            continue
        ops.append(
            PlannedOp(
                op="copy",
                rel=rel,
                src_sha256=sha256_file(src),
                dst_sha256=sha256_file(dst) if dst.is_file() else None,
                reason="root_allowlist",
            )
        )

    for d in DIR_ALLOWLIST:
        for src in iter_dir_files(src_root, d):
            rel = posix_rel(src, src_root)
            dst = dest / rel
            ops.append(
                PlannedOp(
                    op="copy",
                    rel=rel,
                    src_sha256=sha256_file(src),
                    dst_sha256=sha256_file(dst) if dst.is_file() else None,
                    reason=f"dir_allowlist:{d}",
                )
            )

    for rel in STORAGE_SCAFFOLD_ALLOWLIST:
        src = src_root / rel
        dst = dest / rel
        if not src.is_file():
            ops.append(PlannedOp(op="skip_missing_src", rel=rel, reason="scaffold_src_absent"))
            continue
        # Only copy scaffold if destination file missing — never clobber existing.
        if dst.is_file():
            ops.append(
                PlannedOp(
                    op="skip_preserve",
                    rel=rel,
                    src_sha256=sha256_file(src),
                    dst_sha256=sha256_file(dst),
                    reason="storage_scaffold_exists_preserve",
                )
            )
        else:
            ops.append(
                PlannedOp(
                    op="scaffold_only",
                    rel=rel,
                    src_sha256=sha256_file(src),
                    dst_sha256=None,
                    reason="storage_scaffold_missing",
                )
            )

    # Explicitly record that storage user trees are out of scope (no delete / no copy).
    for tree in ("storage/uploads", "storage/logs", "storage/cache", "storage/exports", "storage/imports"):
        ops.append(
            PlannedOp(
                op="skip_preserve",
                rel=tree,
                reason="storage_user_data_byte_for_byte_out_of_scope",
            )
        )

    ops.append(
        PlannedOp(
            op="skip_preserve",
            rel="erpsmart/storage",
            reason="erpsmart_laravel_storage_user_data_out_of_scope",
        )
    )

    return ops


def backup_existing(dest: Path, backup_root: Path, rels: list[str]) -> dict:
    stamp = time.strftime("%Y%m%dT%H%M%SZ", time.gmtime())
    bak = backup_root / f"controlled_sync_backup_{stamp}"
    bak.mkdir(parents=True, exist_ok=True)
    copied = 0
    for rel in rels:
        src = dest / rel
        if not src.is_file():
            continue
        target = bak / rel
        target.parent.mkdir(parents=True, exist_ok=True)
        shutil.copy2(src, target)
        copied += 1
    return {"backup_dir": str(bak), "files": copied}


def apply_plan(src_root: Path, dest: Path, ops: list[PlannedOp], backup_root: Path | None) -> dict:
    to_write = [o for o in ops if o.op in {"copy", "scaffold_only"}]
    backup_info = None
    if backup_root is not None:
        backup_info = backup_existing(dest, backup_root, [o.rel for o in to_write])
    written = 0
    for o in to_write:
        src = src_root / o.rel
        dst = dest / o.rel
        dst.parent.mkdir(parents=True, exist_ok=True)
        shutil.copy2(src, dst)
        written += 1
    return {"written": written, "backup": backup_info, "deleted": 0}


def manifest_compare_storage(dest: Path, before: dict[str, str]) -> dict:
    """Compare sha256 of all files under storage/ against a pre-sync snapshot.

    Existing files must remain byte-for-byte identical. Additive missing scaffold
    (.htaccess / .gitkeep) is allowed; deletes and content mutations are not.
    """
    after: dict[str, str] = {}
    storage = dest / "storage"
    if storage.is_dir():
        for p in sorted(storage.rglob("*")):
            if p.is_file():
                after[posix_rel(p, dest)] = sha256_file(p)
    mutated = sorted(k for k in before if before.get(k) != after.get(k))
    deleted = sorted(k for k in before if k not in after)
    added = sorted(k for k in after if k not in before)
    scaffold_ok = all(
        k.endswith("/.htaccess") or k.endswith("/.gitkeep") or k.endswith(".gitignore") for k in added
    )
    existing_preserved = mutated == [] and deleted == []
    return {
        "before_count": len(before),
        "after_count": len(after),
        "mutated": mutated,
        "deleted": deleted,
        "added": added,
        "existing_byte_for_byte_preserved": existing_preserved,
        "additive_scaffold_only": scaffold_ok,
        "byte_for_byte_preserved": existing_preserved,  # alias: existing user data
        "ok": existing_preserved and scaffold_ok,
    }


def snapshot_storage(dest: Path) -> dict[str, str]:
    out: dict[str, str] = {}
    storage = dest / "storage"
    if not storage.is_dir():
        return out
    for p in sorted(storage.rglob("*")):
        if p.is_file():
            out[posix_rel(p, dest)] = sha256_file(p)
    return out


def snapshot_config(dest: Path) -> str | None:
    cfg = dest / "app" / "config.php"
    return sha256_file(cfg) if cfg.is_file() else None


def snapshot_erpsmart_env(dest: Path) -> str | None:
    env = dest / "erpsmart" / ".env"
    return sha256_file(env) if env.is_file() else None


def snapshot_tree(dest: Path, rel_prefix: str) -> dict[str, str]:
    out: dict[str, str] = {}
    base = dest / rel_prefix
    if not base.is_dir():
        return out
    for p in sorted(base.rglob("*")):
        if p.is_file():
            out[posix_rel(p, dest)] = sha256_file(p)
    return out


def snapshot_dest_files(dest: Path) -> dict[str, str]:
    out: dict[str, str] = {}
    for p in sorted(dest.rglob("*")):
        if p.is_file():
            out[posix_rel(p, dest)] = sha256_file(p)
    return out


def run_selftest(work: Path) -> dict:
    """Disposable FS fixture proving storage + config byte-for-byte preservation."""
    fixture = work / "fixture_dest"
    package = work / "fixture_pkg"
    if fixture.exists():
        shutil.rmtree(fixture)
    if package.exists():
        shutil.rmtree(package)

    # Build fake unified package (source).
    for rel in (
        "index.php",
        "api.php",
        "accounting_api.php",
        "ai_api.php",
        "ai_live.php",
        "copilot_api.php",
        "mcp_api.php",
        "app/Core/AiSchema.php",
        "app/config.php",
        "assets/business-copilot.js",
        "storage/.htaccess",
        "storage/uploads/.htaccess",
        "storage/cache/.htaccess",
        "erpsmart/bootstrap/app.php",
        "erpsmart/public/build/manifest.json",
        "erpsmart/modules/AiBridge/module.json",
        "erpsmart/.env.example",
        "erpsmart/.env",
        "erpsmart/vendor/autoload.php",
        "erpsmart/modules/Saas/vendor/config.php",
        "erpsmart/composer-install.log",
        "erpsmart/scripts/_p2pdbg.php",
        "erpsmart/storage/logs/laravel.log",
    ):
        p = package / rel
        p.parent.mkdir(parents=True, exist_ok=True)
        p.write_text(f"PKG:{rel}\n", encoding="utf-8")

    # Existing fixture destination with unique user/runtime bytes.
    for rel, body in (
        ("index.php", "OLD_INDEX\n"),
        ("app/config.php", "SECRET_RUNTIME_CONFIG_DO_NOT_TOUCH\n"),
        ("app/Core/Old.php", "LEGACY_UNKNOWN_FILE\n"),
        ("storage/uploads/customer_invoice_001.pdf", "UPLOAD_BYTES_UNIQUE_9f3a\n"),
        ("storage/logs/app.log", "LOG_LINE_KEEP\n"),
        ("storage/cache/runtime.cache", "CACHE_BLOB\n"),
        ("storage/.htaccess", "OLD_HTACCESS\n"),
        ("erpsmart/.env", "LARAVEL_RUNTIME_ENV_SECRET\n"),
        ("erpsmart/public/build/manifest.json", "OLD_BUILD_MANIFEST\n"),
        ("erpsmart/storage/logs/laravel.log", "LARAVEL_LOG_KEEP\n"),
        ("erpsmart/vendor/host-only.php", "HOST_VENDOR_TREE\n"),
        (".erpsmart_deploy_identity", ALLOWED_DEST_MARKERS[".erpsmart_deploy_identity"] + "\n"),
    ):
        p = fixture / rel
        p.parent.mkdir(parents=True, exist_ok=True)
        p.write_text(body, encoding="utf-8")

    before_storage = snapshot_storage(fixture)
    before_erpsmart_storage = snapshot_tree(fixture, "erpsmart/storage")
    before_cfg = snapshot_config(fixture)
    before_env = snapshot_erpsmart_env(fixture)
    unknown_before = (fixture / "app/Core/Old.php").read_text(encoding="utf-8")
    dry_run_before = snapshot_dest_files(fixture)

    identity = verify_destination_identity(fixture, require_marker=True)
    assert identity["ok"], identity
    dry_ops = build_plan(package, fixture)
    dry_after = snapshot_dest_files(fixture)
    ops = dry_ops
    apply_info = apply_plan(package, fixture, ops, backup_root=work / "backups")
    after_storage = manifest_compare_storage(fixture, before_storage)
    after_erpsmart_storage = snapshot_tree(fixture, "erpsmart/storage")
    after_cfg = snapshot_config(fixture)
    after_env = snapshot_erpsmart_env(fixture)
    unknown_after = (fixture / "app/Core/Old.php").read_text(encoding="utf-8")

    copy_rels = {o.rel for o in ops if o.op == "copy"}
    upload_rel = "storage/uploads/customer_invoice_001.pdf"
    laravel_log_rel = "erpsmart/storage/logs/laravel.log"
    after_snap = snapshot_storage(fixture)
    checks = {
        "identity_ok": identity["ok"],
        "production_dest_refused": refuse_non_staging_dest("/home3/zzflgmfd/excel.bcsrp")
        == "refused_production_web_root",
        "dry_run_no_mutation": dry_run_before == dry_after,
        "laravel_build_planned": "erpsmart/public/build/manifest.json" in copy_rels,
        "laravel_module_planned": "erpsmart/modules/AiBridge/module.json" in copy_rels,
        "vendor_not_planned": "erpsmart/vendor/autoload.php" not in copy_rels,
        "nested_module_vendor_not_planned": "erpsmart/modules/Saas/vendor/config.php" not in copy_rels,
        "composer_log_not_planned": "erpsmart/composer-install.log" not in copy_rels,
        "underscore_script_not_planned": "erpsmart/scripts/_p2pdbg.php" not in copy_rels,
        "erpsmart_env_preserve_op": any(
            o.op == "skip_preserve" and o.rel == "erpsmart/.env" for o in ops
        ),
        "storage_existing_preserved": after_storage["existing_byte_for_byte_preserved"],
        "storage_additive_scaffold_only": after_storage["additive_scaffold_only"],
        "erpsmart_storage_byte_preserved": before_erpsmart_storage == after_erpsmart_storage,
        "config_preserved": before_cfg == after_cfg
        and (fixture / "app/config.php").read_text(encoding="utf-8") == "SECRET_RUNTIME_CONFIG_DO_NOT_TOUCH\n",
        "erpsmart_env_preserved": before_env == after_env
        and (fixture / "erpsmart/.env").read_text(encoding="utf-8") == "LARAVEL_RUNTIME_ENV_SECRET\n",
        "unknown_file_not_deleted": unknown_before == unknown_after == "LEGACY_UNKNOWN_FILE\n",
        "host_vendor_not_overwritten": (fixture / "erpsmart/vendor/host-only.php").read_text(
            encoding="utf-8"
        )
        == "HOST_VENDOR_TREE\n",
        "copilot_synced": (fixture / "copilot_api.php").is_file()
        and (fixture / "copilot_api.php").read_text(encoding="utf-8").startswith("PKG:"),
        "mcp_synced": (fixture / "mcp_api.php").is_file(),
        "laravel_build_synced": (fixture / "erpsmart/public/build/manifest.json")
        .read_text(encoding="utf-8")
        .startswith("PKG:"),
        "index_updated": (fixture / "index.php").read_text(encoding="utf-8").startswith("PKG:"),
        "no_deletes": apply_info["deleted"] == 0,
        "storage_upload_sha_unchanged": before_storage.get(upload_rel) == after_snap.get(upload_rel),
        "laravel_log_sha_unchanged": before_erpsmart_storage.get(laravel_log_rel)
        == after_erpsmart_storage.get(laravel_log_rel),
    }

    ok = all(checks.values()) and after_storage.get("ok", False)
    return {
        "ok": ok,
        "package_scope": PACKAGE_SCOPE,
        "canonical_dest_hint": CANONICAL_DEST_HINT,
        "erpsmart_vendor_policy": ERPSMART_VENDOR_POLICY,
        "preserve_exact": sorted(PRESERVE_EXACT),
        "checks": checks,
        "storage_compare": after_storage,
        "apply": apply_info,
        "planned_copy_sample": sorted(copy_rels)[:24],
        "ops_summary": {
            "copy": sum(1 for o in ops if o.op == "copy"),
            "preserve": sum(1 for o in ops if o.op == "skip_preserve"),
            "scaffold": sum(1 for o in ops if o.op == "scaffold_only"),
        },
        "config_sha_before": before_cfg,
        "config_sha_after": after_cfg,
        "erpsmart_env_sha_before": before_env,
        "erpsmart_env_sha_after": after_env,
    }


def main() -> int:
    ap = argparse.ArgumentParser(description="Controlled Agentic AI PHP sync (dry-run default)")
    ap.add_argument("--src", type=Path, default=ROOT, help="Package / repo root source")
    ap.add_argument("--dest", type=Path, required=False, help="Destination web root (fixture or verified mirror)")
    ap.add_argument("--apply", action="store_true", help="Mutate destination (requires acknowledgements)")
    ap.add_argument(
        "--i-understand-production-risk",
        action="store_true",
        help="Required with --apply",
    )
    ap.add_argument("--require-identity-marker", action="store_true", default=False)
    ap.add_argument("--backup-dir", type=Path, default=None)
    ap.add_argument("--manifest-out", type=Path, default=None)
    ap.add_argument("--selftest", action="store_true", help="Run disposable FS fixture proof")
    ap.add_argument("--selftest-work", type=Path, default=ROOT / "storage" / "cache" / "agentic_controlled_sync_selftest")
    args = ap.parse_args()

    if args.selftest:
        result = run_selftest(args.selftest_work)
        out = args.manifest_out or (args.selftest_work / "selftest_result.json")
        out.parent.mkdir(parents=True, exist_ok=True)
        out.write_text(json.dumps(result, indent=2) + "\n", encoding="utf-8")
        print(json.dumps({"selftest_ok": result["ok"], "evidence": str(out)}, indent=2))
        return 0 if result["ok"] else 1

    if args.dest is None:
        print("REFUSED: --dest required unless --selftest", file=sys.stderr)
        return 2

    dest = args.dest
    src = args.src
    require_marker = bool(args.apply) or bool(args.require_identity_marker)
    identity = verify_destination_identity(dest, require_marker=require_marker)
    if args.apply and not args.i_understand_production_risk:
        print("REFUSED: --apply requires --i-understand-production-risk", file=sys.stderr)
        return 3
    if args.apply and not identity["ok"]:
        print(f"REFUSED: destination identity failed: {identity}", file=sys.stderr)
        return 3

    # Refuse production / non-canonical staging destinations on apply.
    dest_refuse = refuse_non_staging_dest(dest)
    if args.apply and dest_refuse:
        print(f"REFUSED: {dest_refuse} (staging-only: {CANONICAL_DEST_HINT})", file=sys.stderr)
        return 3

    before_storage = snapshot_storage(dest)
    before_cfg = snapshot_config(dest)
    ops = build_plan(src, dest)

    planned_files = sorted({o.rel for o in ops if o.op in {"copy", "scaffold_only"}})
    preserved = sorted({o.rel for o in ops if o.op == "skip_preserve"})

    report = {
        "mode": "apply" if args.apply else "dry_run",
        "package_scope": PACKAGE_SCOPE,
        "src": str(src.resolve()),
        "dest": str(dest.resolve()),
        "identity": identity,
        "canonical_dest_hint": CANONICAL_DEST_HINT,
        "erpsmart_vendor_policy": ERPSMART_VENDOR_POLICY,
        "preserve_exact": sorted(PRESERVE_EXACT),
        "planned_files": planned_files,
        "preserved_paths": preserved,
        "migrations": "NOT_RUN",
        "worker_engine": "OUT_OF_SCOPE",
        "mcp_default": "disabled",
        "delete_policy": "never_delete_unknown_dest_files",
        "staging_deploy_verified": False,
        "ops": [asdict(o) for o in ops],
        "counts": {
            "copy": sum(1 for o in ops if o.op == "copy"),
            "scaffold_only": sum(1 for o in ops if o.op == "scaffold_only"),
            "skip_preserve": sum(1 for o in ops if o.op == "skip_preserve"),
            "skip_missing_src": sum(1 for o in ops if o.op == "skip_missing_src"),
        },
        "config_sha_before": before_cfg,
        "storage_files_before": len(before_storage),
    }

    if args.apply:
        apply_info = apply_plan(src, dest, ops, backup_root=args.backup_dir or (dest / "_erpsmart_sync_backups"))
        report["apply"] = apply_info
        report["config_sha_after"] = snapshot_config(dest)
        report["storage_compare"] = manifest_compare_storage(dest, before_storage)
        report["config_preserved"] = report["config_sha_before"] == report["config_sha_after"]
        report["ok"] = (
            report["config_preserved"]
            and report["storage_compare"].get("ok", False)
            and apply_info["deleted"] == 0
        )
    else:
        report["ok"] = identity.get("ok", False) or not require_marker
        report["note"] = "dry_run_no_mutation"

    if args.manifest_out:
        args.manifest_out.parent.mkdir(parents=True, exist_ok=True)
        args.manifest_out.write_text(json.dumps(report, indent=2) + "\n", encoding="utf-8")
        print(json.dumps({"ok": report["ok"], "manifest": str(args.manifest_out), "mode": report["mode"]}, indent=2))
    else:
        print(json.dumps(report, indent=2))
    return 0 if report.get("ok") else 1


if __name__ == "__main__":
    # Allow local fixture apply without importing unused os in hot path.
    _ = os.environ
    raise SystemExit(main())

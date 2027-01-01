#!/usr/bin/env python3
"""P19 unified deploy package — dry-run contracts (rerunnable by lead)."""
from __future__ import annotations

import sys
import tempfile
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / "scripts"))

from agentic_controlled_cpanel_sync import (  # noqa: E402
    CANONICAL_DEST_HINT,
    ERPSMART_PUBLIC_VENDOR_PREFIX,
    ERPSMART_VENDOR_POLICY,
    PACKAGE_SCOPE,
    build_plan,
    is_erpsmart_composer_vendor_rel,
    refuse_non_staging_dest,
    run_selftest,
    should_skip_package_tree_rel,
)
from staging_package_build import materialize_package  # noqa: E402


class UnifiedDeployDryRun(unittest.TestCase):
    def test_selftest_fixture_passes(self) -> None:
        work = ROOT / "storage" / "cache" / "unified_deploy_selftest_pytest"
        result = run_selftest(work)
        self.assertTrue(result["ok"], msg=result.get("checks"))
        self.assertEqual(result["package_scope"], PACKAGE_SCOPE)
        self.assertEqual(result["canonical_dest_hint"], CANONICAL_DEST_HINT)
        self.assertEqual(result["erpsmart_vendor_policy"], ERPSMART_VENDOR_POLICY)

    def test_production_destination_refused_on_apply_path(self) -> None:
        self.assertIsNotNone(refuse_non_staging_dest("/home3/zzflgmfd/excel.bcsrp/public_html"))
        self.assertIsNone(refuse_non_staging_dest(CANONICAL_DEST_HINT))

    def test_erpsmart_vendor_and_storage_skipped_in_tree(self) -> None:
        self.assertTrue(should_skip_package_tree_rel("erpsmart/vendor/autoload.php"))
        self.assertTrue(should_skip_package_tree_rel("erpsmart/modules/Saas/vendor/config.php"))
        self.assertTrue(should_skip_package_tree_rel("erpsmart/storage/logs/x.log"))
        self.assertTrue(should_skip_package_tree_rel("erpsmart/composer-install.log"))
        self.assertTrue(should_skip_package_tree_rel("erpsmart/scripts/_p2pdbg.php"))
        self.assertFalse(should_skip_package_tree_rel("erpsmart/public/build/manifest.json"))
        self.assertFalse(should_skip_package_tree_rel("erpsmart/public/vendor/jquery/jquery.min.js"))

    def test_nested_vendor_helper_and_hygiene_on_live_tree_plan(self) -> None:
        self.assertTrue(is_erpsmart_composer_vendor_rel("erpsmart/modules/Saas/vendor/x.php"))
        self.assertFalse(is_erpsmart_composer_vendor_rel("erpsmart/public/vendor/cdn.js"))
        with tempfile.TemporaryDirectory() as td:
            dest = Path(td) / "dest"
            dest.mkdir()
            (dest / "erpsmart").mkdir()
            (dest / "erpsmart" / ".env").write_text("HOST_ENV\n", encoding="utf-8")
            ops = build_plan(ROOT, dest)
            copy_rels = {o.rel.replace("\\", "/") for o in ops if o.op == "copy"}

            def _nested_vendor_leak(rel: str) -> bool:
                n = rel.replace("\\", "/")
                if not n.startswith("erpsmart/"):
                    return False
                if n.startswith(ERPSMART_PUBLIC_VENDOR_PREFIX):
                    return False
                return "vendor" in Path(n).parts

            leaks = {
                "saas_vendor": [r for r in copy_rels if r.startswith("erpsmart/modules/Saas/vendor/")],
                "nested_vendor": [r for r in copy_rels if _nested_vendor_leak(r)],
                "logs": [r for r in copy_rels if r.endswith(".log")],
                "underscore_scripts": [r for r in copy_rels if "/erpsmart/scripts/_" in f"/{r}/"],
            }
            for kind, paths in leaks.items():
                self.assertEqual(paths, [], msg=f"{kind} leak: {paths[:8]}")

            for must in (
                "index.php",
                "api.php",
                "accounting_api.php",
                "mcp_api.php",
                "erpsmart/public/build/manifest.json",
                "erpsmart/bootstrap/app.php",
            ):
                self.assertIn(must, copy_rels, msg=f"missing required copy: {must}")

            self.assertNotIn("app/config.php", copy_rels)
            copy_or_preserve_env = [o for o in ops if o.rel == "erpsmart/.env"]
            self.assertTrue(any(o.op == "skip_preserve" for o in copy_or_preserve_env))

    def test_offline_package_includes_laravel_build_not_vendor(self) -> None:
        with tempfile.TemporaryDirectory() as td:
            out = Path(td) / "pkg"
            files = materialize_package(ROOT, out)
            rels = {f.replace("\\", "/") for f in files}
            self.assertTrue(any(r.startswith("erpsmart/public/build/") for r in rels))
            self.assertFalse(any("/erpsmart/vendor/" in f"/{r}/" for r in rels))
            self.assertFalse((out / "erpsmart" / ".env").exists())
            self.assertFalse((out / "app" / "config.php").exists())

    def test_dry_run_plan_lists_laravel_build(self) -> None:
        with tempfile.TemporaryDirectory() as td:
            td_path = Path(td)
            dest = td_path / "dest"
            dest.mkdir()
            (dest / "erpsmart").mkdir()
            (dest / "erpsmart" / ".env").write_text("HOST_ENV\n", encoding="utf-8")
            ops = build_plan(ROOT, dest)
            copy_rels = {o.rel for o in ops if o.op == "copy"}
            self.assertIn("erpsmart/public/build/manifest.json", copy_rels)
            preserve_rels = {o.rel for o in ops if o.rel == "erpsmart/.env" and o.op == "skip_preserve"}
            self.assertEqual(preserve_rels, {"erpsmart/.env"})


if __name__ == "__main__":
    unittest.main()
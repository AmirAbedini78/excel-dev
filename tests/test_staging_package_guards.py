#!/usr/bin/env python3
"""Guards for staging-only package build and destination refuse rules."""
from __future__ import annotations

import json
import tempfile
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
import sys

sys.path.insert(0, str(ROOT / "scripts"))

from agentic_controlled_cpanel_sync import refuse_non_staging_dest  # noqa: E402
from staging_health_check import host_allowed, selftest as health_selftest  # noqa: E402
from staging_package_build import materialize_package, write_release_meta  # noqa: E402
from staging_migrate_preflight import refuse_db_name  # noqa: E402
from staging_apply_decision import resolve_apply  # noqa: E402


class StagingPackageGuards(unittest.TestCase):
    def test_health_host_allowlist(self) -> None:
        self.assertTrue(host_allowed("excel2.bcsrp.ir"))
        self.assertFalse(host_allowed("excel.bcsrp.ir"))
        self.assertTrue(health_selftest()["ok"])

    def test_apply_false_not_coerced(self) -> None:
        self.assertFalse(resolve_apply(event_name="workflow_dispatch", inputs_apply=False))

    def test_migrate_preflight_refuses_prod_db_name(self) -> None:
        self.assertIsNotNone(refuse_db_name("excel_bcsrp_production"))
        self.assertIsNone(refuse_db_name("erpsmart_excel2_staging"))

    def test_refuse_production_dest(self) -> None:
        self.assertEqual(
            refuse_non_staging_dest("/home3/zzflgmfd/excel.bcsrp"),
            "refused_production_web_root",
        )
        self.assertIsNone(refuse_non_staging_dest("/home3/zzflgmfd/excel2.bcsrp"))
        self.assertIsNone(refuse_non_staging_dest("/home3/zzflgmfd/excel2.bcsrp/"))

    def test_package_excludes_config_and_engine(self) -> None:
        with tempfile.TemporaryDirectory() as td:
            out = Path(td) / "pkg"
            files = materialize_package(ROOT, out)
            self.assertFalse((out / "app" / "config.php").exists())
            self.assertFalse((out / "engine").exists())
            self.assertNotIn("engine/worker.py", files)
            rels = {f.replace("\\", "/") for f in files}
            self.assertTrue(any(r.startswith("erpsmart/public/build/") for r in rels))
            self.assertFalse(any("/erpsmart/vendor/" in f"/{r}/" for r in rels))

            def _nested_vendor_leak(rel: str) -> bool:
                n = rel.replace("\\", "/")
                if not n.startswith("erpsmart/"):
                    return False
                if n.startswith("erpsmart/public/vendor/"):
                    return False
                return "vendor" in Path(n).parts

            self.assertFalse(any(_nested_vendor_leak(r) for r in rels))
            self.assertFalse(any(r.endswith(".log") for r in rels))
            self.assertFalse(any("/erpsmart/scripts/_" in f"/{r}/" for r in rels))
            meta = write_release_meta(out, "deadbeef", files)
            data = json.loads(meta.read_text(encoding="utf-8"))
            self.assertEqual(data["package_scope"], "unified_excel_dev_v1")
            self.assertEqual(data["target_host"], "excel2.bcsrp.ir")
            self.assertTrue(str(data["worker_engine"]).startswith("OUT_OF_SCOPE"))
            self.assertEqual(data["migrations"], "NOT_INCLUDED_NOT_AUTO")


if __name__ == "__main__":
    unittest.main()

"""Extract a coverage inventory from declaration files. Does not boot Laravel."""
from __future__ import annotations

import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
OUT_JSON = ROOT / "docs" / "ai" / "merge" / "erpsmart-coverage-inventory.json"
OUT_MD = ROOT / "docs" / "ai" / "merge" / "erpsmart-coverage-inventory.md"

ROUTE_RE = re.compile(
    r"Route::(get|post|put|patch|delete|any)\(\s*['\"]([^'\"]+)['\"]",
    re.I,
)
TOOL_RE = re.compile(r"\['name'\s*=>\s*'([a-z0-9_]+)'")
TABLE_RE = re.compile(r"CREATE TABLE(?: IF NOT EXISTS)?\s+`?([a-z0-9_]+)`?", re.I)
ACTION_RE = re.compile(r"if\(\$action==='([a-z0-9_]+)'\)")


def rows_for_routes() -> list[dict]:
    rows = []
    base = ROOT / "erpsmart"
    for path in base.rglob("routes/*.php"):
        if "tests" in path.parts or "Fixtures" in path.parts:
            continue
        text = path.read_text(encoding="utf-8", errors="replace")
        rel = path.relative_to(ROOT).as_posix()
        module = path.parts[path.parts.index("modules") + 1] if "modules" in path.parts else "erpsmart"
        for method, uri in ROUTE_RE.findall(text):
            rows.append(kind_row(
                "route",
                f"{module} {method.upper()} {uri}",
                owner="ErpSmart",
                tenant="ErpSmart auth session; AiBridge company scope only on aibridge operations",
                dest="ErpSmart shell" if module != "AiBridge" else "excel-dev domain via gateway",
                entry=rel,
                rw="read" if method.lower() == "get" else "write",
                migration="none",
                test="not in this pass",
                status=status_for_route(module, uri),
                rollback="route remains; no data change in this pass",
            ))
    return rows


def status_for_route(module: str, uri: str) -> str:
    native = {"MasterData", "Assistant", "Accounting", "Inventory", "Sales", "Treasury"}
    if module in native:
        return "سطح بومی Resource"
    if module == "AiBridge" and any(part in uri for part in ("/approve", "/reject", "/execute", "/scope", "proposals")):
        return "پل پیشنهاد؛ اجرا فقط اطلاعات پایه"
    if module == "AiBridge":
        return "پل خواندنی AiBridge"
    return "در حال انتقال"


def kind_row(kind, name, **fields) -> dict:
    row = {"kind": kind, "name": name}
    row.update(fields)
    return row


def rows_for_tools() -> list[dict]:
    text = (ROOT / "app" / "Core" / "AiToolRegistry.php").read_text(encoding="utf-8", errors="replace")
    rows = []
    for name in TOOL_RE.findall(text):
        mode = "proposal" if name.startswith(("create_", "propose_", "confirm_", "reserve_", "deliver_", "add_")) else "read"
        shell = name == "propose_master_data_operation"
        rows.append(kind_row(
            "tool",
            name,
            owner="excel-dev",
            tenant="workspace_id + company_id on the tool call",
            dest="excel-dev domain service",
            entry="app/Core/AiToolRegistry.php",
            rw="write" if mode == "proposal" else "read",
            migration="ai_action_proposals when mode is proposal",
            test="tests/php_shell_scope_proposal_test.php" if shell else "existing contract tests where present",
            status="تکمیل و آزموده" if shell else "در حال انتقال",
            rollback="shell execute refuses non-master tools; root API unchanged",
        ))
    return rows


def rows_for_tables() -> list[dict]:
    rows = []
    seen = set()
    for path in (ROOT / "app" / "Core").glob("*.php"):
        text = path.read_text(encoding="utf-8", errors="replace")
        for table in TABLE_RE.findall(text):
            key = table.lower()
            if key in seen:
                continue
            seen.add(key)
            rows.append(kind_row(
                "table",
                table,
                owner="excel-dev",
                tenant="workspace_id where the table has that column",
                dest="excel-dev",
                entry=path.relative_to(ROOT).as_posix(),
                rw="schema",
                migration="CREATE/ALTER inside domain migrate or ensureSchema",
                test="not a parity run",
                status="در حال انتقال",
                rollback="do not drop; new shell tables are additive",
            ))
    return rows


def rows_for_root_actions() -> list[dict]:
    rows = []
    for name in ("api.php", "accounting_api.php", "ai_api.php", "aibridge_api.php", "copilot_api.php", "mcp_api.php", "v5_api.php"):
        path = ROOT / name
        if not path.exists():
            continue
        text = path.read_text(encoding="utf-8", errors="replace")
        actions = ACTION_RE.findall(text) or ["(file entry)"]
        for action in actions:
            rows.append(kind_row(
                "root-api",
                f"{name}:{action}",
                owner="excel-dev",
                tenant="root session / Tenant::boot",
                dest="excel-dev",
                entry=name,
                rw="mixed",
                migration="domain migrate on boot",
                test="not reconciled with artisan route:list",
                status="در حال انتقال",
                rollback="keep the PHP entry; .cpanel.yml does not auto-deploy",
            ))
    return rows


def main() -> None:
    inventory = rows_for_routes() + rows_for_tools() + rows_for_tables() + rows_for_root_actions()
    inventory.append(kind_row(
        "cron",
        "ErpSmart scheduler (core:capture-cron-environment and module sync)",
        owner="ErpSmart",
        tenant="application",
        dest="ErpSmart",
        entry="erpsmart/modules/Core/app/Providers/CoreServiceProvider.php",
        rw="write settings",
        migration="none",
        test="not run",
        status="مسدود",
        rollback="host cron was not changed",
    ))
    native_surfaces = [
        ("MasterData", "/parties", "acc_parties", "MasterDataDomain browse/find"),
        ("MasterData", "/items", "acc_items", "MasterDataDomain browse/find"),
        ("Assistant", "/assistant", "chat", "in-process AiBridge chat"),
        ("Assistant", "/ai-proposals", "ai_action_proposals", "ShellProposalWorkflow"),
        ("Accounting", "/trial-balance-lines", "acc_accounts", "trial_balance"),
        ("Inventory", "/acc-warehouses", "acc_warehouses", "company scoped read"),
        ("Inventory", "/inventory-positions", "acc_items", "inventory_position"),
        ("Sales", "/sales-docs", "acc_sales_docs", "company scoped read"),
        ("Treasury", "/cash-accounts", "acc_cash_accounts", "company scoped read"),
        ("Treasury", "/acc-checks", "acc_checks", "company scoped read"),
    ]
    for module, path, table, reader in native_surfaces:
        inventory.append(kind_row(
            "native-surface",
            f"{module} {path}",
            owner="excel-dev SoR + ErpSmart Resource UI",
            tenant="ShellActorMap workspace_id + company_id",
            dest="ErpSmart MainLayout + ResourceTable",
            entry=f"erpsmart/modules/{module}",
            rw="read; writes only proposal workflow for master data",
            migration="no dual-write into Contacts/Billable/warehouses",
            test=reader,
            status="سطح بومی Resource",
            rollback="do not sync Party/Contacts, Item/Product, acc_warehouses/warehouses",
        ))
    inventory.append(kind_row(
        "builder",
        "ai-master-data-lookup and root-operations fixtures",
        owner="ErpSmart Builder",
        tenant="definition draft",
        dest="read DTO only",
        entry="erpsmart/modules/AiBridge/resources/fixtures",
        rw="read",
        migration="builder publish cycle not run",
        test="not a publish dry-run",
        status="در حال انتقال",
        rollback="fixtures are definitions, not live records",
    ))
    OUT_JSON.parent.mkdir(parents=True, exist_ok=True)
    OUT_JSON.write_text(json.dumps({"count": len(inventory), "rows": inventory}, ensure_ascii=False, indent=2), encoding="utf-8")
    lines = [
        "# پوشش قابلیت‌ها",
        "",
        "این جدول از فایل‌های route، ابزار، CREATE TABLE و API ریشه استخراج شده است.",
        "",
        "## مالکیت جفت‌های هم‌نام — همگام‌سازی ممنوع",
        "",
        "| جفت | مالک SoR | مالک CRM | قاعده |",
        "|---|---|---|---|",
        "| Party در برابر Contacts/Company | excel-dev `acc_parties` | ErpSmart Contacts/Companies | همگام نشوند |",
        "| Item در برابر Billable Product | excel-dev `acc_items` | ErpSmart Billable products | همگام نشوند |",
        "| انبار عملیاتی در برابر Warehouse | excel-dev `acc_warehouses` | ErpSmart `warehouses` | همگام نشوند |",
        "",
        "",
        "| گونه | نام | مالک | tenant | مقصد | ورود | خواندن/نوشتن | مهاجرت | تست | وضعیت | بازگشت |",
        "|---|---|---|---|---|---|---|---|---|---|---|",
    ]
    for row in inventory:
        cells = [
            row["kind"], row["name"], row["owner"], row["tenant"], row["dest"],
            row["entry"], row["rw"], row["migration"], row["test"], row["status"], row["rollback"],
        ]
        lines.append("| " + " | ".join(cell.replace("|", "/") for cell in cells) + " |")
    OUT_MD.write_text("\n".join(lines) + "\n", encoding="utf-8")
    print(f"rows={len(inventory)}")


if __name__ == "__main__":
    main()

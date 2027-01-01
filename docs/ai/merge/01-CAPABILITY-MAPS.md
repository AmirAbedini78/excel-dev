# Capability maps (Phase A summary)

## excel-dev (excel2 / SoR)

- Custom PHP 8.1+ monolith + vanilla JS; MySQL; workspace modules.
- AI: PHP control plane (`ai_api.php`, `copilot_api.php`) + Python `engine/worker.py` + `provider_gateway.py`.
- MCP: `mcp_api.php` disabled by default.
- Finance/trade/WMS/P2P/O2C/manufacturing domains in `app/Core/*Domain.php` with proposal→approve→execute.
- Staging: `excel2.bcsrp.ir` via controlled sync / PHP cron; preserve `app/config.php` + storage.
- RTL already first-class on excel-dev UI (`dir=rtl`).

## ErpSmart (Laravel shell)

- Concord CRM fork: Laravel 11, Vue 3, Vite 5, nWidart modules, Spatie permissions, Saas tenancy.
- Builder Studio + Warehouse module; ResourceTable (not jQuery DataTables); Insights = Core Cards.
- `AiBridge` module: read-only catalog/status + optional SoR proxy for `master_data_search`; Builder draft `ai-master-data-lookup` (not published). See `13-DOMAIN-MAPPING.md`.
- No in-app mutating chatbot in shell; SmartDocs only; proposal approve stays on excel-dev.
- `fa_IR` listed; RTL foundation + table/card polish (see `erpsmart/docs/ai/merge/RTL-STATUS.md`).

## moghayerat (host API pattern)

- Synchronous PHP `vendor.php` curl to Gemini/Groq/xAI on cPanel.
- Optional egress tunnel (VLESS/sing-box) — not a separate LLM worker.
- Ported into excel-dev as `AiHostApiEngine` (`host_api` | `remote_worker` | `auto`).

## Frozen decision

See `00-ARCHITECTURE-DECISION.md`: ErpSmart = UI/builder shell under `erpsmart/`; excel-dev root = financial SoR + AI authority until domain re-home.

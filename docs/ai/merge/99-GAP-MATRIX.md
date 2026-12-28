# Gap matrix — ErpSmart ↔ excel2 unify

Updated as work proceeds. Status: `OPEN` | `IN_PROGRESS` | `DONE` | `DEFERRED` | `PARTIAL`.

| ID | Capability | Source | Target | Status | Notes |
|----|------------|--------|--------|--------|-------|
| G-ARCH | Architecture freeze | both | docs/ai/merge/00 | DONE | ErpSmart shell + excel-dev SoR |
| G-LOCAL | ErpSmart Docker on E: | ErpSmart | E:\Projects\ErpSmart | DONE* | Cached stack: mysql:3308 redis:6381 app:8088; `artisan migrate` 129; `/login` HTTP 200 (Hub FPM rebuild still optional/blocked) |
| G-VUE | Vue prod build → cPanel | ErpSmart | public/build | DONE | `npm ci` + `npm run build` ✓; rtl CSS in manifest |
| G-HOSTAPI | Host API engine Gemini/Grok | moghayerat + excel-dev | AiHostApiEngine | DONE | `HOST API ENGINE TEST: PASS`; wiring doc `14-HOST-API-EXCEL2-WIRING.md` |
| G-COMPOSER | vendor install | ErpSmart | lock heal | DONE | grapesjs root require; jwt→7.3.0; scoped advisory ignore for mediable CVE on L11/PHP8.2 — see `02-COMPOSER-ADVISORIES.md` |
| G-NWIDART | FileRepository signatures | Core/Saas | nwidart 11.1.x | DONE | createModule + scan(): array |
| G-RTL | Full Persian RTL | ErpSmart | UI shell | PARTIAL | foundation + wide-table/insight CSS polish; visual rebuild QA still open — RTL-STATUS.md |
| G-AIBRIDGE | Copilot/tools in ErpSmart module | excel-dev Ai* | native Assistant + Resource pages | PARTIAL | منوی `/excel` برداشته شد؛ صفحات بومی ResourceTable فعال‌اند. مسیر `/excel` فقط برای عقب‌نشینی می‌ماند |
| G-DOMAINMAP | Builder-first domain map | both | docs/ai/merge/13 | DONE | mapping + allowlist + draft definition fixture |
| G-FIN | Financial domains re-home | excel-dev | Builder modules | DEFERRED | keep PHP SoR; no invent |
| G-MF | Manufacturing RC1 | excel-dev | module | DEFERRED | preserve acceptance |
| G-WMS | Warehouse RC1 | excel-dev | Warehouse module | OPEN | ErpSmart has Warehouse entity; stock truth still excel-dev |
| G-TR | Trading / Iran-first | excel-dev | modules | DEFERRED | |
| G-P2P | P2P / 3WM | excel-dev | modules | DEFERRED | |
| G-MCP | MCP facade | excel-dev | off by default | DONE | remain disabled |
| G-DEPLOY | Staging excel2 | cron PHP | main | OPEN | checklist `15-STAGING-READINESS.md`; no `STAGING_DEPLOY_VERIFIED` |
| G-FA-LANG | fa_IR translations completeness | ErpSmart | lang | OPEN | login currently cs-CZ default; fa_IR selectable |

## Explicit non-claims

- This pass does **not** claim every financial document type is reimplemented in Laravel.  
- Ledger truth stays in excel-dev PHP until each domain is migrated with tests.  
- Local Ollama on cPanel is **out of scope / forbidden**.  
- Custom `php:8.2-fpm-bookworm` image rebuild remains blocked by Docker Hub until network improves.  
- Native Assistant approve/reject/execute is limited to master-data proposals via `ShellProposalWorkflow`. Approve is not execute. GL/stock/cash posting stays blocked.

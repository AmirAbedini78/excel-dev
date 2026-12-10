# Gap matrix — ErpSmart ↔ excel2 unify

Updated as work proceeds. Status: `OPEN` | `IN_PROGRESS` | `DONE` | `DEFERRED` | `PARTIAL`.

| ID | Capability | Source | Target | Status | Notes |
|----|------------|--------|--------|--------|-------|
| G-ARCH | Architecture freeze | both | docs/ai/merge/00 | DONE | ErpSmart shell + excel-dev SoR |
| G-LOCAL | ErpSmart Docker on E: | ErpSmart | E:\Projects\ErpSmart | PARTIAL | Hub FPM rebuild blocked (exit 4294967295); resilient cached stack: mysql:3308 redis:6381 app:8088 (`php:8.2-cli`); MySQL first-init slow |
| G-VUE | Vue prod build → cPanel | ErpSmart | public/build | DONE | `npm ci` + `npm run build` ✓; rtl CSS in manifest |
| G-HOSTAPI | Host API engine Gemini/Grok | moghayerat + excel-dev | AiHostApiEngine | DONE | `HOST API ENGINE TEST: PASS` |
| G-RTL | Full Persian RTL | ErpSmart | UI shell | PARTIAL | foundation + rtl.css; see RTL-STATUS gaps |
| G-AIBRIDGE | Copilot/tools in ErpSmart module | excel-dev Ai* | erpsmart module | OPEN | host API live on PHP SoR; Laravel module bridge next |
| G-FIN | Financial domains re-home | excel-dev | Builder modules | DEFERRED | keep PHP SoR; no invent |
| G-MF | Manufacturing RC1 | excel-dev | module | DEFERRED | preserve acceptance |
| G-WMS | Warehouse RC1 | excel-dev | Warehouse module | OPEN | ErpSmart has Warehouse |
| G-TR | Trading / Iran-first | excel-dev | modules | DEFERRED | |
| G-P2P | P2P / 3WM | excel-dev | modules | DEFERRED | |
| G-MCP | MCP facade | excel-dev | off by default | DONE | remain disabled |
| G-DEPLOY | Staging excel2 | cron PHP | main | OPEN | after PR green |
| G-FA-LANG | fa_IR translations completeness | ErpSmart | lang | OPEN | foundation first |

## Explicit non-claims

- This pass does **not** claim every financial document type is reimplemented in Laravel.  
- Ledger truth stays in excel-dev PHP until each domain is migrated with tests.  
- Local Ollama on cPanel is **out of scope / forbidden**.  
- Custom `php:8.2-fpm-bookworm` image rebuild remains blocked by Docker Hub until network improves.

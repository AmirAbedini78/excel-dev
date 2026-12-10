# Gap matrix — ErpSmart ↔ excel2 unify

Updated as work proceeds. Status: `OPEN` | `IN_PROGRESS` | `DONE` | `DEFERRED`.

| ID | Capability | Source | Target | Status | Notes |
|----|------------|--------|--------|--------|-------|
| G-ARCH | Architecture freeze | both | docs/ai/merge/00 | DONE | ErpSmart shell + excel-dev SoR |
| G-LOCAL | ErpSmart Docker on E: | ErpSmart | E:\Projects\ErpSmart | IN_PROGRESS | bootstrap compose; Hub image build stalled |
| G-VUE | Vue prod build → cPanel | ErpSmart | public/build | DONE | manifest + rtl CSS built locally |
| G-HOSTAPI | Host API engine Gemini/Grok | moghayerat + excel-dev | AiHostApiEngine | DONE | php test PASS |
| G-RTL | Full Persian RTL | ErpSmart | UI shell | IN_PROGRESS | foundation+css; pagination/charts remain |
| G-AIBRIDGE | Copilot/tools in ErpSmart module | excel-dev Ai* | erpsmart module | IN_PROGRESS | AiBridge scaffold status route |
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

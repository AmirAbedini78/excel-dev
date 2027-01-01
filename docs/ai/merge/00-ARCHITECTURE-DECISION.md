# Architecture Decision — ErpSmart ↔ excel2 Unify

**Status:** FROZEN for implementation (2026-12-10)  
**Branch:** `feature/erpsmart-excel2-unify`  
**Target host:** `excel2.bcsrp.ir` (staging) via existing PHP cron / controlled sync

## Decision

| Layer | Owner | Location |
|-------|--------|----------|
| Product UI / Builder / modules / permissions / scaffold | **ErpSmart** (Laravel 11 + Vue 3 + nWidart) | `erpsmart/` subtree → becomes primary shell |
| Financial / trading / WMS / P2P / O2C truth + approval + idempotency | **excel-dev** domains (existing PHP SoR) | root `app/`, `*_api.php` preserved as SoR during migration |
| AI control plane (tools, proposals, MCP-off) | **excel-dev** `Ai*` + `ai_api.php` / `copilot_api.php` | root; bridged into ErpSmart module `AiBridge` |
| Host API engine (Gemini/Grok on cPanel PHP) | **moghayerat pattern** ported | `app/Core/AiHostApiEngine.php` + remote worker still supported |
| Local LLM (Ollama) | **Remote worker machine only** | never required on cPanel host |

### One-sentence North Star

**ErpSmart is the framework shell; excel-dev remains the financial system of record and AI authority until domains are re-homed as ErpSmart modules without inventing ledger behavior.**

## Why not replace root immediately

1. excel2 staging deploy, cron PHP path, identity marker, and RC1 gates are proven against the current PHP tree.  
2. Financial integrity (no physical delete, company scope, proposal→approve→execute) is implemented in excel-dev PHP.  
3. Full domain re-home into Laravel modules is multi-day; dual-tree monorepo avoids silent capability loss.

## Runtime modes (AI)

| Mode | Where LLM runs | Providers | Use |
|------|----------------|-----------|-----|
| `host_api` | cPanel PHP (curl HTTPS) | Gemini, Grok/xAI (API only) | Shared hosting; no Python/Ollama on host |
| `remote_worker` | Separate machine Docker/WSL | Ollama + cloud gateway | Dev / GPU / always-on worker |
| `auto` | Prefer host_api if API keys present and worker unhealthy | Same | Default for excel2 |

MCP remains **DISABLED BY DEFAULT**.

## ErpSmart local (E:)

- Path: `E:\Projects\ErpSmart`  
- Docker Compose: app (PHP 8.2-FPM), nginx `:8080`, mysql `:3307`, redis, node Vite `:5173`  
- Vue production: `npm run build` / `npm run prod` → `public/build` for cPanel static transfer

## Non-negotiables (inherited)

- No invented financial/legal behavior  
- No physical delete of financial documents  
- Additive migrations; backup-before host deploy  
- No secrets in git  
- Preserve `app/config.php` + storage on deploy

## Gap policy

If a domain cannot be fully re-homed in one pass: ship a **working integrated vertical** (shell + host API engine + AI bridge + RTL foundation) and maintain an honest gap matrix in `docs/ai/merge/99-GAP-MATRIX.md`.

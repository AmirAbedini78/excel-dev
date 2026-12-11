# Host API wiring on excel2 / cPanel

**Branch:** `feature/erpsmart-excel2-unify`  
**Engine:** `app/Core/AiHostApiEngine.php`  
**Primary doc:** `04-HOST-API-ENGINE.md`

## Modes

| Value | Behavior on shared host |
|-------|-------------------------|
| `host_api` | PHP curl to Gemini / xAI only; Ollama stripped from model lists |
| `remote_worker` | Lease jobs to Python worker (`engine/worker.py`) |
| `auto` | Prefer `host_api` when API keys exist and worker unhealthy |

Set via workspace `settings_json.ai_engine_mode`, `settings` table, or `app/config.php` (`ai_engine_mode`).  
**Never** commit real API keys. cPanel → Environment Variables: `GEMINI_API_KEY`, `XAI_API_KEY`.

## AiBridge relationship

- AiBridge does **not** run an LLM inside Laravel.  
- Chat / agent jobs remain on excel-dev control plane.  
- When `ai_engine_mode=host_api|auto` with keys, host completes simple `agent_chat` jobs with `llm.host_api` capability.  
- Full tool rounds still need remote worker.  
- MCP stays off (`mcp_enabled` must be exactly `1`).

## Local verification

```bash
php tests/php_host_api_engine_test.php
php tests/php_aibridge_facade_test.php
```

## cPanel checklist (config only)

- [ ] `ai_engine_mode` = `auto` (recommended) or `host_api`  
- [ ] Env keys present (not in git)  
- [ ] Ollama **not** installed / not required on host  
- [ ] `aibridge_api.php` deployed with PHP tree (controlled sync)  
- [ ] If ErpSmart shell uses live master-data proxy: `EXCELDEV_SOR_BASE_URL` points at excel2 origin  
- [ ] Preserve `app/config.php` + `storage` on deploy

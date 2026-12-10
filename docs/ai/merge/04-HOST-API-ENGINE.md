# Host API Engine (cPanel PHP)

**Branch:** `feature/erpsmart-excel2-unify`  
**Class:** `app/Core/AiHostApiEngine.php`  
**Example config:** `engine/config.host_api.example.json`

## Purpose

Run **API-mode** LLM inference on shared hosting (cPanel PHP) via HTTPS `curl`, without Ollama or Python on the host. The existing **remote Python worker** path remains unchanged for full agent tooling, RAG, and local models.

## Runtime modes

| Mode | Where inference runs | Providers on host |
|------|----------------------|-------------------|
| `host_api` | cPanel PHP | Gemini, Grok/xAI only |
| `remote_worker` | Separate machine (`engine/worker.py`) | Ollama + gateway |
| `auto` (default) | `host_api` if env API keys exist and no healthy worker; else `remote_worker` | Same |

**MCP stays OFF by default** (`mcp_enabled` must be exactly `1` to enable). Host API does not enable MCP.

## Environment variables (host)

Set in cPanel **Environment Variables** or the host shell profile — **never** in Git:

| Variable | Provider |
|----------|----------|
| `GEMINI_API_KEY` | Google Gemini `generateContent` |
| `XAI_API_KEY` | xAI Grok `chat/completions` |

Keys are read with `getenv()` only.

## PHP configuration (non-secret)

Priority (highest first):

1. `workspaces.settings_json` → `ai_engine_mode`
2. `settings` table → `ai_engine_mode`
3. `app/config.php` → `ai_engine_mode`

Allowed values: `host_api`, `remote_worker`, `auto`.

Example in `app/config.php` (see also `app/config.sample.php`):

```php
'ai_engine_mode' => 'auto',
```

## UI / preferences

- `AiEnginePreferences::engineMode()` exposes the resolved mode.
- When mode resolves to `host_api`, **Ollama is removed** from model lists; `validated()` rejects `ollama`.
- Cursor may still appear in UI but uses remote worker capability (`llm.cursor`) when selected.

## Job queue integration

- Gemini/Grok jobs in `host_api` mode use `required_capability = llm.host_api` so Python workers do not lease them.
- `AiHostApiEngine::drainQueuedJobs()` / `AiRepository::processHostApiQueuedJobs()` complete simple `agent_chat` jobs on the host (no tool rounds). Queuing triggers a best-effort drain of one job.
- Full tool-agent workflows still require a **remote worker**.

## API response statuses

Aligned with moghayerat vendor pattern:

`ok` | `unconfigured` | `forbidden` | `rate` | `unavailable` | `rejected` | `incomplete`

## Testing locally

```bash
php tests/php_host_api_engine_test.php
```

No network calls; uses injectable test hooks on `AiHostApiEngine`.

## Security notes

- HTTPS only (`CURLOPT_PROTOCOLS => CURLPROTO_HTTPS`).
- No secrets in repository; example JSON documents env indirection only.
- Financial posting and proposal→approve flows are unchanged.
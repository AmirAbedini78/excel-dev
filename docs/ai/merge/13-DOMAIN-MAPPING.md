# Domain mapping — excel-dev → ErpSmart Builder

**Branch:** `feature/erpsmart-excel2-unify`  
**Contract:** `aibridge-read-v1`  
**Status:** vertical slice landed (read-only); financial re-home still DEFERRED

## Principle

ErpSmart owns **Builder definitions / modules / routes / permissions shell**.  
excel-dev owns **financial SoR + AI tool execution + proposal→approve→execute** until each domain is migrated with tests.  
AiBridge is **not** a parallel PHP island for ledger writes — it is a typed façade.

## Capability → surface map

| excel-dev capability | Owner today | ErpSmart surface | Mutation policy |
|----------------------|-------------|------------------|-----------------|
| `AiToolRegistry` descriptors | root PHP | `AiBridge` `/api/aibridge/catalog` | catalog only |
| `MasterDataDomain::search` / `browse*` | root PHP | native `/parties` `/items` ResourceTable + `/assistant` chat | **read only**; write via proposal |
| `propose_master_data_operation` | root PHP proposals | `/ai-proposals` Resource + ShellProposalWorkflow | approve ≠ execute; execute master-data only |
| `AiUniversalOperations` read (`erp_entity_*`) | root PHP | catalog + `read_tool` allowlist on SoR | **read only** |
| `propose_erp_operation` | root PHP proposals | documented; not bridged | approve in excel-dev |
| Chatbot / Copilot queue | `copilot_api.php` | status/catalog only this slice | queue stays on SoR |
| Host API engine | `AiHostApiEngine` | docs + excel2 config (`host_api\|remote_worker\|auto`) | no Ollama on cPanel |
| MCP | `mcp_api.php` | default **off** | remain off |
| GL / stock / cash / checks | `*Domain.php` | **not** re-homed | DEFERRED — no invent |
| Warehouse RC1 | excel-dev + ErpSmart Warehouse module | parallel; ErpSmart Warehouse is CRM-style entity | DEFERRED merge of stock truth |
| Builder Studio publish | ErpSmart `builder_definitions` | AiBridge seeds **draft** only | operator must explicitly publish later |

## Vertical slice (this pass)

1. **SoR:** `aibridge_api.php` + `AiBridgeFacade` — allowlisted read actions (`status`, `catalog`, `master_data_search`, `read_tool`, `proposals_inbox`).  
2. **Shell:** `erpsmart/modules/AiBridge` enabled — API routes, settings menu hint, CapabilityCatalog, SorBridgeClient.  
3. **Builder:** draft definition fixture `master-data-lookup.definition.json` + `EnsureAiBridgeBuilderDefinitionIsPresent` (no auto-publish).  
4. **Docs:** this file + Host API wiring + staging readiness checklist.

### Allowlisted read tools

`copilot_capabilities`, `company_snapshot`, `master_data_search`, `erp_entity_catalog`, `erp_entity_search`, `erp_entity_read`, `search_parties`, `search_items`

### Explicitly out of slice

- Any `mode=proposal` tool execution from Laravel  
- Approve/reject proposal APIs on AiBridge  
- Invented tax/FX/legal rates  
- Auto WIP/FG GL, stock posts, cash/check writes  
- Enabling MCP by default  

## Builder conventions used

- Definition lives in `builder_definitions` with `status=draft`  
- Fixture follows Builder Studio `schemaVersion: 1` (module / resource / fields / capabilities)  
- `aibridge.read_only=true` metadata blocks treating lookup as a writable custom table without a migration plan  
- Module registration via nWidart `module.json` + `modules_statuses.json` + merge-plugin `composer.json`

## Config (no secrets in git)

```env
EXCELDEV_SOR_BASE_URL=https://excel2.bcsrp.ir
EXCELDEV_AIBRIDGE_PATH=/aibridge_api.php
# optional machine token — set only on host
#EXCELDEV_AIBRIDGE_TOKEN=
```

ErpSmart: `config/aibridge.php` (module config).  
excel2 Host API: see `04-HOST-API-ENGINE.md` (`ai_engine_mode`, `GEMINI_API_KEY`, `XAI_API_KEY`).

## Identity & bridge transport (honest)

| Layer | Today | Gap |
|-------|-------|-----|
| ErpSmart auth | Sanctum / Concord `users` | — |
| excel-dev SoR auth | PHP session + `Tenant` / workspace / `companies` | **No automated Laravel↔PHP user map table yet** |
| Bridge transport (this slice) | HTTP to same-origin `aibridge_api.php` when `EXCELDEV_SOR_BASE_URL` set | Catalog/status work without SoR URL; live `master_data_search` needs SoR session or future token |
| In-process SoR bootstrap | **Not** used this pass | Preferred later on excel2 monorepo host (`EXCEL_SOR_ROOT`) once identity resolver exists |
| Permissions | Laravel: authenticated admin/API; SoR: `ai.use` (+ `accounting.master.view` for master data) | Spatie↔`Tenant::can` mirror still manual / documented only |
| Builder publish / runtime-write | Draft seed only | **Never** call from AiBridge |
| Worker tokens (`ai_api.php`) | Not exposed to Vue / AiBridge | Remain worker-only |

**Non-claim:** this slice does **not** deliver unified SSO. Live SoR reads require a configured SoR base URL **and** a SoR-authenticated context (PHP session cookie on same site, or a later signed bridge token). Until identity mapping ships, treat cross-app proxy as ops-configured, not product SSO.

## Next domain candidates (ordered)

1. **Identity resolver** (Laravel user → PHP workspace/company) + optional in-process `ExcelSorKernel` on excel2  
2. Expand read allowlist (inventory_position, trade_case_snapshot) behind same façade  
3. Proposal **inbox UI** in ErpSmart that deep-links to excel-dev approve (still SoR execute)  
4. Warehouse stock truth reconciliation plan (ErpSmart Warehouse vs excel-dev InventoryDomain)  
5. Only then: Builder-published modules for non-GL operational entities

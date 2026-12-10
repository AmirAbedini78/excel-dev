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
| `MasterDataDomain::search` | root PHP | Builder draft `ai-master-data-lookup` + `/api/aibridge/master-data/search` → `aibridge_api.php` | **read only** |
| `propose_master_data_operation` | root PHP proposals | mapped, **not** exposed on bridge | human approve in excel-dev AI UI |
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

## Next domain candidates (ordered)

1. Expand read allowlist (inventory_position, trade_case_snapshot) behind same façade  
2. Proposal **inbox UI** in ErpSmart that deep-links to excel-dev approve (still SoR execute)  
3. Warehouse stock truth reconciliation plan (ErpSmart Warehouse vs excel-dev InventoryDomain)  
4. Only then: Builder-published modules for non-GL operational entities

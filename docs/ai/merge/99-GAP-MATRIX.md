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
| G-AIBRIDGE | Copilot/tools in ErpSmart module | excel-dev Ai* | native Assistant + Resource pages | PARTIAL | `/excel/*` and `/operations/*` only redirect; snapshot, capabilities and `/settings/ai` belong to Assistant |
| G-DOMAINMAP | Builder-first domain map | both | docs/ai/merge/13 | DONE | mapping + allowlist + draft definition fixture |
| G-FIN | Financial domains re-home | excel-dev | native Accounting module | PARTIAL | Master-data CRUD including chart accounts and fiscal years; drafts plus approved proposal execute for sales, purchase, P2P, AR, AP, purchase receipt, checks, AR/AP reverse, manual voucher post and fiscal-year close; company profile writes through `CompanyProfileDomain`; generic voucher reverse, monthly `acc_period_closes`, payroll, depreciation and tax submit stay closed because root has no self-contained writer or would require invented rates; no invented rates |
| G-MF | Manufacturing RC1 | excel-dev | Production module | PARTIAL | Manufacturing SoR BOM, plan and order creation; BOM approval, work-op recording, and approve/release/issue/QC/scrap/FG/close run only after proposal approval. Industrial `acc_boms` / `acc_production_orders` are created through extracted `IndustrialAccountingDomain` and stay distinct from `erp_production_boms` / `erp_mf_production_orders`; industrial updates stay closed because the root writer is create-only. Industrial writes do not move stock or post GL |
| G-WMS | Warehouse RC1 | excel-dev | Warehouse module | PARTIAL | Ownership decided: operational stock stays on `acc_warehouses` plus `InventoryDomain`. ErpSmart CRM `warehouses` is a separate catalog and is not dual-written. Warehouse master create/archive goes through `MasterDataDomain`; purchase receipt posts only after proposal execute. Generic `acc_inventory_docs` stays closed because root has no writer |
| G-TR | Trading / Iran-first | excel-dev | Trade module | PARTIAL | Trade case, shipment, cost and milestone creation through `TradeDomain`; updates stay closed because root has no update writer; FX/customs GL remains future and costs do not post |
| G-P2P | P2P / 3WM | excel-dev | Purchasing module | DONE | PO draft plus approved proposal execute for approve/submit/match/reject/amend; `/p2p-match` saves match policy through `PurchaseMatchingDomain::setCompanyPolicy` when the p2p module is on; matched vendor bills link `canonical_doc_id` to `/purchase-docs/{id}` where posting stays on existing `shell_validate/approve/post_purchase_invoice` |
| G-WF | Workflow studio | excel-dev | Workflow module | PARTIAL | Definition, steps, activation and case decisions through WorkflowDomain; separate from proposal approve/execute and Builder publish |
| G-CRM | excel-dev party CRM | excel-dev | PartyCrm module | PARTIAL | Create and stage/complete actions through CrmDomain; not cloned into Deals/Contacts |
| G-SUITE | ErpSuite / Enterprise / V4-V5 root pages | excel-dev | native modules | PARTIAL | Workbench module covers suite-*, ext-* and root workbench pages; events use `erp_ext_business_events`. Legacy `notes`, `phonebook_entries` and `library_files` are read-only at `/legacy-notes`, `/legacy-phonebook` and `/legacy-library` and are not copied into ErpSmart Notes, Contacts or Documents. Root excel-dev member roles and workspace creation stay on the root app; ErpSmart Users and Saas remain the shell owners |
| G-FORMS | Native SoR forms and actions | excel-dev | SorReadResource + ShellFormDomain | PARTIAL | See `17-NATIVE-MODULES.md`; posting, BOM approval, manufacturing execution, voucher post, fiscal-year close and specialized AR/AP reverse only after proposal approval; industrial BOM and production-order creates go through `IndustrialAccountingDomain`; cash transactions, check status, inventory docs, payroll, monthly period close and tax remain closed |
| G-NAV | Grouped sidebar | excel-dev | SorNavigation | DONE | Domain groups start at position 60, contiguous after native ErpSmart items |
| G-COVERAGE | Coverage inventory reclassification | docs | erpsmart-coverage-inventory | DONE | ErpSmart-owned routes labeled موجود در ErpSmart; excel-dev rows updated for native read/write |
| G-MCP | MCP facade | excel-dev | off by default | DONE | remain disabled |
| G-DEPLOY | Staging excel2 | cron PHP | main | OPEN | checklist `15-STAGING-READINESS.md`; no `STAGING_DEPLOY_VERIFIED` |
| G-FA-LANG | fa_IR translations completeness | ErpSmart | lang | DONE | Native modules have fa_IR keys; remaining-domains test found no missing resource labels. Guest `/login` is `lang=fa-IR` `dir=rtl` from `APP_LOCALE=fa_IR`. Empty user locale and invitation accept now follow the configured app locale instead of hardcoded `en` |

## Explicit non-claims

- This pass does **not** claim every financial document type is reimplemented in Laravel.  
- Ledger truth stays in excel-dev PHP until each domain is migrated with tests.  
- Local Ollama on cPanel is **out of scope / forbidden**.  
- Custom `php:8.2-fpm-bookworm` image rebuild remains blocked by Docker Hub until network improves.  
- Native Assistant approve/reject/execute covers master-data proposals and the tested `ShellPostingDomain` tools via `ShellProposalWorkflow`. Approve is not execute. Standalone cash transactions, check-status changes and inventory-doc writes stay blocked. P2P bill match creates a draft purchase invoice only; it does not post GL or cash. Trade shipment, cost and milestone creates go through `TradeDomain` and do not post FX or customs GL. Industrial BOM and production-order creates go through `IndustrialAccountingDomain` and are not mapped onto the manufacturing SoR. ErpSmart `warehouses` is not synced with `acc_warehouses`. Legacy root notes, phonebook and library rows are read-only in ErpSmart and are not copied into Notes, Contacts or Documents.

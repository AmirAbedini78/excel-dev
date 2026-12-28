# In-process surfaces

ErpSmart (`erpsmart/`) is the UI. `RootAppGateway` loads `app/Core/InProcessKernel.php` inside the Laravel process. Root classes `DB`, `Schema`, and `Auth` live in the `ExcelDev` namespace. cPanel still gets the historical global names through `class_alias` when Laravel has not reserved them. `redirect`, `csrf_token`, and `csrf_field` are defined for cPanel only when PHP does not already have them. Public cPanel URLs are unchanged.

On cPanel set `EXCELDEV_ROOT` to the repository root (parent of `erpsmart/`). No local LLM. Host API keys stay in env. `public/build` is the Vue asset set the staging sync ships. `tools/root_shell_call.php` is a manual CLI diagnostic, not the shell transport.

| Root entry | Shell surface | Mutation |
|---|---|---|
| `AiToolRegistry::company_snapshot` | `/operations/snapshot` and chat | read, in-process |
| `search_parties`, `search_items`, `MasterDataDomain::browse*` | `/parties`, `/items` ResourceTable and chat | read, in-process |
| `AiToolRegistry::trial_balance` | `/trial-balance-lines` and chat | read, in-process |
| `ai_action_proposals` inbox | `/ai-proposals` ResourceTable | approve/reject/execute via ShellProposalWorkflow; execute master-data only |
| `copilot_capabilities` | `/operations/capabilities` and chat | read, in-process |
| GL, stock, cash, check, voucher execution | not exposed | blocked |
| MCP | off | off |

Posting domains (`AccountingPostingDomain` and the stock, cash, and check writers) are loaded with the kernel so the class files can be required, and they are not called from the shell. The Builder row `root-operations` is a draft description of these screens, not a second database.

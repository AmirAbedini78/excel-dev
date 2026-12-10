# In-process surfaces

ErpSmart (`erpsmart/`) is the UI. `RootAppGateway` runs `tools/root_shell_call.php` with the same repository's PHP CLI. Laravel already aliases `DB`, `Schema`, and `Auth`, so those root classes cannot be declared inside the Laravel process. This is one codebase and one UI, not a second product. On cPanel set `EXCELDEV_ROOT` to the repository root (parent of `erpsmart/`) and leave `EXCELDEV_PHP_CLI` as `php`. No local LLM. Host API keys stay in env. `public/build` is the Vue asset set the staging sync already ships.

| Root entry | Shell surface | Mutation |
|---|---|---|
| `AiToolRegistry::company_snapshot` | `/operations/snapshot` and chat | read |
| `search_parties`, `search_items`, `MasterDataDomain::search` | `/operations/master` and chat | read |
| `ai_action_proposals` inbox | `/operations/proposals` | confirm records intent only; no post |
| `copilot_capabilities` | `/operations/capabilities` and chat | read |
| GL, stock, cash, check, voucher execution | not exposed | blocked |
| MCP | off | off |

Still root-only: posting domains (`AccountingPostingDomain`, stock movement, cash/check writes) stay in `app/Core` and are not called from the shell. The Builder row `root-operations` is a draft description of these screens, not a second database.

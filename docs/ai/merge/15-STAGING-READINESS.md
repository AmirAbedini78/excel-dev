# Staging readiness — excel2 (honest)

**Branch:** `feature/erpsmart-excel2-unify`  
**Host:** `excel2.bcsrp.ir`  
**Label:** do **not** claim `STAGING_DEPLOY_VERIFIED` without host evidence

## Existing deploy path (preserve)

- Controlled sync / PHP cron pull — see `docs/ai/agentic-next/21-STAGING-CRON-PULL-EXCEL2.md`  
- Identity marker / backup-before-deploy rules unchanged  
- Never overwrite `app/config.php` or wipe `storage`

## This unify PR adds

| Artifact | Staging note |
|----------|--------------|
| `aibridge_api.php` + `AiBridgeFacade` | Ships with PHP tree via normal sync |
| `erpsmart/modules/AiBridge` | Shell module; activate when ErpSmart shell is cut over |
| Host API docs | Config on host env — not git secrets |
| Vue `public/build` | Transfer assets only when shell front-end is live |

## Pre-merge / pre-deploy gates

1. CI green on PR  
2. Domain vertical slice present (AiBridge + mapping doc) — **this pass**  
3. RTL evidence documented (`RTL-STATUS.md`) — local 8088; host visual QA still recommended  
4. Host cron/deploy owner action still required for live excel2 pull  
5. Updater finalize hang — keep bypass (`12-UPDATER-LOCAL-BYPASS-FA.md`); not a deploy blocker for PHP SoR

## Explicit non-claim

`STAGING_DEPLOY_VERIFIED` remains **false** until an operator records host cron success + HTTPS smoke after deploy of this tip.

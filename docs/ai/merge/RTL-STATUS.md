# RTL Status (Persian / fa_IR)

**Branch:** `feature/erpsmart-excel2-unify`  
**Date:** 2026-12-29  
**Smoke host:** `http://127.0.0.1:8088` (Docker `erpsmart_e_php`, `erpsmart_e_mysql`, `erpsmart_e_nginx`)

## Local env (do not commit)

```env
APP_LOCALE=fa_IR
FORCE_RTL=true
```

Committed `.env.example` keeps these commented. This pass set `FORCE_RTL=false` and admin locale `en` only for the LTR check, then restored `fa_IR` / `FORCE_RTL=true`.

## Defects found and fixed this pass

| Defect | Surface | Fix |
|--------|---------|-----|
| Primary and action columns were sticky only from `lg` | ResourceTable on mobile | `sticky start-0` / `sticky end-0` at all breakpoints |
| Code, SKU, national id, account number inherited RTL | Index/form `TextField`, SoR detail `dd` | `dir=auto` on code-like attributes |
| Core chrome fell back to English: Add View, Hide, Hide/Details, sort, advanced filters | ResourceTable lists | `fa_IR` `filters.php`, `data_views.php`, `actions.php`; `sort_*`, `hide`, `view_details` in `fa_IR/app.php` |
| Navbar search accessible name was hardcoded `Search` | Authenticated shell | `$t('core::app.search')` |
| Open-sidebar control had no Persian accessible name | Mobile shell | `$t('core::app.open_sidebar')` |
| Assistant page forced a two-column inline grid on narrow viewports | `/assistant` mobile | `grid-cols-1` then `lg:grid-cols-12` |
| Assistant chat input inherited RTL for mixed tool names | `/assistant` | `dir=auto` |

No new global left/right overrides were added. Existing `rtl.css` already mirrors dashboard handle `.left-3` / `.sm:left-1`.

## Visual QA evidence

Desktop viewport was the browser default near 1920×. Mobile used a 390-wide viewport, then device metrics were cleared.

### Login

- Guest `/login`: `lang=fa-IR`, `dir=rtl`, page overflow 0.

### Dashboard

- Desktop: `dir=rtl`; 35 cards; first card `Tenants By day` on the right; drag handle on the right of that card (`handleLeft` 1643, `cardRight` 1664); overflow 0.
- Insight dropdowns opened (`Last 7 Days` / `Last 30 Days` and similar). Many CRM card titles remain English.
- Pointer drag swapped the first two cards, `PUT /api/dashboards/1` returned 200, order survived reload, then the original order was restored with another 200 PUT. Recheck after restore: first title still `Tenants By day`.
- Cards have no resize handles in this shell; resize was not exercisable.
- Mobile: cards stack in one column; handle stays on the right (`353–369`); overflow 0.

### Native ResourceTable lists

| List | Desktop | Mobile / notes |
|------|---------|----------------|
| `/parties` | `dir=rtl`; columns نام، کد، نوع … start on the right; `C-100` / `S-200` `dir=auto`; overflow 0; chrome «افزودن نما» / «فیلترهای پیشرفته»; create slideover from inline-end; filter modal «همه فیلترها» | 390: wrap overflow 1274 inside the table; page overflow 0; first column stayed sticky at wrap right 373 after `scrollLeft` -300 |
| `/sales-docs` | Headers شماره، نوع، تاریخ، مبلغ، وضعیت، سامانه مؤدیان; `INV-1` / invoice / draft / not_sent; overflow 0 | Table fitted; horizontal overflow not required |
| `/purchase-docs` | Headers RTL; date picker `dir=rtl`, week start `ش` on the right, title `آذر 2026`; form not submitted | Empty after fixture cleanup; desktop check used live P2P rows that were later removed |
| `/vouchers` | Empty «هنوز رکوردی برای این شرکت ثبت نشده است.»; overflow 0 | Empty state; no wide table |
| `/mf-production-orders` | Workspace `production` was temporarily enabled, then restored to `0`. Empty list; create visible; empty state hides headers | Table interactions not exercisable on an empty manufacturing list |
| `/chart-accounts` | نام then کد; mixed «درآمد (income)»; `1101` / `4101` `dir=auto`; overflow 0 | Mixed Persian/Latin/number held |

Pagination was not exercisable on parties because only two seed rows exist. Column resize/reorder menus were present; wide-table sticky was proven on parties mobile.

### Detail, forms, sidebar, pickers

- `/parties/1`: کد `C-100` `dir=auto`; overflow 0.
- Create party slideover: code / national_id / economic_code / registration_no `dir=auto`.
- Sidebar groups Persian (میزکار، اطلاعات پایه، حسابداری، …). Mobile hamburger on the right; panel opens from the right (`left` 166–390).
- Remaining English CRM chrome: `Activities`, `Settings`, `Today's Activities`, settings `General` / `Fields` / `Modules`, several dashboard card titles.

### LTR locale

Temporarily `FORCE_RTL=false` and admin locale `en`. `/parties`: `dir=ltr`, `lang=en`, sidebar left 0, first column نام at left 257 then کد at 576; overflow 0; RTL CSS not linked. Locale and `FORCE_RTL` were restored afterwards.

### Assistant

- `/assistant` `dir=rtl`. After the mobile grid fix, headings were 308px wide on a 390 viewport.
- `/settings/ai`: `host_api` / `remote_worker` / `auto`; Gemini and xAI تنظیم‌نشده; current `gemini` / `gemini-3.5-flash-lite`; no API key in the page text.

## Still open

- Spec §5 full matrix is not claimed: keyboard dashboard reorder, Firefox, PDF, installer, Builder drag, bulk row selection, and a populated manufacturing table.
- CRM module strings outside the native SoR lists still fall back to English.
- Charts / TinyMCE / Builder Studio drag surfaces were spot-checked only.
- Staging visual sign-off remains outside this local smoke.

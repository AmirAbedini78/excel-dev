# RTL Status (Persian / fa_IR)

**Branch:** `feature/erpsmart-excel2-unify`  
**Date:** 2026-12-29  
**Smoke host:** `http://127.0.0.1:8088` (Docker `erpsmart_e_php`, `erpsmart_e_mysql`, `erpsmart_e_nginx`)

## Local env (do not commit)

```env
APP_LOCALE=fa_IR
FORCE_RTL=true
```

Committed `.env.example` keeps these commented. An earlier pass set `FORCE_RTL=false` and admin locale `en` only for the LTR check, then restored `fa_IR` / `FORCE_RTL=true`. This pass kept `fa_IR` / RTL.

## Defects found and fixed

| Defect | Surface | Fix |
|--------|---------|-----|
| Primary and action columns were sticky only from `lg` | ResourceTable on mobile | `sticky start-0` / `sticky end-0` at all breakpoints |
| Code, SKU, national id, account number inherited RTL | Index/form `TextField`, SoR detail `dd` | `dir=auto` on code-like attributes |
| Core chrome fell back to English: Add View, Hide, Hide/Details, sort, advanced filters | ResourceTable lists | `fa_IR` `filters.php`, `data_views.php`, `actions.php`; `sort_*`, `hide`, `view_details` in `fa_IR/app.php` |
| Navbar search accessible name was hardcoded `Search` | Authenticated shell | `$t('core::app.search')` |
| Open-sidebar control had no Persian accessible name | Mobile shell | `$t('core::app.open_sidebar')` |
| Assistant page forced a two-column inline grid on narrow viewports | `/assistant` mobile | `grid-cols-1` then `lg:grid-cols-12` |
| Assistant chat input inherited RTL for mixed tool names | `/assistant` | `dir=auto` |
| CRM shell, Settings, Activities, dashboard cards, notifications, profile menu, pagination and module `lang/fa_IR` files fell back to English | ErpSmart chrome | Added/updated `fa_IR` files; `tools/compare_fa_ir_lang.php` now reports missing=0 identical=0 |
| Empty native manufacturing list hid table headers | `/mf-production-orders` | `SorResourceIndex` keeps `ResourceTable` mounted when the list is empty |
| Pagination chevron flip depended on English `aria-label='Pagination'` | Native list pagination | `rtl.css` flips `.table-pagination-dir` under any `nav` |
| Dashboard drag handle accessible name was not localized | Dashboard cards | `core::app.move_card` (`Move :name` / `جابجایی :name`) |

Existing `rtl.css` already mirrors dashboard handle `.left-3` / `.sm:left-1` to the right. This shell has drag handles and no card resize handles.

## Visual QA evidence

Desktop viewport 1440×900. Mobile viewport 390×844. Device metrics were cleared afterwards.

### Login

- Guest `/login` at 1440 and 390: `lang=fa-IR`, `dir=rtl`, title ورود, overflow 0. Form labels ورود / رمز عبور / مرا به خاطر بسپار؟.

### Dashboard

- Desktop 1440: `dir=rtl`; 35 cards; first card مستأجران بر اساس روز; 35 drag handles with aria جابجایی مستأجران بر اساس روز; handle on the right (`handleRight` 1179, `cardRight` 1184); overflow 0; card titles and controls Persian (۷ روز گذشته، ایجاد فعالیت، داده‌ای در جدول موجود نیست).
- Cards have no resize handles in this shell (0 resize handles). Resize was not exercisable.
- Mobile 390: 35 handles, 0 resize; handle stays on the right (`handleRight` 369, `cardRight` 374); overflow 0.

### Native ResourceTable lists

| List | Desktop | Mobile / notes |
|------|---------|----------------|
| `/parties` | `dir=rtl`; columns نام، کد، نوع start on the right; `C-100` / `S-200` present; overflow 0 | Temporary `PAGFX-01`…`PAGFX-30` rows via `SHELL_LOCAL_FIXTURE=1 php tools/local_parties_pagination_fixture.php add`. Desktop: «نمایش 1 تا 25 از 32 مورد», nav صفحه‌بندی, buttons صفحه قبلی / صفحه 1 / صفحه 2 / صفحه بعدی; chevrons `scaleX(-1)`. Page 2: «نمایش 26 تا 32 از 32 مورد», `PAGFX-24`…`PAGFX-30`. 390: 25 rows, قبلی / بعدی, chevrons flipped, page 2 showed `PAGFX-24`…`PAGFX-30`, overflow 0. Fixture removed afterwards (`parties=2`) |
| `/sales-docs` | Headers شماره، نوع، تاریخ، مبلغ، وضعیت، سامانه مؤدیان; `INV-1` / invoice / draft / not_sent; overflow 0 | Table fitted; horizontal overflow not required |
| `/purchase-docs` | Headers RTL; date picker `dir=rtl`, week start `ش` on the right, title `آذر 2026`; form not submitted | Empty after fixture cleanup; desktop check used live P2P rows that were later removed |
| `/vouchers` | Empty «هنوز رکوردی برای این شرکت ثبت نشده است.»; overflow 0 | Empty state; no wide table |
| `/mf-production-orders` | Workspace `production` was temporarily enabled, then restored to `0`. Empty list still shows headers شماره سفارش، فرمول، مقدار برنامه، رسید محصول، وضعیت; empty row داده‌ای در جدول موجود نیست; first header on the right (`right` 1183); overflow 0. Empty-state card remains above the table | Populated manufacturing rows were not created |
| `/chart-accounts` | نام then کد; mixed «درآمد (income)»; `1101` / `4101` `dir=auto`; overflow 0 | Mixed Persian/Latin/number held |
| `/activities` | Title فعالیت‌ها; empty «هنوز فعالیتی ایجاد نکرده‌اید.»; sidebar فعالیت‌های امروز; overflow 0 | 390: same Persian empty state; overflow 0 |

Keyboard: parties table Tab moved مشتری سپهر → تأمین‌کننده آریا → طرف حساب صفحه‌بندی 1. Create-party form Tab moved کد → نام → نوع. Code / national_id / economic_code / registration_no stayed `dir=auto`. Keyboard dashboard reorder was not re-run this pass.

### Detail, forms, sidebar, pickers

- `/parties/1`: کد `C-100` `dir=auto`; overflow 0.
- Create party slideover: code / national_id / economic_code / registration_no `dir=auto`.
- Sidebar groups Persian (میزکار، اطلاعات پایه، حسابداری، …). Settings: تنظیمات عمومی، عمومی، فیلدها، ماژول‌ها. Profile menu: نمایه / خروج. Notifications: در حال حاضر اعلانی ندارید.
- Intentionally untranslated chrome: product names `ErpSmart`, `Admin`, `Saas`; currency `USD`; shortcut hint `Ctrl K`; format token `E.164`; seed/document codes such as `C-100`, `INV-1`.

### LTR locale

Temporarily `FORCE_RTL=false` and admin locale `en`. `/parties`: `dir=ltr`, `lang=en`, sidebar left 0, first column نام at left 257 then کد at 576; overflow 0; RTL CSS not linked. Locale and `FORCE_RTL` were restored afterwards.

### Assistant

- `/assistant` `dir=rtl`. After the mobile grid fix, headings were 308px wide on a 390 viewport.
- `/settings/ai`: `host_api` / `remote_worker` / `auto`; Gemini and xAI تنظیم‌نشده; current `gemini` / `gemini-3.5-flash-lite`; no API key in the page text.

## Still open

- Spec §5 full matrix is not claimed: keyboard dashboard reorder, Firefox, PDF, installer, Builder drag, and bulk row selection.
- Builder Studio and PDF were not checked in this pass.
- A populated manufacturing table was not created; empty headers now render.
- Card resize handles are absent in this dashboard shell.
- Charts / TinyMCE / Builder Studio drag surfaces were spot-checked only in an earlier pass.
- Staging visual sign-off remains outside this local smoke.

# RTL Status (Persian / fa_IR)

**Branch:** `feature/erpsmart-excel2-unify`  
**Date:** 2026-12-30  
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
| Bulk-action overlay used LTR `offsetLeft` and collapsed to 49px in RTL | `/contacts` ResourceTable | `ResourceTableActions.vue` measures with `getBoundingClientRect` under `html` direction; overlay width became 251px |
| Document PDF ignored locale direction, so Persian sat on the left in visual reverse | `/d/{uuid}/pdf` | `pdf.blade.php` sets `html[dir]`, `body { direction: rtl; text-align: right }` when `app_is_rtl($document->locale)` |
| Laravel HTML 404 used vendor `lang="en"` without `dir` | `/d/not-a-real-document-uuid/pdf` | App override `resources/views/errors/minimal.blade.php` sets `lang`, `dir` and `class=rtl`, and mirrors `.border-r` / `.ml-4` |
| Laravel 404 title and message stayed English | `/d/not-a-real-document-uuid/pdf` | App override `resources/views/errors/404.blade.php` uses `صفحه پیدا نشد` when locale is `fa_IR` |
| Builder studio chrome stayed English | `/builder/definitions` | Vue strings use `core::builder.*`; `modules/Core/lang/{en,fa_IR}/builder.php` |
| Builder capability keys, field types, visibility-mode tokens, and publish-gate banners still rendered in English | `/builder/definitions/:id` | Display labels from `core::builder.*` maps such as `field_types`, `modes`, and `capability_labels`; schema values stay unchanged |
| Dashboard card handles had no keyboard reorder | `/dashboard` | `DashboardsIndex.vue` moves cards with Arrow/Home/End on the handle and reuses pointer persist |

Existing `rtl.css` already mirrors dashboard handle `.left-3` / `.sm:left-1` to the right. This shell has drag handles and no card resize handles.

## Visual QA evidence

Desktop viewport 1440×900. Mobile viewport 390×844. Device metrics were cleared afterwards.

### Login

- Guest `/login` at 1440 and 390: `lang=fa-IR`, `dir=rtl`, title ورود, overflow 0. Form labels ورود / رمز عبور / مرا به خاطر بسپار؟.

### Dashboard

- Desktop 1440: `dir=rtl`; 35 cards; first card مستأجران بر اساس روز; 35 drag handles with aria جابجایی مستأجران بر اساس روز; handle on the right (`handleRight` 1179, `cardRight` 1184); overflow 0; card titles and controls Persian (۷ روز گذشته، ایجاد فعالیت، داده‌ای در جدول موجود نیست).
- Resize: `DashboardsIndex.vue` only exposes pointer drag handles (`data-sortable-handle="insights"`). There is no resize handle, `resize` class, or persistence of card size. Browser count of resize handles was 0. This is the current dashboard feature set, not a defect.
- Keyboard reorder: card handles are native buttons and receive focus. ArrowDown on جابجایی مستأجران بر اساس روز swapped the first two cards to آمار بسته then مستأجران بر اساس روز. Reload kept that order. The original order was restored afterwards and reload confirmed مستأجران بر اساس روز first. Pointer drag of the first handle onto the second card also swapped the cards, and reload kept آمار بسته first; original order was restored afterwards. Home/End and RTL-aware Left/Right are wired on the same handle.
- Mobile 390: 35 handles, 0 resize; handle stays on the right (`handleRight` 369, `cardRight` 374); overflow 0.

### Native ResourceTable lists

| List | Desktop | Mobile / notes |
|------|---------|----------------|
| `/parties` | `dir=rtl`; columns نام، کد، نوع start on the right; `C-100` / `S-200` present; overflow 0; 0 row checkboxes | Temporary `PAGFX-01`…`PAGFX-30` rows via `SHELL_LOCAL_FIXTURE=1 php tools/local_parties_pagination_fixture.php add`. Desktop: «نمایش 1 تا 25 از 32 مورد», nav صفحه‌بندی, buttons صفحه قبلی / صفحه 1 / صفحه 2 / صفحه بعدی; chevrons `scaleX(-1)`. Page 2: «نمایش 26 تا 32 از 32 مورد», `PAGFX-24`…`PAGFX-30`. 390: 25 rows, قبلی / بعدی, chevrons flipped, page 2 showed `PAGFX-24`…`PAGFX-30`, overflow 0. Fixture removed afterwards (`parties=2`) |
| `/sales-docs` | Headers شماره، نوع، تاریخ، مبلغ، وضعیت، سامانه مؤدیان; `INV-1` / invoice / draft / not_sent; overflow 0 | Table fitted; horizontal overflow not required |
| `/purchase-docs` | Headers RTL; date picker `dir=rtl`, week start `ش` on the right, title `آذر 2026`; form not submitted | Empty after fixture cleanup; desktop check used live P2P rows that were later removed |
| `/vouchers` | Empty «هنوز رکوردی برای این شرکت ثبت نشده است.»; overflow 0 | Empty state; no wide table |
| `/mf-production-orders` | Workspace `production` was temporarily enabled, then restored to `0`. Empty list still shows headers شماره سفارش، فرمول، مقدار برنامه، رسید محصول، وضعیت; empty row داده‌ای در جدول موجود نیست; first header on the right (`right` 1183); overflow 0. Empty-state card remains above the table | Populated manufacturing rows were not created |
| `/chart-accounts` | نام then کد; mixed «درآمد (income)»; `1101` / `4101` `dir=auto`; overflow 0 | Mixed Persian/Latin/number held |
| `/activities` | Title فعالیت‌ها; empty «هنوز فعالیتی ایجاد نکرده‌اید.»; sidebar فعالیت‌های امروز; overflow 0 | 390: same Persian empty state; overflow 0 |
| `/crm-opportunities` | `dir=rtl`; empty «داده‌ای در جدول موجود نیست»; 0 checkboxes; overflow 0 | Native SoR list; `SorAction::domain` is `onlyOnDetail` |

Keyboard: parties table Tab moved مشتری سپهر → تأمین‌کننده آریا → طرف حساب صفحه‌بندی 1. Create-party form Tab moved کد → نام → نوع. Code / national_id / economic_code / registration_no stayed `dir=auto`.

### Bulk selection

`ResourceTable` sets `isSelectable` only when index actions exist. Native SoR resources register `SorAction` with `onlyOnDetail()`, so `/parties` and `/crm-opportunities` have no bulk checkboxes. That matches current SoR write policy (detail actions and proposals), so it is recorded as absent rather than treated as a table defect.

CRM `/contacts` after temporary `rtlfx1@example.test` / `rtlfx2@example.test` rows:

- Select-all checked both fixture rows; checkboxes sat on the start (right) side of names.
- Before the overlay fix, the bulk bar inner width was 49px and unusable.
- After rebuild: overlay width 251px; combobox placeholder «انتخاب اقدام (2 رکورد)»; listbox options «ویرایش گروهی» and «حذف».
- Bulk edit dialog `dir=rtl` with Persian labels نام / نام خانوادگی / مالک and buttons انصراف / تأیید. Cancelled without applying.
- Fixture contacts were force-deleted afterwards (`contacts=0`). Seed parties were left in place.

### Builder

- `/builder/definitions`: `dir=rtl`, `lang=fa-IR`, title استودیو سازنده, button ایجاد پیش‌نویس, empty state هنوز تعریف سازنده‌ای نیست. Temporary draft id 7 was named پیش‌نویس رکوردهای سفارشی. `/builder/definitions/7`: title تعریف سازنده; بازگشت، ذخیره، اعتبارسنجی، پیش‌نمایش; search actions شناور / رفتن به صفحه / هیچ with values `float` / `navigate` / `none`; field types شناسه / متن / … / متعلق به with values unchanged; checkboxes نمایان در فهرست / جزئیات / ایجاد / ویرایش / تنظیمات; capabilities heading قابلیت‌ها and labels such as نمایش جدولی and صفحه جزئیات; form layout استاندارد / گام‌نما, section بخش 1, width کامل / نیم / یک‌سوم, operators برابر, effects نمایش, نمایش در ایجاد / ویرایش / جزئیات; relations متعلق به and flags الزامی / تهی‌پذیر; automation گردش‌کار 1 and رکورد ایجاد شد. Publish-gate banners were Persian, including فقط بازبینی…, فقط اجرای آزمایشی… with path `storage/app/builder-publish-dry-runs` kept, and تأیید، انتشار انجام نمی‌دهد. Publish was not used. Drafts 5, 6 and 7 were deleted afterwards. The definitions list returned to کل تعریف‌ها 0.
- `BuilderFieldsEditor.vue` has Add / Duplicate / Remove and no drag, `draggable`, or `vuedraggable`. Grep of `modules/Builder` found no drag library. Field drag is absent in this Builder MVP.
- Form layout reorder uses Up / Down in `BuilderFormLayoutEditor.vue`. Temporary draft id 1: enabled form layout, added `section_1`, assigned `title` then `field_3`, moved `field_3` up so saved order was `field_3:1`, `title:2`. Reload kept that order. `html[dir]=rtl`; Section Navigation stayed on the right. Overflow 0.
- Draft was saved, then deleted. Definitions count returned to 0. Publish, runtime write, and execute were not used.

### PDF

- Temporary document `سند آزمایشی RTLFX` uuid `5d356ee6-9b64-4e84-9778-93c5795fcd20`, locale `fa_IR`.
- DomPDF font `DejaVu Sans` / `DejaVuSans` Identity-H. `FixRightToLeftLanguages` still runs on document HTML.
- After the blade direction fix, page text is right-aligned: Persian line at x 264.8–595.3, English line `Mixed English token INV-1 stays readable.` at x 373.6–595.3. Rendered page showed Persian in reading order with `C-100` and `۱۲۳۴` intact.
- Temporary document force-deleted afterwards (`documents=0`).

### Installer and error pages

- `/install` without reinstalling: HTTP 200; `<html lang="fa-IR" dir="rtl" class="rtl">`. Title remains `Concord CRM - Installation`. Requirements 01 on the right, Finish 05 on the left. Overflow 0.
- Authenticated SPA unknown path `/this-route-does-not-exist-rtl`: `dir=rtl`, `lang=fa-IR`, Persian اوه! / صفحه پیدا نشد / رفتن به داشبورد; overflow 0.
- Laravel HTML 404 `/d/not-a-real-document-uuid/pdf`: HTTP 404; `<html lang="fa-IR" dir="rtl" class="rtl">`; title and body `صفحه پیدا نشد`.

### Detail, forms, sidebar, pickers

- `/parties/1`: کد `C-100` `dir=auto`; overflow 0.
- Create party slideover: code / national_id / economic_code / registration_no `dir=auto`.
- Sidebar groups Persian (میزکار، اطلاعات پایه، حسابداری، …). Settings: تنظیمات عمومی، عمومی، فیلدها، ماژول‌ها. Profile menu: نمایه / خروج. Notifications: در حال حاضر اعلانی ندارید.
- Intentionally untranslated chrome: product names `ErpSmart`, `Admin`, `Saas`; currency `USD`; shortcut hint `Ctrl K`; format token `E.164`; seed/document codes such as `C-100`, `INV-1`. Builder schema values in the raw JSON editor, identity fixture values such as `CustomRecords` / `custom-records`, field names `id` / `title`, validation rules such as `required` / `string` / `max:191`, generated ids such as `section_1`, JSON diagnostic dumps, storage paths, and server blocker / warning / check messages remain schema or API text.

### LTR locale

Temporarily `FORCE_RTL=false` and admin locale `en`. `/parties`: `dir=ltr`, `lang=en`, sidebar left 0, first column نام at left 257 then کد at 576; overflow 0; RTL CSS not linked. Locale and `FORCE_RTL` were restored afterwards.

### Assistant

- `/assistant` `dir=rtl`. After the mobile grid fix, headings were 308px wide on a 390 viewport.
- `/settings/ai`: `host_api` / `remote_worker` / `auto`; Gemini and xAI تنظیم‌نشده; current `gemini` / `gemini-3.5-flash-lite`; no API key in the page text.

### Firefox

Firefox is not installed locally (`where firefox` found nothing; `C:\Program Files\Mozilla Firefox\firefox.exe` is absent). Firefox RTL was not checked.

## Still open

- Spec §5 full matrix is not claimed.
- Firefox RTL was not checked because Firefox is not installed.
- Card resize handles are absent in this dashboard shell; no resize persistence to test.
- Builder field drag is absent; form layout uses Up / Down only.
- Native SoR lists have no bulk row selection because actions are `onlyOnDetail`.
- A populated manufacturing table was not created; empty headers now render.
- Staging visual sign-off remains outside this local smoke.

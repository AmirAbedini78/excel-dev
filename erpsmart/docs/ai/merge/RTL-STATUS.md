# RTL Status (Persian / fa_IR)

**Branch:** `feature/erpsmart-excel2-unify`  
**Date:** 2026-12-10  
**Previous strategy:** [builder-studio-rtl-strategy.md](../03-architecture/builder-studio-rtl-strategy.md) deferred global RTL; this change implements the foundation task.

## Implemented

| Area | Change |
|------|--------|
| Document direction | `app_html_dir()` / `app_is_rtl()` helpers; `html` `dir` + `rtl` class via `core::partials.html-document-attributes` |
| Config | `core.force_rtl` (`FORCE_RTL` env), `core.rtl_locales` (fa, fa_IR, ar*, he*, ur) |
| App locale | `config/app.php` → `env('APP_LOCALE', 'en')`; `Localizeable` prefers user → `APP_LOCALE` → Accept-Language |
| Styles | `resources/css/rtl.css` loaded through Vite when RTL; vite entry registered |
| Shell layouts | `app.blade.php`, guest, Auth/Saas auth, installer |
| Front-end config | `is_rtl`, `text_direction` in `getDataProvidedToScript()` |
| Locale foundation | `modules/Core/lang/fa_IR/{app,dashboard,table}.php` (fa_IR already in `locales.php`) |
| Resource tables | Sticky left/right + resizer mirrored; table scroll `direction: rtl`; toolbar `text-right` → end |
| Dashboard cards | Insight drag handle (`left-*`) + title `ml-10` clearance mirrored in `rtl.css` |
| Pagination | `TablePagination` marks dir icons; `rtl.css` flips chevrons / arrows |
| Tailwind 3.2 | Logical utilities (`ms`/`start`) not available; overrides in `rtl.css` instead |

## Local smoke (E: :8088) — 2026-12-10

| Check | Result |
|-------|--------|
| `.env` | `APP_LOCALE=fa_IR` + `FORCE_RTL=true` (**local only**, not committed defaults) |
| Admin user | `tbl_users.locale=fa_IR` for `admin@example.test` |
| Updater gate | `tbl_settings._version=1.7.0` bypass — **do not** re-run `updater:finalize` (container OOM/exit 137) |
| `/login` | **Verified** `<html lang="fa-IR" dir="rtl" class="rtl">` + `is_rtl:true` / `text_direction:"rtl"` / `locale:fa_IR` |
| Auth session | Login POST → 302 `/deals`; session `locale=fa_IR` |
| Authenticated SPA shell | `/` / ServeApplication currently **500** (HTMLPurifier `table[border]` in `core::app`) — unrelated to RTL CSS; shell `dir` not re-verified until that error is cleared |

## Verification

1. Set locale to **فارسی (Iran)** (`fa_IR`) in user profile **or** `APP_LOCALE=fa_IR` in `.env`.
2. Optional stress test: `FORCE_RTL=true` even with English locale to validate CSS without translations.
3. Run `npm run build` (or copy updated `rtl.css` into the hashed Vite asset) so production `public/build` picks up CSS edits.
4. Hard refresh; confirm `<html dir="rtl" class="rtl">`.
5. **Shell:** sidebar on the right; main content flows RTL.
6. **Dashboard** (`/dashboard`): card masonry RTL; drag handle on inline-start; title not overlapping handle.
7. **Resource index** (e.g. Contacts): search row, sticky columns, pagination chevrons flipped.
8. Regenerate JS i18n after adding strings: Translator tool / project convention.

## Known gaps / follow-up

### DataTables / ResourceTable

- Header context menus / row action dropdowns: icon spacing still mostly physical `mr-*` (global swaps cover common cases).
- `AsyncTable` / non-resource tables outside Core not fully audited.
- Numeric and date columns may need explicit `dir="ltr"` on cell content for mixed Persian/Latin data.

### Dashboard / cards

- Chart / sparkline / third-party insight widgets not audited per-card.
- Full Builder Studio drag surfaces are a separate RTL audit.
- CSS `columns-*` masonry order can differ across browsers under RTL.

### Global

- Module lang files beyond Core `fa_IR` stubs still fall back to English.
- TinyMCE, date pickers, charts, mail composer, VoIP overlay: spot-check only.
- Saas landing/registration pages may still render `lang="en"` in places.

## Env (safe defaults in repo)

```env
# Optional — leave unset/false in committed examples
#APP_LOCALE=fa_IR
#FORCE_RTL=false
```

**Production-safe note:** do not commit `FORCE_RTL=true` or a fake `_version` as application defaults. Local E stack may set both for smoke only; updater finalize remains documented bypass until a non-hanging path exists.

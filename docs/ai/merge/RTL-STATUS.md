# RTL Status (Persian / fa_IR)

**Branch:** `fix/rtl-persian-foundation`  
**Date:** 2026-12-10  
**Previous strategy:** [builder-studio-rtl-strategy.md](../03-architecture/builder-studio-rtl-strategy.md) deferred global RTL; this change implements the foundation task.

## Implemented

| Area | Change |
|------|--------|
| Document direction | `app_html_dir()` / `app_is_rtl()` helpers; `html` `dir` + `rtl` class via `core::partials.html-document-attributes` |
| Config | `core.force_rtl` (`FORCE_RTL` env), `core.rtl_locales` (fa, fa_IR, ar*, he*, ur) |
| Styles | `resources/css/rtl.css` loaded through Vite when RTL; vite entry registered |
| Shell layouts | `app.blade.php`, guest, Auth/Saas auth, installer |
| Front-end config | `is_rtl`, `text_direction` in `getDataProvidedToScript()` |
| Locale foundation | `modules/Core/lang/fa_IR/{app,dashboard,table}.php` (fa_IR already in `locales.php`) |
| Resource tables | Toolbar uses `gap` instead of `space-x`; alignment via `rtl.css` text-align mirrors |
| Dashboard cards | Insight drag handle mirrored via `rtl.css` (`left-*` → inline-start) |
| Tailwind 3.2 | Logical utilities (`ms`/`start`) not available; overrides in `rtl.css` instead |

## Verification

1. Set locale to **فارسی (Iran)** (`fa_IR`) in user profile or `APP_LOCALE=fa_IR` in `.env`.
2. Optional stress test: `FORCE_RTL=true` with `en_US` to validate CSS without translations.
3. Run `npm run dev` or `npm run build` so `rtl.css` is in the Vite manifest.
4. Hard refresh the app; confirm `<html dir="rtl" class="rtl">`.
5. **Shell:** sidebar on the right; main content flows RTL.
6. **Dashboard** (`/dashboard`): card masonry reads RTL; drag handles on the inline-start edge.
7. **Resource index** (e.g. Contacts): search row, column headers, sticky primary/actions columns, pagination.
8. Regenerate JS i18n after adding strings: Translator tool / `php artisan` translator generate (project convention).

## Known gaps / follow-up

### DataTables / ResourceTable

- Column resize handles and `FloatingSeparator` shadows still use physical left/right classes; `rtl.css` mirrors most cases—verify on wide tables with many sticky columns.
- `ResourceTableCustomize`, header context menus, and row action dropdowns: icon `mr-*` spacing relies on global RTL margin swaps; prefer `me-*` in a focused pass.
- `TablePagination` previous/next icons are not mirrored; add `icon-flip-rtl` or direction-aware icons when polishing.
- `AsyncTable` / non-resource tables outside Core were not audited.
- Numeric and date columns may need explicit `dir="ltr"` on cell content for mixed Persian/Latin data.

### Dashboard / cards

- Individual insight card components (charts, sparklines, third-party widgets) not audited per-card.
- `SortableDraggable` / Builder Studio drag surfaces unchanged except index handle—full Builder RTL is a separate audit.
- Multi-column CSS `columns-*` can produce uneven ordering in some browsers under RTL; test Chrome/Edge/Firefox.

### Global

- Module lang files beyond Core `fa_IR` stubs still fall back to English until translated.
- `get_generated_lang` depends on `storage/i18n-locales.js`; run JSON generator after locale work.
- TinyMCE, date pickers, charts, mail composer, VoIP overlay: spot-check only.
- Saas landing/registration pages still `lang="en"` only.

## Env

```env
# Optional: force RTL regardless of locale
FORCE_RTL=false
```

## Boot note (2026-12-10)
Local /login returns 200; default UI locale was cs-CZ. Full fa_IR RTL DataTables/dashboard polish still open as above.


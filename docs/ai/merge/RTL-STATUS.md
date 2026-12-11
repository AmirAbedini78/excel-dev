# RTL Status (Persian / fa_IR)

**Branch:** `feature/erpsmart-excel2-unify`  
**Date:** 2026-12-10  
**Smoke host:** `http://127.0.0.1:8088` (E: Docker `erpsmart_e_app_fast`)

## Verified on 8088 (this pass)

| Check | Result |
|-------|--------|
| `APP_LOCALE=fa_IR` + `FORCE_RTL=true` in local `.env` (not committed) | Applied |
| `HTML_PURIFY=true` + `APP_DEBUG=true` | Applied — Allowed list HTML5-safe (no `table[border]` fatal) |
| Guest `/login` | **200** · `<html lang="fa-IR" dir="rtl" class="rtl">` · config `is_rtl=true` · `rtl-*.css` linked |
| Admin user `locale` | `fa_IR` in `tbl_users` |
| Helpers | `app_html_dir()=rtl`, `app_is_rtl()=yes` when force/locale set |
| Authenticated `/contacts`, `/dashboard`, `/settings` | **200** · `<html lang="fa-IR" dir="rtl" class="rtl">` · `rtl_cfg=True` · `locale=fa_IR` with `HTML_PURIFY=true` |

## Implemented

| Area | Change |
|------|--------|
| Document direction | `app_html_dir()` / `app_is_rtl()`; `html` `dir` + `rtl` class |
| Config | `core.force_rtl` (`FORCE_RTL`), `core.rtl_locales`; `config('app.locale')` ← `env('APP_LOCALE', 'en')` |
| Locale middleware | `Localizeable` prefers user → **APP_LOCALE** → Accept-Language |
| Styles | `resources/css/rtl.css` via Vite when RTL |
| Insight cards | `ml-10` / `sm:ml-0` / `ml-2` mirrored; drag handle `left-*` → inline-start; `pl/pr` + float swap; `.card-insight` / `[data-insight-card]` start-align |
| DataTables / ResourceTable | sticky left/right swap (incl. `th/td.sticky`); `.resizer` to logical end; space-x reverse; pagination `.table-pagination-dir` / `.icon-flip-rtl`; wide table `direction:rtl` + thead start |
| HTMLPurifier | Dropped HTML5-unsupported attrs from `HTML.Allowed` (`table` border/cell*, `td/th` align, iframe `frameborder`) so debug mode does not fatal on shell boot |

## Local env (do not commit secrets / production defaults)

```env
APP_LOCALE=fa_IR
FORCE_RTL=true
HTML_PURIFY=true
```

Committed `.env.example` keeps these commented (safe defaults remain LTR English).

## Evidence honesty

- **Proven:** document `dir=rtl`, linked `rtl-*.css`, authenticated shell 200 with `fa_IR` on local 8088 (prior pass).  
- **CSS polish added this pass:** wide-table + insight padding/float/sticky rules in `rtl.css` (source).  
- **Not re-proven visually this pass:** full screenshot QA of every wide ResourceTable / dashboard card after the new CSS (requires Vite rebuild + browser pass). Treat table/card polish as **improved in source**, host/staging visual sign-off still open.  
- Rebuild front-end when shipping CSS: `npm run build` → publish `public/build`.

## Known gaps / follow-up

- Module lang files beyond Core `fa_IR` stubs still fall back to English.
- Charts / TinyMCE / Builder Studio drag surfaces: spot-check only.
- Pagination icons depend on rebuilt front-end assets when Vue classes change (`npm run build`).
- Full visual QA of wide ResourceTables (many sticky columns) still recommended on host.
- Domain re-home / staging deploy remain outside local smoke.

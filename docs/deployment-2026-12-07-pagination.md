# Deployment 2026-12-07: pagination fix

## What was wrong

Laravel 10 renders `{{ $paginator->links() }}` with its default **Tailwind** view. This project uses Bootstrap 5.3 and has no Tailwind CSS, so on every listing:

- the arrow SVGs had no size (`w-5 h-5` meant nothing) and stretched to the full width (295–1538 px);
- the mobile and desktop copies (`sm:hidden` / `hidden sm:flex`) both showed, so there were two control sets and four previous/next buttons;
- the labels were English on the Arabic site, because there was no `lang/*/pagination.php`.

## Fix

- `AppServiceProvider::boot()`: `Paginator::useBootstrapFive()` and `Paginator::defaultView('pagination.janna')`.
- `resources/views/pagination/janna.blade.php`: a single Bootstrap 5 control with:
  - localized labels and summary;
  - arrows that follow RTL/LTR, fixed 16 px SVGs, `aria-current`, and `aria-disabled` on disabled steps.
  - Admin routes (`admin.*`) always render English/LTR, aligned under the table.
- `resources/views/pagination/styles.blade.php`, included in both layouts' `<style>` block:
  - theming via Bootstrap's `--bs-pagination-*` variables with `--brand-primary`;
  - buttons 36–38 px high;
  - a container query on the available width collapses distant pages and hides the step labels visually.
- `lang/{ar,en}/pagination.php`: new keys only (`previous_label`, `next_label`, `showing`, `navigation`, `go_to_page`, `page`). Laravel's own `previous`/`next` keys are untouched, so the API `meta.links` labels stay exactly as before.
- `withQueryString()` added to the admin banners, categories, messages and important-numbers listings and to the public category page (the provider listings and search already had it). The old `<div class="mt-3|mt-4">` wrappers around `links()` were removed; spacing now comes from the view.
- `tests/Feature/PaginationTest.php`: 11 tests.

The API paginator payload is unchanged (6 live responses byte-identical before and after); Flutter reads only `meta.current_page`, `meta.last_page` and `meta.total`.

## Deploy (as done)

Backup of the 16 replaced files: `~/backups/janna-20261207-pagination/files-before.tgz`. Files copied, then `php artisan view:clear`. No migrations, no config cache, no data changes.

`resources/views/admin/messages/index.blade.php` was not replaced: that directory is owned by root (from July), like 158 other files (3 migrations, `.git` objects). The page already uses the new view through the global default; only the old `mt-3` wrapper remains. A host-side `chown -R newcangrow:newcangrow /home/newcangrow/public_html` fixes the ownership.

## Rollback

```bash
cd ~/public_html
tar xzf ~/backups/janna-20261207-pagination/files-before.tgz
rm -f resources/views/pagination/janna.blade.php resources/views/pagination/styles.blade.php lang/ar/pagination.php lang/en/pagination.php
php artisan view:clear
```

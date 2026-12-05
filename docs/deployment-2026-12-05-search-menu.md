# Deployment: bilingual search fix + external menu link (2026-12-05)

Target: the cPanel account that serves `https://janna.af-devops.xyz` (88.99.91.175).
Note: that account is **not** `afdevops`. That user has no Janna files, no `janna` subdomain and no `janna` DNS record (audited read-only on 2026-12-05).

Package: `D:\janna-backend-deploy\2026-12-05-search-menu\`
- `files/`: changed and new files, laid out at their paths in the project.
- `ORIGINAL_SHA256.txt`: sha256 of every replaced file as it is in repo commit `2fc6ec1` (the version before this change).
- `NEW_SHA256.txt`: sha256 of the files in `files/`.

What it changes:
- 2 additive migrations: `search_name`/`search_text` (TEXT, nullable) on `service_providers` and `categories`, filled from existing data; `service_providers.menu_url` (VARCHAR 2048, nullable). No existing column or row is altered or removed.
- New search (API `/api/search`, `/api/providers?keyword=`, website `/search`, admin provider list).
- `menu_url` in the admin form, `/api/providers/{slug}` and the public provider page.

Do not run `migrate:fresh`, `migrate:refresh`, `db:wipe` or any seeder.

## 1. Audit (change nothing)

```bash
cd <JANNA_PROJECT_ROOT>          # the folder containing artisan
php -v                            # needs PHP >= 8.1
php artisan --version             # expect Laravel 10.x
php artisan migrate:status        # note which migrations are Pending
```

Compare each file to be replaced with the repo version:

```bash
# Copy ORIGINAL_SHA256.txt to the server, then:
grep -v '^#' ORIGINAL_SHA256.txt | grep -v '^NEW' | sha256sum -c -
```

- `OK` for every line: safe to overwrite.
- `FAILED` for a file: the live copy was edited after the repo version. Do **not** overwrite it. Diff it against `files/<path>`, merge by hand, and keep the live-only changes. (If the only difference is line endings, `diff --strip-trailing-cr` shows no output and the file is safe to replace.)
- `migrate:status` should show only the two `2026_12_05_*` migrations as Pending after the upload. If the three `2026_07_03_*` migrations are also Pending, the live database is older than the repo. They are additive too (`app_settings.google_play_url`, `app_settings.apk`, `contact_messages` table), but confirm that this is expected before running them.

## 2. Back up

```bash
STAMP=$(date +%Y%m%d-%H%M%S)
mkdir -p ~/backups/janna-$STAMP
# Database (credentials from the live .env; you are prompted for the password)
mysqldump --single-transaction --routines --default-character-set=utf8mb4 \
  -u <DB_USERNAME> -p <DB_DATABASE> | gzip > ~/backups/janna-$STAMP/db.sql.gz
gunzip -t ~/backups/janna-$STAMP/db.sql.gz && ls -la ~/backups/janna-$STAMP/
# Files that will be replaced
tar czf ~/backups/janna-$STAMP/files.tgz \
  app/Http/Controllers/Admin/ServiceProviderController.php \
  app/Http/Controllers/Api/ProviderController.php app/Http/Controllers/Api/SearchController.php \
  app/Http/Controllers/Web/ProviderController.php app/Http/Controllers/Web/SearchController.php \
  app/Http/Requests/Admin/ServiceProviderRequest.php app/Http/Resources/ProviderDetailsResource.php \
  app/Models/Category.php app/Models/ServiceProvider.php lang/ar/messages.php lang/en/messages.php \
  resources/views/admin/providers/_form.blade.php resources/views/web/providers/show.blade.php docs/api.md
```

## 3. Upload and migrate

1. Upload the contents of `files/` to the project root, keeping the paths. New folders: `app/Console/Commands`, `app/Rules`, `app/Support/Search`.
2. Then run:

```bash
php artisan migrate --pretend     # expect only the ALTER TABLE statements for search_name/search_text/menu_url
php artisan migrate --force
php artisan search:rebuild        # optional: the migration already fills the columns
php artisan view:clear
php artisan config:cache          # only if the site already uses a cached config
php artisan route:cache           # only if the site already uses cached routes
```

No `composer install` is needed (no new packages).

## 4. Verify

Run these from any machine. `--data-urlencode` handles the Arabic encoding.

```bash
B=https://janna.af-devops.xyz/api
for kw in صيد صيدلية صيدليه pharmacy 19011 ١٩٠١١; do
  for l in ar en; do
    printf '%s [%s]: ' "$kw" "$l"
    curl -sG "$B/search" --data-urlencode "keyword=$kw" -d lang=$l | grep -o '"slug":"[^"]*"' | tr '\n' ' '; echo
  done
done
curl -s "$B/providers/19011-pharmacy" | grep -o '"menu_url":[^,]*'     # expect "menu_url":null
for p in categories providers "providers?featured=1" banners important-numbers settings search; do
  curl -s -o /dev/null -w "%{http_code} /api/$p\n" "$B/$p"
done
```

Expected: every pharmacy keyword returns the pharmacy providers, `19011` and `١٩٠١١` return 19011 Pharmacy, and every endpoint returns 200.

Admin: Providers → Edit any provider. The field "External Menu URL (Optional) · رابط المنيو الإلكتروني (اختياري)" is below "Location URL (Google Maps)". Add a real menu link only when the provider actually has one.

## Rollback

```bash
tar xzf ~/backups/janna-<STAMP>/files.tgz       # restores the replaced files
rm -rf app/Console/Commands/RebuildSearchIndex.php app/Rules/SafeExternalUrl.php app/Support/Search
php artisan view:clear
```

The new columns are harmless when left in place: the old code never reads them. To remove them anyway, run `php artisan migrate:rollback --step=2`. This drops only `search_name`, `search_text` and `menu_url`, and any menu links entered since the deploy are lost. As a last resort, restore `db.sql.gz`.

## Post-deploy hardening (2026-12-05)

Applied on the live account `newcangrow` (`/home/newcangrow/public_html`), backups in `~/backups/janna-20261205-predeploy` (mode 700):

- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://janna.af-devops.xyz`. Nothing else changed. Backup: `env.before-hardening.bak`. The site has no config cache.
- `.htaccess` (repo root, committed): security block that denies archive/dump/log/key/keystore extensions and `error_log` in the project and every subfolder, and returns 403 for `raqmia/project/storage/`. Reason: the unused `raqmia/` app has its own `.htaccess` with `RewriteEngine On`, so it bypassed the root rewrite and served private files. Verify after deploying: `curl -s -o /dev/null -w '%{http_code}' https://janna.af-devops.xyz/janna-backend.zip` must be 404, and `/` and `/api/settings` must be 200. Roll back with `root.htaccess.before-security.bak`.
- Settings logo replaced by an optimized 512x512 PNG (new file name, so caches refresh); only `app_settings.logo` was repointed. Original file kept. Rollback SQL: `logo-rollback.sql`.
- `resources/views/legal/privacy.blade.php`: log-retention sentence corrected (Laravel's `single` log has no rotation; cPanel archives access logs monthly; no fixed period is set). Previous version: `privacy.blade.php.before-retention-wording`.

Open: `LOG_LEVEL=debug` and the unrotated `single` log channel; `.env` mode 644; contents of `raqmia/` and `janna-backend.zip` left in place for the owner to decide.

## Final hardening (2026-12-05, pass 3)

- `.env` mode 644 → 600 (PHP runs as the account user and the site has no config cache; every page and the admin session were verified afterwards). `LOG_LEVEL=debug` → `warning`, `LOG_CHANNEL=stack` → `daily`. Nothing else in `.env` changed. Backup: `env.before-final-hardening.bak` (600).
- `config/logging.php` (committed): the `daily` channel's retention comes from `LOG_DAILY_DAYS` (default 0 = keep every file, nothing is deleted) and new log files are created with mode 0640. To enforce a retention period once the owner approves it, add `LOG_DAILY_DAYS=30` to `.env`. The old `storage/logs/laravel.log` is kept as it is (mode now 640).
- Three different log systems exist on this account:
  - Laravel application log: `storage/logs/laravel-YYYY-MM-DD.log`, warnings and errors only.
  - Apache access logs: cPanel → Raw Access. They are archived monthly into `~/logs`, and the previous month's archive is removed at the end of each month, so roughly one to two months are kept.
  - PHP error log: `~/logs/janna_af-devops_xyz.php.error.log`, which has no rotation configured.
- Sabiha's Oven: 5 menu PNGs replaced by lossless WebP copies (`<name>-v2.webp`, 0 differing pixels) and only those 5 `provider_media.image` values repointed. Originals stay in `storage/app/public/providers/media` and `images-original/menu-*.png`; rollback: `menu-rollback.sql`.
- Incident evidence for the `raqmia/` exposure: `~/backups/incident-raqmia-20261205` (mode 700) holds the file inventory, hashes, matched access-log lines and copies of every raw access-log archive with a SHA-256 manifest. Keep it after the end of the month: cPanel deletes the November archive from `~/logs` then.

# Book-Keeping.tax

The nationwide bookkeeper directory at **https://book-keeping.tax**: state and city pages for every US place, bookkeeper profiles, free and paid listings, quote requests, claim flow, CSV import, an admin with a full email client, and provisioning of bookkeeper websites (`yourname.book-keeping.tax`).

PHP 8.1+ (runs on 8.3), SQLite, no build step, no Composer. Built by [Marcus Ventures](https://marcus.ventures).

Related repo: **uxui4hire/bookkeeping-demo** (Ledgerline): the bookkeeper website + client portal that member sites such as johnsonbookkeeping.tax run on. Both apps share one 20i hosting package.

## Layout

```
app/            code: lib/, routes/, views/, mailkit/ (email client), bootstrap.php
bin/cron.php    maintenance: mail sync, queued CSV imports, plan expiry, IndexNow
brand/          favicons, app icons, share images (served per host by the app)
config/         platform.php (identity, plans, services); local.example.php → copy to local.php
data/           geo.sqlite (US cities/ZIPs + GeoNames places, CC BY 4.0), og-template.png, fonts for share images
public/         web root: index.php + _bk/ (css, js, fonts, images)
storage/        database, uploads, cache, logs (created at runtime, not in git)
tools/          build_hero_scene.py (generates the animated hero SVG), seed_johnson.php
hosting/        the shared front door used on 20i (public_html/index.php + .htaccess), for reference
```

## Run locally

```bash
cp config/local.example.php config/local.php   # set app_key (64 hex chars) and setup_token
php -S 127.0.0.1:8000 -t public public/index.php
```

Open http://127.0.0.1:8000/setup and enter the setup token to create the first admin. The database (`storage/platform.sqlite`) is created and migrated automatically.

## Configuration (`config/local.php`, never committed)

`app_key`, `setup_token`, `mail_from`, `notify_email`, SMTP (`smtp_host`, `smtp_user`, `smtp_pass`…), `cron_key`, `ledgerline_root` (folder that holds the Ledgerline app and `tenants/`), `platform_key` (shared secret with Ledgerline for the QuickBooks OAuth relay), `staging`.

The Claude API key for AI email drafts is pasted in Admin → Email → Settings (stored encrypted), not in config.

## Production (20i, package root `/home/sites/42b/f/fcbfc1a223/`)

- This app lives in `platform/` (this repo's root = `platform/`). Ledgerline lives in the package root (`app/ bin/ config/ storage/ tenants/`).
- `public_html/index.php` (copy in `hosting/`) is the front door: host `book-keeping.tax` → `platform/public/index.php`; every other host → Ledgerline.
- **The served assets are `public_html/_bk/`**, not `platform/public/_bk/`. Deploy `public/_bk/` from this repo to **both** places.
- Brand files (`/favicon.ico`, `/icon-192.png`…) are routed per host through the app, except `/apple-touch-icon.png`: 20i serves that name only as a static file from `public_html/` (Johnson's), so this app links `/icon-192.png` as its touch icon and email-letterhead logo instead.
- Cron (20i Scheduled Tasks, hourly): `php /home/sites/42b/f/fcbfc1a223/platform/bin/cron.php`
- Bulk import: drop a CSV in `platform/storage/import/` and run cron, or use Admin → Import.
- Deploys so far were zips uploaded in the 20i File Manager and extracted in the package root.

## Security

- `config/local.php`, `storage/` (database, uploads, logs) are git-ignored. Don't commit keys, the database or listing exports.
- `config/` and `storage/` are denied by `.htaccess` and sit outside the web root in production.

## History

Source taken from the live server on Dec 22, 2026 (the server was the only copy). Earlier work history: design (leaf shapes, animated hero, scroll effects), MailKit email client, 6,761-bookkeeper import with city matching and pagination, Marcus Ventures footer credit, touch-icon/letterhead fix.

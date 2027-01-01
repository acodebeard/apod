# APOD Recreation

A PHP recreation of NASA's Astronomy Picture of the Day experience, focused on accessibility, readable server-rendered pages, and a lightweight no-database architecture.

Live site: `https://alanfullbeard.com/apod/`

## Project Priorities

- Accessible browsing for keyboard, screen reader, low-vision, zoomed-layout, and reduced-motion users.
- Portable deployment under `/apod` locally and in production, with support for an Apache/PHP host root.
- No database dependency; APOD metadata is read from JSON.
- Source-only repository. Generated APOD media is intentionally not tracked.

## Structure

```text
.
├── app/
│   ├── includes/     # shared PHP includes and head/lightbox helpers
│   ├── pages/        # route-level page views
│   └── partials/     # header, footer, and shared layout fragments
├── assets/
│   ├── css/          # consolidated public stylesheet and legacy sources
│   └── js/           # source and minified scripts
├── data/             # APOD JSON metadata and content helpers
├── scripts/          # local maintenance utilities
├── images/           # generated media, ignored by git
├── thumbs/           # generated thumbnails, ignored by git
├── .htaccess         # Apache routing and access rules
└── index.php         # front controller and Today route
```

## Local Development

Place the project at `/opt/lampp/htdocs/apod` or another Apache document path that serves it at `/apod`.

The front controller detects its public base path automatically. `APOD_BASE_PATH` may be set explicitly by the server when detection is not appropriate; `/` selects a host-root deployment.

All public routes load two non-overlapping stylesheets: `assets/css/critical.min.css` contains only the active `@font-face` declarations, and `assets/css/refined.min.css` contains the interface rules. Edit their unminified counterparts, then regenerate the public files with `cleancss -o assets/css/critical.min.css assets/css/critical.css` and `cleancss -o assets/css/refined.min.css assets/css/refined.css`. The other CSS files remain unreferenced legacy sources and must not be added back to the public cascade.

Set `APOD_DEBUG=1` only in local development to render friendly PHP errors. Production should leave `APOD_DEBUG` unset or set to `0` so errors are logged server-side instead of displayed.

The WAVE browser extension creates a Trusted Types policy named `forceInner`
and writes plain strings to DOM sinks while building its sidebar. When both the
request host and client address are loopback values, APOD permits that policy
and omits `require-trusted-types-for` for the local audit response. Production
continues enforcing Trusted Types with only the reviewed `apod` policy.

Useful checks after PHP changes:

```bash
scripts/php-lint.sh
scripts/check-source-only.sh
scripts/check-file-modes.sh
scripts/check-assets.sh
curl -A 'Mozilla/5.0' -I http://localhost/apod/
```

## Media Policy

`images/` and `thumbs/` are generated local assets and are excluded from git. The JSON data may reference those paths, but the media files themselves should be generated or deployed separately.

Shared UI chrome is implemented with PHP/CSS and tracked font assets so a source checkout does not depend on ignored image files.

The homepage renders the newest local APOD entry as the image-first Today experience. The archive, search results, pagination, image stories, and navigation are server-rendered; JavaScript progressively enhances the image viewer and video embeds.

Favorite and Share controls are optional progressive enhancements. Favorites store only validated APOD slugs in the visitor's browser and are not transmitted to the server. The Favorites page contains server-rendered candidate cards; JavaScript reveals only the locally saved entries and defers their images until needed. Share uses the native Web Share API where available and falls back to a selected, copyable entry link. Image entries also expose a same-origin direct download link that works without JavaScript; the creator credit and applicable usage rights still govern downloaded files.

The public archive is intentionally a rolling three-year collection rather than a copy of the complete APOD archive. The updater adds missing image and video entries, keeps the newest three years of metadata by default, and retains full-size image originals for the progressive zoom viewer plus optimized WebP derivatives for page delivery. Video players remain click-to-load; YouTube poster images are localized when available, while native APOD videos without a poster use the tracked fallback image.

Preview an incremental update without contacting APOD or changing files:

```bash
php scripts/update-apod-local.php --dry-run
```

The default apply run starts with the day after the newest local entry and ends on the current date:

```bash
php scripts/update-apod-local.php
```

Add `--fill-gaps` to inspect missing dates beginning with the oldest local entry. This backfills video dates that an older image-only importer skipped without redownloading dates already present:

```bash
php scripts/update-apod-local.php --fill-gaps --dry-run
```

Use `--start=YYYY-MM-DD`, `--end=YYYY-MM-DD`, or `--retention-years=N` for a bounded maintenance run. The default end date is calculated in APOD's Eastern publication timezone. The retention setting trims the generated JSON catalogs; it deliberately does not delete older generated media. Review disk usage and create a rollback copy before any separate media-pruning operation.

Apply runs use a process lock, atomically replace the JSON catalogs, and preserve the prior catalogs as `data/apod.json.previous` and `data/apod.local.json.previous`. Those operational files are ignored by Git and blocked from public access.

Every entry must preserve the creator credit supplied by APOD and link back to the original APOD page. Inclusion in APOD does not by itself make third-party imagery public domain, so publication rights remain a deployment review item.

The share-image utility lives at:

```bash
php scripts/generate-share-images.php
```

## Current Technical Debt

- Keep all essential content, archive results, navigation, pagination, and state-bearing controls server-rendered in PHP. JavaScript may progressively enhance existing markup for behaviors such as zoom, sharing, and optional view preferences, but the core experience must not depend on client-side rendering.
- `assets/js/lightbox.js.deprecated` is retained temporarily while confirming no behavior depends on the old standalone lightbox script.

The optional Apache rate limiter in `deploy/libexec/` has local tests. Verify server configuration and enforcement separately before setting `APOD_RATE_LIMIT_ACTIVE=1`.

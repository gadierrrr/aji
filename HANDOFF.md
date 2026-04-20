# Handoff — Aji build continuation

You are picking up work on **Aji**, an English-first Puerto Rico travel
guide for international tourists. Repo: `/Users/gadiel/Desktop/aji`.

## Read these first, in order

1. `PLAN.md` — full architecture, schema DDL, file list, week-by-week
   schedule, security checklist. Authoritative.
2. `README.md` — how to boot locally.
3. `/Users/gadiel/Desktop/puertoricobeachfinder/` — sibling project whose
   conventions we mirror (procedural PHP, SQLite, HTMX, Tailwind,
   `inc/`+`components/`+`public/` layout). When in doubt about shape,
   grep there first; don't invent new patterns.

## Stack (do not drift)

- PHP 8.2+ procedural, no framework
- SQLite3 (the `SQLite3` extension, not PDO) with WAL mode
- HTMX 2.x + vanilla JS
- Tailwind 3.4.x (procedural build via `npm run build`)
- Lucide icons, inlined SVG
- MapLibre GL JS (not Mapbox SDK) for maps
- Google OAuth for auth (no magic links)
- Stripe Checkout one-time for payments

**Never** introduce: Composer frameworks (Laravel/Symfony), PDO, ORMs,
React/Vue/Next, Supabase, Docker. If you think you need one, stop and ask.

## Current state (Week 1 complete)

Already built and verified:

- Directory tree matching `PLAN.md`
- `bootstrap.php` + all `inc/*.php` core libs (db, session, CSRF, CSP
  nonce, validators, auth, env, error-handler, helpers, google-oauth)
- Migrations `0001_init.php` (users, access_grants) and
  `0002_taxonomy.php` (towns, categories — seeded with 9 towns + 8
  categories). Migration runner supports `up`, `--rollback=N`,
  `--status`, `--check`, `--dry-run`.
- Public pages: `/`, `/map` (placeholder), `/pricing`, `/account`
  (auth-gated), `/logout`, 404, `/poi/{slug}` rewrite stub.
- Google OAuth flow: `public/auth/google/{login,callback}.php`.
- Components: `header.php` (CSP nonce + HTMX CDN + CSRF meta injector),
  `nav.php`, `footer.php`.
- Build chain: `package.json`, `tailwind.config.js` (ocean/sand/coral
  palette, DM Sans/Serif), `tailwind-input.css`, `app.js` shell.
- Dev router: `scripts/dev-router.php`.

Boot verified: `/` → 200, `/pricing` → 200, `/account` → 302 redirect,
`/doesnotexist` → 404, CSP nonce + CSRF meta render correctly.

## How to run it

```bash
cd /Users/gadiel/Desktop/aji
npm install                    # first time only
npm run build                  # Tailwind + JS
php scripts/migrate.php        # apply pending migrations
php -S 127.0.0.1:8082 -t public scripts/dev-router.php
# second terminal:
npm run dev                    # Tailwind watch
```

## Conventions (match exactly; do not invent)

- Every public entrypoint starts with
  `require_once $_SERVER['DOCUMENT_ROOT'] . '/../bootstrap.php';`
- DB access only through `query()`, `queryOne()`, `execute()`,
  `lastInsertId()`. **No string-concatenated SQL ever.** Use positional
  `?` placeholders.
- All user input flows through `inc/validate.php` (`validate_int`,
  `validate_enum`, `validate_slug`, `validate_latlng`, `validate_str`)
  before any DB call.
- Mutating endpoints call `requireCsrf()` at the top.
- Auth-gated endpoints call `requireAuth()`. Paid-gated endpoints will
  call `requirePaid()` (Week 4).
- Inline `<script>` tags must carry `nonce="<?= h(cspNonce()) ?>"`. No
  `unsafe-inline` for scripts.
- Endpoints under `/api/*` check `isHtmx()` and return HTML partials
  when true, JSON otherwise.
- Components are PHP files in `components/` included with
  `require APP_ROOT . '/components/...'`. They expect context vars to
  already be set (e.g., `$poi`, `$user`). No function args.
- File naming: lowercase-hyphenated for components, snake_case or
  hyphenated for scripts.
- New migrations: next number is `0003_*.php`. Must export an array with
  `up` and `down` closures. Do not edit applied migrations — add new
  ones.
- PHP 8.2+ strict types at top of every file:
  `declare(strict_types=1);`.

## Next task: Week 2 — POI content + map

Goal: render 50 curated POIs on a MapLibre map with HTMX popups and
viewport-based loading. Full-text search via FTS5.

### Step 1 — Migration 0003 (pois + FTS5 + photos)

Create `migrations/0003_pois.php` with `up` + `down`. Schema per
`PLAN.md` "SQLite schema" section: `pois` table with all columns
(slug, name, category_id, town_id, lat, lng, summary, body_md,
price_level, typical_minutes, hours_json, phone, website,
google_place_id, parking_notes, safety_notes, cruise_friendly,
kid_friendly, indoor_ok, status, created_at, updated_at). Add
`idx_pois_bbox`, `idx_pois_town`, `idx_pois_category`. Add
`pois_fts` FTS5 virtual table with `porter unicode61` tokenizer, and
the three triggers to sync on INSERT/UPDATE/DELETE (ai, ad, au). Add
`photos` table with `idx_photos_poi`.

### Step 2 — Migration 0004 (seed_pins)

Research-only staging table per `PLAN.md`. Do not ship this data.

### Step 3 — Migration 0005 (collections + collection_items)

Per `PLAN.md`.

### Step 4 — Service layer

Create `inc/services/poi.php` (no namespace — keep procedural; prefix
functions `poi_*`):

```php
function poi_find_by_slug(string $slug): ?array
function poi_search(string $query, int $limit = 20): array       // FTS5 MATCH + bm25
function poi_by_bbox(float $minLng, float $minLat, float $maxLng, float $maxLat, int $zoom): array
function poi_nearby(float $lat, float $lng, int $radiusMeters, int $limit = 20): array
```

Return arrays include town + category joined. For `poi_by_bbox` at
zoom < 10, cluster by geohash prefix server-side (simple lat/lng
quantize is fine for now).

### Step 5 — API endpoints

- `public/api/pois/viewport.php` — `GET` with `bbox=minLng,minLat,maxLng,maxLat&zoom=N`.
  Validates via `validate_latlng` + `validate_int`. Returns JSON
  `{pins: [{id,slug,name,lat,lng,category}]}` for the map source,
  OR HTML partial (list) when `HX-Request`. Emits
  `Cache-Control: public, max-age=300, stale-while-revalidate=3600`.
- `public/api/pois/search.php` — `GET q=...`. HTMX returns
  `components/poi/search-results.php`, else JSON.
- `public/api/pois/detail.php` — `GET slug=...`. ETag from
  `updated_at`; 304 on match. HTMX returns
  `components/poi/detail.php`, else JSON.
- `public/api/pois/nearby.php` — `GET lat&lng&r=`.

### Step 6 — Map page

Rewrite `public/map.php` to embed MapLibre. Use MapTiler tiles (free
tier) via `env('MAPTILER_API_KEY')`; if missing, fall back to OSM
raster with an on-screen note. Initial view: Puerto Rico bbox
(-67.3, 17.9, -65.2, 18.6).

Create `public/assets/js/map.js`:
- On `moveend`, fetch `/api/pois/viewport.php?bbox=...&zoom=...`
  (debounced 250ms, abortable).
- Render pins as a GeoJSON source; click → HTMX request to
  `/api/pois/detail.php?slug=...` swapping into a side drawer.
- Cluster at zoom < 10 using MapLibre's built-in cluster config.

Add it to `package.json` `build:js` script.

### Step 7 — POI detail page

Create `components/poi/detail.php` (partial) + update `public/poi.php`
to call `poi_find_by_slug`, set ETag from `updated_at`, handle 304,
require `components/header.php` → poi/detail → footer.

### Step 8 — Seed data

Create `scripts/seed-demo-pois.php` — CLI that inserts ~20 real
San Juan POIs hand-written (Castillo San Felipe del Morro, La Factoría,
Kasalta, Piñones kioskos, etc.) so the map has something to render
before the scrape pipeline runs. Idempotent on slug.

### Verification gate for Week 2

- `php scripts/migrate.php` applies 0003–0005 cleanly.
- `php scripts/migrate.php --rollback=3 && php scripts/migrate.php` round-trips.
- `php scripts/seed-demo-pois.php` inserts 20 pois.
- Visiting `/map` renders MapLibre, pans to San Juan, shows 20 pins.
- Clicking a pin opens a detail drawer via HTMX.
- `/poi/castillo-san-felipe-del-morro` renders the full page with
  a 200 on first request and 304 on `If-None-Match` retry.
- `curl /api/pois/search.php?q=fort` returns JSON with El Morro.
- PHPStan level 8 passes (`vendor/bin/phpstan analyze` if installed).
- `php -l` clean on every new file.

## Guardrails

- **Ask before**: adding any Composer package, changing the stack,
  touching `.env` values, scraping live sites, or pushing to a remote.
- **Do not**: commit `data/*.db`, `.env`, or `node_modules`. The
  `.gitignore` already covers these — don't `git add -A` blindly; use
  explicit paths.
- **If a pattern isn't documented**: grep Beach Finder for the closest
  analog and follow its shape. When even that is ambiguous, pause and
  ask the user.
- **If a migration fails mid-run**: it wraps in a transaction — the
  runner rolls back. Fix the migration file, re-run. Never edit an
  already-applied migration.
- Keep diffs focused. A bug fix is not an invitation to refactor
  adjacent code. No speculative abstractions.
- Test locally before declaring work done; `curl` the endpoints.

## Open questions for the user (surface before Week 2 ends)

1. Scrape vs. clean-room seed for the 300-POI dataset? (`PLAN.md` §Legal
   posture). We need this decided before the real scrape scripts run.
2. Named local curator — who? Content debt is the critical path.
3. MapTiler vs. self-hosted PMTiles for vector tiles at launch?

## Weeks 3–6 (preview; do not start until Week 2 verified)

- Week 3: itinerary generator + cruise-day preset (`inc/services/itinerary.php`,
  `routing.php`, `hours.php`; OSRM drive-time matrix with cache).
- Week 4: Stripe checkout + webhook with replay protection;
  `inc/services/access.php`, `inc/jwt.php`, `requirePaid()`.
- Week 5: PWA service worker (3 cache layers), region bundles, rate
  limiter table + `/api/*` enforcement, admin panel + TOTP.
- Week 6: content push to 300 POIs, SEO, legal review, load test,
  security audit (audit-sql.php, lint-csp.php), soft launch.

Full details in `PLAN.md`.

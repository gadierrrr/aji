# Aji — English-first Puerto Rico Travel Guide

## Context

Mapaturisteopr.com sells a curated Google Maps layer of ~2,967 Puerto Rico
pins for a **$55 one-time lifetime fee** to a primarily Puerto Rican domestic
audience. It is Spanish-only, has weak discovery UX (no itineraries, no POI
content depth, no offline), and leaves the ~5M/year English-speaking tourist
market (mainland US + cruise passengers) unserved.

We ship an English-first competitor for international visitors. Core bet:
the winning product is not "bigger map" — it's **curated itineraries + rich
POI content + offline + native English voice**, wrapped around a smaller,
tighter set of pins seeded from the incumbent's data and then human-curated
down.

Outcome target: launch an MVP in 4–6 weeks covering San Juan + El Yunque +
Rincón/west + Vieques/Culebra, priced at **$19 single-trip / $55 lifetime**,
with a measurable wedge on cruise-day itineraries.

## Legal posture (read before executing)

Scraping the incumbent carries real risk:
- Their ToS almost certainly prohibits automated access and redistribution.
- Raw factual data (name, coords) is not copyrightable (Feist), but the
  **selection and arrangement of the curated set is** — copying all 2,967
  pins is likely infringement of their compilation copyright.
- Risk mitigation in this plan: (1) treat scraped pins as a **research seed
  list**, not the shipped dataset; (2) verify every pin against public
  sources (Google Places, OSM, Instagram) before publishing; (3) cut the
  list hard (~10–20% retention) and add our own pins so our selection is
  materially different; (4) rewrite all descriptions from scratch — never
  copy their text; (5) do not ship until legal review confirms posture.
- Safer alternative: skip scrape, seed from Google Places + TripAdvisor +
  Reddit + a local curator. Flag this for explicit user decision before
  coding.

## Positioning & wedge

- **Their user:** PR local who already knows the island.
- **Our user:** First-time visitor, 3–7 days, rental car or cruise day, no
  Spanish, risk-averse.
- **Framing:** "Confident Puerto Rico in 5 days" — itineraries first, map
  second.

Wedge features: (1) itinerary builder, (2) cruise-day mode, (3) rich POI
content, (4) real offline PWA, (5) named local curator on camera, (6)
affiliate revenue on POI pages.

## MVP scope (4–6 weeks)

- Regions: Old San Juan + metro, El Yunque + east, Rincón + west,
  Vieques/Culebra ferry logistics.
- ~300 curated POIs (not 2,967). Quality over breadth is the thesis.
- Features: map view, category/town filters, POI detail pages, itinerary
  builder, cruise-day preset, offline PWA, one-time paywall, Google OAuth
  auth, user "my trip" collections.
- Out of scope: native apps, UGC submissions, reviews/ratings, i18n beyond
  English, in-app booking.

---

## Stack (replaces prior Next.js/Supabase/Mapbox-SDK section)

Mirror the **PuertoRicoBeachFinder** stack exactly. See
`/Users/gadiel/Desktop/puertoricobeachfinder/CLAUDE.md`, `AGENTS.md`,
`DESIGN-SYSTEM.md` for canonical conventions.

- **Backend:** PHP 8.2+, procedural, no framework. `bootstrap.php` at repo
  root defines `APP_ROOT` + `PUBLIC_ROOT`. Every public entrypoint begins
  `require_once $_SERVER['DOCUMENT_ROOT'] . '/../bootstrap.php';`
- **Database:** SQLite3 (the `SQLite3` extension, not PDO) with WAL mode,
  `busy_timeout=5000`, `foreign_keys=ON`. One writer, many readers.
- **Frontend:** HTMX 2.x + vanilla JS. Endpoints check `HX-Request` and
  return HTML partials; otherwise JSON.
- **CSS:** Tailwind 3.4.x compiled to `public/assets/css/tailwind.min.css`
  plus 19-partial bundle to `public/assets/css/styles.css` (mirrors BF's
  pattern). Dark mode via `[data-theme="dark"]`.
- **Icons:** Lucide, inlined as SVG in PHP components (not a runtime JS
  library).
- **Maps:** MapLibre GL JS (open-source, no Mapbox token required for
  self-hosted raster tiles; swap to Mapbox later if vector styling demands
  it). Tiles from MapTiler or self-hosted PMTiles.
- **Auth:** Google OAuth 2.0 only (no magic links in MVP — simpler,
  fewer email deliverability headaches). Mirror `public/auth/google/`
  pattern from BF.
- **Payments:** Stripe Checkout (one-time). API version pinned in env.
  Prices in cents.
- **Build:** `npm run build` = tailwind + partial concat + terser. Matches
  BF's package.json scripts block.
- **Deploy:** Single VPS, Nginx + PHP-FPM. SQLite file outside docroot.
  Backups via `scripts/backup-db.sh` (rsync to offsite).

### Improvements over Beach Finder (explicit design requirements)

**Security**
1. **CSP with nonces.** `inc/security_headers.php` issues a per-request
   nonce; all inline `<script>` tags in components use `nonce="<?= CSP_NONCE ?>"`.
   No `unsafe-inline`, no `unsafe-eval`. Lint rule in `scripts/lint-csp.php`
   fails CI if an inline `<script>` lacks a nonce.
2. **CSRF on every mutation**, not just auth. Any POST/PUT/DELETE calls
   `requireCsrf()` at handler entry. HTMX requests send
   `hx-headers='{"X-CSRF-Token": "..."}'` populated by a meta tag.
3. **Prepared statements everywhere.** `inc/db.php` exports `query()`,
   `queryOne()`, `execute()`; direct `$db->exec()` with interpolated
   strings is banned. `scripts/audit-sql.php` greps for string-concatenated
   SQL and exits non-zero if found; wired into CI.
4. **Rate limiting on `/api/*`.** SQLite-backed token bucket in
   `inc/rate_limiter.php`: table `rate_buckets(key, tokens, updated_at)`.
   Key = `{ip}:{endpoint}` for anon, `{user_id}:{endpoint}` for logged in.
5. **Signed access tokens** for paid-map gating. On purchase, mint a JWT
   (HS256, 24h TTL) with `sub=user_id`, `scope=paid`, `exp`. Short-lived;
   refresh on each authenticated request server-side. Do not gate on
   session alone.
6. **Stripe webhook verification.** Verify signature with
   `Stripe\Webhook::constructEvent()`. Replay protection via
   `stripe_events(event_id PRIMARY KEY, received_at)` — ignore duplicates.
7. **Input validation layer.** `inc/validate.php` — typed allowlists:
   `validate_int($v, min, max)`, `validate_enum($v, $allowed)`,
   `validate_slug($v)`, `validate_latlng($lat, $lng)`. Called before any
   DB read that consumes user input.
8. **Secrets via `.env` only.** Pre-commit hook in
   `.pre-commit-config.yaml` runs `gitleaks` on staged files.
9. **Admin panel** at `/admin/*` gated by IP allowlist (Nginx
   `allow`/`deny`) **plus** TOTP 2FA (`inc/totp.php`, uses
   `spomky-labs/otphp` composer package — single dependency).

**Efficiency**
1. **SQLite FTS5** for POI search. Virtual table `pois_fts(name, summary,
   tags)` kept in sync via triggers. Query with `MATCH` + bm25 ranking.
2. **HTTP caching.** POI detail pages emit `ETag` from `updated_at`;
   handlers return 304 on `If-None-Match`. Map JSON endpoint sends
   `Cache-Control: public, max-age=300, stale-while-revalidate=3600`.
3. **Critical CSS inlined** in `components/header.php` (the above-the-fold
   landing + map shell — ~6KB). Rest loaded `media="print"
   onload="this.media='all'"`.
4. **Viewport-based pin loading.** `/api/pois/viewport.php` takes
   `bbox=minLng,minLat,maxLng,maxLat&zoom=N` and returns only visible
   pins. At zoom < 10, cluster server-side via geohash prefix.
5. **Image pipeline.** `scripts/process-images.php` produces WebP + AVIF
   at `640/1024/1920` widths; writes `<picture>` metadata JSON with
   intrinsic width/height. Components use `<picture>` + `loading="lazy"`
   + `decoding="async"` + baked-in `width`/`height`.
6. **Offline PWA.** Service worker `public/sw.js` with three cache layers:
   (a) app shell (HTML skeleton + CSS + JS + Lucide SVG sprite);
   (b) per-region tile bundle (PMTiles file, cached on "download region"
   tap); (c) per-region POI content bundle (JSON with detail pages +
   WebP hero images).
7. **Query budget.** `inc/db.php` increments a counter per `query()`;
   `bootstrap.php` in dev logs a warning when >20 queries per request.
   `scripts/n-plus-one-detect.php` instruments tests to flag repeated
   identical prepared statements.

**Code quality**
1. **Tiny typed service layer.** `inc/services/*.php` — each file is a
   namespaced set of typed functions (`namespace Aji\PoiService;`) with
   PHPStan-enforced return types. Pages/endpoints call services; services
   call `inc/db.php`. Keeps procedural style while gaining testability
   via function-level mocking in Pest.
2. **PHPStan level 8 + Psalm** in CI. `phpstan.neon`, `psalm.xml` at
   repo root.
3. **Pest tests** in `tests/` — `Feature/` for HTTP endpoint integration
   (boots PHP built-in server against a throwaway SQLite file),
   `Unit/` for `inc/services/itinerary.php` and `inc/services/routing.php`.
4. **Down-migrations.** Each migration is a class `migrations/NNN_*.php`
   with `up()` and `down()` methods. Runner `scripts/migrate.php` supports
   `--rollback=N` and tracks applied state in `schema_migrations`.

---

## Directory layout

```
/
├── bootstrap.php                      # APP_ROOT, PUBLIC_ROOT, load .env, security headers, session cfg
├── .env.example
├── .pre-commit-config.yaml            # gitleaks secret scan
├── composer.json                      # stripe-php, spomky-labs/otphp, firebase/php-jwt
├── package.json                       # tailwind, terser (mirrors BF)
├── tailwind.config.js
├── phpstan.neon
├── psalm.xml
├── CLAUDE.md AGENTS.md DESIGN-SYSTEM.md
├── data/
│   └── aji.db                         # SQLite (outside docroot)
├── inc/
│   ├── db.php                         # getDB(), query(), queryOne(), execute(), queryBudget
│   ├── session.php                    # httponly, samesite=Lax, secure, strict mode
│   ├── helpers.php                    # h(), jsonResponse(), redirect(), isHtmx(), uuid(), slugify()
│   ├── csrf.php                       # csrfToken(), csrfField(), requireCsrf()
│   ├── security_headers.php           # CSP with nonce, HSTS, X-Frame-Options, Referrer-Policy
│   ├── rate_limiter.php               # SQLite token bucket; consume($key, $cost, $rate, $burst)
│   ├── validate.php                   # validate_int/enum/slug/latlng/email, returns typed value or throws
│   ├── auth.php                       # currentUser(), requireAuth(), requirePaid()
│   ├── google-oauth.php               # oauth url, state, token exchange
│   ├── jwt.php                        # mintAccessToken($userId, $scope), verifyAccessToken($jwt)
│   ├── env.php                        # loadEnv(), envRequire($key)
│   ├── error-handler.php
│   ├── stripe.php                     # stripeClient(), verifyWebhookSignature()
│   ├── pwa.php                        # region bundle builder for offline
│   └── services/
│       ├── poi.php                    # findBySlug, search, byBbox, nearby
│       ├── itinerary.php              # generate($userId, $prefs)
│       ├── routing.php                # driveTimeMatrix($points), tsp($points, $start)
│       ├── collection.php             # addPoi, removePoi, listByUser
│       ├── access.php                 # hasPaid($userId), grantAccess($userId, $tier)
│       └── hours.php                  # isOpenAt($poi, $dateTime), nextOpenWindow
├── components/
│   ├── header.php                     # meta + styles + CSP nonce + nav
│   ├── footer.php
│   ├── nav.php
│   ├── map/
│   │   ├── container.php              # MapLibre init, data-attrs for tile URL + bbox
│   │   └── marker-popup.php           # HTMX-swapped popup partial
│   ├── poi/
│   │   ├── card.php                   # grid card, <picture>, badges
│   │   ├── detail.php                 # full page body
│   │   ├── hours.php
│   │   ├── parking.php
│   │   └── safety.php
│   ├── itinerary/
│   │   ├── form.php                   # days/interests/pace/region
│   │   ├── day-plan.php               # timeline of stops
│   │   └── stop-card.php
│   ├── cruise/
│   │   ├── form.php                   # pier + arrival + all-aboard
│   │   └── plan.php
│   ├── filters.php
│   ├── paywall-modal.php
│   ├── breadcrumbs.php
│   ├── seo-schemas.php                # JSON-LD
│   └── pwa-install.php
├── public/                            # DOCROOT
│   ├── index.php                      # front controller (routes to pages)
│   ├── map.php                        # main map page
│   ├── poi.php                        # /poi/{slug} via rewrite
│   ├── itinerary.php
│   ├── cruise.php
│   ├── account.php
│   ├── pricing.php
│   ├── checkout-success.php
│   ├── legal/{terms,privacy}.php
│   ├── auth/
│   │   └── google/
│   │       ├── login.php              # generate state, redirect
│   │       └── callback.php           # verify state, exchange, upsert user, set session
│   ├── api/
│   │   ├── pois/
│   │   │   ├── viewport.php           # GET bbox+zoom → clustered JSON or HTML popups
│   │   │   ├── search.php             # GET q → FTS5 results; HTMX list or JSON
│   │   │   ├── detail.php             # GET slug → HTML partial or JSON
│   │   │   └── nearby.php             # GET lat,lng,r → sorted list
│   │   ├── itinerary/
│   │   │   ├── generate.php           # POST prefs → full plan (HTML or JSON)
│   │   │   ├── save.php               # POST plan → itineraries row
│   │   │   └── day.php                # GET by id+day_index → HTML
│   │   ├── cruise/
│   │   │   └── generate.php           # POST {pier, arrival, all_aboard} → HTML plan
│   │   ├── collections/
│   │   │   ├── toggle.php             # POST poi_id → add/remove from "My trip"
│   │   │   └── list.php               # GET → HTML grid
│   │   ├── checkout/
│   │   │   └── create.php             # POST tier → Stripe Checkout Session URL
│   │   ├── pwa/
│   │   │   └── region-bundle.php      # GET region → ZIP of POI JSON + images manifest
│   │   └── webhooks/
│   │       └── stripe.php             # POST signed events
│   ├── admin/
│   │   ├── index.php                  # dashboard (IP allowlist via Nginx + TOTP)
│   │   ├── pois.php                   # curation queue
│   │   ├── seeds.php                  # seed_pins review
│   │   ├── users.php
│   │   └── 2fa.php                    # TOTP enroll + verify
│   ├── sw.js                          # service worker (three cache layers)
│   ├── manifest.webmanifest
│   ├── robots.txt
│   ├── sitemap.xml.php                # dynamic
│   └── assets/
│       ├── css/
│       │   ├── tailwind-input.css
│       │   ├── tailwind.min.css       # built
│       │   ├── partials/              # _variables, _base, _map, _poi, _itinerary, _cruise, ...
│       │   └── styles.css             # built from partials
│       ├── js/
│       │   ├── app.js                 # HTMX boot, CSRF injection, SW register
│       │   ├── map.js                 # MapLibre wiring, viewport pin fetch
│       │   ├── itinerary.js           # drag-reorder stops
│       │   ├── pwa.js                 # region download + cache mgmt
│       │   └── *.min.js               # terser outputs
│       ├── icons/
│       └── images/
├── migrations/
│   ├── 0001_init.php                  # users, access_grants, sessions
│   ├── 0002_taxonomy.php              # towns, categories
│   ├── 0003_pois.php                  # pois + photos + pois_fts
│   ├── 0004_seeds.php                 # seed_pins (scrape staging)
│   ├── 0005_collections.php           # user trip lists
│   ├── 0006_itineraries.php           # saved plans
│   ├── 0007_stripe.php                # stripe_events (replay protection)
│   ├── 0008_rate_buckets.php
│   ├── 0009_admin_2fa.php
│   └── 0010_audit_log.php
├── scripts/
│   ├── migrate.php                    # up / --rollback=N / --check / --dry-run
│   ├── init-db.php
│   ├── scrape-incumbent.php           # seed_pins loader (research-only, gitignored output)
│   ├── enrich-google-places.php       # seed_pins → canonical fields from Places API
│   ├── enrich-osm.php                 # OSM fallback for places missing from Google
│   ├── curate.php                     # CLI review queue (keep/drop/merge)
│   ├── process-images.php             # WebP/AVIF + srcset metadata
│   ├── build-region-bundles.php       # precompute PWA offline bundles per region
│   ├── build-css.sh                   # concat partials → styles.css
│   ├── audit-sql.php                  # grep string-concat SQL; exit !=0 on hit
│   ├── lint-csp.php                   # no inline <script> without nonce
│   ├── backup-db.sh                   # litestream OR rsync snapshot
│   ├── backup-offsite.sh
│   └── dev-router.php                 # built-in PHP server router
├── tests/
│   ├── Pest.php
│   ├── Feature/
│   │   ├── AuthTest.php
│   │   ├── CheckoutTest.php           # mock Stripe, assert access grant
│   │   ├── WebhookReplayTest.php
│   │   ├── PoisViewportTest.php
│   │   └── ItineraryEndpointTest.php
│   └── Unit/
│       ├── ItineraryGeneratorTest.php
│       ├── RoutingTest.php
│       ├── HoursTest.php
│       └── ValidateTest.php
└── deploy/
    ├── nginx.conf                     # admin IP allowlist, CSP enforcement, static gzip/brotli
    └── systemd/
        └── aji-backup.timer
```

---

## SQLite schema (DDL)

```sql
-- migrations/0001_init.php up():
CREATE TABLE users (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  email        TEXT UNIQUE NOT NULL,
  google_sub   TEXT UNIQUE,
  name         TEXT,
  avatar_url   TEXT,
  is_admin     INTEGER NOT NULL DEFAULT 0,
  totp_secret  TEXT,                         -- admin 2FA
  created_at   INTEGER NOT NULL,
  last_login_at INTEGER
);

CREATE TABLE access_grants (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  tier        TEXT NOT NULL CHECK (tier IN ('trip','lifetime')),
  source      TEXT NOT NULL,                  -- 'stripe','gift','comp'
  stripe_session_id TEXT UNIQUE,
  amount_cents INTEGER NOT NULL,
  granted_at  INTEGER NOT NULL,
  expires_at  INTEGER,                        -- null for lifetime; unix ts for trip (default +120 days)
  revoked_at  INTEGER
);
CREATE INDEX idx_access_user ON access_grants(user_id, revoked_at, expires_at);

-- migrations/0002_taxonomy.php:
CREATE TABLE towns (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  slug TEXT UNIQUE NOT NULL,
  name TEXT NOT NULL,
  region TEXT NOT NULL CHECK (region IN ('metro','east','west','south','central','islands')),
  lat REAL NOT NULL, lng REAL NOT NULL
);

CREATE TABLE categories (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  slug TEXT UNIQUE NOT NULL,
  name TEXT NOT NULL,
  icon TEXT NOT NULL,                         -- Lucide icon name
  sort INTEGER NOT NULL DEFAULT 100
);

-- migrations/0003_pois.php:
CREATE TABLE pois (
  id             INTEGER PRIMARY KEY AUTOINCREMENT,
  slug           TEXT UNIQUE NOT NULL,
  name           TEXT NOT NULL,
  category_id    INTEGER NOT NULL REFERENCES categories(id),
  town_id        INTEGER NOT NULL REFERENCES towns(id),
  lat REAL NOT NULL, lng REAL NOT NULL,
  summary        TEXT NOT NULL,               -- 2-3 sentence "why it's worth it"
  body_md        TEXT NOT NULL,               -- full markdown (parking, crowd, tips)
  price_level    INTEGER CHECK (price_level BETWEEN 0 AND 4),
  typical_minutes INTEGER,                    -- dwell time estimate, for itinerary
  hours_json     TEXT,                        -- JSON: [{dow,open,close}, ...]
  phone          TEXT,
  website        TEXT,
  google_place_id TEXT UNIQUE,
  parking_notes  TEXT,
  safety_notes   TEXT,
  cruise_friendly INTEGER NOT NULL DEFAULT 0, -- 0/1
  kid_friendly    INTEGER NOT NULL DEFAULT 0,
  indoor_ok       INTEGER NOT NULL DEFAULT 0, -- rainy day
  status         TEXT NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','published','archived')),
  created_at INTEGER NOT NULL,
  updated_at INTEGER NOT NULL
);
CREATE INDEX idx_pois_bbox ON pois(lat, lng) WHERE status='published';
CREATE INDEX idx_pois_town ON pois(town_id, status);
CREATE INDEX idx_pois_category ON pois(category_id, status);

CREATE VIRTUAL TABLE pois_fts USING fts5(
  name, summary, body_md, tags,
  content='pois', content_rowid='id',
  tokenize='porter unicode61'
);
-- + triggers to keep pois_fts in sync on INSERT/UPDATE/DELETE

CREATE TABLE photos (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  poi_id INTEGER NOT NULL REFERENCES pois(id) ON DELETE CASCADE,
  path TEXT NOT NULL,            -- public/images/pois/slug-1.webp
  width INTEGER NOT NULL, height INTEGER NOT NULL,
  alt TEXT NOT NULL,
  credit TEXT,
  sort INTEGER NOT NULL DEFAULT 100,
  is_hero INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX idx_photos_poi ON photos(poi_id, sort);

-- migrations/0004_seeds.php (research-only, never shipped):
CREATE TABLE seed_pins (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  source TEXT NOT NULL,                       -- 'mapaturisteopr','reddit','tripadvisor'
  source_name TEXT NOT NULL,
  source_category TEXT,
  lat REAL NOT NULL, lng REAL NOT NULL,
  scraped_at INTEGER NOT NULL,
  disposition TEXT DEFAULT 'pending' CHECK (disposition IN ('pending','kept','dropped','merged','duplicate')),
  poi_id INTEGER REFERENCES pois(id),         -- set if promoted
  notes TEXT
);

-- migrations/0005_collections.php:
CREATE TABLE collections (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  name TEXT NOT NULL,
  created_at INTEGER NOT NULL,
  UNIQUE(user_id, name)
);
CREATE TABLE collection_items (
  collection_id INTEGER NOT NULL REFERENCES collections(id) ON DELETE CASCADE,
  poi_id INTEGER NOT NULL REFERENCES pois(id) ON DELETE CASCADE,
  added_at INTEGER NOT NULL,
  PRIMARY KEY (collection_id, poi_id)
);

-- migrations/0006_itineraries.php:
CREATE TABLE itineraries (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  title TEXT NOT NULL,
  kind TEXT NOT NULL CHECK (kind IN ('multi_day','cruise_day')),
  prefs_json TEXT NOT NULL,                   -- {days, interests[], pace, region, start_lodging}
  plan_json  TEXT NOT NULL,                   -- canonical plan; editable
  created_at INTEGER NOT NULL,
  updated_at INTEGER NOT NULL
);
CREATE INDEX idx_itin_user ON itineraries(user_id, updated_at);

-- migrations/0007_stripe.php:
CREATE TABLE stripe_events (
  event_id TEXT PRIMARY KEY,                  -- idempotency
  type TEXT NOT NULL,
  payload_json TEXT NOT NULL,
  received_at INTEGER NOT NULL,
  processed_at INTEGER
);

-- migrations/0008_rate_buckets.php:
CREATE TABLE rate_buckets (
  key TEXT PRIMARY KEY,                       -- '{ip}:{endpoint}' or 'u{uid}:{endpoint}'
  tokens REAL NOT NULL,
  updated_at INTEGER NOT NULL
);

-- migrations/0010_audit_log.php:
CREATE TABLE audit_log (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  actor_user_id INTEGER REFERENCES users(id),
  action TEXT NOT NULL,                       -- 'poi.publish', 'user.grant', 'auth.admin_login'
  target_type TEXT, target_id INTEGER,
  meta_json TEXT,
  ip TEXT, ua TEXT,
  at INTEGER NOT NULL
);
```

---

## Data pipeline (CLI scripts)

**Stage 1 — `scripts/scrape-incumbent.php`** *(research-only; output gitignored)*

```
Usage: php scripts/scrape-incumbent.php --kml=path/to/incumbent.kml
- Parses KML (not DOM-scraped from live site). User obtains the KML via
  lawful means (their Google My Maps export, if accessible from purchased
  session).
- Inserts into seed_pins with source='mapaturisteopr', disposition='pending'.
- Idempotent on (source, source_name, round(lat,5), round(lng,5)).
```

**Stage 2 — `scripts/enrich-google-places.php`**

```
For each seed_pins row with disposition='pending' and no poi_id:
  1. Places Nearby Search (lat,lng, 50m) to find canonical place.
  2. Place Details: name, formatted_address, opening_hours, website,
     phone, price_level, photos (reference tokens).
  3. Write to pois table with status='draft', category_id from heuristic
     mapping of source_category, hours_json normalized.
  4. Update seed_pins.poi_id.
Rate-limited to 10 req/s, logs cost to stderr.
```

**Stage 3 — `scripts/enrich-osm.php`** *(fallback when Google returns no match)*

```
Overpass API query within 100m; used for trails, playas, miradores.
```

**Stage 4 — `scripts/curate.php`** *(interactive terminal UI)*

```
For each draft POI:
  [k]eep / [d]rop / [m]erge-with-slug / [e]dit summary / [s]kip
On keep: prompt for summary (2-3 sentences), parking, safety, cruise_friendly,
         kid_friendly, typical_minutes. Sets status='published'.
Target: accept ~10-20% of seeds; add 100+ net-new POIs manually.
```

**Stage 5 — `scripts/process-images.php`**

```
Input: public/images/pois/raw/slug-*.jpg (curator drops originals here).
Output: webp + avif at 640, 1024, 1920 widths; photos table rows with
dimensions. Strips EXIF. Max 1920 longest edge.
```

---

## Auth (Google OAuth only)

Mirror `public/auth/google/{login,callback}.php` from Beach Finder.

`public/auth/google/callback.php` (pseudocode):
```php
require_once $_SERVER['DOCUMENT_ROOT'] . '/../bootstrap.php';
$state = $_GET['state'] ?? '';
if (!hash_equals($_SESSION['google_oauth_state'] ?? '', $state)) fail();
unset($_SESSION['google_oauth_state']);
$tokens = exchangeCodeForToken($_GET['code']);
$profile = fetchGoogleUserInfo($tokens['access_token']);
$user = Aji\UserService\findOrCreateByGoogle($profile); // by google_sub or email
session_regenerate_id(true);
$_SESSION['user_id'] = $user['id'];
redirect($_SESSION['post_login_redirect'] ?? '/map');
```

---

## Stripe one-time checkout

### Create session — `public/api/checkout/create.php`

```php
requireAuth(); requireCsrf();
$tier = validate_enum($_POST['tier'], ['trip','lifetime']);
$priceId = $tier === 'trip' ? env('STRIPE_PRICE_TRIP') : env('STRIPE_PRICE_LIFETIME');
$session = $stripe->checkout->sessions->create([
  'mode' => 'payment',
  'payment_method_types' => ['card'],
  'line_items' => [['price' => $priceId, 'quantity' => 1]],
  'customer_email' => $user['email'],
  'client_reference_id' => (string)$user['id'],
  'metadata' => ['user_id' => $user['id'], 'tier' => $tier],
  'success_url' => env('APP_URL') . '/checkout-success?sid={CHECKOUT_SESSION_ID}',
  'cancel_url'  => env('APP_URL') . '/pricing',
  'payment_intent_data' => ['metadata' => ['user_id' => $user['id'], 'tier' => $tier]],
]);
jsonResponse(['url' => $session->url]);
```

### Webhook — `public/api/webhooks/stripe.php`

```php
// No session, no CSRF (machine-to-machine).
$payload = file_get_contents('php://input');
$sig = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
try {
  $event = \Stripe\Webhook::constructEvent($payload, $sig, env('STRIPE_WEBHOOK_SECRET'));
} catch (\Throwable $e) { http_response_code(400); exit; }

// Replay protection (idempotency):
$inserted = execute(
  'INSERT OR IGNORE INTO stripe_events(event_id,type,payload_json,received_at) VALUES(?,?,?,?)',
  [$event->id, $event->type, json_encode($event->data->object), time()]
);
if (!$inserted) { http_response_code(200); exit; } // already processed

if ($event->type === 'checkout.session.completed') {
  $s = $event->data->object;
  $userId = (int)$s->metadata->user_id;
  $tier   = $s->metadata->tier;
  Aji\AccessService\grant(
    userId: $userId, tier: $tier, sessionId: $s->id,
    amountCents: $s->amount_total,
    expiresAt: $tier === 'trip' ? time() + 120*86400 : null
  );
}

execute('UPDATE stripe_events SET processed_at=? WHERE event_id=?', [time(), $event->id]);
http_response_code(200);
```

### Gating — `inc/auth.php::requirePaid()`

```php
function requirePaid(): array {
  $user = requireAuth();
  if (!Aji\AccessService\hasActiveGrant($user['id'])) {
    // Return a signed JWT check path instead of session-only:
    $jwt = $_COOKIE['aji_access'] ?? '';
    if (!verifyAccessToken($jwt, $user['id'])) {
      showPaywall(); exit;
    }
  }
  return $user;
}
```

On successful grant, set `aji_access` cookie = `mintAccessToken($userId,'paid', 24*3600)`.
Refreshed on any request that passes `hasActiveGrant`.

---

## Itinerary generator

`inc/services/itinerary.php::generate(int $userId, array $prefs): array`

**Input `$prefs`:**
```
{
  kind: 'multi_day',
  days: 3,
  region: 'metro' | 'east' | 'west' | 'islands',
  interests: ['food','beaches','history','nature','nightlife'],
  pace: 'relaxed'|'balanced'|'packed',
  start_lodging: {lat, lng} | null
}
```

**Algorithm:**
1. **Candidate set.** Pull published POIs in region where
   `category ∈ interests`; score each:
   `score = 0.5*popularity + 0.3*interest_match + 0.2*diversity_bonus`.
   Popularity = log(photos_count + saved_count + 1).
2. **Per-day budget.** `pace` maps to minutes: relaxed=360, balanced=480,
   packed=600. Reserve 90 min for lunch window.
3. **Day anchoring.** Pick highest-scoring POI per day as anchor; others
   chosen by proximity (Haversine ≤ drive_radius) and category diversity
   (penalize >2 of same category).
4. **Drive times.** `routing.php::driveTimeMatrix($points)` uses OSRM
   public API (or self-hosted) with 24h cache keyed on rounded coords.
   Fallback to Haversine × 1.4 × 1/35mph if OSRM fails.
5. **TSP approximation.** Nearest-neighbor from day anchor → 2-opt swap
   pass (≤20 nodes, O(n²) fine).
6. **Hours check.** For each stop in order, compute arrival time =
   start_of_day + cumulative(dwell + drive). If `!isOpenAt(poi, arrival)`,
   swap with next candidate; if none, drop and refill from candidate set.
7. **Meal insertion.** Insert a "lunch" pseudo-stop at the candidate food
   POI nearest the planned path between noon and 2pm.
8. **Return canonical plan:**
   ```
   { days: [ { index, stops: [ { poi_id, arrival, depart, drive_from_prev_min, notes } ] } ] }
   ```

---

## Cruise-day preset

`inc/services/itinerary.php::generateCruise(array $prefs): array`

**Input:**
```
{ pier: 'pan_american'|'old_san_juan', arrival: 'HH:MM', all_aboard: 'HH:MM',
  interests: [...] }
```

**Algorithm:**
1. Hard constraint: last POI depart time ≤ `all_aboard - 45 min`
   (buffer for pier return + security).
2. Hard constraint: all stops within `drive_radius_min` of pier
   (Pan American: 30 min; Old San Juan pier: 20 min, walkable preferred).
3. Filter candidates to `cruise_friendly=1`.
4. Apply multi-day algorithm with `days=1`, anchored at pier coordinates.
5. Inject a guaranteed "lunch near pier" stop if total plan ≥ 4 hours.
6. Add returns-to-pier directions as the final "stop" with
   `kind='return'`.

Output rendered by `components/cruise/plan.php` as a single-column timeline.

---

## PWA offline strategy

### `public/sw.js` (service worker)

Three cache names, three strategies:

1. **`aji-shell-v{N}`** — cache-first:
   - `/`, `/map`, `/itinerary`, `/cruise`, `/pricing`
   - `/assets/css/styles.css`, `tailwind.min.css`
   - `/assets/js/app.min.js`, `map.min.js`
   - `/assets/icons/lucide-sprite.svg`
   - `/manifest.webmanifest`

2. **`aji-region-{slug}-v{N}`** — explicit cache on user tap:
   - `/api/pwa/region-bundle.php?region=metro` returns a ZIP containing:
     - `pois.json` (full detail + hours + photos metadata for region)
     - `tiles.pmtiles` (vector tiles cropped to region bbox)
     - `images/` (hero WebP for each POI)
   - Service worker unpacks (via client-side `fflate`) and stores files
     in Cache Storage + the PMTiles blob in IndexedDB.

3. **`aji-runtime-v{N}`** — stale-while-revalidate:
   - `/api/pois/viewport.php*` and `/api/pois/detail.php*`
   - `Cache-Control: max-age=300, stale-while-revalidate=86400`

**Region bundle builder (`scripts/build-region-bundles.php`)** runs in CI
after content changes; outputs to `public/bundles/region-{slug}-v{N}.zip`.
Served with long max-age + content-hashed filename.

**Map tiles:** MapLibre configured with PMTiles protocol; source URL
points to a local blob URL when offline, remote CDN when online.

---

## Security checklist (mapped to files)

| Requirement | File(s) |
|---|---|
| CSP nonce on inline scripts | `inc/security_headers.php`, every `components/**/*.php` inline `<script>` |
| CSP lint in CI | `scripts/lint-csp.php`, `.github/workflows/ci.yml` |
| CSRF on mutations | `inc/csrf.php::requireCsrf()` called in every `public/api/**/*.php` POST handler |
| Prepared statements only | `inc/db.php` (only exported API); `scripts/audit-sql.php` |
| Rate limiting | `inc/rate_limiter.php`; called in `bootstrap.php` for `/api/*` requests |
| Signed paid tokens | `inc/jwt.php`, `inc/auth.php::requirePaid()` |
| Stripe signature verify + replay | `public/api/webhooks/stripe.php`, `stripe_events` table |
| Input validation | `inc/validate.php`; any endpoint reading `$_GET`/`$_POST` calls validators |
| Secret scanning | `.pre-commit-config.yaml` (gitleaks) |
| Admin 2FA | `inc/totp.php`, `public/admin/2fa.php`; `deploy/nginx.conf` IP allowlist |
| Session hardening | `inc/session.php` (httponly, secure, SameSite=Lax, strict_mode, regen on login) |
| HSTS / frame-options / referrer-policy | `inc/security_headers.php` |
| Upload MIME verification | `scripts/process-images.php` (magic bytes before conversion) |

---

## Week-by-week schedule (6 weeks to MVP)

**Week 1 — Foundations**
- Repo scaffold: directories, `bootstrap.php`, `inc/db.php`, `inc/env.php`,
  `inc/session.php`, `inc/security_headers.php`, `inc/csrf.php`.
- Migrations 0001–0003 + runner with `up()/down()`.
- package.json + tailwind.config.js + build scripts (lift from BF).
- Google OAuth end-to-end (login, callback, logout, session).
- `public/index.php` front controller; landing + map placeholder pages.
- Gate: `npm run build` clean; PHPStan level 8 passes on empty project.

**Week 2 — POI content + map**
- Migrations 0004–0005; seed_pins + collections.
- `scripts/scrape-incumbent.php` (KML parser), `enrich-google-places.php`.
- `inc/services/poi.php`, `public/api/pois/viewport.php` (bbox+zoom),
  `pois_fts` + `/api/pois/search.php`.
- `public/map.php` with MapLibre + HTMX popup swaps.
- `public/poi.php` detail page with ETag caching.
- `scripts/process-images.php`; `<picture>` srcset in components.
- Gate: 50 curated POIs, map renders under 100ms interaction.

**Week 3 — Itinerary + cruise**
- `inc/services/routing.php` (OSRM + cache).
- `inc/services/itinerary.php` (multi-day + cruise-day).
- `inc/services/hours.php`.
- `public/itinerary.php`, `public/cruise.php`, HTMX form → plan swap.
- Migration 0006 + save/load itineraries.
- Pest tests for itinerary generator (Unit/) and endpoint (Feature/).
- Gate: 3-day San Juan plan passes fixtures; cruise-day stays inside
  30-min radius and 45-min buffer.

**Week 4 — Payments + paywall**
- Migration 0007 (stripe_events).
- `inc/services/access.php`, `inc/jwt.php`, `requirePaid()`.
- `public/api/checkout/create.php`, `public/api/webhooks/stripe.php`.
- `components/paywall-modal.php`.
- Stripe test-mode end-to-end; webhook replay test green.
- Gate: `Feature/CheckoutTest.php` + `Feature/WebhookReplayTest.php` pass.

**Week 5 — Offline PWA + polish**
- `public/sw.js` (three cache layers).
- `scripts/build-region-bundles.php`; `/api/pwa/region-bundle.php`.
- `components/pwa-install.php`; manifest + icons.
- Admin panel v1 (`public/admin/pois.php`, `seeds.php`) with TOTP.
- Rate limiter table + `bootstrap.php` enforcement on `/api/*`.
- Gate: iOS + Android PWA install, airplane-mode test passes for one
  downloaded region.

**Week 6 — Content push + launch prep**
- Curator pushes to 300 POIs; writer finalizes copy.
- SEO: `sitemap.xml.php`, JSON-LD schemas, 5 landing articles.
- Legal review of seed provenance; sign-off gate.
- Load test: 300 pins + filters < 100ms; viewport endpoint p95 < 200ms.
- Security audit: run `audit-sql.php`, `lint-csp.php`, Psalm, PHPStan.
- Soft launch to r/PuertoRicoTravel, r/cruise.

---

## Monetization

- Primary: $19 single-trip / $55 lifetime (Stripe one-time).
- Secondary: POI-page affiliate links (GetYourGuide, Viator, Booking).
- No ads, no subscription.

## Verification

Pre-launch checklist:
1. `npm run build && php -S 127.0.0.1:8082 scripts/dev-router.php` — map
   loads, 300 pins cluster/expand by zoom.
2. Google OAuth login from a fresh browser → session created, user row
   inserted.
3. Stripe test checkout → `stripe_events` row inserted once,
   `access_grants` row created, paywall lifts, JWT cookie set.
4. Replay the same webhook → `stripe_events` INSERT OR IGNORE no-ops;
   no duplicate grants.
5. Itinerary: 3 days + food+beaches in metro → 3 day plans, no drive >
   45 min between consecutive stops, all stops open on arrival.
6. Cruise: 8am arrival / 5pm all-aboard at Pan American → plan within
   30min drive radius, last depart ≤ 4:15pm.
7. PWA: install on iPhone, download "metro" region, airplane mode →
   map tiles + POI details + hero images render.
8. `php scripts/audit-sql.php && php scripts/lint-csp.php` exit 0.
9. `vendor/bin/phpstan analyze --level=8 && vendor/bin/psalm` green.
10. `vendor/bin/pest` green.

## Risks

- **Legal:** scraping compilation → heavy curation + fresh copy + seed-only
  usage; not eliminated.
- **Content debt:** 300 quality POIs is the product — do not skimp.
- **Breadth trap:** don't try to match 2,967 pins.
- **Curator dependency:** contract with milestones; without a named face,
  credibility story collapses.
- **Stack familiarity:** mirroring Beach Finder's procedural patterns is
  the muscle-memory bet — do not drift into framework territory mid-build.

## Open questions

1. Scrape vs. clean-room seed? (User decision before coding stage 1.)
2. Named local curator — who?
3. MapTiler vs. self-hosted PMTiles for vector tiles at launch?
4. Cut further if schedule slips: ship San Juan + cruise-day as v0.5.

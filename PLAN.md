# Puerto Rico Tourist Map — English/International Clone

## Context

Mapaturisteopr.com sells a curated Google Maps layer of ~2,967 Puerto Rico
pins for a **$55 one-time lifetime fee** to a primarily Puerto Rican domestic
audience. It is Spanish-only, has weak discovery UX (no itineraries, no POI
content depth, no offline), and leaves the ~5M/year English-speaking tourist
market (mainland US + cruise passengers) unserved.

We will ship an English-first competitor aimed at international visitors.
Core bet: the winning product is not "bigger map" — it's **curated itineraries
+ rich POI content + offline + native English voice**, wrapped around a
smaller, tighter set of pins seeded from the incumbent's data and then
human-curated down.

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
- Safer alternative to consider: skip scrape, seed from Google Places +
  TripAdvisor + Reddit mining + a local curator. Slower start, cleaner
  legal footing. Flag this for explicit user decision before coding.

## Positioning

- **Their user:** PR local who already knows the island.
- **Our user:** First-time visitor, 3–7 days, rental car or cruise day, no
  Spanish, risk-averse about unfamiliar areas.
- **Product framing:** "Confident Puerto Rico in 5 days" — itineraries first,
  map second. Not a pin dump.

## Wedge features (what we have that they don't)

1. **Itinerary builder** — pick days + interests → optimized daily routes
   with drive times, parking notes, meal stops.
2. **Cruise-day mode** — pier arrival time → 6–8hr walkable/short-drive
   plan back by all-aboard.
3. **Rich POI content** per pin: 2–3 sentence "why it's worth it," hours,
   parking reality, crowd level, best time, Spanish phrase to order the
   signature item, safety notes.
4. **Real offline** — PWA with cached tiles + POI content for the user's
   selected region. Data coverage on west coast / El Yunque is genuinely bad.
5. **Named local curator** on camera — non-negotiable for credibility with
   this audience. Partner with a real Puerto Rican creator; do not fake it.
6. **Affiliate revenue layer** — GetYourGuide/Viator tours, Discover Puerto
   Rico-registered operators, rental cars, hotels.

## MVP scope (ship in 4–6 weeks)

### Regions (only these at launch)
- Old San Juan + metro
- El Yunque + east coast
- Rincón + west coast
- Vieques/Culebra day-trip ferry logistics

### Pin count
- Target **300 curated POIs** at launch (not 2,967). Quality over breadth is
  the whole thesis.

### Features
- Map view (Mapbox GL, custom light/dark style)
- Category + town filters; "near me"
- POI detail pages with rich content
- Itinerary builder: select days + interests → generated day plans, editable
- Cruise-day preset flow
- Offline PWA for downloaded regions
- Paywall: $19 single-trip / $55 lifetime via Stripe one-time payment
- Account-gated access (email magic link; mirror incumbent's revocable model)
- User pin collections ("My trip")

### Explicitly out of scope for MVP
- Native apps (PWA only)
- User-generated POI submissions
- Reviews/ratings
- Multi-language beyond English
- Booking inside the app (affiliate links out is fine)

## Stack

Matches Noshly patterns to reuse muscle memory:
- **Next.js 16** (App Router)
- **Supabase** — auth (magic link), Postgres for POI + user data, storage for
  POI images. Use the same `createClient()`/`createServiceClient()` split from
  Noshly (`@/lib/supabase/server`, `@/lib/supabase/client`).
- **Stripe** one-time payment, API version `2026-01-28.clover` (matches
  Noshly). Prices in cents.
- **Mapbox GL JS** — better styling control than Google Maps, cheaper at
  scale, supports offline tiles.
- **Payload CMS** (self-hosted on the same Next app) for POI content editing
  by the curator. Sanity is the alternative if we want managed.
- **sonner** for toasts (per Noshly convention, not deprecated shadcn toast).
- **Tailwind + shadcn** for UI.
- Deploy: Vercel for the app, Supabase cloud for DB, Cloudflare R2 or
  Supabase Storage for images.

## Data pipeline (scrape → curate → publish)

1. **Acquire access** to the incumbent map (one $55 purchase, documented as
   competitive research). Note: using purchased access to bulk-extract is
   where ToS risk concentrates — re-confirm legal posture here.
2. **Scrape** the Google My Maps KML export or DOM-scrape pin metadata.
   Store in a `seed_pins` table with `source_name`, `lat`, `lng`,
   `source_category`, `scraped_at`.
3. **Enrich** each seed pin via Google Places API: canonical name, address,
   hours, rating, photos, website. This becomes our primary data; incumbent
   data is only the discovery signal.
4. **Curate** — human reviewer keeps ~10–20% of seeds, drops duplicates and
   low-quality pins, adds net-new pins from Reddit/IG/TripAdvisor research.
   Target 300 for MVP.
5. **Write** all POI copy fresh in English — never translate incumbent text.
   Curator + 1 contract writer. Budget $8–15k for launch content.
6. **Publish** to `pois` table with `status='published'`.

## Critical files / structure

```
app/
  (marketing)/page.tsx              # landing
  (app)/map/page.tsx                # main map
  (app)/poi/[slug]/page.tsx         # POI detail
  (app)/itinerary/page.tsx          # builder
  (app)/cruise/page.tsx             # cruise-day flow
  api/stripe/webhook/route.ts       # one-time payment activation
  api/checkout/route.ts
lib/
  supabase/server.ts                # reuse Noshly pattern
  supabase/client.ts
  mapbox/offline.ts                 # PWA tile caching
  itinerary/generate.ts             # routing + time budgeting
components/
  map/MapView.tsx
  poi/PoiCard.tsx
  itinerary/DayPlan.tsx
supabase/migrations/
  0001_pois.sql                     # pois, categories, towns, photos
  0002_users_access.sql             # one-time purchase grants
  0003_collections.sql              # user "my trip" lists
scripts/
  scrape_seed.mjs                   # one-off, gitignored output
  enrich_places.mjs                 # Google Places enrichment
```

Prices in cents (per Noshly convention). Next.js 15+ `params` are Promises —
`await params` in route handlers.

## Monetization

- Primary: $19 single-trip / $55 lifetime (Stripe one-time).
- Secondary: affiliate links on POI pages (GetYourGuide, Viator, Booking).
  Target ~$10–20 incremental revenue per paying user.
- No ads. No subscription.

## Go-to-market (first 60 days)

- SEO content: "cruise day San Juan itinerary," "Puerto Rico 5 day plan,"
  "El Yunque without a tour," long-tail town guides.
- r/PuertoRicoTravel, r/cruise, PR-travel Facebook groups (high intent).
- Instagram reels with the local curator — proven format, incumbent does
  zero English content here.
- Partnerships: 2–3 cruise-day tour operators for affiliate feature slots.

## Verification (how we know it works end-to-end)

Pre-launch checklist:
1. `npm run dev` — map loads, 300 pins render, filters work.
2. Create a test account, run Stripe test checkout → confirm `access`
   row appears in DB and paywall unlocks.
3. Itinerary builder: select 3 days + "food + beaches" in San Juan →
   generates 3 coherent day plans, drive times under 45min between stops.
4. Cruise-day flow: input 8am arrival / 5pm all-aboard → outputs plan
   entirely within 30min drive of Pan American pier.
5. Install PWA on iPhone + Android → go airplane mode → map tiles + POI
   content for downloaded region still load.
6. Stripe webhook replay in local Supabase (`supabase db reset` → re-seed
   → re-fire webhook) confirms idempotent access grant.
7. Load test: 300 pins + filters stays under 100ms interaction.
8. Legal review sign-off on dataset provenance before public launch.

## Open questions to resolve before building

1. Scrape vs. clean-room seed? (Legal/ethical call — user should confirm.)
2. Who is the local curator? Without a named face this fails.
3. Launch region priority if we have to cut further (recommend San Juan +
   cruise-day only as a v0.5).
4. Native app timeline post-MVP?

## Risk summary

- **Legal**: scraping compilation → mitigated by heavy curation + fresh
  content + seed-only usage; not eliminated. Decide posture explicitly.
- **Content debt**: 300 quality POIs is 2–3 months of work if understaffed.
  Do not skimp here; this is the product.
- **Breadth trap**: do not try to match 2,967 pins. We lose that fight.
- **Curator dependency**: if the named local partner flakes, credibility
  story collapses. Contract with milestones.

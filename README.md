# Aji

English-first Puerto Rico travel guide. See `PLAN.md` for architecture.

## Local dev (no Docker)

Prereqs: PHP 8.2+, Node 20+, SQLite3 (bundled with PHP).

```bash
brew install php@8.2 node
cp .env.example .env
npm install
npm run build
php scripts/migrate.php
php -S 127.0.0.1:8082 -t public scripts/dev-router.php
```

Open http://127.0.0.1:8082. In a second terminal: `npm run dev` (Tailwind watch).

## Useful commands

```bash
php scripts/migrate.php                 # apply pending migrations
php scripts/migrate.php --status        # show applied/pending
php scripts/migrate.php --rollback=1    # undo last migration
php scripts/init-db.php                 # nuke + rebuild (dev only)
npm run build                           # production CSS + JS
```

## Google OAuth

1. Create an OAuth 2.0 Client in Google Cloud Console (Web application).
2. Authorized redirect URI: `http://127.0.0.1:8082/auth/google/callback.php`
3. Put client id + secret in `.env`.

Without these, the sign-in button will error — the rest of the shell works.

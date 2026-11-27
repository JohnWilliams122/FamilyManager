# Developer notes

## Architecture

Family Manager is dependency-free:

- `index.php` routes and renders pages;
- `app.php` handles feature actions and shared layout;
- `bootstrap.php` provides database, sessions, CSRF and authentication;
- `cron/sync-lib.php` downloads and parses ICS;
- `cron/sync.php` is the CLI sync entry point;
- `assets/` contains CSS, JavaScript and PWA icons;
- `sw.js` maintains the static PWA cache;
- `schema.sql` defines a new installation.

There is no framework, Composer dependency or build step.

## Routes

Main routes are `/planner`, `/shopping`, `/recipes`, `/birthdays`, `/timetable`, `/contacts`, `/wishlist` and administrator-only `/admin`.

## Database

Core tables are in `schema.sql`. Recipes and newer additive feature changes are created by the corresponding `ensure_*` functions. Migrations must be safe to run repeatedly. Use prepared PDO statements for all request data.

## Security conventions

- Include CSRF tokens on every state-changing form.
- Keep HttpOnly, SameSite and HTTPS Secure session-cookie settings.
- Use `password_hash()` and `password_verify()`.
- Preserve public-IP validation for remote previews/imports.
- Escape rendered data with `e()`.
- Treat calendar feeds as secrets.

## Checks

```bash
php scripts/check-requirements.php
php scripts/verify-source.php
find . -name '*.php' -not -path './storage/*' -print0 | xargs -0 -n1 php -l
```

Then test login, changed forms, phone layout, calendar refresh, printing and PWA caching on a non-production copy.

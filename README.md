# Family Manager

Family Manager is a private, self-hosted family organiser for standard cPanel hosting. It runs from a subfolder such as `/fm/` using PHP and MySQL/MariaDB—no Node.js service or AI API is required.

This is the consolidated **v4.1** source, including the live-server fixes for emergency-contact editing, private gift reservations, and print layouts.

## Features

- Private email/password accounts and administrator permissions
- Outlook/ICS feeds with manual and scheduled refresh
- Seven-day Monday-to-Sunday planner and monthly view
- Per-person calendar filters and print/PDF layouts
- Shared shopping list with Copy for Ocado
- Emergency contacts and recurring birthdays
- Optional phone and computer access details for emergency contacts
- Weekly timetable with phone day panels and member filters
- Editable wish lists with tags, previews, private gift claims, filtering and sorting
- Cookbook with URL import, manual entry, tags, search and shopping export
- Installable PWA for Android, iPhone and iPad

## Requirements

- PHP 8.2+ (PHP 8.5 supported)
- MySQL 5.7+/MariaDB 10.4+
- Apache `.htaccess`/`mod_rewrite`
- HTTPS and cPanel Cron Jobs
- PDO MySQL, JSON, mbstring, OpenSSL and cURL PHP extensions

With terminal access, run `php scripts/check-requirements.php` before installation.

## Quick cPanel installation

1. Create a MySQL database and user, granting **All Privileges**.
2. Upload the repository contents directly into `public_html/fm/`.
3. Visit `https://your-domain.example/fm/install.php`.
4. Enter the database details and create the first administrator.
5. Delete `install.php` and `schema.sql` from the live server.
6. Add an hourly cPanel cron job:

```text
/usr/local/bin/php /home/CPANEL_USER/public_html/fm/cron/sync.php >/dev/null 2>&1
```

Replace `CPANEL_USER` with the real cPanel username. See [docs/INSTALLATION.md](docs/INSTALLATION.md) for the full procedure.

## Configuration

The installer creates `storage/config.php`, which contains database credentials. It is excluded by `.gitignore` and blocked from web access by `storage/.htaccess`.

The release uses `/fm` as its base path. To change it, update `APP_BASE` in `bootstrap.php`, the paths in `sw.js`, and the scope/start URL in `manifest.webmanifest`. See [docs/CONFIGURATION.md](docs/CONFIGURATION.md).

## GitHub

Use a **private repository** unless public release is deliberate. Runtime data, passwords and ICS addresses are not included in this package. Exact import commands are in [docs/GITHUB.md](docs/GITHUB.md).

## Documentation

- [Installation](docs/INSTALLATION.md)
- [Configuration](docs/CONFIGURATION.md)
- [Upgrading and backups](docs/UPGRADING.md)
- [Security](SECURITY.md)
- [Developer notes](docs/DEVELOPMENT.md)
- [Release history](CHANGELOG.md)

## Validation

```bash
php scripts/check-requirements.php
php scripts/verify-source.php
```

GitHub Actions also syntax-checks every PHP file on pushes and pull requests.

## Licence

No open-source licence has been assigned. Copyright remains with the project owner.

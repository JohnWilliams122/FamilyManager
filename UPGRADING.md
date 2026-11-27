# Upgrading and backups

## Before deployment

1. Export the MySQL database from cPanel or phpMyAdmin.
2. Securely download `storage/config.php` outside the public web root.
3. Back up `public_html/fm/`.
4. Read `CHANGELOG.md`.

Do not overwrite `storage/config.php`; it is deliberately absent from releases.

## Deploy an update

1. Choose a quiet period when nobody is editing lists.
2. Upload the new files to `public_html/fm/`, preserving `storage/config.php`.
3. Sign in and open the changed feature. Additive tables/columns are created automatically.
4. Refresh calendar feeds and test the planner.
5. Test desktop, phone, printing and PWA behaviour.
6. Keep `install.php` and `schema.sql` deleted from production.

## Roll back

Restore the previous application files. If data changed incompatibly, restore the matching database backup. Current migrations are additive, so a file-only rollback is normally sufficient, but a database backup is still mandatory.

## Build a release

From the repository root:

```bash
bash scripts/create-release.sh
```

This creates a clean ZIP in `dist/`, excluding Git metadata, runtime configuration and backups. It requires the `zip` command.

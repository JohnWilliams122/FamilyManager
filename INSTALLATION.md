# cPanel installation

These instructions install Family Manager at `https://your-domain.example/fm/`.

## 1. Prepare hosting

Confirm PHP 8.2+, MySQL/MariaDB, SSL, Cron Jobs and Apache rewrite support are available. In **MultiPHP Manager**, assign PHP 8.2 or newer. Enable `curl`, `json`, `mbstring`, `openssl`, `pdo` and `pdo_mysql` if cPanel exposes extension controls.

## 2. Create the database

1. Open **MySQL Databases**.
2. Create a database and a dedicated database user.
3. Add the user to the database with **All Privileges**.
4. Keep the complete cPanel-prefixed database name, username and password for the installer.

Never put these credentials in GitHub.

## 3. Upload files

1. Create `public_html/fm` in **File Manager**.
2. Upload and extract the release there.
3. Ensure `index.php`, `app.php` and `.htaccess` sit directly in `public_html/fm`, not a second nested folder.
4. Confirm hidden files were extracted, especially `.htaccess` and `storage/.htaccess`.

Recommended permissions are `0755` for directories and `0644` for files. The web server must be able to write to `storage/` during installation.

## 4. Run the installer

Visit `https://your-domain.example/fm/install.php`. Enter the database host (normally `localhost`), database details and the first administrator account. Passwords must contain at least 12 characters.

The installer creates the tables, administrator, initial family-member records, `storage/config.php` and a private cron key.

If it reports a permission error, temporarily make `storage/` writable using the permission recommended by the host. Do not use `0777` unless the provider explicitly requires it.

## 5. Lock down production

After a successful sign-in:

1. Delete `install.php` from the live server.
2. Delete `schema.sql` from the live server.
3. Confirm `/fm/storage/config.php` returns **403 Forbidden**.
4. Confirm the domain forces HTTPS.

Keep the two installation files in the private repository; remove them only from the deployed copy.

## 6. Schedule calendar sync

Add this hourly command in **cPanel → Cron Jobs**:

```text
0 * * * * /usr/local/bin/php /home/CPANEL_USER/public_html/fm/cron/sync.php >/dev/null 2>&1
```

If cPanel provides separate schedule fields, set minute `0` and every other field to `*`. Replace `CPANEL_USER`; the PHP binary may also differ by host.

Test over SSH without hiding output:

```bash
/usr/local/bin/php /home/CPANEL_USER/public_html/fm/cron/sync.php
```

It prints one result per connected calendar and exits non-zero if a feed fails.

## 7. Finish setup

1. Open **Admin** and create an account for each person.
2. Add calendar members and their private ICS addresses.
3. Select **Refresh feeds** and confirm events appear.
4. Install the PWA on family phones.

## Common problems

### Friendly pages return 404

Confirm `.htaccess` was uploaded and ask the host to enable `mod_rewrite`/`AllowOverride`.

### Database connection fails

Use the complete database and username displayed by cPanel, including its account prefix.

### Blank page or HTTP 500

Check cPanel **Errors** and PHP logs. Confirm PHP 8.2+ and required extensions are enabled.

### Manual refresh works but cron does not

The cron PHP path or home-directory path is wrong. Run the exact command over SSH without output redirection and correct the reported path.

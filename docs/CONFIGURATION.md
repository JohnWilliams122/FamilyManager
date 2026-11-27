# Configuration

## Base path

The release is configured for `/fm/` in three places:

- `bootstrap.php` defines `APP_BASE`;
- `sw.js` contains cached asset paths;
- `manifest.webmanifest` defines PWA start URL and scope.

To use another subfolder, update all three and bump the cache name in `sw.js`. Reinstall the PWA on phones after changing its scope.

## Runtime configuration

The installer generates `storage/config.php` with database credentials and a cron key. Never commit or email it. `.gitignore` excludes it and `storage/.htaccess` blocks browser access.

## Accounts

Administrators can manage users, calendar members and ICS feeds. Normal users can use shared features but cannot access administration. Give each person a separate account and do not share the administrator password.

## Outlook feeds

1. Open Outlook Calendar on the web.
2. Go to **Settings → Calendar → Shared calendars**.
3. Under **Publish a calendar**, choose the populated calendar.
4. Select **Can view all details** and publish.
5. Copy the **ICS** address, not HTML.
6. Paste it into **Admin** for the correct member.
7. Save and select **Refresh feeds**.

An ICS address acts like a password. If exposed, unpublish and republish to generate a new one.

Sync imports events from 60 days ago through 18 months ahead. Teams URLs are hidden from visible locations; physical locations remain.

## Install the PWA

### iPhone and iPad

Open the site in Safari, tap **Share**, choose **Add to Home Screen**, then confirm **Add**. Apple does not provide the same automatic install prompt used by Android.

### Android

Open the site in Chrome and choose **Install app** or **Add to Home screen**.

### Cached updates

After changing assets, bump the cache version in `sw.js`. Close and reopen the PWA online. If a device remains stale, remove the Home Screen app and install it again.

## Recipe import

Family Manager reads standard Schema.org `Recipe` JSON-LD from public pages; it does not use AI. Some sites block server requests or return paywalls/bot checks. Use **Add recipe manually** for those sites and check imported content against the original before cooking.

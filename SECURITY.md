# Security

Family Manager contains private appointments, locations, contacts and family data. Deploy only over HTTPS and keep the GitHub repository private unless public release is intentional.

## Never commit

- `storage/config.php`
- Database exports
- Published ICS addresses
- Passwords or password-reset details
- Logs containing family data

If a secret enters Git history, rotate it and purge the history before sharing the repository. `.gitignore` cannot remove an already committed secret.

## Production checklist

- Use supported PHP and apply hosting security updates.
- Force HTTPS.
- Delete production `install.php` and `schema.sql`.
- Confirm `/fm/storage/config.php` returns HTTP 403.
- Give every user a separate strong password.
- Limit administrator access.
- Back up the database and test restoration.
- Rotate disclosed ICS addresses.
- Review disabled accounts and old feeds periodically.

## Remote content

Wish previews and recipe imports fetch public pages. The source validates schemes and resolved IPs to block private/reserved networks. Preserve these checks. Sites may still block requests; manual recipe entry is the supported fallback.

## Vulnerability reports

Do not open a public issue containing family data, credentials or exploit details. Report privately to the repository owner with the version, reproduction steps and impact, without real secrets.

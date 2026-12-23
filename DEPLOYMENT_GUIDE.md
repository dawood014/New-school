# Deployment Guide

## Server

- PHP 8.2+
- MySQL
- HTTPS
- Writable `storage` and `bootstrap/cache`
- `php artisan storage:link`

## Environment

Keep secrets in `.env`:

- `APP_KEY`, `APP_URL`, database credentials
- `OPENAI_API_KEY` if assistant generation is required
- WhatsApp credentials if messaging is required
- `JAZZCASH_MERCHANT_ID`, `JAZZCASH_PASSWORD`, `JAZZCASH_INTEGRITY_SALT`
- `SMS_ENDPOINT`, `SMS_API_KEY`, `SMS_SENDER`

## Release steps

1. Put the application in maintenance mode if needed.
2. Deploy code.
3. Run `composer install --no-dev --optimize-autoloader`.
4. Run `php artisan migrate --force`.
5. Run `php artisan config:cache` and `php artisan route:cache` in production.
6. Confirm login, dashboard, and fee pages.
7. Keep the scheduler running so `erp:backup` can run daily.

## Backups

Backups are stored on the private `local` disk under `storage/app/private/backups`. Download them only through the authorized Advanced Operations screen. Do not expose backup files through `public/`.

## Multi-school notes

- Super Admin uses **Platform Admin** to register schools, plans, and renewals.
- School users are limited to their own `school_id`.
- Custom domains can be stored per school; DNS and web-server mapping still need to be configured on the host.

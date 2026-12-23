# Installation Guide

## Requirements

- PHP 8.2 or newer
- Composer
- MySQL
- Node is optional; the UI currently runs from CDN Tailwind and `public/css/erp.css`

## Setup

1. Copy `.env.example` to `.env` if needed. Do not overwrite an existing `.env`.
2. Configure `DB_*` values.
3. Run `composer install`.
4. Run `php artisan key:generate` only if `APP_KEY` is empty.
5. Run `php artisan migrate`.
6. Run `php artisan storage:link` if the public storage link is missing.
7. Serve with `php artisan serve`.

Never run `migrate:fresh` or `db:wipe` on a live school database.

## Demo accounts

Password for seeded accounts: `password`

- Super Admin: `admin@schoolerp.local`
- School Admin: `office@schoolerp.local`
- Principal: `principal@schoolerp.local`
- Accountant: `accountant@schoolerp.local`
- Teacher: `teacher@schoolerp.local`
- Student: `student@schoolerp.local`
- Parent: `parent@schoolerp.local`

## Optional integrations

These stay marked as awaiting configuration until credentials are added:

- JazzCash: `JAZZCASH_MERCHANT_ID`, `JAZZCASH_PASSWORD`, `JAZZCASH_INTEGRITY_SALT`
- EasyPaisa placeholders: `EASYPAISA_STORE_ID`, `EASYPAISA_HASH_KEY`
- SMS: `SMS_ENDPOINT`, `SMS_API_KEY`, `SMS_SENDER`
- OpenAI and WhatsApp credentials already documented in `.env.example`

Payments are recorded only after a verified gateway response. Card data is not stored.

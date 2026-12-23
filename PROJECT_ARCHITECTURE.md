# Project Architecture

## Current system

This application is a Laravel 12 School ERP that now supports multiple schools on a shared database.

- PHP 8.3, MySQL database `new_school`
- Blade + Tailwind CDN + `public/css/erp.css`
- Session login with email and password
- Role and permission RBAC
- Existing modules: dashboard, students, teachers, parents, users, classes, subjects, sessions, attendance, staff attendance, examinations, online examinations, fees, timetable, homework, notices, reports, imports, WhatsApp assistant, analytics, My Profile

Live records at the start of this expansion: 9 users, 3 students, 2 teachers, 1 parent. These records must be preserved.

## Request flow

Browser → `routes/web.php` → `auth` + `permission` middleware → controller → Eloquent model → Blade view.

`routes/api.php` provides token-authenticated mobile endpoints for login, profile, attendance, and fees.

## Tenancy

The expansion introduced shared-database multi-school isolation:

- `schools`, plans, subscriptions, and support tickets
- Existing records backfilled to the default school
- School users scoped by `school_id`
- Super Admin operates the platform and is not limited to one school
- Login emails remain globally unique
- School-owned models use a backend `school_id` global scope
- School-specific unique keys such as admission numbers and account codes are unique per school

## Multi-school impact

Introducing commercial multi-school support is a security boundary, not a filter.

Impact of a shared-database, `school_id` strategy:

1. Every school-owned table needs `school_id` and a foreign key to `schools`.
2. Existing records must be backfilled to the current school. No records may be deleted.
3. Global unique constraints must become unique per school where the value is school-specific, for example admission numbers.
4. Login emails can remain globally unique so authentication stays simple.
5. Route-model binding must reject records that belong to another school.
6. Super Admin must be split conceptually into platform administration and school administration.
7. Reports, imports, fees, and portal queries must be school-scoped in backend queries.
8. File storage paths should include the school identifier.

This expansion uses that shared-schema strategy. School-owned tables include `school_id`. Existing records were backfilled to the default school. Cross-school ID manipulation is blocked by Eloquent scopes, ownership checks, and per-school unique validation.

## External integrations

These services require credentials and must remain marked as awaiting configuration until verified:

- JazzCash / Easypaisa / other Pakistan payment gateways
- SMS providers
- Biometric devices
- WhatsApp Cloud API (already present)

No payment is marked successful without a verified gateway response or webhook. Card data is never stored.

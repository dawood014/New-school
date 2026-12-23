# Testing Report

Tests are recorded only after they are executed.

## Baseline before expansion

- Existing PHPUnit suite was passing before this expansion: 41 tests.

## Expansion runs

Executed `php artisan test` after the expansion modules were wired and again after school isolation was hardened.

- Latest result: 61 passed, 516 assertions.
- Duration: 21.37s.

Covered workflows:

- Admission submit, approve, enroll without duplicate student
- Transport vehicle, route, and student assignment
- Library issue blocked when unavailable; return calculates fine
- Purchase order receipt updates stock; negative stock blocked
- Payroll unique per employee and month; payment requires approval
- Unconfigured JazzCash does not mark invoices paid
- Unverified JazzCash callback fails; verified hash records payment
- Parent messaging blocked for another family's student
- Conflicting calendar events blocked; certificate uses real student
- Posted journals stay balanced and reverse instead of silent edit
- QR attendance duplicate scan blocked; mobile API login returns token
- School admin cannot open another school's student, library book, or invoice
- Expired subscription blocks dashboard; profile remains available
- Super admin can register a school, school administrator, and default chart of accounts

## Live checks

- Live record counts after isolation migration: 9 users, 3 students, 2 teachers, 1 parent, 1 school.
- Students with missing `school_id` after backfill: 0.
- HTTP checks as school admin returned 200 for library, inventory, HR, payments, events, certificates, advanced operations, profile, communication, discipline, support, accounting reports, and public admissions.
- Browser: school admin dashboard still shows 3 students, 2 teachers, and 1 parent. Certificates and library pages rendered with the real student and teacher records.

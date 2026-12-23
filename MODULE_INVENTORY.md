# Module Inventory

## Present after expansion

| Area | Status |
| --- | --- |
| Authentication, roles, My Profile | Present |
| Students, teachers, parents, users | Present |
| Admissions and enrollment | Present |
| Classes, sections, subjects, sessions, timetable, homework | Present |
| Attendance, QR scan, biometric ingest | Present |
| Examinations and online exams | Present |
| Fees, JazzCash online payments, receipts | Present; JazzCash awaits env credentials |
| Accounting ledger and financial reports | Present |
| Transport, library, inventory, HR/payroll | Present |
| Parent-teacher communication and discipline | Present |
| Events calendar and certificates | Present |
| Branches, backups, audit log, mobile API | Present |
| Multi-school, subscriptions, support tickets | Present |
| WhatsApp assistant | Present, credential-based |
| SMS | Present, awaiting `SMS_ENDPOINT` and `SMS_API_KEY` |

## Reuse rules followed

- Admissions enroll into the existing `students` table.
- Fee collection remains on existing invoices.
- Accounting extends finance and does not replace fee collection.
- Existing people records were preserved.

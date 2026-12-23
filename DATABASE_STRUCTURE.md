# Database Structure

## Existing core tables

- `users`, `roles`, `permissions`, `permission_role`
- `academic_sessions`, `school_settings`, `school_classes`, `sections`, `subjects`
- `teachers`, `parent_guardians`, `students`, `student_documents`, `student_histories`
- `class_sections`, `class_subject`
- `attendances`, `staff_attendances`
- `fee_types`, `fee_structures`, `fee_invoices`, `fee_invoice_items`, `fee_payments`
- examination, timetable, homework, notice, import, and assistant tables
- `activity_logs`

## Expansion tables

New tables are added with safe migrations. Existing tables are not dropped or rebuilt. Existing people, fee, and academic records were preserved. School-owned tables received nullable `school_id` and were backfilled to the default school. School-specific unique indexes were converted to `(school_id, value)` without deleting records.

Implemented groups:

- Admissions: applications, documents, history
- Transport: vehicles, staff, routes, stops, assignments, fees, maintenance, fuel, documents
- Library: categories, authors, publishers, books, copies, loans, reservations, fines
- Inventory: categories, locations, suppliers, items, stock movements, purchase orders, assets
- HR: departments, designations, employees, documents, leave, salary structures, payrolls, payslips
- Payments: gateways, transactions, refunds
- Communication: threads, messages, meeting requests
- Discipline: categories, incidents, actions, rewards
- Events: calendar events and registrations
- Certificates: templates and issued documents
- Accounting: accounts, journals, journal lines, financial years
- Advanced: QR tokens, biometric devices and logs, SMS templates and messages, backups, branches
- Platform: schools, plans, subscriptions, support tickets

## Safety rules

- No `migrate:fresh` or `db:wipe`
- Additive columns and new tables only
- Foreign keys and indexes on lookup columns
- Stock, payroll, payments, and journals use database transactions
- Finalized financial records are reversed, not silently edited

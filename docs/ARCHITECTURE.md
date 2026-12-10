# VODA TRIP — Architecture, Page Relationships & Database Specification

## 1. Visual Identity & Design System (Figma Foundation)

Source: `figma/projek.pdf` (132 frames covering Desktop, Tablet/Collapsed Sidebar, Mobile Drawer, Modals, Detail Drawers, and Design Foundation).

- **Typography**: `Inter` (400, 500, 600, 700), tabular numerals for currency & KPIs.
- **Colors**:
  - Deep Navy: `#12334F` (Sidebar, Dark Hero Cards, Primary Dark CTA)
  - Ocean Teal: `#28596B` (Charts, Progress Bars, Teal Badges)
  - Burnt Orange: `#D04A0A` (Primary CTA, Active Tabs, Accent Bars, Highlighted Day Column, Unpaid Emphasis)
  - Burnt Orange Hover: `#B93E08`
  - Background: `#F4F6F7`
  - Card Surface: `#FFFFFF`
  - Primary Text: `#172B3A`
  - Muted Text: `#64748B`
  - Border / Divider: `#E5E9ED`
- **Geometry**: `8px` spacing scale, `12px` card radius, `8px`–`10px` control radius.

---

## 2. Page Map & Cross-Module Relationships

```
[Login]
   └─> [Dashboard] (Aggregates live KPIs: Jobs, Clients, Revenue, Costs, Net Profit, Receivables, Leads, Overdue Tasks, Recent Activity)
          ├── Work Management
          │      ├── [Tugas Harian] (Table & Kanban; linked optionally to Jobs & Daily Reports; overdue auto-detection; activity log)
          │      ├── [Checklist Harian] (Routine templates per member + daily historical matrix; real-time progress %)
          │      ├── [Laporan Harian] (Daily member reports; Rutinan / By Request; optional link to Task; 7-day chart; Excel/PDF export)
          │      └── [Jadwal Pekerjaan] (Monthly/Weekly/Daily calendar driven by `jobs`; crew schedule conflict & readiness alerts)
          ├── Client Management
          │      ├── [Database Klien] (Central client registry + 20-col Job Ledger; multi-job per client; Detail Modal: Info/Payments/Crew/Follow-up; Excel Import/Export & PDF)
          │      ├── [Database Leads] (Pipeline + 5-stage Conversion Funnel; Deal conversion to Client + Job without duplicates)
          │      └── [Follow Up Klien] (3-column action board: Perlu dihubungi, Menunggu respons, Tindak lanjut selesai; WhatsApp link + result logger)
          ├── Finance Management
          │      ├── [Keuangan] (Financial overview: Omzet, Biaya Kru, Biaya Lain-lain, Laba, Piutang; 6-month chart; Allocation bar; Recent ledger)
          │      ├── [Pelacak Keuntungan] (Per-job profitability, margin %, Cancelled jobs archive tab with reason, Top profitable jobs & service types)
          │      ├── [Piutang Klien] (Unpaid/Partial/Paid receivables, staged payment history per job, overpayment confirmation guard, WhatsApp reminder)
          │      ├── [Biaya Kru] (Crew assignment fees, rate cards, installment payments, refunds, and payment-specific proof)
          │      └── [Biaya Operasional] (Job-linked or general operational expenses across 6 categories, category breakdown, proof & audit trail)
          └── Management
                 ├── [Manajemen Tim] (Users, roles Admin/Manager/Staff, active/inactive toggle, permission matrix)
                 ├── [Pusat Laporan] (10 live reports with period & category filters, Preview, Excel `.xlsx`, PDF `.pdf`, Print)
                 └── [Pengaturan] (Company profile, currency/timezone, notification toggles, role permissions, active sessions & security)
```

---

## 3. Core Business Logic & Accounting Rules

1. **Client vs Job Separation**:
   - `clients` uses auto-increment `id` (and unique code `CL-YYYY-NNN`), never client name as primary key.
   - One client can have many `jobs`, each with a unique `job_code` (e.g., `VT-2611-001`).
2. **Financial Formulas (Per Job & Period)**:
   - Cancelled jobs (`status = 'Dibatalkan'`) are excluded from normal `Omzet`, `Biaya`, `Laba`, and `Piutang` totals and listed in the Cancelled Archive tab with `cancellation_reason`.
   - `Total Pembayaran` = `SUM(payments.amount)` where `payments.verification_status != 'Ditolak'` (stored inside DB transactions).
   - `Sisa Tagihan` = `MAX(0, transaction_amount - total_paid)` (also supports tracking overpaid amount if explicitly confirmed).
   - `Payment Status`: `Belum Dibayar` (`paid == 0`), `DP` (initial partial if marked DP or `paid > 0 && paid < amount && payments_count == 1`), `Dibayar Sebagian` (`0 < paid < amount`), `Lunas` (`paid >= amount`).
   - `Biaya Kru` = `SUM(job_crew.fee)` for reportable jobs; jobs with status `Dibatalkan` are excluded, and crew cost periods use `jobs.job_date`.
   - `Sudah Dibayar Kru` = crew payment ledger `payment` amounts minus `refund` amounts; `Belum Dibayar` = total crew fees minus net paid.
   - Crew payment status is derived from net ledger payments: `Belum Dibayar` (net paid <= 0), `Dibayar Sebagian` (0 < net paid < fee), or `Lunas` (net paid >= fee). `job_crew.payment_status` is a cache maintained by `CrewAssignmentService`.
   - Crew payments cannot exceed the remaining fee; refunds cannot exceed net payments. A fee cannot be reduced below net paid until a refund is recorded.
   - Crew rates are snapshotted when an assignment is created. Rate priority is crew + position + job type, crew + position, position + job type, then position; updating a rate never changes existing assignments.
   - Crew cash outflow is based on `crew_payments.paid_date`; payments increase outflow and refunds reduce it. Payment proofs are attached to individual ledger entries.
   - `Biaya Operasional` = `SUM(operational_expenses.amount)` linked to the job (plus general non-job operational expenses included in company-wide `Biaya Lain-lain`).
   - `Total Biaya` = `Biaya Kru + Biaya Operasional`.
   - `Laba Bersih` = `Nominal Transaksi - Total Biaya`.
   - `Margin Laba (%)` = `Nominal Transaksi > 0 ? (Laba Bersih / Nominal Transaksi) * 100 : 0`.
3. **RBAC Enforcement (Backend Middleware + Policies)**:
   - **Admin**: Full access across all modules, user management, permissions, financial corrections, and system settings.
   - **Manager**: Manage jobs, schedules, tasks, routines, clients, leads, follow-ups; view financial & team reports; cannot edit system settings or elevate roles.
   - **Staff**: View/update assigned tasks (`Tugas saya`) and own daily reports/checklists, view assigned job schedules; blocked at backend (`403`) from sensitive financial modules (`Keuangan`, `Pelacak Keuntungan`, `Piutang`, `Biaya Kru`, `Biaya Operasional`), `Manajemen Tim`, and `Pengaturan`.
   - **Inactive Users**: `is_active = false` blocks login and immediately invalidates access via middleware.

---

## 4. Relational Database Schema (21 Tables)

1. `roles` (`id`, `slug`, `name`, `description`, `permissions` JSON, timestamps)
2. `users` (`id`, `role_id` FK, `name`, `email` unique, `password`, `job_title`, `phone`, `avatar_path`, `is_active`, `two_factor_enabled`, `last_login_at`, timestamps, softDeletes)
3. `clients` (`id`, `client_code` unique, `name`, `whatsapp`, `email`, `city`, `address`, `lead_source`, `lead_type`, `notes`, timestamps, softDeletes)
4. `leads` (`id`, `lead_code` unique, `name`, `whatsapp`, `email`, `entered_at`, `lead_source`, `lead_type`, `needs`, `estimated_amount`, `pic_user_id` FK, `status`, `notes`, `converted_client_id` nullable FK, `converted_job_id` nullable FK, timestamps, softDeletes)
5. `lead_followups` (`id`, `lead_id` nullable FK, `client_id` nullable FK, `user_id` FK, `scheduled_at`, `status`, `priority`, `board_column`, `notes`, `result`, `completed_at`, timestamps)
6. `jobs` (`id`, `job_code` unique, `client_id` FK, `title`, `job_type`, `job_date`, `start_time`, `end_time`, `city`, `location`, `needs_detail`, `transaction_amount`, `status`, `preparation_status`, `cancellation_reason`, `notes`, `editing_notes`, `created_by` FK, timestamps, softDeletes)
7. `job_status_histories` (`id`, `job_id` FK, `user_id` FK, `from_status`, `to_status`, `notes`, timestamps)
8. `crew_members` (`id`, `user_id` nullable FK, `name`, `default_position`, `phone`, `email`, `is_active`, timestamps, softDeletes)
9. `crew_rates` (`id`, `position`, `crew_member_id` nullable FK, `job_type` nullable, `default_fee`, `is_active`, timestamps)
10. `job_crew` (`id`, `job_id` FK, `crew_member_id` FK, `position`, `fee`, `fee_source`, `crew_rate_id` nullable FK, `assigned_date`, `payment_status`, `paid_at`, legacy `proof_path`, `notes`, timestamps, softDeletes)
11. `crew_payments` (`id`, `job_crew_id` FK, `amount`, `type` (`payment` or `refund`), `paid_date`, `method`, `proof_path`, `notes`, `recorded_by` FK, timestamps)
12. `payments` (`id`, `payment_code` unique, `job_id` FK, `client_id` FK, `payment_date`, `amount`, `payment_stage`, `method`, `proof_path`, `verification_status`, `is_overpayment_confirmed`, `notes`, `recorded_by` FK, timestamps, softDeletes)
13. `operational_expenses` (`id`, `expense_code` unique, `job_id` nullable FK, `client_id` nullable FK, `expense_date`, `name`, `category`, `amount`, `proof_path`, `notes`, `recorded_by` FK, timestamps, softDeletes)
14. `tasks` (`id`, `task_code` unique, `job_id` nullable FK, `title`, `description`, `priority`, `status`, `progress_percent`, `due_date`, `completed_at`, `notes`, `is_archived`, `created_by` FK, timestamps, softDeletes)
15. `task_assignments` (`id`, `task_id` FK, `user_id` FK, `is_primary`, timestamps)
16. `routine_tasks` (`id`, `name`, `user_id` FK, `frequency`, `active_days`, `due_time`, `is_active`, timestamps, softDeletes)
17. `daily_checklists` (`id`, `routine_task_id` FK, `user_id` FK, `checklist_date`, `is_completed`, `completed_at`, timestamps — unique `(routine_task_id, user_id, checklist_date)`)
18. `daily_reports` (`id`, `user_id` FK, `task_id` nullable FK, `report_date`, `task_type`, `description`, `due_date`, `is_on_time`, `notes`, timestamps, softDeletes)
19. `activity_logs` (`id`, `user_id` nullable FK, `action`, `module`, `subject_type`, `subject_id`, `description`, `old_values` JSON, `new_values` JSON, `ip_address`, timestamps)
20. `notifications` (`id`, `user_id` FK, `type`, `title`, `message`, `link`, `read_at`, timestamps) & `company_settings` (`id`, `key` unique, `value`, timestamps)

Crew assignment status and `paid_at` are reconciled from the payment ledger with `php artisan crew:reconcile`. The command reports inconsistencies by default; `php artisan crew:reconcile --fix` recalculates status metadata only and never creates, edits, or deletes ledger entries.

# Aarem Online Educational Academy

Online tuition for Bachelor and Master level students in Nepal
(BBA, BBM, BIM, BBS, MBA, MBS), by lecturer Ram Khadka.
**Learn Smart. Achieve More.**

> Brand note (Batch 0, 2026-12-13): the project was designed as
> "ArramEdu" for Class 1–12; the owner's real academy is **Aarem
> Online Educational Academy** (Facebook: facebook.com/Aarem99,
> YouTube: @Aaremonline-Educationalacademy), serving Bachelor/Master
> students. Visible branding, contact details, teacher, courses and
> services use the real published data — see
> `../arramedu/REAL-DATA-Aarem.md`. **Pivot (owner decision,
> 2026-12-13): the site structure is now Bachelor/Master only** —
> degree levels, programs and semesters; the Class 1–12 / +2 school
> structure is removed entirely. Code/project identifiers (folder,
> DemoData/DemoContentSeeder names, DB name in `.env.example`) are
> unchanged.

Laravel 12 · PHP 8.3 · Blade · Tailwind CSS 4 · Alpine.js · Vite ·
MySQL 8.

## Status: Batch 9 complete (hardening + launch prep) + Batch 8 (teacher dashboard) + Batch 7 live classes + Batch 6 LMS + Batch 5 payments + Batch 4 student accounts + Batch 0 real data + Bachelor/Master pivot (2026-12-13)

Batch 0 real content was supplied from the academy's Facebook/YouTube
channels and applied to branding, settings, teacher, courses, live
classes, materials, articles and FAQs. The owner then decided to
pivot the structure to Bachelor/Master programs only (see "Pivot"
below). Still placeholder because the academy does not publish them:
email, course fees, live-class timetable, teacher
qualifications/experience, testimonials (none seeded). See
`../arramedu/REAL-DATA-Aarem.md`. **The admin panel is a custom Blade
admin** (owner decision, 2026-12-13) — not Filament. Student accounts
and enrolment arrived in Batch 4, Nepal payments (eSewa/Khalti/manual)
in Batch 5 (below), the LMS player in Batch 6, live classes
(timetable/join/attendance/recordings/reminders) in Batch 7 and the
teacher dashboard in Batch 8 (below).

### Pivot: Bachelor/Master programs only (2026-12-13)
Owner decision: remove the Class 1–12 / +2 school structure entirely.
Model choice (migration `2026_12_13_000006_pivot_to_bachelor_master_programs`,
table/column renames so existing rows and foreign keys survive on
MySQL and SQLite):
- `academic_levels` = degree levels: **Bachelor** and **Master**
  (`class_range` renamed to `range_label`, e.g. "BBA · BBM · BIM · BBS").
- `streams` renamed to **`programs`** with a new `academic_level_id`:
  BBA, BBM, BIM, BBS under Bachelor; MBA, MBS under Master.
- `school_classes` renamed to **`semesters`** (Bachelor 1st–8th,
  Master 1st–4th; `class_number` → `semester_number`, unique index
  dropped because numbers repeat across levels).
- Courses link to programs many-to-many via new **`course_program`**
  pivot (a course may serve several programs, e.g. BBA/BBM/BIM, or
  both levels with `academic_level_id` null); `school_class_id` →
  `semester_id` on courses/live classes/materials, which also gained
  an optional `program_id`. Enquiry/testimonial `class_label` →
  `program_label` (+ `enquiries.semester_label`).
- Subjects are the 13 real university subjects only (Derivative
  Finance, Production and Operation Management, Management
  Accounting, Corporate Finance, Financial Management/Accounting,
  Managerial Economics/Communication, Marketing Management,
  Statistical Methods, Organization Behavior, Business Mathematics,
  Statistics); school subjects are removed by the seeder.
- Routes: `/levels/{bachelor|master}` and `/programs/{bba|bbm|bim|bbs|mba|mbs}`
  replace `/classes/{level}` and `/streams/{stream}`, which now
  301-redirect (old school slugs → `/courses`). Header "Classes"
  dropdown is now a **Programs** dropdown grouped Bachelor/Master.
  Catalogue filters: degree level, program, semester, subject, type,
  search, sort, pagination. Enquiry/contact/register forms ask
  program + semester. Admin sections: Degree Levels, Programs,
  Semesters (old `/admin/classes` and `/admin/streams` 301-redirect).
- The 8 real courses are mapped to program/semester (Derivative
  Finance BBA 8th; POM + Management Accounting MBS 2nd; Corporate
  Finance BBS, semester null = 4th year; MBS 1st Semester; BBA/BBM/BIM
  all semesters; MBA all semesters; Financial Management & Accounting
  all programs). Seeder is idempotent and cleans a pre-pivot database
  to the same final state as a fresh one. Batch 4 (below) built
  student accounts & enrolment on this structure.

### Batch 4: student accounts + enrolment (2026-12-13)
- **Registration** `/register`: name, email (unique), phone/WhatsApp,
  program (from DB), semester (Bachelor 1–8 / Master 1–4, validated
  against the program's level), university (Tribhuvan / Purbanchal /
  Pokhara / Other), password + confirmation. Honeypot + rate limit.
  Auto-login → `/dashboard`.
- **Login** `/login` (remember me, 5-attempt lockout messaging,
  session regeneration). Admins signing in here go to `/admin`;
  students hitting `/admin` still get 403. Admin login stays separate
  at `/admin/login`.
- **Password reset** `/forgot-password`, `/reset-password/{token}` via
  Laravel's password broker. **Email verification** routes
  (`/email/verify`, signed link, resend) are implemented but **not
  enforced** — dashboard/enrolment work unverified until real SMTP is
  configured. Both need production mail env vars:
  `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`,
  `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` (local default
  `MAIL_MAILER=log` only writes to the log; nothing is faked as sent).
- **Student area** (auth + student role): `/dashboard` (profile
  summary, enrolment notices, my enrolments with status badges,
  recommended courses for program/semester, upcoming live classes for
  approved courses — **no meeting links**, Batch 7, WhatsApp contact),
  `/my-courses` (approved enrolments + live-class schedule/TBA; lesson
  access is Batch 6), `/profile` (edit details, change password with
  current-password check).
- **Enrolment**: `enrolments` table (pending/approved/rejected/
  cancelled/completed, requested/reviewed timestamps, reviewer, note).
  "Enrol Now" on course detail + catalogue cards → confirmation page
  (guests go to login and return). **No online payment yet (Batch 5)**
  — copy says the academy confirms fees/payment on WhatsApp.
  Duplicates blocked for active statuses; students can cancel pending
  requests and re-request after cancel/reject. No fake students or
  enrolments are seeded.
- **Admin**: Enrolments section (sidebar pending-count badge, search +
  status/course/program filters, approve/reject with optional note,
  student detail + WhatsApp link), Students list/detail (search,
  profile, enrolments; passwords never shown), dashboard pending
  enrolments widget. Students get an in-app dashboard notice on
  approval/rejection; email notification is sent only when a real
  mail transport is configured (never breaks with `MAIL_MAILER=log`).
- **Header** shows guest Login/Get Started or the signed-in user's
  name dropdown (Dashboard / My Courses / Profile / Logout; Admin
  Panel for admins), desktop and mobile.
- **Vercel fallback**: `database/vercel-seed.sql` regenerated with the
  Batch 4 schema (enrolments table, new user columns; no user or
  enrolment data). ⚠️ On the temporary Vercel SQLite fallback, student
  accounts and enrolments **reset on cold start** until Neon/external
  DB is connected.
- Tests: 15 new (`StudentAccountsTest`) — registration
  validation/success/honeypot, login/logout, admin redirect, student
  403, enrolment request/duplicate/cancel, admin approve/reject,
  cancel-others authorization, profile/password, reset flow,
  verification-not-enforced, header/enrol buttons, meeting-link
  hiding. Full suite **45 tests, 441 assertions, all passing**.
  Next: **Batch 5** Nepal payments.

### Batch 5: Nepal payments — eSewa / Khalti / manual (2026-12-13)

Implemented to the official gateway docs (checked 2026-12-13):
eSewa ePay v2 — <https://developer.esewa.com.np/pages/Epay>;
Khalti ePayment (KPG-2) — <https://docs.khalti.com/khalti-epayment/>.
**Credentials come only from env vars** (`config/payments.php`); admin
shows configured/not-configured status only, never secret values. When
a gateway is not configured its checkout option is shown disabled with
an honest "Not configured yet" state.

- **Orders/invoices**: `orders` table (human-readable
  `AAR-YYYYMMDD-XXXXXX` number, user/course/enrolment/coupon links,
  amount/discount/total in NPR, status
  pending/pending_verification/paid/failed/cancelled/refunded, method
  esewa/khalti/manual/free, gateway ref, receipt path, meta, paid_at).
  Single-course orders. Printable invoice (browser print / save PDF)
  at `/orders/{order}/invoice` for the owner or admin; payment history
  at `/orders`.
- **Coupons**: `coupons` table (unique code, percent/fixed, max uses,
  used count, start/expiry, active, optional course restriction),
  admin CRUD at `/admin/coupons`, applied at checkout with validation;
  usage is counted **only when an order is paid**, exactly once.
- **Checkout** `/courses/{course}/checkout` (students): from an
  approved enrolment (Pay Now on dashboard/My Courses) or direct
  Enrol & Pay. Courses with unpublished fees (price `null`) have **no
  checkout** — they keep the enrolment-request + WhatsApp copy. Free
  courses (price 0) enrol approved instantly. A 100% coupon unlocks
  immediately. Already-paid students are not charged twice.
- **eSewa ePay v2**: signed form POST (HMAC-SHA256, base64, over
  `total_amount,transaction_uuid,product_code`) to
  `rc-epay.esewa.com.np` (sandbox) / `epay.esewa.com.np` (production).
  Success callback verifies the response signature **and** the
  server-to-server status-check API (`rc.esewa.com.np` /
  `esewa.com.np` `/api/epay/transaction/status/`) with amount match
  before marking paid; failure URL carries the order number in the
  path. Idempotent: replayed callbacks never double-approve or
  double-count coupons.
- **Khalti ePayment**: server-side `POST /epayment/initiate/` on
  `dev.khalti.com` (sandbox) / `khalti.com` (production), amount in
  **paisa**, `Authorization: Key <secret>`; payer redirected to
  `payment_url`; return callback confirmed via `POST
  /epayment/lookup/` with the stored `pidx` — only lookup status
  `Completed` with matching `total_amount` marks paid. Idempotent.
- **Manual payment**: bank/eSewa/Khalti wallet details from Admin >
  Site Settings (blank placeholders until the academy fills them in;
  manual checkout appears only then). Student uploads a receipt
  (image/PDF, max 5 MB) to the **private** disk; order becomes
  `pending_verification`; admin approves (marks paid + approves
  enrolment) or rejects with a note. Receipts are downloadable only
  by the owning student or an admin.
- **Paid unlock**: one idempotent mark-paid path approves/creates the
  enrolment; dashboard/My Courses show a Paid badge + invoice link.
  Failed/cancelled orders can be retried (new order).
- **Admin**: Orders section (search, status/method filters, detail,
  manual verification queue with sidebar badge), Coupons CRUD,
  dashboard revenue cards (today / month / total paid, receipts to
  verify), settings toggles for each method. **Refunds are
  record-only**: no gateway refund API is called — the academy
  processes the money return with eSewa/Khalti/bank, then records it
  here with a note (labelled honestly in the UI).
- **Refund policy** `/refund-policy`: draft text, clearly marked
  placeholder for the academy to confirm; linked in footer + checkout.
- **Security**: callback signature/status/lookup verification,
  amount + ownership checks, CSRF everywhere except the gateway GET
  return callbacks (documented in `routes/web.php` — safety comes
  from server-side verification + idempotent mark-paid), throttled
  checkout/callbacks/receipt upload, no secrets in logs or views.

#### Payment env vars

```dotenv
# eSewa ePay v2 — sandbox public test values from eSewa docs:
ESEWA_ENV=sandbox            # sandbox | production
ESEWA_PRODUCT_CODE=EPAYTEST  # sandbox only; production code from eSewa
ESEWA_SECRET_KEY=8gBm/:&EnhH.1/q   # sandbox only; production secret from eSewa
# Optional URL overrides: ESEWA_FORM_URL, ESEWA_STATUS_URL

# Khalti ePayment — secret from test-admin.khalti.com (sandbox,
# labelled "live_secret_key") or admin.khalti.com (production):
KHALTI_ENV=sandbox           # sandbox | production
KHALTI_SECRET_KEY=
# Optional URL override: KHALTI_BASE_URL
```

Sandbox test flow: set the eSewa sandbox values above, price a course
in admin, checkout as a student and pay on eSewa's sandbox with test
ID `9711111111`, password `Nepal@123`, token `123456`. For Khalti,
create a sandbox merchant at test-admin.khalti.com (login OTP
`987654`), copy its `live_secret_key` into `KHALTI_SECRET_KEY`, and
pay with test Khalti ID `9800000000`–`9800000005`, MPIN `1111`, OTP
`987654`. Manual: fill bank/wallet details in Admin > Site Settings,
checkout with Manual, upload any receipt image, approve it in
Admin > Orders.

Merchant accounts + go-live checklist:
1. eSewa: apply for a merchant account, complete KYC/agreement, get
   production product code + secret key; set `ESEWA_ENV=production`
   and the production values in server/Vercel env (never in git).
2. Khalti: register at admin.khalti.com, complete KYC (new accounts
   may have a low per-transaction cap until KYC is approved), copy the
   production `live_secret_key`; set `KHALTI_ENV=production`.
3. Set real course fees in Admin > Courses (checkout only appears for
   priced courses) and real bank/wallet details for manual payments.
4. Confirm the refund policy text and replace the draft.
5. Use the permanent database (Neon/external) — on the temporary
   Vercel SQLite fallback, orders/accounts/receipts reset on cold
   start and uploaded receipts do not persist.
6. Test one small real transaction per gateway and verify order,
   enrolment approval, invoice and admin revenue before promoting.

- **Vercel fallback**: `database/vercel-seed.sql` regenerated with the
  Batch 5 schema (orders/coupons tables, payment settings placeholders;
  no user/order/coupon data).
- Tests: 11 new (`PaymentsTest`) — coupon math/validation/expiry,
  unpriced blocked, free instant, not-configured state, manual order
  with coupon, eSewa signature + callback + status check (Http::fake)
  + idempotent replay, forged signature/status mismatch rejected,
  Khalti initiate (paisa) + lookup + idempotent return, amount
  mismatch rejected, manual receipt upload + admin approve/reject,
  order/receipt authorization 403s, admin refund record, paid badges,
  coupon CRUD + revenue cards. Full suite **56 tests, 536 assertions,
  all passing**. Next: **Batch 6** LMS recorded lessons.


### Batch 8: teacher dashboard (2026-12-13)
Teachers sign in at `/login` and land on `/teacher` (navy sidebar:
Dashboard, My Courses, Live Classes, Students, Study Materials,
Earnings, My Profile). Ownership is enforced in
`app/Support/TeacherAccess.php`: a teacher only ever sees/manages
courses linked via `course_teacher`, live classes with their
`teacher_id`, and materials with their `teacher_id` — everything else
is 403 (cross-teacher tested). Students get 403 in `/teacher/*`;
admins are redirected to `/admin` (no impersonation); teachers get
403 in `/admin/*`.

**Creating Ram Khadka's login (admin):** Admin → Teachers → **Login**
button on his row → set login email + password (min 8) → share them
with him securely. He signs in at `/login`. Same page resets the
password or unlinks the login. No teacher account/password is seeded;
the seeded Ram Khadka profile ships with `user_id` null. Set his
**Revenue share %** in Admin → Teachers → Edit (blank = earnings page
shows "not configured by academy").

| Area | Teacher (own only) | Admin |
|---|---|---|
| Course title/price/status/programs | view only | full |
| Course subtitle/description/thumbnail | edit | edit |
| Chapters/lessons (reorder, bulk, preview, notes PDF) | full CRUD | full CRUD |
| Live classes (schedule, link, recording, cancel, duplicate weekly, attendance CSV) | own classes | all classes |
| Enrolment approve/reject + note | own courses | all |
| Students (progress %, attendance, WhatsApp) | own courses | all |
| Study materials | own materials | all |
| Earnings estimate (paid orders × share %, monthly/course) | own, record-only | revenue dashboard |
| Public profile (bio/qualification/photo/socials) + password | self-edit | full |
| Revenue share %, login link, featured/status | — | admin only |

Earnings are an **estimate/record only** — no payout system; refunded
and pending orders are excluded, and if a course has several teachers
each sees the course total × their own % (academy settles splits
offline). Meeting links are visible only to the owning teacher and to
enrolled students through the checked Join redirect.

### Batch 9: testing, hardening + launch prep (2026-12-13)
- **Launch docs**: `LAUNCH-CHECKLIST.md` (permanent DB Neon/cPanel
  steps, storage, SMTP, cron/queue, domain/SSL, env-var table,
  content still needed, payments go-live, backups/rollback,
  monitoring, smoke test) + `scripts/backup-db.sh` (pg_dump/
  mysqldump/sqlite, env credentials only, keeps 14).
- **Security headers** middleware on all web responses
  (nosniff, SAMEORIGIN + frame-ancestors 'self', Referrer-Policy,
  Permissions-Policy, HSTS in production over https). No CSP yet —
  video embeds/fonts need a tested policy (documented).
- **Branded error pages** 403/404/419/429/500/503, standalone inline
  CSS so they render even if DB/assets fail; no stack traces.
- **Upload hardening**: image uploads restricted to
  jpg/jpeg/png/gif/webp — SVG (scriptable) rejected everywhere;
  receipts/notes/materials already type+size validated, private
  disks for receipts/notes. Audit: no unescaped Blade output except
  hex-escaped JSON-LD; raw SQL is static/parameterized; CSRF
  exceptions are only the signed/verified payment GET callbacks;
  rate limits on auth/enquiry/checkout/callbacks/join; sensitive
  fields hidden in models; `composer audit` clean.
- **Session cookie** Secure by default in production; `APP_DEBUG`
  forced off on Vercel in production.
- **SEO**: robots.txt disallows private areas; sitemap adds
  privacy/terms/refund; EducationalOrganization + Course JSON-LD
  (real fields only, offers only with a real price); Twitter cards,
  theme-color, web manifest; GA4 + Search Console verification
  render only when `GA_MEASUREMENT_ID` / `GOOGLE_SITE_VERIFICATION`
  env vars are set.
- **Performance**: eager loading/settings cache already in place
  (audited); composite indexes migration `000012` (orders,
  enrolments, live classes, enquiries, progress, attendance);
  immutable cache headers for `/build/*` in `vercel.json`;
  lazy-loaded below-fold images; pagination on growing lists.
- **Accessibility**: global `:focus-visible` outline, reduced-motion
  respect, alt text/labels audited. **Visual screenshot QA still
  not done** — headless Chromium is policy-blocked in the build
  environment; do a 375px + desktop pass before public launch.
- **DB portability**: migrations audited (no enums, json meta,
  boolean defaults, standard renames, short index names);
  MySQL/Postgres execution still untested — first migrate on
  Neon/cPanel is the verification (commands in checklist).
- Tests: **98 tests, 878 assertions passing** (11 new hardening
  tests). Vercel seed regenerated (48KB, 15 migrations, zero
  user/order/enrolment rows, no meeting links, secret grep clean).

### Batch 7: live classes (2026-12-13)
- **Student timetable** `/live-classes` (login required): classes for
  approved enrolled courses plus program/semester-matched classes
  with no course (access rule defined in `LiveClass::accessibleTo`;
  a class with neither course nor program is admin-only). Grouped
  Today / This Week / Later / Cancelled & Recordings, Nepal time
  (NPT), live-now badge and countdown. Dashboard shows the next
  class + 24-hour in-app reminders; My Courses shows the next class
  per course.
- **Joining:** the Join button opens **15 minutes before** start and
  closes at class end (duration default 60 min). It POSTs to a
  checked endpoint that re-verifies enrolment + window, records
  attendance once (`class_attendance`), then redirects to the
  meeting link. **The meeting link is never in any page source** —
  not public, not for non-enrolled students, not even for enrolled
  students before the window (tested). Zoom and Google Meet are
  both supported via the meeting-link URL; platform is auto-detected
  from the link host (admin can override). Which platform/timetable
  the academy uses is still to be confirmed — no schedules invented;
  the 8 seeded series remain "Schedule to be announced" with no links.
- **Recordings:** admin adds `recording_url` + ticks "Recording
  available"; enrolled students watch at
  `/live-classes/{id}/recording` (same allowlisted player as lessons:
  YouTube unlisted/Vimeo/Bunny/MP4). Non-enrolled never see it.
- **Admin:** Live Classes form (duration, platform, NPT note,
  join-window help, recording toggle, cancel reason), **Class
  Timetable** (next 7 days grouped by day + TBA), attendance list
  per class with **CSV export**, **Duplicate weekly** (creates the
  next 4 or 8 weekly occurrences, same time/link — each editable/
  cancellable; the pragmatic recurrence model), and **Cancel class**
  with a reason shown to enrolled students.
- **Reminders:** `php artisan classes:send-reminders` emails eligible
  students once per class starting within 24h (`live_class_reminders`
  prevents duplicates; meeting link is not in the email). Scheduled
  hourly in `routes/console.php`. **Production needs a scheduler:**
  run `php artisan schedule:run` every minute via cron (cPanel
  later) — **Vercel has no scheduler**, so on Vercel reminders only
  go out if the command is run manually, and only once real SMTP is
  configured (otherwise it reports and marks nothing sent). In-app
  dashboard reminders work regardless.
- **Tests:** 10 new (`tests/Feature/LiveClassesTest.php`) — join
  window before/during/after, guest/pending/non-enrolled blocked
  with link absent from timetable/dashboard/my-courses/homepage/
  course page, program/semester matching, recording toggle/access,
  duplicate-weekly NPT dates, cancellation reason, reminder command
  sends once + mail-config guard, dashboard reminder, admin
  timetable/attendance/CSV. Full suite **77 tests, 717 assertions,
  all passing**.
- **Vercel fallback:** `database/vercel-seed.sql` regenerated
  (attendance/reminder schema, zero attendance/reminder/user rows;
  8 live classes kept, all schedule-TBA, zero meeting/recording
  links — verified). Attendance/accounts reset on cold start until
  Neon/external DB. (Batch 8 teacher dashboard followed — see above.)

### Batch 6: LMS recorded lessons (2026-12-13)
- **Lesson player** `/learn/{course-slug}/{lesson}`: responsive 16:9
  player, chapter sidebar with completed ticks and lock icons,
  prev/next, duration, description, notes download, mark-complete.
- **Access control:** free-preview lessons (`is_free_preview`, admin
  toggle, badged on the public course page) are open to everyone;
  all other lessons need an approved/completed enrolment (or admin).
  Guests go to login; pending/rejected/non-enrolled students get a
  locked page with enrol/WhatsApp CTAs. The video URL is never
  rendered for anyone without access (tested).
- **Video providers** (`app/Support/VideoEmbed.php`, allowlist only —
  unknown hosts are never iframed): YouTube (watch/youtu.be/shorts/
  embed, played via youtube-nocookie), Vimeo, Bunny Stream
  (`iframe.mediadelivery.net/embed/...`), direct MP4 (HTML5 player).
  **How to add lessons:** Admin → Curriculum → course → add chapters,
  then lessons (single form or bulk paste `Title | Video URL` per
  line), set duration/description/preview, reorder with ↑/↓.
  **YouTube workflow:** upload as **Unlisted** (not Private — private
  videos will not play for students), paste the watch URL. Unlisted
  is link-sharing, not DRM; move to Bunny Stream/Vimeo with domain
  restrictions later for stronger protection.
- **Progress:** `lesson_progress` (completed_at, resume position,
  last opened). Manual mark-complete button, MP4 auto-complete +
  resume-position saving, YouTube ended-event auto-complete (best
  effort). Course % + Continue button on My Courses, Continue
  Learning on the dashboard, per-course student progress in
  Admin → Curriculum → Student progress.
- **Notes PDFs** upload to the private disk and download only via the
  authorized `/learn/.../notes` route (enrolled/preview/admin).
- **No lessons seeded:** exact public video title↔URL mapping was not
  verified in the real-data research, so nothing was invented — the
  academy adds real unlisted URLs in admin. Tests create their own.
- **Tests:** 11 new (`tests/Feature/LmsLessonsTest.php`) — guest/
  pending/rejected locked without URL leakage, enrolled+admin watch,
  preview open, cross-course/draft 404, progress %/continue,
  resume position, prev/next, notes authorization, embed providers +
  unknown-host rejection, admin reorder/bulk/progress. Full suite
  **67 tests, 609 assertions, all passing**.
- **Vercel fallback:** `database/vercel-seed.sql` regenerated with the
  `lesson_progress` schema and zero user/progress rows; progress and
  notes uploads reset on cold start until Neon/external DB + storage.
  Next: **Batch 7** live classes.

### Batch 3: what was added
- **Every public page now reads from the database** — homepage (levels,
  programs, subjects, featured courses, Featured & Upcoming live classes,
  teacher intro, featured materials, testimonials, articles, FAQs, stats),
  course catalogue, course detail, degree-level and program pages,
  teachers + profiles, study-materials library, blog + articles, about,
  contact, FAQ, header/footer/WhatsApp (settings), and `sitemap.xml`
  generated from published slugs. Only published/active records show;
  drafts, cancelled/past live classes and soft-deleted records are hidden.
  Empty sections show friendly empty states, never fake content.
  `app/Support/DemoData.php` is now only the seeder source for the marked
  demonstration content; public controllers/views do not depend on it.
  **Changing content in `/admin` changes the public site.**
- **Course catalogue:** server-side filters by degree level, program,
  semester, subject and type (live/recorded/both), search, sorting
  (newest, price low→high / high→low with unpriced last, title A–Z) and
  pagination that preserves the query string.
- **Course detail:** description, program/semester/subject, teachers,
  chapter/lesson outline (titles only — lesson `video_url`/`notes_path`
  are never selected or rendered publicly), price/discount or
  "Price: to be announced", upcoming live classes for the course
  (meeting links never public), related courses, WhatsApp enquiry link
  built from the settings number with a pre-filled course message.
- **Live classes:** featured tab = featured scheduled classes; upcoming
  tab = future `starts_at` soonest-first, then null schedules shown as
  "Schedule to be announced" (no invented dates). Past/cancelled classes
  are excluded. Times display in Asia/Kathmandu (NPT); `APP_TIMEZONE`
  defaults to `Asia/Kathmandu`.
- **Forms save to the admin inbox:** enquiry modal (course/general),
  contact form and notify-me (upcoming class) POST to `/enquiries` with
  type/source/course/live-class references (`enquiries.live_class_id`,
  `program_label`, `semester_label` columns), validation with errors + old
  input, honeypot field and rate limiting (10/min) for spam, success
  flash message. New enquiries appear in Admin → Enquiries.
- **Materials library:** filter by program/semester/subject/type; free
  with an uploaded file download via storage (download counter
  increments), free external URLs redirect, gated or file-less materials
  show a request/enquire CTA — never a broken link.
- **SEO/perf:** per-page meta title/description from record fields,
  canonical + Open Graph/Twitter basics, DB sitemap, eager-loaded
  relationships on homepage/catalogue, settings cached with invalidation
  on admin update.

### Batch 2: what was added
- **Database (MySQL-targeted, SQLite-compatible migrations; table names
  below are the pre-pivot names — see Pivot section for current schema):** `users`
  (with `role`: admin/teacher/student), `academic_levels`, `school_classes`,
  `streams`, `subjects`, `class_subject`, `stream_subject`, `teachers`,
  `courses`, `course_teacher`, `chapters`, `lessons`, `live_classes`,
  `study_materials`, `articles`, `testimonials`, `faqs`, `settings`,
  `enquiries`. Slugs unique, string statuses, featured flags, sort order,
  decimal prices, soft deletes on courses/teachers/articles, deliberate
  cascade/null-on-delete foreign keys. `live_classes.starts_at` is nullable
  ("Schedule to be announced") and `meeting_link` / lesson `video_url` are
  private fields, hidden from serialization and never rendered publicly.
- **Models + relationships + factories** for all tables; seeders load the
  Batch 1 demo content (`DemoContentSeeder`, idempotent) and the first
  admin user from `.env` (`AdminUserSeeder`).
- **Custom Blade admin at `/admin`** (navy sidebar, brand colours/fonts):
  login with rate limiting, admin-role middleware (guests → `/admin/login`,
  non-admins → 403), dashboard with counts + recent enquiries + upcoming
  live classes, and full CRUD (search/filter/pagination, validation with
  error display, slug auto-generation, image/PDF uploads, delete
  confirmation) for levels, classes, streams, subjects, teachers, courses
  (teacher multi-select + thumbnail), chapters, lessons, live classes,
  study materials (PDF upload), articles, testimonials and FAQs — plus an
  enquiries inbox (view / mark read / replied / closed / delete) and a
  site-settings form (contact, WhatsApp, socials, stats).

### What is included
- Homepage with all approved sections: sticky header (Courses dropdown +
  Programs dropdown grouped Bachelor/Master, mobile hamburger with
  Programs submenu), hero with floating live/subject/progress cards,
  real stats strip, Bachelor/Master degree levels, 6 program cards,
  filterable university-subject grid, 8 real featured courses with
  level filters + search,
  navy Featured & Upcoming Classes tabs (upcoming = "Schedule to be
  announced"), Why Aarem, teacher introduction, live classes, free
  study materials, how it works, testimonials (empty until real reviews), articles, navy CTA,
  FAQ accordion, 4-column footer, floating WhatsApp button.
- Pages: `/courses` (filter by level/program/semester/subject/type +
  search), `/courses/{slug}`, `/levels/{level}`, `/programs/{program}`,
  `/teachers`,
  `/teachers/{slug}`, `/study-materials`, `/blog`, `/blog/{slug}`, `/about`,
  `/contact`, `/faq`, `/login`, `/register`, `/privacy`, `/terms`,
  `/sitemap.xml`.
- Reusable Blade components in `resources/views/components/`
  (header, footer, logo, section-heading, buttons, course-card, level-card,
  program-card, subject-card, teacher-card, testimonial-card, article-card,
  faq-item, page-hero, whatsapp-button, enquiry-modal).
- Public controllers in `app/Http/Controllers/PageController.php` read
  Eloquent models managed from the custom Blade admin (Batch 3).
  `app/Support/DemoData.php` remains only as the DemoContentSeeder source
  for clearly-marked demonstration content.
- Design system (updated 2026-12-13): primary #5A4BDA, primary-dark
  #4437B8, primary-light #D2CCFF, secondary #2E6ACC, accent #FF6D0A,
  background #FFFFFF, surface #F8F9FC, heading #1B2124, text #64748B,
  border #EAECEF (exact :root variables in resources/css/app.css).
  Inter everywhere (H1 38/700, H2 32/700, H3 18/600, H4 16/600,
  body 14–16/400), Noto Sans Devanagari for Nepali.
- Enquiry/contact/notify-me forms save to the admin inbox (Batch 3).
  Login/register are UI-only with an honest "opens with student accounts"
  notice until Batch 4.
- Images are original local SVG placeholders in `public/images/`
  (no stock photos, no attribution required). Replace with real teacher /
  course photography when Batch 0 content arrives.

### Real content applied (Batch 0, 2026-12-13)
- Brand: Aarem Online Educational Academy, tagline "Learn Smart.
  Achieve More."; Facebook + YouTube links in footer/settings
- Contact: WhatsApp/phone +977 9843543297 (published), Kathmandu, Nepal
- Teacher: Ram Khadka, Finance & Account Lecturer, author of
  "Fundamentals of Financial Derivatives & Risk Management" (2025)
- Courses: Derivative Finance (BBA 8th), Production & Operation
  Management and Management Accounting (MBS 2nd), Corporate Finance
  (BBS 4th), MBS 1st Semester, BBA/BBM/BIM, MBA, Financial
  Management & Accounting — fees unpublished, so price stays
  "to be announced"
- Stats (accurately labelled): 6,387 Facebook followers, 6 programs
  (BBA/BBM/BIM/BBS/MBA/MBS), 3 universities (TU/PU/Pokhara), 15K+
  views on top YouTube lecture
- Services/materials: study material, tuition till board exam, course
  books, "Old is Gold" questions & solutions, free YouTube lectures
- No testimonials seeded (no real named reviews found)

### Still placeholder / awaiting owner
- Email address, exact address, teacher photo/qualifications/experience
- Course fees, live-class timetable (schedule = to be announced),
  joining links (never public), Privacy/Terms legal text
- Domain/hosting, payment choice (eSewa/Khalti/manual) and live-class
  platform (Zoom/Meet) for later batches

## Setup

Requirements: PHP 8.3+ with standard Laravel extensions
(mbstring, openssl, pdo, tokenizer, xml, dom, ctype, json, bcmath, fileinfo),
Composer, Node 20+.

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build        # or: npm run dev
php artisan serve
```

### Database & admin setup

Production uses MySQL. In cPanel/Hostinger: create a MySQL database and
user, grant the user all privileges on the database, then set in `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=your_database_user
DB_PASSWORD=your-database-password
```

Set the first admin credentials in `.env` (placeholders in `.env.example`
— **change the password before deploying**):

```dotenv
ADMIN_NAME="Aarem Admin"
ADMIN_EMAIL=admin@arramedu.example
ADMIN_PASSWORD=change-me-please
```

Then run:

```bash
php artisan migrate --seed
php artisan storage:link
```

Log in at `/admin/login`. To change the admin password later, update
`ADMIN_PASSWORD` in `.env` and re-run `php artisan db:seed --class=AdminUserSeeder`,
or update the user record directly. Never commit a real password to git.

For local testing without MySQL, set `DB_CONNECTION=sqlite` and create
`database/database.sqlite` — migrations are SQLite-compatible.

On shared hosting (cPanel/Hostinger): upload the project, point the domain
document root to `public/`, run `composer install --no-dev --optimize-autoloader`,
set `.env` for production, run the migrate/seed/storage:link commands above,
and ensure `storage/` and `bootstrap/cache/` are writable. Pre-built assets
are committed in `public/build/`, so Node is not required on the server
unless you change CSS/JS.

## Deploying on Vercel

The project is Vercel-ready: `vercel.json`, `api/index.php` and
`.vercelignore` are committed. PHP runs through the community
[`vercel-php`](https://github.com/vercel-community/php) runtime —
`vercel-php@0.7.4` = PHP 8.3.x (matching local/cPanel). It is **not** an
official Vercel runtime; Vercel recommends a container runtime for new
PHP projects, so treat this as a convenient serverless option, not the
only one. Frontend assets are prebuilt in `public/build/` and committed,
so no npm build runs on Vercel (`installCommand`/`buildCommand` are
null); the runtime runs `composer install` itself.

**Important limits:** Vercel's filesystem is read-only except `/tmp`,
there are no queue workers or scheduler, and **Vercel has no MySQL**.
An external database is required for real use. Admin file uploads
(teacher photos, course thumbnails, material PDFs) are written to
local disk and will **not persist** on Vercel — use image URLs /
external links for now, or add S3/Vercel Blob storage later.
Enquiries, admin login and all site content persist in the external
database.

**Temporary fallback (no external database yet):** if neither
`DB_HOST` nor `DATABASE_URL` is set in the Vercel Environment
Variables, `api/index.php` seeds a throwaway SQLite database in
`/tmp` from `database/vercel-seed.sql` (the real Aarem content;
no users, enquiries or secrets in the dump) on cold start, and
creates the admin user from `ADMIN_NAME` / `ADMIN_EMAIL` /
`ADMIN_PASSWORD` environment variables if set. This makes the site
run immediately, but it is **ephemeral**: `/tmp` resets on cold
starts and differs per instance, so enquiries, admin edits and
uploads do **not** persist. Set the external `DB_*` variables
below to disable the fallback — that is the real deployment.

### 1. Create the external database (do this first)

Recommended: **Neon Postgres** from the Vercel Marketplace (Storage tab
in your Vercel project) — serverless-friendly, pooled connections, free
tier. Migrations are engine-agnostic (MySQL/Postgres/SQLite). An
external MySQL (Aiven, Railway) also works with `DB_CONNECTION=mysql`.

### 2. Import the GitHub repo into Vercel

1. Vercel dashboard → **Add New → Project** → import
   `saileshkandel10/edu`.
2. Framework Preset: **Other**. Root Directory: `./`.
   Leave Build/Install/Output settings empty — `vercel.json` controls
   them. Node.js version: 22.x (runtime autodetects).

### 3. Set Environment Variables (Production)

Project Settings → Environment Variables. Generate `APP_KEY` locally
with `php artisan key:generate --show` and paste the value — never
commit it.

```dotenv
APP_NAME=Aarem Online Educational Academy
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...
APP_URL=https://<your-project>.vercel.app
APP_TIMEZONE=Asia/Kathmandu

# Neon Postgres example (use the pooled connection host):
DB_CONNECTION=pgsql
DB_HOST=<endpoint>-pooler.<region>.aws.neon.tech
DB_PORT=5432
DB_DATABASE=<database>
DB_USERNAME=<user>
DB_PASSWORD=<password>
DB_SSLMODE=require

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync
LOG_CHANNEL=stderr
```

`api/index.php` also defaults the session/cache/queue/log drivers and
points Laravel's bootstrap caches and compiled Blade views at `/tmp`
when running on Vercel, so those work even if you skip them above.
For external MySQL instead: `DB_CONNECTION=mysql`, `DB_PORT=3306`,
and your provider's host/database/user/password (drop `DB_SSLMODE`).

### 4. Migrate and seed the external database

From your local machine (with this repo checked out), point Laravel at
the external database once and run migrations + seeders. The admin user
is created from `ADMIN_*` — set a real email and a strong password.

```bash
DB_CONNECTION=pgsql DB_HOST=<pooler-host> DB_PORT=5432 \
DB_DATABASE=<database> DB_USERNAME=<user> DB_PASSWORD=<password> \
DB_SSLMODE=require \
ADMIN_EMAIL=you@example.com ADMIN_PASSWORD='<strong-password>' \
php artisan migrate --seed --force
```

(For MySQL, swap in `DB_CONNECTION=mysql DB_PORT=3306` and drop
`DB_SSLMODE`.) Seeding is idempotent; re-running it refreshes demo/real
content and the admin user.

### 5. Deploy and verify

Deploy from the Vercel dashboard (or push to `main`). Then check:
homepage, `/courses`, `/programs/mbs`, `/admin/login` (log in and
**change the admin password**), submit a test enquiry and confirm it
appears in the admin inbox. Runtime logs are in Vercel → Logs
(`LOG_CHANNEL=stderr`).

### 6. Custom domain (later)

Vercel Project → Settings → Domains → add your domain and follow the
DNS instructions, then update `APP_URL` to the https domain and
redeploy.

## Verification (Batch 1, 2026-12-13)
- Real `composer create-project laravel/laravel:^12.0`; framework v12.77.0.
  The build machine lacked ext-dom/ext-xml, so local install used
  `--ignore-platform-reqs --no-dev`; `vendor/` is present locally and
  `composer.lock` is committed. On a normal PHP 8.3 host, plain
  `composer install` works. `php artisan serve` crashes on that build
  machine only (Termwind needs ext-dom); the app was served with
  `php -S 127.0.0.1:8123 -t public` for verification.
- `php -l` clean on DemoData, PageController, routes.
- `php artisan route:list`: 21 routes.
- `npm run build` succeeded (Tailwind + Alpine).
- HTTP checks: all 27 public URLs (home, courses + filters, course detail,
  4 class levels, 4 streams, teachers, teacher, materials, blog, article,
  about, contact, faq, login, register, privacy, terms, images) returned
  200; unknown course/teacher/article/class slugs returned 404;
  `/sitemap.xml` returns 200 through the front controller (27 URLs).
- Homepage HTML verified to contain every approved section; compiled CSS
  verified to contain the brand colours and font families.
- Feature tests added in `tests/Feature/PublicPagesTest.php`
  (run with `php artisan test` after a full `composer install` including
  dev dependencies; PHPUnit was not installed on the build machine).
- Not verified: visual screenshot rendering (no browser on the build
  machine) — responsive behaviour was checked by markup/CSS inspection
  (fluid grids, clamp typography, no large fixed widths).

## Batch roadmap
See `../arramedu/BATCH-PLAN.md`: Batch 2 MySQL + custom Blade admin,
3 dynamic public site (done), 4 student accounts/enrolment, 5 Nepal payments
(eSewa/Khalti/manual), 6 LMS lessons, 7 live classes, 8 teacher dashboard,
9 testing/deployment, 10 growth.

## Verification (Batch 2, 2026-12-13)
- Migrations + seeders ran on **SQLite** locally (this machine has no MySQL
  server; MySQL itself was **not** tested). Seeded counts: 4 levels,
  12 classes, 4 streams, 15 subjects (81 class-subject + 21 stream-subject
  links), 4 teachers, 8 courses, 8 chapters, 8 lessons, 8 live classes
  (all `starts_at` null = schedule to be announced, no meeting links),
  4 materials, 3 articles, 3 testimonials, 7 FAQs, 14 settings,
  2 demo enquiries, 1 admin user. The build machine lacks ext-dom/ext-xml;
  the Ubuntu php8.3-xml package was extracted locally to run artisan/PHPUnit.
- PHPUnit: **16 tests, 111 assertions, all passing** (10 admin tests: guest
  redirect, non-admin 403, admin login, non-admin login rejected, course /
  teacher / live-class CRUD, settings update, enquiry mark-read/replied,
  admin pages render, thumbnail + PDF upload; plus Batch 1 public tests).
- Live serve + curl: all key public URLs 200 (homepage, courses, course
  detail, class level, stream, teachers, materials, blog, about, contact,
  FAQ, login, register, privacy, terms, sitemap), guest `/admin` redirects
  to `/admin/login`, seeded admin login succeeds and dashboard / courses /
  live classes / enquiries / settings / course-create pages return 200.
- `npm run build` succeeded; `php artisan storage:link` created.
- Not verified: MySQL server execution, visual screenshot QA of the admin
  (no browser on the build machine) — layout checked by markup/CSS and
  rendered-HTML assertions in tests.

## Verification (Batch 3, 2026-12-13)
- PHPUnit: **28 tests, 249 assertions, all passing** (12 new Batch 3 tests:
  homepage renders seeded DB content, empty states, catalogue
  filters/search/sort/pagination, draft/soft-deleted hidden + 404,
  course detail hides lesson video/notes + meeting link, upcoming
  excludes past/cancelled with null-schedule text, enquiry/contact/
  notify forms save + appear in admin inbox, validation + honeypot,
  materials free download vs gated, DB sitemap, settings change reflects
  in footer/stats/WhatsApp, teacher courses taught; plus Batch 1 public
  and Batch 2 admin tests). Tests run on SQLite; MySQL was **not** tested
  (no MySQL server on the build machine) — queries stay MySQL-compatible.
- Fresh `migrate:fresh --seed` on a clean SQLite database verified
  (4 levels, 12 classes, 4 streams, 15 subjects, 4 teachers, 8 courses,
  8 live classes, 4 materials, 3 articles, 3 testimonials, 7 FAQs,
  14 settings, 2 demo enquiries).
- Live serve + curl: all 27 key public URLs 200 (including filtered
  catalogue/materials), unknown course 404, guest `/admin` 302 to login,
  sitemap lists 31 URLs from the database. A real contact-form POST
  (CSRF + cookies) saved an enquiry that then appeared in the admin
  inbox after admin login (test row deleted afterwards).
- Privacy check: secret meeting-link/video/notes values planted in the
  database did not appear in homepage, catalogue or course-detail HTML;
  public views/controllers contain no references to those private fields.
- `php -l` clean across app/routes/database/tests/config; `npm run build`
  succeeded. Note: this build machine has no system PHP; PHP 8.3.6 was
  extracted locally from Ubuntu packages (incl. php8.3-xml) to run
  artisan/PHPUnit — no project code depends on that workaround.
- Not verified: MySQL server execution, visual screenshot QA (no browser
  on the build machine) — design/markup unchanged from Batch 1, checked
  via rendered HTML and tests.

## Verification (Batch 0 real data, 2026-12-13)
- Research: Facebook connector not connected, so facts came from the
  public profile (Ram Khadka @Aarem99, 6,387 followers), the public
  YouTube channel, and indexed public posts/video descriptions —
  full source list in `../arramedu/REAL-DATA-Aarem.md`.
- Fresh `migrate:fresh --seed` on SQLite + idempotent re-seed verified:
  1 teacher (Ram Khadka), 8 real courses, 8 live classes (schedule to
  be announced), 4 materials, 2 articles, 0 testimonials, 6 FAQs,
  25 subjects; settings carry real name/WhatsApp/socials/stats.
  Re-seeding an existing database removes the old Batch 1 demo rows.
- PHPUnit: **28 tests, 253 assertions, all passing** (assertions updated
  to real content; homepage asserts real WhatsApp/Facebook/stat and
  that no fake testimonials or old ArramEdu branding remain).
- Live serve + curl: home, courses, course detail, teachers, teacher
  profile, about, contact, FAQ, blog, materials, admin login all 200;
  homepage HTML contains the real name (14×), WhatsApp link, Facebook
  and YouTube URLs, 6,387 stat and Ram Khadka; no ArramEdu branding,
  placeholder phone or demo testimonials remain (only the clearly
  marked email placeholder and form input placeholders).
- `php -l` clean. No CSS/JS changed, so `public/build` is unchanged
  (no npm build needed). MySQL still untested locally (SQLite only);
  visual screenshot QA still pending.

## Verification (Bachelor/Master pivot, 2026-12-13)
- Pivot migration tested on a copy of the pre-pivot database:
  migrate, rollback and re-migrate all succeed on SQLite.
- Fresh `migrate:fresh --seed` and migrate+seed (twice) on the
  pre-pivot database converge to identical counts: 2 degree levels,
  6 programs, 12 semesters, 13 subjects, 1 teacher, 8 courses
  (15 course-program links), 8 live classes, 4 materials, 2 articles,
  0 testimonials, 6 FAQs, 14 settings, 2 demo enquiries. Old school
  levels/programs/subjects are removed from the existing database.
- PHPUnit: **30 tests, 311 assertions, all passing** (homepage asserts
  no "Class 1"/"SEE"/"+2" wording; program pages, legacy 301
  redirects, program/semester/level catalogue filters, enquiry
  program/semester labels, DB sitemap with /levels + /programs).
- Live serve + curl: home, /programs/bba, /programs/mbs,
  /levels/bachelor, /levels/master, filtered catalogue, course
  detail, teachers, about, contact, materials, blog, FAQ, register
  and /admin/login all 200; /classes/primary and /streams/science
  301 to /courses, /classes/bachelor 301 to /levels/bachelor,
  /streams/mbs 301 to /programs/mbs; sitemap (via front controller)
  lists 27 URLs with no /classes or /streams entries; homepage HTML
  contains no school wording. Admin login flow checked live:
  dashboard, programs, semesters, levels, courses, course-create
  (program multi-select + "Bachelor Level · 1st Semester" semester
  options) and enquiries all 200.
- `php -l` clean across app/routes/database/resources/tests/config.
  No CSS/JS changed, so `public/build` is unchanged (no npm build
  needed). MySQL still untested locally (SQLite only; renames and
  foreign keys are MySQL-compatible); visual screenshot QA pending.

## Class 8–12 added (2026-12-13)

At the academy's direction, Class 8, 9, 10 (SEE), 11 and 12 (+2) now
sit alongside Bachelor/Master: levels `secondary` and
`higher-secondary` (no semesters), programs `class-8` … `class-12`
(`/programs/class-10` etc.), standard Nepal-curriculum school
subjects (admin-editable), and one online-tuition course per class
(price null = "to be announced"; no teacher assigned until the
academy sets one in admin — Ram Khadka remains the Bachelor/Master
lecturer). School students register without semester/university;
degree students still require both. Homepage hero/slider, header and
footer program groups, catalogue filters, sitemap and SEO copy cover
Class 8 to Master; programs stat is 11. `database/vercel-seed.sql`
regenerated (zero user data, no meeting links). PHPUnit: **108
tests, 994 assertions, all passing**.

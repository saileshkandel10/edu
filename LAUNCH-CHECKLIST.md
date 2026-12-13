# Aarem Online Educational Academy — Launch Checklist (Batch 9)

Current state: Batches 1–8 live on Vercel with a **temporary self-seeding
SQLite database** (`database/vercel-seed.sql`). Content resets on cold
start; enquiries, accounts, orders, attendance and uploads do **not**
persist. Do not invite real students or take real payments until
section 1 (permanent database) and section 2 (storage) are done.

---

## 1. Permanent database (launch blocker)

### Option A — Neon Postgres on Vercel (recommended)
1. Vercel project `aarem-edu` → **Storage** → **Create Database** →
   **Neon** → Free plan → name `aarem-edu-db`, region Mumbai
   (`ap-south-1`) if offered → connect to Production + Preview.
2. Neon adds `DATABASE_URL` etc. Laravel needs discrete vars — set in
   Vercel → Settings → Environment Variables (Production):
   `DB_CONNECTION=pgsql`, `DB_HOST=<endpoint>-pooler.<region>.aws.neon.tech`,
   `DB_PORT=5432`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`,
   `DB_SSLMODE=require`. Setting `DB_HOST` disables the SQLite fallback.
3. Migrate + seed from a machine with PHP 8.3 and network access:
   ```bash
   DB_CONNECTION=pgsql DB_HOST=... DB_PORT=5432 DB_DATABASE=... \
   DB_USERNAME=... DB_PASSWORD=... DB_SSLMODE=require \
   ADMIN_NAME="Aarem Admin" ADMIN_EMAIL=<real admin email> \
   ADMIN_PASSWORD='<strong unique password>' \
   php artisan migrate --force --seed
   ```
4. Redeploy, then verify: homepage, `/courses`, `/programs/mbs`,
   `/admin/login` (new admin), register a test student, submit a test
   enquiry, confirm both still exist after a redeploy (persistence).
5. Migrations were audited for Postgres (no enums; `json` meta column;
   boolean defaults; renames in the pivot migration are standard
   Laravel). They have **not yet been executed against Postgres** —
   step 3 is the first real run; fix forward if anything errors.

### Option B — MySQL on cPanel/Hostinger (long-term robust)
Create DB + user in cPanel, set `DB_CONNECTION=mysql` etc. in `.env`,
`php artisan migrate --force --seed`, point the domain document root
at `public/`, enable AutoSSL + Force HTTPS. Same untested-on-MySQL
caveat: migrations avoid engine-specific types, first run verifies.

## 2. Persistent file storage (launch blocker for uploads)
Receipts, lesson notes, materials and photos need durable storage.
- S3-compatible (AWS S3 / Cloudflare R2 / Bunny Storage): set
  `FILESYSTEM_DISK=s3`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`,
  `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_ENDPOINT` (R2/Bunny),
  `AWS_USE_PATH_STYLE_ENDPOINT=true` where required.
  Note: private disks (`local`) are used for receipts/notes — confirm
  the `local` disk is repointed or move those to a private S3 bucket
  before real receipts are uploaded.
- Or keep uploads on cPanel hosting where disk persists.

## 3. Email (SMTP)
Password reset, verification, enrolment decisions and live-class
reminders need real mail: `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT=587`,
`MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS=no-reply@<domain>`
(SPF/DKIM records at the domain registrar). Test: forgot-password flow.
Only then consider enforcing email verification.

## 4. Scheduler + queue
- Cron (cPanel / external cron hitting a protected endpoint):
  `* * * * * php /path/artisan schedule:run` — runs the hourly
  `classes:send-reminders`. Vercel has no scheduler; reminders stay
  in-app only there.
- Queue: `QUEUE_CONNECTION=database` + a worker
  (`php artisan queue:work`) on cPanel; on Vercel keep `sync`.

## 5. Domain + SSL
Buy/point the academy domain, add it in Vercel (or cPanel), update
`APP_URL=https://<domain>`, redeploy, verify HTTPS + www redirect.
HSTS is sent automatically in production over HTTPS (Batch 9).

## 6. Environment variables

| Variable | Required | Where to get it |
|---|---|---|
| `APP_NAME`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `APP_TIMEZONE=Asia/Kathmandu` | yes | set manually |
| `APP_KEY` | yes | `php artisan key:generate --show`, store only in host env |
| `DB_CONNECTION/HOST/PORT/DATABASE/USERNAME/PASSWORD` (+`DB_SSLMODE=require` for Neon) | yes | Neon / cPanel MySQL |
| `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION` | yes | set manually |
| `SESSION_SECURE_COOKIE` | optional | defaults true in production |
| `ADMIN_NAME/EMAIL/PASSWORD` | seed only | choose; change password after first login |
| `MAIL_*` | for email | SMTP provider |
| `ESEWA_ENV/PRODUCT_CODE/SECRET_KEY` | payments | eSewa merchant onboarding |
| `KHALTI_ENV/SECRET_KEY` | payments | Khalti merchant (KYC) |
| `AWS_*` / `FILESYSTEM_DISK` | uploads | S3/R2/Bunny |
| `GA_MEASUREMENT_ID` | optional | Google Analytics 4 (`G-...`) |
| `GOOGLE_SITE_VERIFICATION` | optional | Search Console HTML tag token |

Never commit real values; the GitHub repo is public.

## 7. Accounts
- Admin: seeded from `ADMIN_*`; change password after first login.
- Teacher (Ram Khadka): Admin → Teachers → **Login** → set email +
  password. No teacher account exists until you create it.
- Set teacher revenue-share % in admin if earnings view is wanted.

## 8. Real content still needed from the academy
- [ ] Course fees (admin → Courses → price; checkout hides until set)
- [ ] Live-class timetable + Zoom/Meet links (admin → Live Classes)
- [ ] Lesson videos: unlisted YouTube/Vimeo/Bunny URLs (Admin → Curriculum)
- [ ] Bank/wallet details for manual payment (admin → Settings)
- [ ] Academy email, exact address (Settings; placeholders shown until then)
- [ ] Ram Khadka photo, qualifications, experience years
- [ ] Refund/Privacy/Terms legal text confirmation
- [ ] Testimonials only if real, named reviews exist

## 9. Payments go-live
1. eSewa/Khalti merchant accounts approved; production keys in env,
   `ESEWA_ENV=production`, `KHALTI_ENV=production`.
2. Test one small real transaction end-to-end (pay → enrolment
   approved → invoice), then refund-record it.
3. Confirm callback URLs use the final `APP_URL` domain.

## 10. Backups + rollback
- Daily: `scripts/backup-db.sh` via cron with DB env vars; keep 14
  copies off-server (download weekly). **Test a restore** into a
  scratch database before launch and quarterly.
- Uploads bucket: enable versioning if available.
- Rollback: Vercel → Deployments → promote previous; code rollback =
  redeploy previous GitHub commit. DB migrations are forward-only in
  production; restore from backup if a migration goes wrong.

## 11. Monitoring
- Uptime check (e.g. UptimeRobot free) on `/` and `/up` (health).
- Vercel runtime logs / cPanel error log weekly; watch for
  `[aarem-vercel-fallback]` (means external DB not configured).
- Search Console: verify domain, submit `/sitemap.xml`.
- Analytics: set `GA_MEASUREMENT_ID` when ready.

## 12. Pre-launch smoke test
Homepage, courses + filters, program page, course detail, register,
login, enrol request, admin approve, checkout (sandbox), lesson
preview, live-class join window, enquiry → admin inbox, password
reset email, mobile 375px pass, 404 page, robots.txt, sitemap.xml.

## Known limitations (documented, not launch blockers)
- No Content-Security-Policy yet (video embeds/fonts need a tested
  policy); frame-ancestors + other headers are set.
- YouTube unlisted lessons are link-sharing, not DRM; Bunny/Vimeo
  domain restriction recommended when revenue justifies it.
- Refunds are record-only; gateway refund APIs not called.
- Visual screenshot QA still pending (see Batch 9 report).

# Iris: Project Plan

A private website for storing personal vision correction history (exams, prescriptions, eyewear, scans). It runs on your own computer with Docker Compose, is reachable over the internet through an ngrok tunnel, and is **invite-only**: an administrator invites everyone, and there is no public registration.

**Stack:** CodeIgniter 4 · PHP 8.2 · MySQL 8.0+ · React (Vite) · Docker Compose · ngrok

*Revision note (2026-10-18): scaled back for cost. The AWS EC2 / S3 / domain plan is parked in the appendix at the end.*

---

## Decisions

| Area | Decision |
|---|---|
| Users | Multi-user, **invite-only**. An administrator creates invitations; there is no public sign-up page or endpoint |
| Roles | `admin` and `user`. The first admin is created from the command line |
| Admin privacy | Admins manage accounts (invite, deactivate, reset password). **By default admins cannot read other users' health records** |
| Record | One visit = exam details + prescription lines (OD/OS) + eyewear |
| Isolation | All queries scoped by `user_id`; other users' records return 404; cross-user tests required |
| Deletion | Soft deletes only (CI4 soft-delete support on all tables) |
| Scans | JPG, PNG, PDF only; max 5 MB; stored on **plain disk in a Docker volume**; random filenames; outside the web root; served through an authenticated endpoint. Storage code sits behind an interface so S3 can be added later |
| Exports | CSV and PDF |
| Hosting | Your own machine, Docker Compose. No cloud cost |
| Public access | ngrok free tunnel pointing at the nginx container. Optional second lock: ngrok's OAuth (Google) sign-in in front of the site |
| Email | **Not required.** The admin copies invite and password-reset links and sends them manually. SMTP can be added later |
| Domain | None; the free ngrok-assigned domain |
| Backups | Nightly MySQL dump + copy of the uploads volume to somewhere off your machine; test a restore once |

## Data model

- `users`: email, password hash, display name, `role` (admin/user), `is_active`, timestamps, soft delete
- `invitations`: `invited_by`, label/email, **hashed** token, expires at, accepted at (single use)
- `records`: `user_id`, visit date, clinic/doctor, notes, next-exam-due date
- `prescription_lines`: `record_id`, eye (OD/OS), sphere, cylinder, axis, add, prism, base, PD, contact-lens fields (base curve, diameter, brand)
- `eyewear`: `record_id`, type (glasses/contacts), brand/model, purchase date, shop, cost
- `attachments`: `record_id`, original filename, stored path (relative), MIME type, size

Notes: sphere/cylinder/add as `DECIMAL(4,2)` in quarter-diopter steps; axis as `SMALLINT` constrained to 0-180. All tables use soft deletes.

## How invitations work

1. Admin clicks "Invite user" and gets a one-time link, e.g. `https://<your-ngrok-domain>/accept-invite?token=...`
2. Admin sends the link to the person (chat, message, etc.). No email system needed.
3. The invitee opens it, chooses a display name and password, and the account is created.
4. The token is stored **hashed** (like a password), expires (e.g. after 48 hours), and works once.
5. Password resets use the same idea: the admin generates a one-time reset link for a user.

---

## Phase 0: Foundation
**Goal:** a skeleton that starts with one command.
- Repo layout: `backend/` (CI4), `frontend/` (React + Vite), `docker/`
- Docker Compose: PHP-FPM 8.2, nginx, MySQL 8.0, with named volumes `mysql_data` and `uploads_data`
- `.env` handling, migrations wired up, test/lint workflow
- **Done when:** `docker compose up` shows a React page calling a CI4 health endpoint backed by MySQL.

## Phase 1: Core MVP (login and records)
**Goal:** log in and keep your vision history.
- Auth: login, logout, change password; rate limiting on login; HttpOnly + Secure + SameSite session cookie
- A CLI command (e.g. `php spark iris:create-admin`) to create the first admin
- Schema: `users`, `records`, `prescription_lines`, `eyewear`, all soft-deleted
- Ownership scoping in one shared place (base model/filter) + cross-user tests
- API: CRUD for records with nested prescription lines and eyewear
- Validation: quarter-diopter steps, axis 0-180, required fields
- React: login page, record list (newest first), record form with OD/OS grid
- **Done when:** you can log in and manage your own records, and a test second user cannot see them.

## Phase 2: Administration and invitations
**Goal:** safely add other people.
- Admin-only area (role check on every admin route)
- Create invitations (hashed, expiring, single-use tokens); invite-accept page
- Admin can deactivate/reactivate users and generate password-reset links
- **No public registration route exists**; a test confirms `/register` returns 404
- Admin screens show accounts only, never other users' records
- **Done when:** an invite works end to end, and expired, used or tampered tokens are rejected.

## Phase 3: Scans (disk storage)
**Goal:** attach prescription scans to a record.
- Accept JPG, PNG and PDF only; verify the real MIME type (not just the extension); 5 MB cap; per-record file limit
- Save to the `uploads_data` volume under a per-user folder with a random filename, **outside the web root** (nginx never serves it directly)
- Download/preview through an authenticated endpoint that checks ownership, then streams the file
- A storage interface (`save`, `read`, `delete`) so an S3 driver can be added later
- Soft-deleted records keep their files; purge policy decided later
- **Done when:** you can upload, view and download a scan, and another user cannot reach it.

## Phase 4: Exports
**Goal:** get your data out.
- CSV: one row per prescription line, streamed, scoped to the requester
- PDF: full history or single record (Dompdf or mPDF), optional scan thumbnails
- **Done when:** both exports open correctly and contain only the requester's data.

## Phase 5: Go live (ngrok) and backups
**Goal:** reachable from your phone, safely, with your data protected.
- Compose settings for everyday running: `restart: unless-stopped`, only nginx reachable, no database port published
- Run an ngrok tunnel to the nginx container (as a container or on the host)
- HTTPS awareness: ngrok terminates HTTPS, so CI4 must trust the proxy headers and use secure cookies
- Test that ngrok's browser warning page does not break the React app's API calls
- Optional second lock: ngrok OAuth (Google) sign-in in front of the site
- Security headers, rate limiting review, `composer audit` and `npm audit`
- Backups: nightly `mysqldump` + copy of `uploads_data` to an external drive or free cloud storage; **do one test restore**
- **Done when:** you can use Iris from your phone on mobile data, and a backup has been restored successfully once.

## Phase 6: Extras
Pick in any order:
- Progression chart (sphere/cylinder over time, per eye)
- Next-exam reminders shown inside the app (no email needed)
- Search and filters (clinic, date range, eyewear type)
- Dark mode and mobile polish
- Admin purge job for long-soft-deleted data and its files
- Optional later: SMTP email for invites/resets, S3 storage driver, Tailscale for private-only access, multiple profiles per account

---

## Running it with ngrok: what to know
- **Free plan limits** (checked 2026-10-18; verify on ngrok.com/pricing): one ngrok-assigned domain, 1 GB outbound data and 20k requests per month, a browser warning page on HTTP endpoints, OAuth for up to 3 monthly active users, 1 team member.
- **Your computer must be on** and Docker running whenever you or an invitee wants to use the site.
- **Anything public gets probed by bots.** Keep the login rate limit, keep registration closed, and consider the OAuth lock.
- **Your tunnel URL is a secret-ish address.** Do not post it publicly.
- **Tailscale** (free Personal plan: up to 6 users, unlimited devices) is a private alternative: reachable only from your own devices, never exposed to the internet.

## Backups
Your computer is the only copy, so backups are not optional:
- **What:** the MySQL database and the `uploads_data` volume.
- **How often:** nightly, with a few days of history kept.
- **Where:** an external drive and/or free cloud storage.
- **Verify:** restore into a fresh Docker setup at least once. A backup you have never restored is not yet proven.

## Risks
- **Public exposure of health data:** keep invite-only, rate limits, strong passwords, and consider the ngrok OAuth lock.
- **Single copy on your laptop:** disk failure or theft loses everything without backups.
- **Ownership leaks:** biggest multi-user code risk; write cross-user tests in Phase 1.
- **Invite/reset token leaks:** hashed, expiring, single-use, never logged.
- **Soft deletes vs privacy:** data is never truly erased until the Phase 6 purge job exists.
- **ngrok quotas and availability:** the free quota can run out, and the tunnel only works while your machine is on.

---

## Appendix: parked cloud hosting plan
Dropped for cost; kept for when the budget allows. Because the app runs in Docker and storage sits behind an interface, moving later is mostly configuration.
- **Compute:** AWS EC2 in `ap-southeast-1`. `t3.small` (2 vCPU, 2 GiB) was USD 0.0264/hour, about USD 19/month; `t4g.small` (ARM) was USD 0.0212/hour, about USD 15.50/month. Monthly figures are my estimates (hourly x 730), compute only. EBS disk, public IPv4 and data transfer are extra and were not priced.
- **Storage:** AWS S3 with a private bucket, versioning, and an IAM role on the instance (no keys on the server).
- **Free tier:** new AWS accounts may get credits (reported as up to USD 200 for 6 months in July 2025); verify current terms in the console.
- **Domain and email:** a `.com` is about USD 10/year; password-reset email needs SPF/DKIM on a domain you control.
- **Deploy process then:** CI builds images tagged by commit SHA, pushes to a registry, deploys over SSH or AWS Systems Manager, runs migrations, smoke-tests, and can roll back to the previous tag (migrations must be backward compatible).

## Sources (checked 2026-10-18)
- ngrok pricing: https://ngrok.com/pricing
- Tailscale pricing: https://tailscale.com/pricing
- EC2 `t3.small` price, Singapore: https://www.doit.com/compute/spot/ap-southeast-1/t3.small
- EC2 `t4g.small` price, Singapore: https://aws-pricing.com/t4g.small.html
- AWS Free Tier changes (July 2025, Techzine; verify in the AWS console): https://www.techzine.eu/news/applications/133095/aws-renews-free-tier-with-credit-up-to-200/
- .com registrar comparison (Porkbun's own page): https://porkbun.com/about/domain-cost-calculator/com.txt

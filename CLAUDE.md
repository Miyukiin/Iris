# Iris

A private website for one person's corrective vision history (exams, prescriptions, eyewear, scans),
plus the few people they invite. Self-hosted with Docker Compose on the owner's own computer, optionally
public through an ngrok tunnel. No cloud hosting, because of cost.

Read `README.md` for how to run it and where things are, and `PLAN.md` for decisions and phases.
Where they differ, the end of `README.md` is newer.

## The person you are working with

A junior developer. Explain the reason behind a change in plain language, define new terms the first
time, work in small steps that can be run and checked, and comment code where the intent is not obvious.

## Stack

CodeIgniter 4.7 on PHP 8.2, MySQL 8.0, React 19 with Vite (plain JavaScript, plain CSS), nginx.
PHP, Composer and Node run inside Docker, so do not assume they are installed on the computer.

## Commands

- Run: `docker compose up -d --build`, then http://localhost:8080
- Develop with live reload: `docker compose -f compose.yml -f compose.dev.yml up --build`, then http://localhost:5173
- Server tests: `docker compose -f compose.test.yml run --rm --build tests`, then `docker compose -f compose.test.yml down`
- Some server tests: add `--filter PrivacyTest` after `tests`
- Website tests: `docker run --rm -v "${PWD}/frontend:/app" -w /app node:22-alpine npm test`

## Rules that must not break

- Never run `docker compose down -v` or delete volumes: that erases the owner's real health data.
  Make a backup first (`docker compose exec backup iris-backup now`) before anything risky.
- Health records are read and written only through `App\Libraries\VisionRecords`, which limits every
  query to one user. Someone else's record is a 404, never a 403. Extend `PrivacyTest` for every new
  route that touches records.
- Admins manage accounts only. They never see other people's records.
- No public registration. Accounts come from invitations or `php spark iris:create-admin`.
- Invitation and reset tokens are stored hashed, expire, work once, and travel after `#` in the link.
- Soft deletes everywhere. Files of deleted scans stay on disk.
- Scans: JPG, PNG, PDF, 5 MB, checked by content, stored outside the web root through `StorageInterface`.
- Validate on the server in `RecordValidator`. Powers in 0.25 steps, axis 0 to 180.
- Every request that changes something needs the `X-Requested-With: iris` header (CSRF protection).
- Database changes go in a new migration file. Never edit one that has already run.
- Never commit `.env` or `backups/`, and do not print their contents.

## Status (25 December 2026)

Done: Phases 0 to 4, backup and restore, and from Phase 6 the chart, next-exam notice, dark mode and phone layout.
Not tested yet: the live ngrok tunnel and the Google lock (`compose.google.yml`), which need the owner's account.
Not built: search and filters, a purge job for deleted data, scan thumbnails in the PDF, S3 storage, email.

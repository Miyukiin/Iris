# Iris

A private vision correction repository. Records exams, prescriptions, eyewear and scans.
It runs on your own computer. Accounts are by invitation only.

> **Personal use only:** Iris is a private, personal project. It is not a product or a public service.

> **AI disclosure:** This project was built with heavy assistance from AI. Its purpose is to explore
> how far an AI agent can take a project with minimal human intervention and still provide usable, and maintainable output.

## Start it for the first time

You need [Docker Desktop](https://www.docker.com/products/docker-desktop/), installed and running.
Nothing else: PHP, MySQL and Node all live inside Docker.

1. Open a terminal in this folder (the one with `compose.yml`).
2. Make your settings file:
   - Mac or Linux: `cp .env.example .env`
   - Windows: `copy .env.example .env`
3. Open `.env` in a text editor and put a long random text after `DB_PASSWORD=`. Letters and digits only.
4. Build and start Iris. The first time takes several minutes.
   ```
   docker compose up -d --build
   ```
5. Create your administrator account. It asks for your email, name and a password.
   ```
   docker compose exec backend php spark iris:create-admin
   ```
6. Open <http://localhost:8080> and log in.

Iris now starts by itself whenever Docker starts. To stop it: `docker compose down`.
Your data stays. **Never add `-v`** to that command: `docker compose down -v` deletes the data.

## Everyday commands

| I want to | Command |
|---|---|
| See if everything runs | `docker compose ps` |
| Read error messages | `docker compose logs backend` |
| Change a forgotten password, also my own | `docker compose exec backend php spark iris:set-password` |
| Make a backup now | `docker compose exec backup iris-backup now` |
| List my backups | `docker compose exec backup iris-backup list` |
| Put a backup back | `docker compose exec backup iris-backup restore iris-20261225-034538` |

## Backups

Your computer holds the only copy of your data. Iris makes a backup once a day while it is
running, into the `backups` folder, and keeps the last 14. A backup on the same disk does not
help when that disk dies, so set `BACKUP_DIR` in `.env` to an external drive or a folder that a
cloud service syncs, then run `docker compose up -d`.

Backups are not encrypted. Whoever can open that folder can read your records.

Try a restore once, so you know it works. A restore replaces the current data, and first saves
the current state as another backup.

To move to a new computer: copy this folder and your backups there, start Iris, then restore.

## Reach it from your phone (ngrok)

ngrok gives your computer a public web address. **It puts the login page on the internet**, so use
a strong password and do not post the address anywhere.

1. Make a free account at <https://ngrok.com> and copy your token from
   <https://dashboard.ngrok.com/get-started/your-authtoken> into `.env`, after `NGROK_AUTHTOKEN=`.
2. Start Iris with the tunnel:
   ```
   docker compose --profile public up -d
   ```
3. Your address is on the ngrok dashboard under Domains. It stays the same.
4. To close the tunnel: `docker compose --profile public stop ngrok`

The free plan (checked 25 December 2026) allows 1 GB and 20,000 requests a month, and shows each
visitor a warning page about once a week: click "Visit Site". Your computer has to be on.

**A second lock.** ngrok can ask for a Google login before anyone even sees Iris. Put the allowed
addresses in `docker/ngrok/google.yml`, then start with:
```
docker compose -f compose.yml -f compose.google.yml --profile public up -d
```

## Invite someone

Open Iris **through your ngrok address** (a link made on `localhost` only works on your own
computer), go to People, enter their email and send them the link yourself. It works once, for 48
hours. You can deactivate accounts and make password-reset links, but you cannot see anyone else's
records in Iris. As the owner of the computer you could still read the database and the backups, so
be open about that with the people you invite.

## Change the code

```
docker compose -f compose.yml -f compose.dev.yml up --build
```
Open <http://localhost:5173>. Edits in `frontend/src` and `backend/app` show up right away.
When you are done, press Ctrl+C and run the normal `docker compose up -d --build`.

Run the tests:
```
docker compose -f compose.test.yml run --rm --build tests
docker compose -f compose.test.yml down
```

### Where things are

```
compose.yml                  which containers exist and how they connect
docker/                      how each container is built, nginx settings, backup script
backend/                     the API: PHP 8.2 with CodeIgniter 4
  app/Config/Routes.php        every address the API answers. Start reading here
  app/Controllers/             one method per address: read input, call a library, answer
  app/Libraries/VisionRecords.php    the only code that touches health records
  app/Libraries/RecordValidator.php  the rules for a valid prescription
  app/Filters/                 checks that run before controllers: logged in? admin?
  app/Database/Migrations/     the database structure
  tests/feature/PrivacyTest.php      proves that users cannot reach each other's data
frontend/                    the website: React with Vite
  src/App.jsx                  the list of pages
  src/api.js                   the only file that talks to the API
  src/pages/  src/components/  src/styles.css
```

What happens when you save a visit: `VisitForm.jsx` calls `api.js`, nginx passes `/api/records` to
PHP, `Routes.php` picks `Records::create`, `AuthFilter` checks that you are logged in,
`RecordValidator` checks the numbers, and `VisionRecords` saves them under your user ID.

### Words you will meet

- **Container**: a small sealed computer inside your computer that runs one program.
- **Volume**: storage that survives when a container is replaced. Your data is in `mysql_data` and `uploads_data`.
- **Migration**: a numbered change to the database structure that runs exactly once.
- **Soft delete**: marking a row as deleted instead of removing it. Nothing you delete in Iris is truly erased yet.
- **Reverse proxy**: a server that receives requests and passes them on. Here that is nginx, and in front of it ngrok.
- **CSRF**: another website making your browser act on Iris. See `app/Filters/ClientHeaderFilter.php`.

## Compared with PLAN.md

Phases 0 to 4 are built, and Phase 5 is ready for you to switch on. From Phase 6 there are the
chart, the next-exam notice, dark mode and the phone layout. Small differences:

- Glasses and contact lens prescriptions are stored separately, because the numbers differ.
- One-time links use `#token=` instead of `?token=`. Browsers never send the part after `#`, so the
  token stays out of server logs.
- Backups run when the last one is a day old, not at a fixed hour, because a laptop may be asleep.

Not built: search and filters, permanently erasing deleted data, scan thumbnails in the PDF.

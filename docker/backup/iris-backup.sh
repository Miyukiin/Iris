#!/bin/bash
# Backs up the database and the scans.
#
#   iris-backup schedule         run forever, one backup a day (what compose starts)
#   iris-backup now              make a backup right now
#   iris-backup list             show the backups you have
#   iris-backup restore <name>   put a backup back, replacing the current data
#
# A backup is one folder: database.sql.gz and uploads.tar.gz.
set -euo pipefail

BACKUPS=/backups
UPLOADS=/uploads
KEEP=${BACKUP_KEEP:-14}
export MYSQL_PWD="$DB_PASSWORD" # Keeps the password out of the process list.

say() { echo "$(date -u '+%Y-%m-%d %H:%M:%S') UTC  $*"; }

list() { find "$BACKUPS" -mindepth 1 -maxdepth 1 -type d -name 'iris-*' -printf '%f\n' | sort; }

backup() {
    local name work
    name="iris-$(date -u +%Y%m%d-%H%M%S)"
    work="$BACKUPS/.unfinished-$name"
    mkdir -p "$work"

    # --single-transaction copies one consistent moment without blocking the app.
    mysqldump --host=db --user=iris --single-transaction --no-tablespaces iris | gzip > "$work/database.sql.gz"
    tar -czf "$work/uploads.tar.gz" -C "$UPLOADS" .

    # Read both back before calling it a backup.
    gzip -t "$work/database.sql.gz"
    gzip -t "$work/uploads.tar.gz"

    # Renaming last means a folder called iris-... is always complete.
    mv "$work" "$BACKUPS/$name"
    say "Backup finished: $name"

    list | head -n "-$KEEP" | while read -r old; do
        rm -rf "${BACKUPS:?}/$old"
        say "Removed old backup: $old"
    done
}

restore() {
    local from="$BACKUPS/${1:-}"
    if [[ ! "${1:-}" =~ ^iris-[0-9]{8}-[0-9]{6}$ || ! -d "$from" ]]; then
        echo "Give the name of a backup:"
        list
        exit 1
    fi
    gzip -t "$from/database.sql.gz"
    gzip -t "$from/uploads.tar.gz"

    say "Saving the current state first, in case you change your mind..."
    KEEP=100000 backup

    say "Restoring $1..."
    gunzip -c "$from/database.sql.gz" | mysql --host=db --user=iris iris
    find "$UPLOADS" -mindepth 1 -delete
    tar -xzf "$from/uploads.tar.gz" -C "$UPLOADS"
    say "Restored $1."
}

schedule() {
    say "Backup service started. One backup a day, keeping the last $KEEP."
    # We ask "is the newest backup a day old?" instead of "is it 2 AM?", so a
    # laptop that sleeps at night still gets its backup when it wakes up.
    while true; do
        rm -rf "$BACKUPS"/.unfinished-*
        if [[ -z "$(find "$BACKUPS" -mindepth 1 -maxdepth 1 -name 'iris-*' -mmin -1440)" ]]; then
            # In a separate process, so that one failure does not end the loop.
            "$0" now || say "BACKUP FAILED. Trying again in 10 minutes."
        fi
        sleep 600 & wait $!
    done
}

trap 'exit 0' TERM INT

case "${1:-}" in
    schedule) schedule ;;
    now)      backup ;;
    list)     list ;;
    restore)  restore "${2:-}" ;;
    *)        echo "Use: now, list, or restore <name>"; exit 1 ;;
esac

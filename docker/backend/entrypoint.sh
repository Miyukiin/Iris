#!/bin/sh
# Runs every time the backend container starts.
set -e

if [ "$1" = "php-fpm" ]; then
    echo "Iris: updating the database structure if needed..."
    php spark migrate --no-header
fi

# Replace this script with the real program, so it receives stop signals.
exec docker-php-entrypoint "$@"

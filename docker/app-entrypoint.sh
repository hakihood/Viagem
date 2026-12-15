#!/bin/sh
set -e

# Bring the database schema up to date before the web server starts.
php /app/bin/console migrate --no-interaction

exec "$@"

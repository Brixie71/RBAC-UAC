#!/bin/sh
# Runs once during PostgreSQL first-time initialization (empty pgdata volume).
# Creates the configured DB_SEARCH_PATH schema when it is not the default public.
if [ -n "${DB_SEARCH_PATH:-}" ] && [ "${DB_SEARCH_PATH}" != "public" ]; then
    psql -v ON_ERROR_STOP=1 \
        --username "$POSTGRES_USER" \
        --dbname "$POSTGRES_DB" \
        -v schema="$DB_SEARCH_PATH" <<'SQL' || exit 1
CREATE SCHEMA IF NOT EXISTS :"schema";
SQL
fi

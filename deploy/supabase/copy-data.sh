#!/bin/sh
# Copies the imported public data from the local database into a database prepared by setup.sql
# and the migrations. Runs in the db container, see docs/nasazeni.md.
#
# The target comes from TARGET_HOST, TARGET_PORT, TARGET_DB, TARGET_USER, TARGET_PASSWORD and
# TARGET_SSLMODE. Code lists come from the migrations. Accounts, sessions, campaigns, offers
# and answers of the cadastre stay where they are.
set -eu

# Parents before the tables that refer to them.
tables="dataset municipality municipality_part cadastral_area street building address_point
parcel bpej_part lpis_block parcel_lpis_block flood_zone protected_area
tile_version tile_layer tile"

source_db() { psql -XAtq -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" "$@"; }
target_db() {
    PGPASSWORD="$TARGET_PASSWORD" PGSSLMODE="${TARGET_SSLMODE:-require}" \
        psql -XAtq -v ON_ERROR_STOP=1 -h "$TARGET_HOST" -p "$TARGET_PORT" -U "$TARGET_USER" -d "$TARGET_DB" "$@"
}

# Safe to run again: whatever an earlier run left there goes first.
target_db -c "TRUNCATE $(echo $tables | tr ' ' ',') CASCADE"

for table in $tables; do
    columns=$(source_db -c "SELECT string_agg(quote_ident(attname), ',' ORDER BY attnum) FROM pg_attribute
        WHERE attrelid = 'public.$table'::regclass AND attnum > 0 AND NOT attisdropped AND attgenerated = ''")
    # A failed read must not look like an empty table, so the counts are compared below.
    source_db -c "COPY public.$table ($columns) TO STDOUT" \
        | target_db -c "SET statement_timeout = 0" -c "COPY $table ($columns) FROM STDIN"
    from=$(source_db -c "SELECT count(*) FROM public.$table")
    to=$(target_db -c "SELECT count(*) FROM $table")
    echo "$table $from $to"
    [ "$from" = "$to" ] || { echo "$table was not copied whole" >&2; exit 1; }

    identity=$(source_db -c "SELECT attname FROM pg_attribute
        WHERE attrelid = 'public.$table'::regclass AND attidentity <> ''")
    if [ -n "$identity" ]; then
        target_db -c "SELECT setval(pg_get_serial_sequence('$table', '$identity'),
            (SELECT coalesce(max($identity), 0) + 1 FROM $table), false)" >/dev/null
    fi
done

target_db -c "SET statement_timeout = 0" -c "ANALYZE" 2>/dev/null

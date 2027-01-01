#!/usr/bin/env bash
set -euo pipefail

# Compare the Blood /filter endpoint with jq on the same array and predicate.
# The service must already be running at BLOOD_URL.
COUNT="${COUNT:-100000}"
RUNS="${RUNS:-3}"
BLOOD_URL="${BLOOD_URL:-http://127.0.0.1:8080}"

JQ_FILTER='.age >= 50 and .status == "active"'
BLOOD_FILTER='.age >= 50 && .status == "active"'

TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

jq -n -c --argjson n "$COUNT" \
    '[range(0; $n) | {id: ., age: ((. * 37) % 100), status: (if . % 2 == 0 then "active" else "inactive" end)}]' \
    > "$TMP/items.json"
jq -c --arg f "$BLOOD_FILTER" '{items: ., filter: $f}' "$TMP/items.json" > "$TMP/body.json"

printf 'JSON input: %s bytes, %s items\n' "$(wc -c < "$TMP/items.json")" "$COUNT"

now_ns() { date +%s%N; }
elapsed_ms() {
    local start="$1" end="$2"
    awk -v s="$start" -v e="$end" 'BEGIN { printf "%.1f", (e - s) / 1000000 }'
}

# Warm up both paths.
curl -fsS -o "$TMP/blood-out.json" -X POST "$BLOOD_URL/filter" \
    -H 'Content-Type: application/json' --data-binary @"$TMP/body.json"
jq -c "map(select($JQ_FILTER))" "$TMP/items.json" > "$TMP/jq-out.json"

JQ_TIMES=()
BLOOD_TIMES=()
for i in $(seq 1 "$RUNS"); do
    start="$(now_ns)"
    jq -c "map(select($JQ_FILTER))" "$TMP/items.json" > "$TMP/jq-out.json"
    end="$(now_ns)"
    ms="$(elapsed_ms "$start" "$end")"
    JQ_TIMES+=("$ms")
    printf 'jq    run %s: %s ms\n' "$i" "$ms"

    start="$(now_ns)"
    curl -fsS -o "$TMP/blood-out.json" -X POST "$BLOOD_URL/filter" \
        -H 'Content-Type: application/json' --data-binary @"$TMP/body.json"
    end="$(now_ns)"
    ms="$(elapsed_ms "$start" "$end")"
    BLOOD_TIMES+=("$ms")
    printf 'blood run %s: %s ms\n' "$i" "$ms"
done

# Normalize both outputs before comparing them.
jq -S -c . "$TMP/jq-out.json" > "$TMP/jq-canonical.json"
jq -S -c . "$TMP/blood-out.json" > "$TMP/blood-canonical.json"
if cmp -s "$TMP/jq-canonical.json" "$TMP/blood-canonical.json"; then
    printf 'outputs match: yes\n'
else
    printf 'outputs match: no\n'
    exit 1
fi

best() {
    printf '%s\n' "$@" | sort -n | head -n 1
}
jq_best="$(best "${JQ_TIMES[@]}")"
blood_best="$(best "${BLOOD_TIMES[@]}")"
printf 'best jq: %s ms, best blood (HTTP): %s ms\n' "$jq_best" "$blood_best"
awk -v j="$jq_best" -v b="$blood_best" 'BEGIN { if (b > 0) printf "speedup (jq / blood): %.2fx\n", j / b; else print "speedup: n/a" }'

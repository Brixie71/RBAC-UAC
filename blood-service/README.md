# Blood service sidecar

Stateless compute sidecar for UAC, written in [Blood](https://blood-lang.org/) and pinned to compiler `0.0.30` (early pre-alpha). It does not read or write the UAC database and does not handle Laravel authentication or RBAC.

## Endpoints

| Method | Path | Purpose |
| --- | --- | --- |
| `GET` | `/health` | Returns `{"status":"ok","service":"blood-service","version":"0.1.0"}`. |
| `POST` | `/fanout` | Accepts `{"recipients":[1,2,3],"notification_type":"system_announcement","max_concurrency":8}` and returns one status per recipient. |
| `POST` | `/filter` | Accepts `{"items":[...],"filter":".age >= 18 && .status == \"active\""}` and returns the filtered JSON array. |

`max_concurrency` is optional (default `8`, clamped to `1..64`). Recipients are dispatched in bounded chunks inside a `scope` with one `fork` per recipient. A failed recipient never cancels its siblings. The default dispatcher accepts positive recipient ids and marks `0` as failed; tests replace it with a failing layer to prove partial-failure isolation.

### Filter expression subset

The filter language is a small jq-style predicate grammar:

- Dotted paths: `.age`, `.profile.age`
- Operators: `==`, `!=`, `<`, `<=`, `>`, `>=`
- Literals: JSON strings, numbers, `true`, `false`, `null`
- Combinators: `&&`, `||`, and parentheses

It is not a full jq implementation. The benchmark script uses the overlapping subset (`&&` in Blood, `and` in jq).

## Local commands

Run from `blood-service/` with Blood `0.0.30` on `PATH`:

```sh
blood check
blood lint
blood test
blood build -o build/blood-service
BLOOD_PORT=8080 ./build/blood-service
```

Tests include property tests for fanout partial failure and filter correctness/idempotence, plus endpoint tests for `/health`, `/fanout`, and `/filter`.

## Docker

```sh
docker build -t blood-service:local .
docker run --rm -p 127.0.0.1:8080:8080 blood-service:local
```

The Dockerfile builds one binary with the AWS-LC crypto/TLS providers linked in, then copies it into a minimal Ubuntu 24.04 runtime. The binary does not dynamically link `libssl` or `libcrypto`.

## Benchmark against jq

With the service running at `BLOOD_URL` (default `http://127.0.0.1:8080`):

```sh
COUNT=100000 RUNS=3 bash bench/filter_vs_jq.sh
```

Measured inside the Linux build container (jq 1.7, 100,000 items, 4,078,892-byte input, 3 runs):

| Path | Best time |
| --- | --- |
| jq `map(select(.age >= 50 and .status == "active"))` | 313.5 ms |
| Blood `POST /filter` (HTTP, parse + filter + encode) | 72.2 ms |

Outputs matched exactly. Speedup: about **4.34x** for this workload.

## Laravel integration

`App\Services\Blood\BloodClient` calls the sidecar through `Http::baseUrl(config('services.blood.url'))`.

- `config/services.php`: `blood.url` from `BLOOD_URL` (default `http://127.0.0.1:8080`), `blood.timeout` from `BLOOD_TIMEOUT_SECONDS` (default `5`).
- `config/uac.php`: `blood.enabled` from `UAC_BLOOD_ENABLED` (default `false`).
- When disabled, or when the HTTP call fails, the client returns the PHP fallback result. It logs a warning and keeps the request path working.
- `fanout($recipients, $notificationType, $maxConcurrency = null)` returns `notification_type`, `total`, `dispatched`, `failed`, and `results`. `SystemAnnouncementNotificationService` calls it for each recipient chunk and skips recipients marked `failed`.
- `filter($items, $expression)` returns the filtered array. The bell delta feed (`NotificationInboxController::feed`) calls it with `.read_at == null` to return unread items while the cursor advances over the full received batch.
- Transactional email delivery stays in PHP; this sidecar only computes fanout statuses and filtered arrays.

> Blood and its cryptography/TLS packages are early pre-alpha and unaudited. Keep `UAC_BLOOD_ENABLED=false` outside controlled deployments.

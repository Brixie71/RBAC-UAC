# Graph Report - UAC  (2027-01-02)

## Corpus Check
- 11 files · ~65,110 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 25 file(s) not represented in the graph (top: (none) 8, .blood 8, .conf 4)
- WARNING: 25 of 120 files seen (21%) have no supported extractor and are missing from this graph entirely. It may look complete while representing only part of the codebase.

## Summary
- 331 nodes · 420 edges · 21 communities (17 shown, 4 thin omitted)
- Extraction: 100% EXTRACTED · 0% INFERRED · 0% AMBIGUOUS
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `95368201`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- package.json
- composer.json
- ci.yml
- app
- x-app-environment
- config
- .github/workflows/ci.yml
- environment
- blood
- install-windows.ps1
- env
- scheduler
- worker
- redis
- postgres
- entrypoint.sh
- init-schema.sh
- docker-compose.yml
- scripts
- filter_vs_jq.sh

## God Nodes (most connected - your core abstractions)
1. `x-app-environment` - 25 edges
2. `environment` - 25 edges
3. `environment` - 25 edges
4. `environment` - 25 edges
5. `env` - 13 edges
6. `services` - 9 edges
7. `app` - 9 edges
8. `worker` - 9 edges
9. `scheduler` - 9 edges
10. `scripts` - 9 edges

## Surprising Connections (you probably didn't know these)
- None detected - all connections are within the same source files.

## Import Cycles
- None detected.

## Communities (21 total, 4 thin omitted)

### Community 0 - "package.json"
Cohesion: 0.12
Nodes (22): dependencies, sweetalert2@^11.26.28, devDependencies, axios@^1.11.0, concurrently@^9.0.1, laravel-vite-plugin@^2.0.0, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0 (+14 more)

### Community 1 - "composer.json"
Cohesion: 0.06
Nodes (33): autoload, autoload-dev, psr-4, psr-4, description, extra, laravel, keywords (+25 more)

### Community 2 - "ci.yml"
Cohesion: 0.08
Nodes (24): concurrency, cancel-in-progress, group, jobs, tests, name, on, pull_request (+16 more)

### Community 3 - "app"
Cohesion: 0.09
Nodes (22): env_file, image, restart, volumes, MP_MAX_MESSAGES, environment, image, ports (+14 more)

### Community 4 - "x-app-environment"
Cohesion: 0.08
Nodes (25): x-app-environment, APP_URL, BLOOD_URL, CACHE_STORE, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD (+17 more)

### Community 5 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 6 - ".github/workflows/ci.yml"
Cohesion: 0.07
Nodes (26): concurrency, cancel-in-progress, group, POSTGRES_DB, POSTGRES_PASSWORD, POSTGRES_USER, jobs, postgres (+18 more)

### Community 7 - "environment"
Cohesion: 0.21
Nodes (27): environment, APP_URL, BLOOD_URL, CACHE_STORE, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD (+19 more)

### Community 8 - "blood"
Cohesion: 0.22
Nodes (17): healthcheck, environment, expose, healthcheck, image, ports, restart, BLOOD_PORT (+9 more)

### Community 11 - "env"
Cohesion: 0.09
Nodes (24): CACHE_STORE, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_SEARCH_PATH, DB_USERNAME (+16 more)

### Community 12 - "scheduler"
Cohesion: 0.13
Nodes (19): build, build, context, target, build, build, command, env_file (+11 more)

### Community 13 - "worker"
Cohesion: 0.14
Nodes (18): condition, depends_on, app, mailpit, postgres, redis, condition, depends_on (+10 more)

### Community 14 - "redis"
Cohesion: 0.12
Nodes (15): REDIS_PASSWORD, interval, retries, test, timeout, name, command, environment (+7 more)

### Community 15 - "postgres"
Cohesion: 0.25
Nodes (8): POSTGRES_DB, POSTGRES_PASSWORD, POSTGRES_USER, environment, image, restart, volumes, postgres

### Community 18 - "docker-compose.yml"
Cohesion: 0.18
Nodes (10): name, volumes, oauth_keys, pgdata18, public_uploads, redisdata, x-app-build, context (+2 more)

### Community 19 - "scripts"
Cohesion: 0.22
Nodes (9): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+1 more)

### Community 20 - "filter_vs_jq.sh"
Cohesion: 0.70
Nodes (4): best(), elapsed_ms(), now_ns(), filter_vs_jq.sh script

## Knowledge Gaps
- **4 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `services` connect `app` to `blood`, `scheduler`, `worker`, `postgres`, `docker-compose.yml`?**
  _High betweenness centrality (0.123) - this node is a cross-community bridge._
- **Should `package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.11594202898550725 - nodes in this community are weakly interconnected._
- **Why does `x-app-environment` connect `x-app-environment` to `docker-compose.yml`?**
  _High betweenness centrality (0.059) - this node is a cross-community bridge._
- **Should `composer.json` be split into smaller, more focused modules?**
  _Cohesion score 0.058823529411764705 - nodes in this community are weakly interconnected._
- **Why does `app` connect `app` to `blood`, `scheduler`, `worker`, `environment`?**
  _High betweenness centrality (0.040) - this node is a cross-community bridge._
- **Should `ci.yml` be split into smaller, more focused modules?**
  _Cohesion score 0.08 - nodes in this community are weakly interconnected._
- **Should `app` be split into smaller, more focused modules?**
  _Cohesion score 0.09090909090909091 - nodes in this community are weakly interconnected._
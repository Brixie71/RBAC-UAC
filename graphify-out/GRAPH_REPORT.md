# Graph Report - UAC  (2026-12-26)

## Corpus Check
- 10 files · ~62,969 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 13 file(s) not represented in the graph (top: (none) 5, .conf 4, .ini 2)

## Summary
- 313 nodes · 390 edges · 18 communities (14 shown, 4 thin omitted)
- Extraction: 100% EXTRACTED · 0% INFERRED · 0% AMBIGUOUS
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `58a0542e`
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
- require
- install-windows.ps1
- env
- scheduler
- worker
- redis
- environment
- entrypoint.sh
- init-schema.sh

## God Nodes (most connected - your core abstractions)
1. `x-app-environment` - 23 edges
2. `environment` - 23 edges
3. `environment` - 23 edges
4. `environment` - 23 edges
5. `env` - 13 edges
6. `scripts` - 9 edges
7. `app` - 9 edges
8. `worker` - 9 edges
9. `scheduler` - 9 edges
10. `services` - 8 edges

## Surprising Connections (you probably didn't know these)
- None detected - all connections are within the same source files.

## Import Cycles
- None detected.

## Communities (18 total, 4 thin omitted)

### Community 0 - "package.json"
Cohesion: 0.12
Nodes (22): dependencies, sweetalert2@^11.26.28, devDependencies, axios@^1.11.0, concurrently@^9.0.1, laravel-vite-plugin@^2.0.0, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0 (+14 more)

### Community 1 - "composer.json"
Cohesion: 0.06
Nodes (35): autoload, autoload-dev, psr-4, psr-4, description, extra, laravel, keywords (+27 more)

### Community 2 - "ci.yml"
Cohesion: 0.08
Nodes (24): concurrency, cancel-in-progress, group, jobs, tests, name, on, pull_request (+16 more)

### Community 3 - "app"
Cohesion: 0.08
Nodes (35): env_file, healthcheck, image, restart, volumes, MP_MAX_MESSAGES, interval, retries (+27 more)

### Community 4 - "x-app-environment"
Cohesion: 0.06
Nodes (33): name, volumes, oauth_keys, pgdata18, public_uploads, redisdata, x-app-build, context (+25 more)

### Community 5 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 6 - ".github/workflows/ci.yml"
Cohesion: 0.07
Nodes (26): concurrency, cancel-in-progress, group, POSTGRES_DB, POSTGRES_PASSWORD, POSTGRES_USER, jobs, postgres (+18 more)

### Community 7 - "environment"
Cohesion: 0.22
Nodes (25): environment, APP_URL, CACHE_STORE, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT (+17 more)

### Community 8 - "require"
Cohesion: 0.29
Nodes (7): require, laravel/framework, laravel/passport, laravel/tinker, php, predis/predis, resend/resend-php

### Community 11 - "env"
Cohesion: 0.09
Nodes (24): CACHE_STORE, DB_CONNECTION, DB_DATABASE, DB_HOST, DB_PASSWORD, DB_PORT, DB_SEARCH_PATH, DB_USERNAME (+16 more)

### Community 12 - "scheduler"
Cohesion: 0.14
Nodes (18): build, context, target, build, build, command, env_file, image (+10 more)

### Community 13 - "worker"
Cohesion: 0.14
Nodes (18): condition, depends_on, app, mailpit, postgres, redis, condition, depends_on (+10 more)

### Community 14 - "redis"
Cohesion: 0.12
Nodes (15): REDIS_PASSWORD, interval, retries, test, timeout, name, command, environment (+7 more)

### Community 15 - "environment"
Cohesion: 0.50
Nodes (4): POSTGRES_DB, POSTGRES_PASSWORD, POSTGRES_USER, environment

## Knowledge Gaps
- **4 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `services` connect `app` to `worker`, `x-app-environment`, `scheduler`?**
  _High betweenness centrality (0.110) - this node is a cross-community bridge._
- **Should `package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.11594202898550725 - nodes in this community are weakly interconnected._
- **Why does `app` connect `app` to `scheduler`, `worker`, `environment`?**
  _High betweenness centrality (0.039) - this node is a cross-community bridge._
- **Should `composer.json` be split into smaller, more focused modules?**
  _Cohesion score 0.05555555555555555 - nodes in this community are weakly interconnected._
- **Should `ci.yml` be split into smaller, more focused modules?**
  _Cohesion score 0.08 - nodes in this community are weakly interconnected._
- **Should `app` be split into smaller, more focused modules?**
  _Cohesion score 0.07899159663865546 - nodes in this community are weakly interconnected._
- **Should `x-app-environment` be split into smaller, more focused modules?**
  _Cohesion score 0.058823529411764705 - nodes in this community are weakly interconnected._
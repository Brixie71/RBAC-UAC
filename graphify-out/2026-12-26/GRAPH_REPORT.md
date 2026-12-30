# Graph Report - UAC  (2026-12-24)

## Corpus Check
- 6 files · ~150,472 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 18 file(s) not represented in the graph (top: .mmd 13, (none) 3, .example 1)

## Summary
- 108 nodes · 113 edges · 12 communities (10 shown, 2 thin omitted)
- Extraction: 100% EXTRACTED · 0% INFERRED · 0% AMBIGUOUS
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `20c7dcaa`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- package.json
- composer.json
- ci.yml
- with
- scripts
- config
- require-dev
- psr-4
- require
- install-windows.ps1
- scripts

## God Nodes (most connected - your core abstractions)
1. `scripts` - 9 edges
2. `require` - 7 edges
3. `require-dev` - 7 edges
4. `with` - 6 edges
5. `config` - 5 edges
6. `steps` - 5 edges
7. `psr-4` - 4 edges
8. `tests` - 4 edges
9. `allow-plugins` - 3 edges
10. `scripts` - 3 edges

## Surprising Connections (you probably didn't know these)
- None detected - all connections are within the same source files.

## Import Cycles
- None detected.

## Communities (12 total, 2 thin omitted)

### Community 0 - "package.json"
Cohesion: 0.14
Nodes (19): dependencies, sweetalert2@^11.26.28, devDependencies, axios@^1.11.0, concurrently@^9.0.1, laravel-vite-plugin@^2.0.0, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0 (+11 more)

### Community 1 - "composer.json"
Cohesion: 0.13
Nodes (14): autoload-dev, psr-4, description, extra, laravel, keywords, dont-discover, license (+6 more)

### Community 2 - "ci.yml"
Cohesion: 0.13
Nodes (14): concurrency, cancel-in-progress, group, jobs, tests, name, on, pull_request (+6 more)

### Community 3 - "with"
Cohesion: 0.20
Nodes (10): name, run, uses, with, steps, cache, coverage, extensions (+2 more)

### Community 4 - "scripts"
Cohesion: 0.22
Nodes (9): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+1 more)

### Community 5 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 6 - "require-dev"
Cohesion: 0.29
Nodes (7): require-dev, fakerphp/faker, laravel/pail, laravel/pint, mockery/mockery, nunomaduro/collision, phpunit/phpunit

### Community 7 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 8 - "require"
Cohesion: 0.29
Nodes (7): require, laravel/framework, laravel/passport, laravel/tinker, php, predis/predis, resend/resend-php

### Community 11 - "scripts"
Cohesion: 0.67
Nodes (3): scripts, build, dev

## Knowledge Gaps
- **2 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `scripts` connect `scripts` to `composer.json`?**
  _High betweenness centrality (0.063) - this node is a cross-community bridge._
- **Should `package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.1380952380952381 - nodes in this community are weakly interconnected._
- **Why does `require` connect `require` to `composer.json`?**
  _High betweenness centrality (0.048) - this node is a cross-community bridge._
- **Should `composer.json` be split into smaller, more focused modules?**
  _Cohesion score 0.13333333333333333 - nodes in this community are weakly interconnected._
- **Why does `require-dev` connect `require-dev` to `composer.json`?**
  _High betweenness centrality (0.048) - this node is a cross-community bridge._
- **Should `ci.yml` be split into smaller, more focused modules?**
  _Cohesion score 0.13333333333333333 - nodes in this community are weakly interconnected._
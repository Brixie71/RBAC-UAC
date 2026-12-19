---
paths:
  - composer.json
---

# Composer Json

## Approved stack: Laravel 13, PHP ^8.3, Blade + Tailwind CSS 4, PHPUnit 12
Pin the stack to the versions declared in `composer.json`: `laravel/framework` `^13.0`, PHP `^8.3`, `laravel/passport` `13.10` for OAuth/API support, and `resend/resend-php` `^1.19` for the Resend mail transport (see `.ai/guides/ACCOUNT-LIFECYCLE-AND-PASSPORT.md`). Write explicit return types and parameter type hints on every method. Frontend is Blade templates styled with Tailwind CSS 4 only (no Inertia, Livewire, Vue/React): utilities via `@tailwindcss/vite`, logical properties (`ps-4`, `text-start`) over directional ones. Tests run on PHPUnit 12 via `php artisan test`. `composer.json` is the source of truth for every version. Do not add dependencies without explicit approval; there is no PDF package in this project.

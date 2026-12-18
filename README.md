# Mkodex ISP · এমকোডেক্স আইএসপি

ISP billing & network management system for Bangladesh, from the **Mkodex** product family (same pattern as [lms.mkodex.com](https://lms.mkodex.com)).
Product site: `isp.mkodex.com`

> বিল, লাইন আর সাপোর্ট, এক প্যানেলে

## Stack

Laravel 13 · PHP 8.3+ · MySQL 8 · Redis · Blade + Bootstrap 5.3 (SCSS) · Alpine.js · Fortify (2FA) · spatie/permission & activitylog · mPDF · maatwebsite/excel · Pest

## Local setup

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# create the MySQL database named in .env, then:
php artisan migrate --seed
php artisan storage:link
npm run build        # or: composer run dev
php artisan serve
```

Redis must be running (cache, sessions and queue). Without it, set `CACHE_STORE=database`, `SESSION_DRIVER=database` and `QUEUE_CONNECTION=database`.

## Logins

| Role | Login | Password |
|------|-------|----------|
| Super Admin (Mkodex) | `admin@mkodex.com` or `01700000000` | `password` |

Demo logins for every role are added with the demo data (Phase 11). **Change these passwords before going live.**

## Commands

| Task | Command |
|------|---------|
| Tests | `php artisan test --compact` |
| Code style | `vendor/bin/pint` |
| Static analysis | `vendor/bin/phpstan analyse` |
| Re-seed roles after adding a module | `php artisan db:seed --class=RolePermissionSeeder` |

## Documents

- [docs/PLAN.md](docs/PLAN.md): architecture, schema and phase checklist
- [docs/DECISIONS.md](docs/DECISIONS.md): design decisions
- [CHANGELOG.md](CHANGELOG.md)

---

Designed & Developed by **Mkodex**

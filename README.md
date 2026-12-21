# Mkodex ISP · এমকোডেক্স আইএসপি

ISP billing & network management system for Bangladesh, from the **Mkodex** product family (same pattern as [lms.mkodex.com](https://lms.mkodex.com)).
Product site: `isp.mkodex.com`

> বিল, লাইন আর সাপোর্ট, এক প্যানেলে

## Stack

Laravel 13 · PHP 8.5 · MySQL 8 · Redis · Blade + Bootstrap 5.3 (SCSS) · Alpine.js · ApexCharts · Horizon · Reverb · Fortify (2FA) · spatie/permission & activitylog · mPDF · maatwebsite/excel · spatie/laravel-backup · Pest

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

## Local accounts

The standard local seeder creates `admin@mkodex.com` (also reachable as `01700000000`) with password `password`. Set `INITIAL_ADMIN_PASSWORD` before first-time production seeding. Without it, production generates a random password and the administrator can use the password-reset flow. Reseeding preserves existing passwords.

## Sky Link Broadband presentation

Create an empty, separate MySQL database and a private `.env.demo` based on `.env.example`. Set its database name, `APP_ENV=demo`, `APP_URL`, a distinct `SESSION_COOKIE`, and a private `DEMO_STAFF_PASSWORD` before seeding. Use the database drivers for the queue, cache and sessions to isolate presentation data. Keep outbound mail on the log driver.

```bash
php artisan key:generate --env=demo
php artisan migrate --env=demo
php artisan db:seed --class=DemoSeeder --env=demo
php artisan serve --env=demo --host=127.0.0.1 --port=18711
```

The Bogura demo contains 2,500 subscribers, six months of invoice and payment history, three simulated routers, eight zones, seven packages, three resellers, support tickets and stock. Rerunning the seeder refreshes the simulated routers and preserves the billing history. The smaller linked fixture remains available separately as `LinkedDemoSeeder`.

| Staff role | Login |
|---|---|
| Super Admin | `super-admin@skylink.example` |
| ISP Owner | `isp-owner@skylink.example` |
| Manager | `manager@skylink.example` |
| Billing Officer | `billing-officer@skylink.example` |
| Collector | `collector@skylink.example` |
| Technician | `technician@skylink.example` |
| Support Agent | `support-agent@skylink.example` |
| Reseller | `reseller@skylink.example` |

All eight demo staff accounts use the password chosen before seeding. The ISP Owner login opens the office dashboard. Field staff and resellers land in their own panels.

### Live dashboard

Set `BROADCAST_CONNECTION=reverb`, unique `REVERB_APP_ID`, `REVERB_APP_KEY` and `REVERB_APP_SECRET`, and the allowed browser hostname in `REVERB_ALLOWED_ORIGINS`. For this local presentation use `REVERB_HOST=127.0.0.1`, `REVERB_SERVER_HOST=127.0.0.1`, `REVERB_SCHEME=http`, and port `18712` for both `REVERB_PORT` and `REVERB_SERVER_PORT`. Run these alongside the web server in separate terminals.

```bash
php artisan reverb:start --env=demo
php artisan queue:work --env=demo
php artisan schedule:work --env=demo
```

The dashboard reloads authorized totals after changes to invoices, payments, customers and tickets. Router session counts use five-minute samples. A dash means no fresh sample is available. The report screen exports the current filters to PDF (up to 2,000 rows) or Excel (all matching rows).

## Commands

| Task | Command |
|------|---------|
| Tests | `php artisan test --compact` |
| Code style | `vendor/bin/pint` |
| Static analysis | `vendor/bin/phpstan analyse` |
| Re-seed roles after adding a module | `php artisan db:seed --class=RolePermissionSeeder` |

## Deployment and operations

The VPS Compose stack runs the web application, MySQL, Redis, Horizon, Reverb, Nginx and a scheduler. Production backups include the application database and both upload disks. Set up the private environment file, first migration, TLS, background services and recovery checks using the [VPS and cPanel deployment guide](docs/DEPLOYMENT.md).

For daily work, the [বাংলা ব্যবহার নির্দেশিকা](docs/USER_GUIDE_BN.md) covers staff and field workflows, customer self-service, reports and reconciliation.

## Documents

- [docs/PLAN.md](docs/PLAN.md): architecture, schema and phase checklist
- [docs/DECISIONS.md](docs/DECISIONS.md): design decisions
- [CHANGELOG.md](CHANGELOG.md)

---

Designed & Developed by **Mkodex**

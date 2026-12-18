# Claude Code Prompt — Mkodex ISP (ISP (Internet Service Provider) Billing & Network Management System)

> Copy everything below this line into Claude Code, from inside an empty project folder.

---

You are a senior full-stack architect and product designer. Build **Mkodex ISP** — a **complete, production-ready, enterprise-grade ISP (Internet Service Provider) Billing & Network Management System** for the Bangladesh market. It is a **product of my software company Mkodex**, delivered first to one client and designed so it can later be deployed for other clients just by changing settings and branding. The client must love it the first time they see the demo, so UI/UX quality is as important as functionality.

Target users: local broadband ISPs and cable/dish operators in Bangladesh (area-based ISPs with 200 to 20,000 subscribers, resellers and sub-zones). The core is **subscriber management, monthly billing with auto disconnect/reconnect via MikroTik, payment collection (field + bKash/Nagad), and support tickets**.

## 0. How you must work

1. **Plan first.** Before writing code, create `CLAUDE.md` (project rules, stack, conventions, commands) and `docs/PLAN.md` (database schema/ERD, module list, phase checklist). Show me the plan and wait for my approval.
2. **Build phase by phase** (Section 6). After each phase: run migrations, seeders, tests and the build, fix every error, then tick the phase in `docs/PLAN.md` and make a git commit with a clear message.
3. **Never leave placeholders**: no "TODO", no dummy buttons, no lorem ipsum. Every button, page, filter, print and export must work.
4. Write **feature tests** (Pest) for every module's main flows, and keep them green.
5. If something is ambiguous, choose the option a real Bangladeshi business of this type would expect, note the decision in `docs/DECISIONS.md`, and continue.

## 1. Tech stack

- **Backend:** Laravel 13 (PHP 8.3+), MySQL 8, Redis (cache, queue, sessions), Laravel Horizon for queues, Laravel Reverb for realtime updates
- **Frontend (all panels and the public website):** server-rendered **HTML with Laravel Blade + Bootstrap 5.3** (no React, no Vue, no Tailwind).
  - Customize Bootstrap through **SCSS** (override `$primary`, fonts, `$border-radius`, etc.) compiled with Vite; no inline styles, all custom CSS in organized SCSS partials.
  - Dark mode with Bootstrap's `data-bs-theme="dark"` + a theme toggle saved per user. Icons: **Bootstrap Icons**.
  - JS: vanilla JavaScript (ES modules via Vite) + **Alpine.js** for small interactions; no jQuery unless a plugin strictly needs it.
  - Plugins (Bootstrap 5 compatible): **DataTables (Bootstrap 5 styling, server-side mode)**, **Tom Select**, **Flatpickr** (with Bangla locale), **ApexCharts**, **SweetAlert2**, **FilePond** for uploads.
  - Reusable **Blade components** for everything repeated: `<x-card>`, `<x-data-table>`, `<x-form.input>`, `<x-form.select>`, `<x-modal>`, `<x-offcanvas>`, `<x-stat-card>`, `<x-empty-state>`, `<x-badge-status>`, `<x-page-header>` with breadcrumbs.
- **Auth & permissions:** Laravel Fortify, spatie/laravel-permission (roles + granular permissions editable from UI), 2FA for admins
- **Other packages:** spatie/laravel-activitylog (audit log), spatie/laravel-medialibrary, maatwebsite/excel (import/export), Browsershot or dompdf (PDF), spatie/laravel-backup, a MikroTik RouterOS API client (e.g. `evilfreelancer/routeros-api-php`) wrapped in a `NetworkDriver` interface, FreeRADIUS integration option
- Code quality: Laravel Pint, PHPStan (level 6+), Prettier. Service classes + Form Requests + Policies; no business logic in controllers.

## 1A. Product identity & Mkodex branding

This product belongs to the **Mkodex product family** and must follow the same pattern as our existing product **Mkodex LMS** (https://lms.mkodex.com):

- **Product name:** **Mkodex ISP** (Bangla: **এমকোডেক্স আইএসপি**). Keep it in config (`config/app.php` → `product_name`, `product_name_bn`).
- **Product domain:** `isp.mkodex.com` (product/demo site), same subdomain style as `lms.mkodex.com`. The client's live install runs on the client's own domain.
- **Wordmark logo:** text-based wordmark ("Mkodex" + product word) as an SVG + Blade component (`<x-logo>`) with light and dark variants.
- **Brand color:** primary **#0B7A5A** (Mkodex deep green) set as Bootstrap `$primary`, with tint/shade utilities generated from it; electric blue as a custom `$accent` color.
- **Bilingual labels** like Mkodex LMS: Bangla first, English alongside where helpful (e.g. "গ্রাহক বিল · Customer Billing").
- **Bangla tagline:** "বিল, লাইন আর সাপোর্ট, এক প্যানেলে" (editable in settings).
- **Credits:** footer of the app, public pages and every PDF/receipt shows "Designed & Developed by Mkodex". Settings → About page shows product name, version, changelog and Mkodex support contacts.
- **Client branding:** the client's own name, logo and document header appear in front for their users; "Mkodex ISP by Mkodex" appears small under the login form.
- Modular, settings-driven code (each module in its own folder, module on/off switches in settings, no client-specific hardcoding).

## 2. Design system (enterprise level — very important)

- Clean, modern look like Linear / Stripe dashboard / Vercel, built on Bootstrap. It must **NOT look like a default Bootstrap template**: custom card style (soft shadows, 12px radius), refined spacing, custom-styled tables, inputs and badges, polished sidebar, consistent page headers.
- **Colors:** primary #0B7A5A, accent electric blue, neutral slate grays. Full **light + dark mode**.
- **Typography:** Inter for English, **Hind Siliguri / Noto Sans Bengali** for Bangla.
- **Layout:** collapsible sidebar (Bootstrap offcanvas on mobile) with grouped navigation + icons, top bar with global search (Ctrl+K command palette), language switcher, notification bell, user menu, zone/reseller switcher, billing month.
- **Components:** server-side DataTables (search, filters, sort, column visibility, bulk actions, CSV/Excel/PDF export), offcanvas drawers for quick create/edit, modals, multi-step forms with progress bar, Bootstrap toasts, SweetAlert2 confirms, placeholder (skeleton) loaders, beautiful empty states, breadcrumbs.
- Fully **responsive**; the **collector and technician apps are mobile-first PWAs**; subscribers get a self-care portal on mobile.
- Accessibility: keyboard navigation, visible focus states, WCAG AA contrast. Smooth CSS transitions, inline validation, loading spinners on submit buttons.

## 3. Localization & local requirements

- Languages: **Bangla (default) and English**; all strings translatable; option to show Bangla numerals.
- Currency BDT (৳) with Bangla/Indian number formatting (১,২৩,৪৫৬).
- Bangladeshi phone validation (01XXXXXXXXX); BD divisions/districts/upazilas seed data for addresses.
- **Bulk SMS** through a pluggable Bangladeshi SMS gateway driver (e.g. BulkSMSBD / SSL Wireless, configurable in settings), SMS templates with variables, SMS log.
- **Payments:** manual bKash / Nagad / Rocket / bank / cash, with a `PaymentGateway` interface so SSLCommerz or bKash PGW can be added later.
- BTRC-related fields: license type/number, subscriber KYC (NID, photo) as required, connection address with area/zone.
- Network automation: on bill due → **auto disable PPPoE secret / move to expired profile / set queue** on MikroTik; on payment → auto enable instantly. Support multiple routers (NAS), PPPoE, Hotspot and static IP customers. FreeRADIUS mode as an alternative driver.

## 4. User roles

Super Admin (Mkodex), ISP Owner, Manager, Billing Officer, Collector, Technician/Line Man, Support Agent, Reseller (with own sub-panel), Subscriber. Custom roles from UI.

## 5. Modules & features

### 5.1 Dashboard
- Total/active/expired/suspended subscribers, new connections this month, billed vs collected, dues, collection by collector/zone/method, online users now (from routers), open tickets, bandwidth package distribution, churn.

### 5.2 Network & packages
- Routers/NAS (MikroTik API credentials, encrypted), zones/areas/boxes (POP, OLT/switch, splitter), packages (name, speed, price, MikroTik profile mapping, validity), IP pools, static IP charges.

### 5.3 Subscribers
- Subscriber profile (NID, photo, phone, address, zone, box/port, ONU MAC/serial), PPPoE username/password (synced to router), package, connection date, billing day, status, documents; bulk import and **import existing secrets from MikroTik**.
- New connection workflow: request → survey → installation assigned to technician → connection charge → active.
- Package change (upgrade/downgrade with pro-rata), shift address, temporary suspend, termination.

### 5.4 Billing
- Auto monthly invoices on each subscriber's billing day (or fixed date), pro-rata for new/changed packages, discounts, other charges (ONU, cable, reconnection fee), advance balance.
- **Auto disconnect after grace period** and **instant auto reconnect on payment** through the network driver, with full sync logs and retry queue.

### 5.5 Payments & collection
- Collection by collectors (mobile PWA: area list, due list, collect, print/SMS receipt), counter payment, **bKash/Nagad payment** (manual verification queue now; `PaymentGateway` interface for bKash PGW/merchant API later), payment SMS, collector cash submission and reconciliation.

### 5.6 Resellers
- Reseller accounts with own subscribers, wholesale package prices, reseller balance (recharge), reseller panel with the same tools limited to their customers, commission/statement.

### 5.7 Support & field service
- Tickets (no internet, slow speed, fiber cut) via portal/phone/SMS, assign to technician, SLA timers, status updates by SMS, field visit notes and photos; bulk outage notices by zone.

### 5.8 Inventory
- ONU/router, fiber cable (meters), splitters, connectors; stock in/out, issued to technicians and customers, serial tracking.

### 5.9 Subscriber self-care portal (PWA)
- View package, expiry date, invoices, pay (bKash/Nagad submission), usage (if available), raise tickets, package upgrade request.

### 5.10 Accounts & HR
- Income (bills, connection charges), expenses (bandwidth/upstream bill, salaries, poles/fiber, office), cash/bank/wallet books, profit & loss by zone; staff payroll and collector commission.

### 5.11 Reports & system
- Billing and collection, dues aging, active/expired lists, zone-wise revenue, collector performance, ticket SLA, router sync logs, inventory; PDF/Excel export. Settings (routers, SMS, billing rules, grace days), audit log, backups.

## 6. Build phases

1. Project setup, design system, branding, auth (2FA), roles & permissions, settings, localization
2. Routers/NAS with MikroTik network driver, zones, packages, IP pools
3. Subscribers, new connection workflow, import from MikroTik
4. Billing with auto disconnect/reconnect and sync queue
5. Payments, collector PWA, manual bKash/Nagad verification, receipts
6. Resellers with sub-panel
7. Support tickets & field service
8. Inventory
9. Subscriber self-care portal (PWA)
10. Accounts, HR
11. Reports, dashboards, performance & security review, final UI polish
12. Deployment, docs, Bangla user manual

## 7. Demo data (for the client presentation)

Create a `DemoSeeder` with realistic Bangladeshi data so the system looks alive in the demo:
- An ISP e.g. "Sky Link Broadband" (Bogura) with 3 routers (mocked network driver in demo mode), 8 zones and logo placeholder SVG
- 2,500 subscribers with Bangla names across 7 packages (5 Mbps to 100 Mbps), 6 months of invoices and payments with dues, expired/suspended users, 3 resellers, tickets in every status, inventory
- Demo logins for every role, listed in `README.md`

## 8. Quality bar

- Every list page: server-side pagination, search, filters, export.
- Every form: validation (Bangla + English messages), loading state, success toast.
- Every destructive action: confirmation + soft delete + audit log.
- Every PDF/print: print-ready (A4 and, where relevant, 80mm thermal), client header with logo, Bangla fonts render correctly.
- Page load under 1s on demo data; no N+1 queries (check with Laravel Debugbar in dev); proper DB indexes.
- Security: OWASP checks, rate limiting on login/OTP, file upload validation, permission check on every route.
- Product-ready: versioned releases (`CHANGELOG.md`), version shown on the About page, `docker-compose` (app, mysql, redis, horizon, reverb, nginx), `.env.example`, deployment guide for VPS/cPanel, backup cron, `README.md` and a Bangla user manual (`docs/USER_GUIDE_BN.md`).

Start now with step 0: create `CLAUDE.md` and `docs/PLAN.md`, and show me the plan.

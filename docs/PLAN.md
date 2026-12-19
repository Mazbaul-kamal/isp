# Mkodex ISP — Build Plan

> এমকোডেক্স আইএসপি · ISP Billing & Network Management System for Bangladesh
> Status: **Approved 2026-12-18**: Flutter for mobile, Pest, packages as listed. Phases run back-to-back.

## 1. Current state (audit)

- Fresh Laravel **13.44** skeleton, PHP 8.5, MySQL 8.4, Redis 8, Node 24 available locally.
- Laravel Boost installed (guidelines, skills, MCP).
- Skeleton ships Tailwind 4 + PHPUnit → both get replaced in Phase 1 (Bootstrap 5.3 SCSS, Pest).
- Not a git repository yet → `git init` at the start of Phase 1 (commit after every phase).
- No mobile app exists yet.

## 2. Architecture

```
app/
  Modules/                     # one folder per module, each switchable in settings
    Core/  Network/  Subscribers/  Billing/  Payments/  Resellers/
    Support/  Inventory/  Portal/  Accounts/  Reports/
      ├── Models/  Services/  Http/{Controllers,Requests}/  Policies/
      ├── Jobs/  Events/  Listeners/  Notifications/  routes.php
  Contracts/
    NetworkDriver.php          # MikroTikDriver, RadiusDriver, FakeDriver (demo/tests)
    SmsGateway.php             # BulkSmsBdDriver, SslWirelessDriver, LogDriver
    PaymentGateway.php         # ManualGateway now; bKash PGW / SSLCommerz later
resources/
  views/components/            # x-card, x-data-table, x-form.*, x-modal, x-offcanvas …
  scss/ (_variables, _components/*, _layouts/*, app.scss)
  js/ (ES modules + Alpine)
```

Rules: thin controllers → Form Request → Service → Model; Policies on every route;
queues on Redis via Horizon; all router calls go through a queued, retried, logged `NetworkSyncJob`.

**Panels / guards**

| Panel | URL prefix | Users |
|---|---|---|
| Admin | `/admin` | Super Admin, ISP Owner, Manager, Billing Officer, Support Agent |
| Collector PWA | `/collector` | Collector |
| Technician PWA | `/technician` | Technician / Line Man |
| Reseller | `/reseller` | Reseller (scoped to own subscribers) |
| Self-care portal (PWA) | `/portal` | Subscriber (separate `subscriber` guard, login by phone/PPPoE ID + OTP) |
| REST API | `/api/v1` | Sanctum tokens — used by native mobile apps (Phase 13) |

## 3. Database schema (ERD summary)

**Core / system**
- `users` (name, phone, email, password, locale, theme, zone_id?, reseller_id?, 2FA cols, status, soft deletes)
- spatie: `roles`, `permissions`, `model_has_*`, `role_has_permissions`
- `settings` (group, key, value json) · `modules` toggles live in settings
- `divisions`, `districts`, `upazilas` (BD seed)
- `activity_log` (spatie) · `media` (spatie) · `notifications`
- `sms_templates` (key, body_bn, body_en, variables) · `sms_logs` (to, body, gateway, status, cost, response)

**Network & packages**
- `routers` (name, host, port, username, password **encrypted**, driver: mikrotik|radius, status, last_seen_at)
- `zones` (parent_id → area/sub-zone tree, name_bn, name_en, reseller_id?)
- `network_nodes` (type: pop|olt|switch|splitter|box, zone_id, parent_id, ports)
- `packages` (name, speed_up/down, price, validity_days, router_profile, expired_profile, type: pppoe|hotspot|static, is_active)
- `ip_pools` (router_id, name, range, static_ip_charge)
- `network_sync_logs` (router_id, subscriber_id, action, payload, status, attempts, error)

**Subscribers**
- `subscribers` (code, name, name_bn, phone, alt_phone, nid, dob, photo/docs via media, address, upazila_id, zone_id, network_node_id, port, onu_mac, onu_serial, router_id, package_id, connection_type, pppoe_username, pppoe_password **encrypted**, static_ip, connection_date, billing_day, expires_at, status: pending|active|expired|suspended|terminated, balance, reseller_id?, soft deletes)
- `connection_requests` (subscriber_id?, applicant info, stage: request|survey|installation|charge|done, technician_id, connection_charge)
- `subscriber_package_changes` (from/to package, pro-rata amount, effective_at)
- `subscriber_status_logs` (from, to, reason, user_id)

**Billing & payments**
- `invoices` (number, subscriber_id, billing_month, period_from/to, subtotal, discount, total, paid, due, status: unpaid|partial|paid|void, due_date)
- `invoice_items` (invoice_id, type: package|prorata|otc|onu|cable|reconnection|other, description, qty, amount)
- `payments` (receipt_no, subscriber_id, invoice_id?, amount, method: cash|bkash|nagad|rocket|bank|advance, trx_id, sender_number, status: pending|verified|rejected, collected_by, verified_by, collected_at)
- `collector_submissions` (collector_id, amount, payments count, status, received_by) — cash reconciliation
- `subscriber_ledger` (subscriber_id, type debit|credit, amount, balance_after, source morph)

**Resellers**
- `resellers` (user_id, name, company, phone, balance, commission_rate, status)
- `reseller_package_prices` (reseller_id, package_id, wholesale_price, retail_price)
- `reseller_transactions` (recharge|deduction|commission, amount, balance_after)

**Support & field service**
- `ticket_categories` (name, sla_hours) · `tickets` (number, subscriber_id, category_id, channel, priority, status, assigned_to, sla_due_at, resolved_at)
- `ticket_updates` (ticket_id, user_id, note, photos via media, status_change, sms_sent)
- `outage_notices` (zone_ids, message, starts_at, ends_at, sms_sent_count)

**Inventory**
- `inventory_items` (name, category: onu|router|cable|splitter|connector, unit: pcs|meter, track_serial)
- `inventory_serials` (item_id, serial, mac, status: in_stock|issued|installed|faulty)
- `stock_movements` (item_id, type in|out|issue|return, qty, serial_id?, to_user_id?, to_subscriber_id?, note)

**Accounts & HR**
- `accounts` (cash|bank|wallet, name, opening_balance) · `expense_categories`
- `transactions` (account_id, type income|expense|transfer, category, amount, zone_id?, source morph, date)
- `employees` (user_id, designation, salary, join_date) · `payrolls` (employee_id, month, basic, commission, deductions, net, paid_at)

All money in `decimal(12,2)`; indexes on every FK, `status`, `billing_month`, `phone`, `pppoe_username`.

## 4. Roles (seeded, editable in UI)

Super Admin (Mkodex) · ISP Owner · Manager · Billing Officer · Collector · Technician · Support Agent · Reseller · Subscriber (separate guard). Permissions are granular per module (`subscribers.view`, `subscribers.create`, `billing.generate`, `payments.verify`, …).

## 5. Phases (checklist)

Each phase ends with: migrations + seeders run, Pest tests green, `npm run build` OK, Pint clean, PHPStan 6 clean, tick here, git commit.

- [x] **Phase 1 — Foundation**: git init; install packages; remove Tailwind → Bootstrap 5.3 SCSS design system (brand #0B7A5A, Inter + Hind Siliguri, light/dark); layout (sidebar, top bar, Ctrl+K palette, language switcher); all Blade components; `<x-logo>`; Fortify auth + 2FA + login rate limit; roles & permissions UI; settings (branding, modules, SMS, billing rules); Bangla/English localization + Bangla numerals + BDT formatting; BD address seed; audit log; About page; `DECISIONS.md`.
- [x] **Phase 2 — Network**: `NetworkDriver` interface + MikroTik (RouterOS API), RADIUS stub driver, Fake driver; routers CRUD with test-connection; zones tree; network nodes (POP/OLT/splitter/box); packages with profile mapping; IP pools.
- [x] **Phase 3 — Subscribers**: profile with KYC docs (FilePond); PPPoE sync to router; new-connection workflow (request → survey → install → charge → active); package change with pro-rata; shift, suspend, terminate; Excel import; **import existing secrets from MikroTik**.
- [x] **Phase 4 — Billing**: scheduled daily invoice generation (per billing day or fixed date); pro-rata, discounts, extra charges, advance balance; grace period → auto disconnect; payment → instant reconnect; sync queue with retries + sync log UI; SMS bill reminders.
- [x] **Phase 5 — Payments & collector PWA**: counter payment; collector PWA (area list, due list, collect, 80mm/SMS receipt); bKash/Nagad/Rocket manual verification queue; `PaymentGateway` interface; collector cash submission & reconciliation; A4 + thermal receipts PDF.
- [x] **Phase 6 — Resellers**: reseller accounts, wholesale prices, balance recharge, scoped reseller panel, commission & statement.
- [x] **Phase 7 — Support & field service**: tickets (portal/phone/SMS), SLA timers, technician PWA with notes + photos, status SMS, zone outage notices.
- [x] **Phase 8 — Inventory**: items, serials, stock in/out, issue to technician/customer.
- [ ] **Phase 9 — Self-care portal (PWA)**: OTP login, package & expiry, invoices, bKash/Nagad submission, tickets, upgrade request.
- [ ] **Phase 10 — Accounts & HR**: income/expense, cash/bank/wallet books, P&L by zone, payroll, collector commission.
- [ ] **Phase 11 — Reports & polish**: full dashboard (ApexCharts), all reports with PDF/Excel, Reverb realtime, N+1/index review, OWASP/security review, UI polish; `DemoSeeder` (Sky Link Broadband, Bogura: 3 routers, 8 zones, 2,500 subscribers, 6 months of data, 3 resellers).
- [ ] **Phase 12 — Deployment & docs**: `docker-compose` (app, mysql, redis, horizon, reverb, nginx), VPS/cPanel guide, backup cron, `README.md` with demo logins, `CHANGELOG.md`, `docs/USER_GUIDE_BN.md`.
- [ ] **Phase 13 — Native mobile apps (Android + iOS)**: see §6.

## 6. Mobile apps (Android + iOS)

The spec asks for PWAs (collector, technician, self-care), and those are built in Phases 5, 7 and 9. The project rules (CLAUDE.md) also require **native Android and iOS apps** and do not count a PWA as one. Proposal:

- **Stack:** Flutter (one codebase, good Bangla font rendering, used widely in BD). Kept in `mobile/` in this repo.
- **Backend:** `/api/v1` with Laravel Sanctum, built alongside Phases 3–9 so the same Services and Policies are reused (server-side authorization only).
- **Apps / flavors:**
  - *Mkodex ISP Customer*: OTP login, package/expiry, invoices, bKash/Nagad payment submission, tickets, push notifications (bill due, payment verified, outage).
  - *Mkodex ISP Field* (collector + technician by role): due list, collect payment, Bluetooth/thermal or SMS receipt, assigned tickets, photo upload, cash submission.
- **Platform work:** FCM/APNs push (needs Firebase project + Apple developer account from the client), camera/photo permissions, secure token storage, offline/poor-network states (show errors and retry; offline collection queue only if designed and tested), accessibility, Bangla/English.
- **Verification:** Android emulator locally. iOS builds need macOS + Xcode, so they are reported as unverified unless a Mac is available. No store publishing without explicit approval.

## 7. Decisions needing your input

1. **Native mobile stack**: Flutter (recommended) or React Native?
2. **Pest instead of PHPUnit**: the spec asks for Pest, so I'll switch.
3. **New dependencies** (Boost rules need approval): Fortify, Sanctum, Horizon, Reverb, spatie permission/activitylog/medialibrary/backup, maatwebsite/excel, dompdf (lighter than Browsershot; Bangla font via mPDF if dompdf shaping fails), routeros-api-php, Pest, Larastan; npm: bootstrap, bootstrap-icons, sass, alpinejs, datatables.net-bs5, tom-select, flatpickr, apexcharts, sweetalert2, filepond. Remove Tailwind.
4. **Real MikroTik for testing?** Without one, everything runs on the Fake driver, and the live RouterOS calls are tested only against a mocked client.

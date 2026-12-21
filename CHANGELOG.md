# Changelog

All notable changes to Mkodex ISP are listed here. Versions follow [Semantic Versioning](https://semver.org).

## [0.12.0] - 2026-12-21

- Added a VPS Compose stack with PHP-FPM, Nginx, MySQL, Redis, Horizon, Reverb and a dedicated scheduler.
- Restricted the Horizon dashboard and API to signed-in Super Admins and separated browser-facing Reverb settings from the internal publishing endpoint.
- Scheduled database and media backups, retention cleanup and health monitoring. Added VPS and cPanel setup, upgrade and restore instructions and a Bangla operations manual.

## [0.11.0] - 2026-12-21

- Added a zone-aware dashboard with six months of billing and collection figures, subscriber churn, package mix, ticket totals and sampled router sessions. Private Reverb notifications refresh the signed-in view.
- Added ten permission-scoped reports with filtered Excel and PDF downloads.
- Added the Sky Link Broadband presentation dataset and staff logins for every role.
- Indexed verified collections by date, limited subscriber identity searches to KYC-authorized users, and hardened spreadsheet exports and first-time production admin seeding.

## [0.10.0] - 2026-12-20

### Added

- Account books for cash, banks and wallets with opening balances, verified subscriber receipts, reseller recharges, manual income and expenses, and transfers.
- Cash-basis profit and loss by zone with date filters and exports. Receipt cancellations reverse income in the original zone.
- Employee salary terms and monthly payroll with collector commission, deductions and an expense entry in the paying account.
- Accounts & HR permissions and a module switch. The accounts seeder imports existing receipts and recharges and can be run again safely.

## [0.9.0] - 2026-12-19

### Added
- Self-care portal for customers at `/portal` (installable PWA, Bangla first): sign in with a 6-digit SMS code using the mobile number, customer ID or PPPoE username. The code expires in 5 minutes and allows 5 tries. Sending is rate-limited per number and per IP, and unknown numbers get the same answer as known ones.
- Customers with several lines on one number choose the line after signing in. Terminated lines cannot sign in.
- Portal home: package, speed, expiry, amount due, open bills, payments waiting for verification, outage notices for the customer's area and open complaints.
- Bills and payments: bill list and detail, PDF download, payment history.
- Pay with bKash, Nagad or Rocket: the portal shows the ISP's wallet numbers (Settings → Self-care portal), and the customer submits the transaction ID and sender number. The payment waits in the office verification queue, and verifiers are notified.
- Complaints: open a complaint (up to 3 open at a time), see its progress and reply. Staff-only notes are not shown to the customer, and the assignee is notified of a customer reply.
- Package change requests with a prorata quote. Staff approve or reject them on Customers → Package requests, and the customer gets an SMS. Reseller customers cannot request changes from the portal.
- Settings → Self-care portal: wallet numbers, payment note, package requests on/off, the OTP SMS template and the package request SMS templates.
- The portal can be switched off in Settings → Modules.

## [0.8.0] - 2026-12-19

### Added
- Inventory module: items by category (ONU, router, fiber cable, splitter, connector, other), unit (pieces or metres), unit cost, SKU and a low-stock alert level.
- Serial tracking for ONUs and routers: stock in by pasting one serial per line (optionally with a MAC), and every unit shows where it is now: in the store, with a technician, installed at a subscriber, faulty or written off.
- Stock in (purchase or opening stock, with a reference), stock out (damaged, lost, sold, returned to vendor or count adjustment, with a required note), issue to a technician or straight to a subscriber, and return from a technician or subscriber. A returned unit can be marked faulty and later repaired.
- Stock ledger of every movement, with the store quantity after each line; search by serial, MAC, reference or note; filter by type, item, technician and date; export.
- Serial number lookup, a "technician stock" page, and item pages with store, technician, customer and faulty counts.
- Technician app: "My stock" tab and "Use on site" to record the ONU, cable or connectors fitted at a customer, also from a ticket.
- Equipment tab on the subscriber profile (installed devices and net material used).
- New permissions: `inventory.view`, `inventory.manage`, `inventory.stock`, `inventory.issue`, `inventory.use`. Technicians get `inventory.use`. On an existing install run `php artisan db:seed --class=RolePermissionSeeder`.

## [0.7.0] - 2026-12-19

### Added
- Support tickets: phone, walk-in, SMS, portal and field channels; ticket for a subscriber (search by name, phone, ID or PPPoE) or for a walk-in contact; category, priority, assignee and a full history with notes and photos.
- SLA: due time = category hours × priority factor (urgent ¼, high ½, normal 1, low 2). `php artisan tickets:sla` runs every 10 minutes, marks overdue tickets and notifies the assignee and dispatchers.
- Status SMS to the customer when a ticket is opened, assigned and resolved, with on/off switches and Bangla templates in Settings → Support.
- In-app notifications for ticket assignment and SLA breach.
- Ticket categories with default SLA hours (seven defaults seeded).
- Outage notices: announce a fault for one or more zones (sub-zones included), SMS to their active subscribers, and an "all clear" SMS when it is fixed.
- Technician app (installable PWA at `/technician`): my open and finished tickets, update status with a note and photos, open a ticket from the field, survey/installation jobs, and outages in my areas.
- Tickets tab on the subscriber profile.

### Changed
- The collector and technician apps share one field-app layout and service worker.

## [0.6.0] - 2026-12-19

### Added
- Resellers: accounts with commission rate, credit limit, an auto-renew switch and one or more panel logins.
- Reseller balance: recharge (cash, bKash, Nagad, Rocket, bank with reference) and manual adjustment with a reason. Every change is a statement line with the running balance.
- Wholesale prices per reseller and package (default: package price less the commission), plus a suggested retail price.
- Renewal from the reseller balance: the customer's bills are paid at full price (payment method "Reseller balance"), and the reseller pays the wholesale price. An expired line comes back on.
- Automatic renewal of new bills when the reseller's balance allows.
- Commission credited when a reseller's customer pays the office directly. A cancelled payment gives the renewal cost back or takes the commission back.
- Reseller panel at `/reseller`: overview, own subscribers (add, edit, activate, renew), price list, statement and statement PDF.
- Office side: reseller list, profile with statement, package-price editor and statement PDF; a reseller field on the subscriber form; a reseller filter (including "own subscribers") on the subscriber list.

## [0.5.0] - 2026-12-19

### Added
- Collector app (installable PWA at `/collector`): areas with dues, due list and search, collect cash/bKash/Nagad/Rocket, receipt page with 80mm print and SMS, daily collections, and cash submission to the office.
- Work areas on staff accounts: collectors see only subscribers in their areas.
- Verify Payments queue: wallet and bank payments wait until someone checks the transaction, then are verified (bill paid, line turned back on) or rejected with a reason.
- Cash Submissions: cash still with each collector, receive a submission with the counted amount, and record a shortage or extra.
- Money receipts as A4 and 80mm thermal PDFs, from the payment list, the subscriber billing tab and the invoice page.
- `PaymentGateway` contract with a manual gateway, ready for SSLCommerz or bKash PGW.

## [0.4.0] - 2026-12-19

### Added
- Billing: monthly invoices created every night (`php artisan billing:run`, 00:30) on each subscriber's billing day, or on one date for everyone with a pro-rata first month.
- Invoices collect the package price, package-change pro-rata, shifting charges, unpaid connection charges and one-off charges (ONU, cable, reconnection), minus the monthly discount.
- The first bill is created as soon as a connection is activated.
- Receive payment (cash, bKash, Nagad, Rocket, bank) from the subscriber profile or the invoice. Payments go to the oldest bill first and the rest stays as advance. Wallet transaction IDs can be used only once.
- Overdue lines are disconnected automatically after the grace days, and turned back on the moment the bill is paid (optional reconnection fee).
- Bill, payment, reminder and disconnection SMS with editable Bangla templates.
- Invoice list with month, status, zone and due-date filters and this month's billed, collected and due totals. Invoice page and A4 invoice PDF.
- Payment list with today's and this month's totals by method.
- Billing tab on the subscriber profile: bills, payments, pending charges and account statement.
- Cancel an invoice or a payment with a reason. Billing Runs page with a "Run billing now" button.
- Settings → Billing: automatic disconnection, reconnection fee, reminder days and SMS templates.

## [0.3.0] - 2026-12-19

### Added
- Subscribers: profile with NID, photo and documents (KYC), contact, connection address, zone, box/port, ONU MAC/serial, PPPoE or static IP account, connection date, billing day and monthly discount.
- Subscriber list with search (name, mobile, PPPoE, NID), status/zone/package/router/expiry filters, status counts, bulk router sync and Excel/CSV/PDF export.
- Activate, suspend (with optional resume date), terminate; every change logged with reason. Suspensions end automatically.
- Package change with pro-rata amount for the days left, applied on the router at once.
- Shift to a new address, zone, box or router (the account moves between routers).
- Every router change is queued, retried up to 5 times and shown in the Router Sync Log, with retry buttons.
- New connection workflow: request → survey → installation (technician and time) → connection charge → subscriber.
- Import from Excel/CSV (with template and row-by-row error report) and from existing MikroTik PPPoE/hotspot accounts.
- Top-bar zone switcher that limits subscriber and connection lists to one zone.
- Settings → Subscribers: ID prefix, default connection and shifting charges.

## [0.2.0] - 2026-12-18

### Added
- Network module: routers (MikroTik RouterOS API or FreeRADIUS) with encrypted credentials, test connection, live status, CPU and memory, active sessions, profiles and IP-pool import.
- Router health check every 5 minutes (`php artisan network:check-routers`).
- `NetworkDriver` contract with MikroTik, FreeRADIUS (SQL) and demo drivers. MikroTik handles PPPoE secrets, hotspot users and static-IP queues, and blocks static IPs with the `MKODEX-BLOCKED` address list.
- Demo mode (Settings → Network) simulates routers so training never touches real equipment. Router API timeout setting.
- Zones and areas in a tree, linked to upazilas.
- POP, OLT, switch, splitter and box records with ports, map coordinates and uplink.
- Packages with Bangla name, speed, price, validity, router profile (loaded live from the router), portal visibility and activate/deactivate.
- IP pools (dynamic and static/public) with range check and monthly static-IP charge.
- Side-drawer forms that save without leaving the list.

### Fixed
- Searchable dropdowns now show their border and arrow in light and dark mode.
- Dashboard group stays at the top of the sidebar.

## [0.1.0] - 2026-12-18

### Added
- Mkodex design system on Bootstrap 5.3 (brand green #0B7A5A, electric-blue accent, Inter + Hind Siliguri), light/dark/system theme saved per user.
- Admin layout: collapsible sidebar, top bar, Ctrl+K command palette, language switcher, notifications, user menu.
- Sign in with email or Bangladeshi mobile number, password reset, two-factor authentication (with recovery codes) and optional 2FA requirement for admin roles.
- Staff users with roles, status, photo, bulk activate/deactivate, soft delete and restore.
- Roles & permissions editable from the UI, with eight built-in roles.
- Settings: company branding and logos, BTRC licence, language and number format, module switches, security, SMS gateway (BulkSMSBD, SSL Wireless) with test SMS, billing rules.
- Bangla (default) and English, Bangla digits, BDT formatting with Indian grouping.
- Audit log of every change and sign-in.
- Server-side tables with search, filters, column picker, bulk actions and Excel/CSV/PDF export (PDF with Bangla font and client letterhead).
- Bangladesh divisions, districts and upazilas.

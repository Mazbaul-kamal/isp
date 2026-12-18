# Changelog

All notable changes to Mkodex ISP are listed here. Versions follow [Semantic Versioning](https://semver.org).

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

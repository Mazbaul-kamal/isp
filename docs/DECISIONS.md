# Decisions

Choices made where the spec left room, with the reason. Newest at the bottom.

| # | Date | Decision | Why |
|---|------|----------|-----|
| 1 | 2026-12-18 | **Native mobile apps in Flutter** (`mobile/`), in addition to the PWAs in the spec. | The project rules (CLAUDE.md) require native Android/iOS apps. The client approved Flutter. |
| 2 | 2026-12-18 | **PDF engine: mPDF** instead of dompdf/Browsershot. | dompdf cannot shape Bangla conjuncts. Browsershot needs Chrome on the server, which many cPanel hosts lack. mPDF with Hind Siliguri (OTL on) renders Bangla correctly. |
| 3 | 2026-12-18 | **Redis through `predis`** (pure PHP). | The phpredis extension is often missing on shared hosting. predis works everywhere, and switching later is a one-line `.env` change. |
| 4 | 2026-12-18 | **Staff sign in with email *or* mobile number.** | Bangladeshi field staff often have no email they check. The phone is normalized (+880, Bangla digits, dashes). |
| 5 | 2026-12-18 | **No public registration.** Staff accounts are created by an admin. | An ISP back office is not self-service. Subscribers get their own portal login in Phase 9. |
| 6 | 2026-12-18 | **Super Admin bypasses permission checks** (`Gate::before`) and only a Super Admin can create or edit another Super Admin. | Super Admin is the Mkodex support account, and must not be lockable by the client. |
| 7 | 2026-12-18 | **Own server-side DataTable classes** (`app/Support/DataTables`) instead of yajra/laravel-datatables. | Exports (Excel/CSV/PDF), filters, bulk actions and Bangla formatting live in one small API that every module reuses, with one dependency fewer. |
| 8 | 2026-12-18 | **Settings stored as key → JSON in `settings`**, defaults in `config/settings.php`, secrets encrypted. | Per-client values without code changes. Encrypted keys are listed in `settings._encrypted`. |
| 9 | 2026-12-18 | **Modules switch on/off from Settings** with a `module:{key}` route middleware and filtered navigation. No data is deleted. | The spec requires module switches and no client-specific code. |
| 10 | 2026-12-18 | **Geo data** from the open bangladesh-geocode dataset (8 divisions, 64 districts, 495 upazilas) is committed as `database/data/bd-geo.json`. | Seeding works offline and reproducibly. |
| 11 | 2026-12-18 | **Fonts are self-hosted** through `@fontsource` (no Google Fonts CDN). | Works on intranet installs, and is faster and private. |
| 12 | 2026-12-18 | **Zone/reseller switcher and billing-month picker** in the top bar arrive with the Zones (Phase 2), Billing (Phase 4) and Reseller (Phase 6) modules. | They need those modules' data. Adding them now would mean dead controls. |
| 13 | 2026-12-18 | **Static-IP subscribers are blocked through the `MKODEX-BLOCKED` address list**, not by deleting their queue. | It keeps the customer's speed queue and works with any firewall layout. The router needs one rule: `/ip firewall filter add chain=forward src-address-list=MKODEX-BLOCKED action=drop`. |
| 14 | 2026-12-18 | **FreeRADIUS driver writes to the standard SQL schema** (`radcheck`, `radreply`, `radusergroup`) on a separate `radius` connection. "Disconnect" does nothing there. | Disabling uses `Auth-Type := Reject` or moves the user to the expired group. A live kick needs CoA/PoD, which depends on the NAS. The session ends at the next re-auth. |
| 15 | 2026-12-18 | **Demo mode is a setting, not an environment flag.** While on, every router uses the fake driver. | Sales demos and staff training run on a normal install without touching real routers. A banner shows on router pages while it is on. |
| 16 | 2026-12-18 | **The top-bar zone switcher moves to Phase 3** (amends #12). | Zones exist now, but nothing is filtered by zone until subscribers arrive. A switcher now would be a dead control. |

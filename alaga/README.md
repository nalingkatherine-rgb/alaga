# ALAGA — Automated Logistics and Asset Governance for Barangay Health Stations

Web-based inventory and asset system for selected BHSs in Boac, Marinduque (MarSU capstone).
Built with **Laravel 13 · PHP 8.3 · MySQL · Bootstrap 5**. All JavaScript/CSS libraries are bundled locally (`public/vendor`), so it needs no CDN.

## Run it (XAMPP / Windows)
1. Use **PHP 8.3 or newer** with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo` enabled (XAMPP with PHP 8.3+).
2. Start **Apache + MySQL**; in phpMyAdmin create an empty database named `alaga`.
3. In this folder:
   ```
   copy .env.example .env
   php artisan key:generate
   php artisan migrate:fresh --seed
   php artisan serve
   ```
4. Open http://localhost:8000
   (`vendor/` is included. If you ever need to reinstall it: `composer install`.)

For phone/tablet access on a **trusted private Wi-Fi**, run `php artisan serve --host=0.0.0.0`, then open `http://<laptop-LAN-IP>:8000` on the device. Keep the laptop and MySQL running, and allow PHP on port 8000 only for the Windows Private network profile. Do not expose the development server or MySQL port 3306 to public Wi-Fi or the internet.

Clean install without demo stock: `php artisan migrate:fresh && php artisan db:seed --class=BaseSeeder`.

## Demo accounts (change after first login)
| Role | Email | Password |
|---|---|---|
| Administrator | admin@alaga.test | Alaga#Admin2026 |
| BHS personnel (Tanza / Tabigue / Cawit) | bhw.tanza@alaga.test, bhw.tabigue@alaga.test, bhw.cawit@alaga.test | Alaga#Bhw2026! |

Sample items, batches, assets and transactions are **fictitious**; no patient data is stored anywhere.

## What is implemented (per the paper)
- **Access** – login, “Remember me”, forgot/reset password, create account → *pending until the administrator approves it and assigns the role and BHS*; role-based menus and route protection; passwords ≥ 12 characters and hashed; 5 failed logins → 1-minute wait; activate/deactivate accounts.
- **Facilities and roles** – BHS facilities are distinct from the RHU. RHU supervisors can review all Boac BHS facilities and record stock/assets only at their assigned RHU; BHWs remain scoped to their assigned BHS.
- **Inventory** – items registered once (name, brand, unit, category, low-stock threshold); receipts with batch/lot, expiry, date received, source; issues by **FEFO** (earliest expiry first, expired batches skipped, refused if larger than non-expired stock); expired/damaged removal as a **stock adjustment** with reason and approver; transaction date kept separate from the date encoded (paper-during-outage entries); audit trail (who/when); quantity on hand by item and batch.
- **Alerts** – low-stock (and stockout) and approaching-expiry/expired, using item thresholds and the administrator-set expiry days (initial 90 days = 3 months). Calculated whenever the page opens; `php artisan alaga:check-alerts` is also scheduled hourly.
- **Assets** – registration with generated identifier and **QR code** (print label), scan via device camera (HTTPS or localhost) or typed identifier, location/custodian/condition/status, movement history.
- **Reports** – stock on hand, low stock, near expiry, equipment list, transactions; for one BHS or all (administrator); print and CSV export.
- **Dashboard** – the six summary cards, monthly stock movement, inventory by category, expiry monitoring, station overview, recent transactions, quick actions.
- **Demo (Practice) page** – sample cards and a 4-step guide that never touch real inventory.
- **Language and accessibility** – English/Filipino selector, larger-text controls, and a high-contrast mode. Language is kept for the current session; display preferences are saved in the browser.
- **Guided actions** – short Filipino/English instructions on common stock and equipment tasks, required-field checks, and a review confirmation before saving stock or equipment records.
- Web-only, no offline mode, no patient records, no DOH/PhilHealth integration (as stated in Section 1.4).

## Fixes and changes compared with the prototype
- **Navigation bar cut off** (the bug in Section 4.5): replaced with a flex layout and an off-canvas menu on phones/tablets; no horizontal overflow at 390 px.
- Added the **`adjustment`** transaction type (paper's Module 2 requires adjustments with a reason; the schema only had receipt/issue) plus an `approved_by` column.
- Server-side validation everywhere (future dates, expiry before transaction date, missing batch/source, quantity limits); row locking on stock issues; CSV export neutralizes spreadsheet formula injection; password-reset responses don't reveal whether an email exists; BHS personnel are blocked server-side from other stations' data.
- Station scope is enforced on the server, not only hidden in the menu.

## Notes
- Password-reset links are written to `storage/logs/laravel.log` until `MAIL_*` is configured in `.env`; the administrator can also reset any password under *User Accounts*.
- The language and display controls are in the navigation menu (and on the login/register card). Filipino wording uses common workplace terms; have RHU staff review clinical wording before official deployment.
- `tools/smoke_test.py` replays the alpha test cases (Appendix U) against a running server: `php artisan migrate:fresh --seed && php artisan serve` then `python tools/smoke_test.py`.
- Role permissions (who may add items etc.) are set to: administrator manages items, settings and accounts; BHS personnel record transactions and assets for their own BHS. Confirm with the municipal health office as the paper requires.

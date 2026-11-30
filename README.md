# ALAGA

**Automated Logistics and Asset Governance for Barangay Health Stations**

ALAGA is a Laravel web application for managing BHS/RHU inventory, stock transactions, equipment, alerts, user approvals, and reports. The interface supports English and Filipino, accessibility controls, and phone-sized screens.

## Requirements

- PHP 8.3 or newer with `pdo_mysql`, `mbstring`, `openssl`, and `fileinfo`
- Composer
- MySQL or MariaDB (XAMPP is suitable for local development)

## Run locally on Windows

1. Start MySQL in XAMPP and create an empty database named `alaga` in phpMyAdmin.
2. Open PowerShell in this project folder (the folder containing `artisan` and `composer.json`).
3. Install PHP dependencies and create your local environment file:

   ```powershell
   composer install
   Copy-Item .env.example .env
   ```

4. Open `.env` and set `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` for your local MySQL setup. Keep this file private.
5. Generate the application key and prepare a fresh database:

   ```powershell
   php artisan key:generate
   php artisan migrate --seed
   ```

   `migrate --seed` creates the tables and sample/demo data. Use it only with a fresh database. **Do not run `migrate:fresh` on a database containing records**, because it deletes the tables and their data.

6. Start the development server:

   ```powershell
   php artisan serve --host=0.0.0.0 --port=8000
   ```

7. On the laptop, open <http://127.0.0.1:8000/>.

The root URL opens the ALAGA login page. Laravel serves the app through `public/index.php`; a separate static `index.html` is not used.

## Phone access on the same Wi-Fi

Keep the laptop, MySQL, and Laravel server running. On the phone, open:

```text
http://<laptop-wifi-ip>:8000/
```

Find the laptop's current Wi-Fi IPv4 address with `ipconfig`. The phone and laptop must use the same trusted Wi-Fi. Allow port 8000 only on a trusted Windows Private network; do not expose Laravel's development server or MySQL port 3306 to the public internet.

## Password recovery email

Forgot-password recovery uses a six-digit verification code sent to the registered email. The code expires after 10 minutes. Email delivery must be configured before this flow can send codes; the example environment defaults to the `log` mailer.

For Gmail SMTP, configure these entries in your local `.env` (never commit the real values):

```env
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-address@gmail.com
MAIL_PASSWORD=YOUR_GOOGLE_APP_PASSWORD
MAIL_FROM_ADDRESS=your-address@gmail.com
MAIL_FROM_NAME="${APP_NAME}"
```

Use a Google App Password, not your normal Gmail password. After editing `.env`, clear cached configuration:

```powershell
php artisan config:clear
```

## Accounts and data

- BHW sign-ups remain pending until an administrator approves them and assigns a BHS.
- Administrators manage accounts, facilities, inventory items, and system settings.
- Users can change their password while signed in. If they forget it, they can reset it using the email verification code.
- Accounts with stock or asset activity cannot be permanently deleted; deactivate them instead to preserve the audit history.
- Seeded inventory and records are sample/demo data. Do not enter patient information.

## GitHub and sensitive files

Use this Laravel project folder (the folder containing `artisan`) as the repository root—not the parent workspace folder containing `.php86`. The parent `.php86` folder is a local PHP runtime and should not be uploaded.

The included `.gitignore` excludes `.env`, log files, and `vendor`. Before publishing, verify that the staged files do not include credentials, logs, database exports, or real user data. A private GitHub repository is recommended. GitHub stores source code; it does not host or run this Laravel/MySQL application. Use a Laravel-compatible host for a live website.

## Local launcher

In the original workspace, `Open ALAGA.bat` is one folder above this Laravel project and uses the local `.php86` runtime. It is a convenience for that laptop and is not required in the GitHub source repository. On another computer, install PHP and Composer and follow the local setup steps above.

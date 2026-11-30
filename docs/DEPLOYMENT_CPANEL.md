# Deploying CargoTrace on cPanel Shared Hosting

This guide deploys the Laravel 10 application to a standard cPanel account with
PHP 8.1/8.2, MySQL, and ideally SSH/Terminal access. Two layouts are covered:

- **Layout A (recommended):** a subdomain whose document root points directly to
  `cargotrace/public`. The application stays outside the web root.
- **Layout B (fallback):** the main domain keeps `public_html` as its document
  root; the contents of `public/` are copied there and `index.php` is adjusted.

Artefacts used below live in `deploy/cpanel/`:

| File | Purpose |
| ---- | ------- |
| `.env.production.example` | Production environment template |
| `public_html-index.php.example` | Replacement front controller for Layout B |
| `public_html.htaccess.example` | HTTPS + Laravel rewrite rules for Layout B |

Placeholders: replace `cpuser` with your cPanel username and
`example.com` with your domain.

---

## 0. Before you start

1. The project must be in a Git repository (or a ZIP you can upload).
2. Have these cPanel values ready:
   - cPanel username and home directory (`/home/cpuser`)
   - Domain or subdomain to use, e.g. `cargotrace.example.com`
   - MySQL database/user names (cPanel prefixes them, e.g.
     `cpuser_cargotrace`)
3. Choose a **strong demo password**. The seeded demo accounts are public in the
   repository; never deploy them with `password` on a public URL.

---

## 1. Configure PHP

1. cPanel → **MultiPHP Manager**: select PHP **8.1** or **8.2** for the domain.
2. cPanel → **MultiPHP INI Editor** (or Select PHP Version → Extensions):
   enable `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `tokenizer`,
   `xml`, `ctype`, `json`, `bcmath`.
3. Verify in Terminal:

   ```bash
   php -v
   php -m | grep -Ei 'pdo_mysql|mbstring|openssl|fileinfo|curl|tokenizer|xml|bcmath'
   ```

If your host only offers PHP 8.1+, that is fine; the project is tested on 8.1.

---

## 2. Create the MySQL database

1. cPanel → **MySQL® Databases**.
2. Create a database, e.g. `cargotrace` → becomes `cpuser_cargotrace`.
3. Create a user with a strong password, e.g. `cargotrace` →
   `cpuser_cargotrace`.
4. Add the user to the database with **ALL PRIVILEGES**.

Record the full names and password for the `.env` file.

---

## 3. Upload the application

The application should live at `/home/cpuser/cargotrace` (outside
`public_html`).

### Option 3A — SSH/Terminal (recommended)

```bash
cd ~
git clone https://github.com/USERNAME/cargotrace.git cargotrace
cd cargotrace
composer install --no-dev --optimize-autoloader --no-interaction
```

If `composer` is not on the PATH:

```bash
cd ~
curl -sS https://getcomposer.org/installer | php
mv composer.phar composer
cd cargotrace
~/composer install --no-dev --optimize-autoloader --no-interaction
```

### Option 3B — File Manager (no SSH)

1. On your computer, build production dependencies:

   ```bash
   composer install --no-dev --optimize-autoloader
   ```

2. Create a ZIP of the project **including `vendor/`**, excluding `.env`,
   `.git`, `node_modules`, and `tests` (optional).
3. cPanel → **File Manager** → upload the ZIP to `/home/cpuser/`, extract it,
   and rename the folder to `cargotrace` if needed.

Do not upload the local `.env`; create a fresh one in the next step.

---

## 4. Create the production `.env`

```bash
cd ~/cargotrace
cp deploy/cpanel/.env.production.example .env
chmod 644 .env
```

Edit `.env` and set at minimum:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://cargotrace.example.com

DB_DATABASE=cpuser_cargotrace
DB_USERNAME=cpuser_cargotrace
DB_PASSWORD=your-strong-db-password

CARGOTRACE_DEMO_PASSWORD=your-strong-demo-password
```

Generate the application key:

```bash
php artisan key:generate --force
```

> **No SSH?** Generate a key locally with
> `php artisan key:generate --show`, then paste the `base64:...` value into
> `APP_KEY=` in the `.env`.

`MAIL_MAILER=log` is intentional: CargoTrace sends in-app notifications, not
email. `QUEUE_CONNECTION=sync` means no queue worker is needed.

---

## 5. Create the schema (and demo data)

With SSH:

```bash
php artisan migrate --force

# Optional: load the Group C demo dataset (13 shipments, exceptions, KPI data)
php artisan db:seed --force
```

Use the strong `CARGOTRACE_DEMO_PASSWORD` set in `.env` before seeding. All demo
accounts (`admin@cargotrace.test`, `operator@cargotrace.test`,
`customer@cargotrace.test`, etc.) will share that password.

After seeding, you may remove the `CARGOTRACE_DEMO_PASSWORD` line from `.env`
and re-run the cache commands in step 7.

Without SSH, export the local demo database and import it:

```bash
# On the local machine
mysqldump -u root --no-create-db cargotrace > cargotrace.sql
```

Then cPanel → **phpMyAdmin** → select the new database → **Import** →
`cargotrace.sql`. The dump contains the schema and demo rows.

If you prefer an empty production database, run the migrations locally against
a temporary database and import that dump instead, then create your own admin
account (see the troubleshooting note in section 10).

---

## 6. Point the domain at `public/`

### Layout A — subdomain document root (recommended)

1. cPanel → **Domains** → **Create A New Domain**.
2. Subdomain: `cargotrace` (or `app`), domain: `example.com`.
3. Uncheck “Share document root” and set:
   `/home/cpuser/cargotrace/public`
4. Save, then issue SSL (section 8).

No files need to be copied into `public_html`. The application, `.env`, and
`storage/` remain outside the web root.

### Layout B — main domain / `public_html` (fallback)

Use this only when the host does not allow changing the document root.

1. Back up existing files in `public_html`.
2. Copy the public assets:

   ```bash
   cp -R ~/cargotrace/public/. ~/public_html/
   ```

3. Replace the copied front controller with the prepared fallback:

   ```bash
   cp ~/cargotrace/deploy/cpanel/public_html-index.php.example ~/public_html/index.php
   ```

   If your application folder is not `~/cargotrace`, edit `$appPath` in
   `public_html/index.php`.

4. Merge the rewrite rules into `~/public_html/.htaccess`:

   ```bash
   cp ~/cargotrace/deploy/cpanel/public_html.htaccess.example ~/public_html/.htaccess
   ```

   If `public_html/.htaccess` already contains host rules, keep them and merge
   the HTTPS + Laravel blocks instead of overwriting.

5. Make sure `~/public_html` contains `css/`, `js/`, `index.php`, and
   `.htaccess`, but **no** `.env`, `vendor/`, or application source.

---

## 7. Permissions and caches

```bash
cd ~/cargotrace
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 storage bootstrap/cache
chmod 644 .env

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

If any command fails, clear caches and fix the cause first:

```bash
php artisan optimize:clear
tail -n 50 storage/logs/laravel.log
```

---

## 8. HTTPS

1. cPanel → **SSL/TLS Status** → run **AutoSSL** for the domain/subdomain.
2. Force HTTPS. If the document root is `public/`, add this to the top of
   `public/.htaccess`:

   ```apache
   <IfModule mod_rewrite.c>
       RewriteEngine On
       RewriteCond %{HTTPS} off
       RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
   </IfModule>
   ```

   For Layout B, the prepared `public_html.htaccess.example` already includes it.
3. Confirm `.env` uses `APP_URL=https://...` and
   `SESSION_SECURE_COOKIE=true`.

---

## 9. Post-deployment checks

| Check | Expected |
| ----- | -------- |
| `https://cargotrace.example.com/login` | Login page renders with CSS |
| Login as admin | Dashboard shows 13 shipments and KPI 42.29 h (seeded data) |
| Shipment detail | Map tiles, weather widget, timeline render |
| `GET /api/shipments` with token | JSON `data` + `meta` |
| `POST /api/login` | Returns a Sanctum token |
| Notifications page | Unread badge and list |
| `https://.../audit-logs` as admin | Audit entries |
| `https://.../carriers` as operator | 403 |
| `storage/logs/laravel.log` | No new errors |

API smoke test:

```bash
BASE=https://cargotrace.example.com/api
TOKEN=$(curl -s -X POST "$BASE/login" \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"admin@cargotrace.test","password":"YOUR_DEMO_PASSWORD"}' \
  | php -r "echo json_decode(stream_get_contents(STDIN), true)['token'];")

curl -s "$BASE/dashboard/summary" \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

---

## 10. Troubleshooting

| Symptom | Likely cause / fix |
| ------- | ------------------ |
| 500 on every page | Missing `APP_KEY`, wrong PHP version, or `storage/` / `bootstrap/cache/` not writable. Check `storage/logs/laravel.log`. |
| 403 or 404 on all routes | Document root points to the project root instead of `public/`, or `.htaccess` is missing. |
| Page loads without CSS/JS | Public assets were not copied (Layout B) or the document root is wrong. |
| `419 Page Expired` | Session/cookie issue. Keep `SESSION_SECURE_COOKIE=true` only with HTTPS; run `php artisan optimize:clear`. |
| API returns 401 with a valid token | Apache strips the `Authorization` header. Include the `HTTP_AUTHORIZATION` rewrite rule from `public_html.htaccess.example`. |
| Weather/geocode says unavailable | Outbound HTTPS blocked by the host, or `curl` extension missing. The app degrades gracefully; ask the host to allow `nominatim.openstreetmap.org` and `api.open-meteo.com`. |
| Composer platform error | Server PHP is older than `^8.1`. Switch PHP in MultiPHP Manager; avoid `--ignore-platform-req` unless necessary. |
| `could not find driver` | `pdo_mysql` is disabled. Enable it in Select PHP Version → Extensions. |
| Login succeeds but redirects to HTTP | `APP_URL` still `http://` or HTTPS redirect missing. Update `.env`, run `php artisan config:cache`. |

If you deployed an empty database (no seeder) and need an admin:

```bash
php artisan tinker
>>> \App\Models\User::create([
...   'name' => 'Administrator',
...   'email' => 'you@example.com',
...   'password' => \Illuminate\Support\Facades\Hash::make('strong-password'),
...   'role' => \App\Enums\UserRole::ADMIN,
... ]);
```

---

## 11. Updating the deployment

With the app cloned from Git:

```bash
cd ~/cargotrace
git pull origin main
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

The database is preserved. Do not run `migrate:fresh` on a live database.

---

## 12. Optional cron

CargoTrace does not require scheduled jobs, so this is optional. If you add any
later, cPanel → **Cron Jobs** → once per minute:

```
/usr/local/bin/php /home/cpuser/cargotrace/artisan schedule:run >> /dev/null 2>&1
```

Adjust the PHP binary path with `which php`.

---

## 13. Security checklist

- [ ] `APP_ENV=production` and `APP_DEBUG=false`.
- [ ] Strong `CARGOTRACE_DEMO_PASSWORD` used before seeding, and the demo
      accounts' password changed or removed afterwards.
- [ ] Application folder outside `public_html` (Layout A) or `.env`/source not
      reachable under `public_html` (Layout B).
- [ ] HTTPS active and forced.
- [ ] `.env` permissions `644`, only the cPanel user can read it.
- [ ] No `composer.phar`, ZIP files, or SQL dumps left in the web root.
- [ ] Database backups enabled in cPanel.
- [ ] `storage/logs/laravel.log` monitored; `LOG_LEVEL=error`.

---

## 14. Quick reference

```bash
# Upload / update
cd ~ && git clone https://github.com/USERNAME/cargotrace.git
cd ~/cargotrace && composer install --no-dev --optimize-autoloader

# Environment
cp deploy/cpanel/.env.production.example .env
php artisan key:generate --force

# Database
php artisan migrate --force
php artisan db:seed --force          # optional demo data

# Permissions
chmod -R 775 storage bootstrap/cache

# Production caches
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
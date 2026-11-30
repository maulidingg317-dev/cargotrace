# Deploying CargoTrace on InfinityFree (free hosting, step by step)

This guide publishes the CargoTrace Laravel 10 application on
[InfinityFree](https://www.infinityfree.com/) free hosting: a free subdomain,
free MySQL database, free SSL, no credit card. It is meant for the UAS demo,
not for production.

Artefacts used below live in `deploy/infinityfree/`:

| File | Purpose |
| ---- | ------- |
| `env.example` | `.env` template for InfinityFree |
| `htdocs-index.php.example` | Replacement front controller for `htdocs/index.php` |
| `htdocs.htaccess.example` | Rewrite rules for `htdocs/.htaccess` |
| `app-folder.htaccess.example` | Deny-all rules for the application folder |

Placeholder conventions: `if0_XXXXXXXX` is your InfinityFree account ID,
`cargotrace-app` is the application folder name, and
`https://cargotrace.infinityfreeapp.com` is the free subdomain you choose.

---

## 0. Reality check: what works and what does not

InfinityFree is generous, but it is not a normal Laravel host. Read this before
you start so the result does not surprise you.

| Capability | InfinityFree free plan |
| ---------- | ---------------------- |
| PHP 8.1+ and MySQL | Yes (PHP 8.2/8.3 by default) |
| Choose a specific PHP version | **No** — fixed by the host; Laravel 10 works with the default |
| Outbound HTTPS (weather + geocoding APIs) | Yes, ports 80/443/587 only |
| Web UI demo (login, dashboard, shipments, map) | Yes |
| Free SSL certificate | Yes, via the panel (not instant) |
| SSH / Terminal | **No** |
| Composer / `php artisan` on the server | **No** |
| Change the web root away from `htdocs` | **No** |
| Cron jobs / queue workers | **No** (the app uses `QUEUE_CONNECTION=sync`, so none are needed) |
| REST API with Postman / cURL | **Blocked** by the JavaScript "Browser Security System" |

The last row matters for the UAS: Sanctum bearer-token requests from Postman or
cURL hit a JavaScript challenge page instead of the API. There is no supported
bypass on the free plan. Run the API demo locally (XAMPP) or on a host without
that challenge; keep InfinityFree for the web UI. See section 15.

Plan for tens of megabytes and several thousand files (`vendor/` dominates),
within the free plan's disk, inode and daily-hit limits.

---

## 1. Create the account and free subdomain

1. Go to <https://www.infinityfree.com/> → **Sign Up**.
2. Verify your email, then log in to the **Client Area**.
3. Click **Create Account** (or **New Account**).
4. Choose a free subdomain, e.g. `cargotrace`, and pick one of the offered
   extensions (`.infinityfreeapp.com`, `.rf.gd`, `.wuaze.com`, ...).
   The final URL looks like `https://cargotrace.infinityfreeapp.com`.
5. Choose a hosting volume with free space and finish. Activation is usually a
   few minutes, but new accounts can wait in a queue.
6. From the Client Area record:
   - **FTP host** (usually `ftpupload.net`), FTP username (`if0_XXXXXXXX`),
     FTP password (your account password).
   - **MySQL hostname** (looks like `sqlXXX.infinityfree.com`).
   - Link to **Control Panel (VistaPanel)**.

---

## 2. PHP version: nothing to select

Free hosting does not allow changing the PHP version; the server runs a fixed,
recent PHP release (8.2/8.3 at the time of writing). Laravel 10 requires PHP 8.1+
and supports 8.1–8.3, so the default is fine. There is no "Select PHP Version"
step for free accounts — skip it.

To confirm the version after uploading, create a temporary `htdocs/phpinfo.php`
containing `<?php phpinfo();`, open
`https://your-subdomain/phpinfo.php`, check the PHP version, then **delete the
file**. If the displayed version were ever older than 8.1, the free plan cannot
change it — use a different host.

Required extensions (`pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`,
`tokenizer`, `xml`, `ctype`, `json`) are enabled by default; `phpinfo.php` also
shows them.

There is no `php -v` to run; the PHP version selector is the only control.

---

## 3. Create the MySQL database

The client area's **Manage** page should offer a **Control Panel** button. If the
new dashboard does not show it, open <https://cpanel.infinityfree.com/> directly
and log in with the username `if0_XXXXXXXX` and the account password.

1. VistaPanel → **MySQL Databases**.
2. Create a database named `cargotrace`. InfinityFree prefixes it, so the real
   name becomes `if0_XXXXXXXX_cargotrace`.
3. Create a user (same name is fine) with a strong password, then attach it to
   the database with all privileges.
4. Write down:
   - Host: `sqlXXX.infinityfree.com` (from the panel, **not** `localhost`)
   - Database: `if0_XXXXXXXX_cargotrace`
   - User: `if0_XXXXXXXX_cargotrace`
   - Password: the one you just set

The free plan allows a limited number of databases, so use a single one.

---

## 4. Prepare the application on your computer

Do all of this locally, in the project directory, before uploading.

### 4.1 Choose a strong demo password (recommended)

The hosted database is imported from your local dump, so the demo accounts keep
whatever password they were seeded with. If that is still `password`, it will be
public on the internet.

Option A — re-seed with a strong password, then export:

```dotenv
# local .env
CARGOTRACE_DEMO_PASSWORD=SomeStrongPassphrase2026!
```

```bash
php artisan migrate:fresh --seed
```

This rebuilds the demo dataset for Group C with the new password.

Option B — keep your current data and change hashes after import (section 12).

### 4.2 Build a clean copy with production dependencies

From **PowerShell** in the project folder:

```powershell
robocopy . C:\cargotrace-build /E /XD .git node_modules /XF .env *.log *.sqlite
```

This copies the project without `.git`, `node_modules`, your local `.env`, logs,
or SQLite files, but keeps `vendor/`.

```powershell
cd C:\cargotrace-build
composer install --no-dev --optimize-autoloader --no-interaction
php artisan optimize:clear
Remove-Item storage\framework\views\*.php -ErrorAction SilentlyContinue
Remove-Item bootstrap\cache\*.php -ErrorAction SilentlyContinue
```

Notes:

- `--no-dev` removes PHPUnit and other development packages, shrinking `vendor/`
  and the number of uploaded files. Run `composer install` again locally when
  you want to run the test suite.
- `optimize:clear` plus deleting compiled views/config prevents the uploaded
  copy from carrying cache files that reference your local paths.
- `bootstrap/cache/*.php` is regenerated automatically; deleting it is safe.

Create the upload archive:

```powershell
Compress-Archive -Path C:\cargotrace-build\* -DestinationPath C:\cargotrace-app.zip
```

The archive must **not** contain `.env`. If it does, remove that entry before
uploading (the `.env` is created on the server in section 7).

### 4.3 Export the database

With XAMPP's MySQL running and the `cargotrace` database seeded:

```powershell
C:\xampp\mysql\bin\mysqldump.exe -u root --no-create-db --skip-comments --default-character-set=utf8mb4 cargotrace > C:\cargotrace.sql
```

Add `-p` if your MySQL `root` user has a password. The dump is small (well under
1 MB) and includes the 9 domain tables plus `migrations`, `personal_access_tokens`
and `failed_jobs`.

---

## 5. Upload the files

1. Open **FileZilla** (or any FTP client).
2. Connect with the Client Area values:
   - Host: `ftpupload.net` (or the FTP host shown in the Client Area)
   - Port: `21`
   - Username: `if0_XXXXXXXX`
   - Password: your InfinityFree account password
3. On the server, open **`htdocs`** (the only web root; it cannot be changed).
4. Create the folder **`htdocs/cargotrace-app`**.
5. Upload `C:\cargotrace-app.zip` into `htdocs/cargotrace-app`.
6. In VistaPanel → **Online File Manager** (MonstaFTP), open
   `htdocs/cargotrace-app`, right-click `cargotrace-app.zip` → **Extract**.
   You should now see `app/`, `bootstrap/`, `config/`, `vendor/`, `.env.example`,
   etc. directly inside `cargotrace-app`.
7. Delete the ZIP afterwards to save space.

If the online extractor refuses a large archive, upload the extracted folders
with FileZilla instead (queue the whole `C:\cargotrace-build` tree into
`htdocs/cargotrace-app`; it takes longer because of the many small vendor files).

---

## 6. Publish the `public/` folder and fix `index.php`

On InfinityFree the document root is fixed to `htdocs`, so the application's
`public/` files must sit **inside htdocs** while the rest of the app stays in a
sibling folder.

Target layout:

```text
htdocs/
├── index.php              <- replacement front controller
├── .htaccess              <- rewrite rules (hidden file)
├── css/, js/, favicon.ico, robots.txt
└── cargotrace-app/        <- full Laravel application + .env
```

Steps:

1. Open `htdocs/cargotrace-app/public/` in the file manager. Enable hidden files
   if needed; `.htaccess` must be included.
2. Copy **all contents** (not the folder itself) into `htdocs/`, so you get
   `htdocs/index.php`, `htdocs/css/`, `htdocs/js/`, `htdocs/.htaccess`, ...
3. Replace `htdocs/index.php` with
   [`deploy/infinityfree/htdocs-index.php.example`](../deploy/infinityfree/htdocs-index.php.example).
   It points Laravel at `__DIR__.'/cargotrace-app'`. If you renamed the folder,
   edit `$appPath`.
4. Verify `htdocs/.htaccess` exists and contains the `Authorization` rewrite
   rule. If it is missing, upload
   [`deploy/infinityfree/htdocs.htaccess.example`](../deploy/infinityfree/htdocs.htaccess.example)
   as `htdocs/.htaccess`.
5. Upload
   [`deploy/infinityfree/app-folder.htaccess.example`](../deploy/infinityfree/app-folder.htaccess.example)
   as **`htdocs/cargotrace-app/.htaccess`**. This blocks web access to `.env`,
   `vendor/`, `storage/` and the rest of the app.
6. Optional: delete `htdocs/cargotrace-app/public/` (its contents are now in
   `htdocs/`) to save inodes.

> Security check: open `https://your-subdomain/cargotrace-app/.env` in a
> browser. You must get **403 Forbidden**. If you see the file contents, stop
> and fix the deny rules before continuing.

---

## 7. Create the `.env` on the server

There is no `php artisan key:generate` on InfinityFree. Generate the key
locally:

```bash
php artisan key:generate --show
```

It prints something like `base64:7k...=`. Copy it.

In the online file manager, create **`htdocs/cargotrace-app/.env`** using
[`deploy/infinityfree/env.example`](../deploy/infinityfree/env.example) as the
template, and set:

```dotenv
APP_ENV=production
APP_KEY=base64:PASTE_THE_GENERATED_KEY_HERE
APP_DEBUG=false
APP_URL=https://cargotrace.infinityfreeapp.com

DB_CONNECTION=mysql
DB_HOST=sqlXXX.infinityfree.com
DB_PORT=3306
DB_DATABASE=if0_XXXXXXXX_cargotrace
DB_USERNAME=if0_XXXXXXXX_cargotrace
DB_PASSWORD=your-database-password

SESSION_DRIVER=file
SESSION_SECURE_COOKIE=false
CACHE_DRIVER=file
QUEUE_CONNECTION=sync
MAIL_MAILER=log
```

Rules:

- `APP_URL` must be the exact `https://` URL without a trailing slash.
- Use the `sqlXXX.infinityfree.com` host from the panel, not `localhost`.
- Keep `SESSION_SECURE_COOKIE=false` until HTTPS works, otherwise login loops.
- `APP_DEBUG=false` in production; errors go to
  `storage/logs/laravel.log`, not the browser.
- If your file manager refuses to create a dot file, upload a local
  `env.txt` via FTP and rename it to `.env`.

---

## 8. Import the database

1. VistaPanel → **MySQL Databases** → **Admin / phpMyAdmin** for your database
   (InfinityFree opens phpMyAdmin through the panel; direct login may fail).
2. Select `if0_XXXXXXXX_cargotrace` on the left.
3. **Import** tab → choose `C:\cargotrace.sql` → **Go**.
4. Wait for "Import has been successfully finished".
5. Confirm the tables exist: `users`, `carriers`, `locations`, `shipments`,
   `shipment_items`, `tracking_events`, `shipment_exceptions`, `notifications`,
   `audit_logs`, plus `migrations`, `personal_access_tokens`, `failed_jobs`.

If phpMyAdmin rejects the upload size, compress the dump to `.sql.gz` and import
that; the file is small for this project, so this is rarely needed.

Do **not** run `CREATE DATABASE` statements: the database already exists and the
free plan user has no database-creation rights. The `--no-create-db` flag in
section 4.3 already prevents them.

---

## 9. File permissions

InfinityFree runs PHP as your own account user, so normal permissions usually
work. If you get a 500 error or "failed to open stream", fix them:

1. In the online file manager (or via FTP `CHMOD`), set:
   - Directories `storage/`, `storage/app`, `storage/framework`,
     `storage/framework/cache`, `storage/framework/sessions`,
     `storage/framework/views`, `storage/logs`, `bootstrap/cache` → **755**
     (use **775** if 755 is not enough; 777 may be rejected by the host).
   - Regular files → **644**.
2. Make sure `storage/logs/laravel.log` can be created by the web server; the
   directory permission is what matters.

---

## 10. Enable free SSL (HTTPS)

1. VistaPanel → **SSL Certificates** (free Let's Encrypt/GoGetSSL tool).
2. Select your subdomain and request a certificate. DNS validation can take from
   a few minutes to a few hours.
3. When the certificate is active, open
   `https://cargotrace.infinityfreeapp.com` and confirm the padlock.
4. Now edit `.env`:

   ```dotenv
   APP_URL=https://cargotrace.infinityfreeapp.com
   SESSION_SECURE_COOKIE=true
   ```

5. Optional: uncomment the HTTPS redirect block in `htdocs/.htaccess`.

If the SSL tool is unavailable for your subdomain, keep using `http://` for the
demo (`APP_URL=http://...`, `SESSION_SECURE_COOKIE=false`). Cloudflare is not an
option for InfinityFree's own subdomains because you cannot move their DNS to
your Cloudflare account; it only works with your own custom domain.

---

## 11. First test and QA checklist

Open `https://cargotrace.infinityfreeapp.com`. The first visit may show the
JavaScript security check for a second; that is normal.

Log in with a seeded demo account (default emails):

| Role | Email |
| ---- | ----- |
| Admin | `admin@cargotrace.test` |
| Operator | `operator@cargotrace.test` |
| Customer | `customer@cargotrace.test` |

Password: the one you seeded in section 4.1 (or changed in section 12).

Checklist:

- [ ] Login works and the dashboard shows Group C KPIs (avg exception
      resolution time, delay distribution, open exceptions).
- [ ] Shipment list: search, role filter, sorting, pagination.
- [ ] Shipment detail: lifecycle timeline, tracking events, Leaflet/OSM map
      (tiles load over HTTPS), weather widget (Open-Meteo).
- [ ] Create shipment, move status (CREATED → BOOKED → ...), add tracking.
- [ ] Report an exception, move it OPEN → INVESTIGATING → RESOLVED.
- [ ] Admin pages: carriers, locations, users, audit log. Geocode button uses
      Nominatim over HTTPS.
- [ ] Customer account sees only its own shipments; operator gets 403 on admin
      pages.
- [ ] Notifications page and register a new customer account.
- [ ] `https:// your-subdomain/cargotrace-app/.env` returns 403.
- [ ] No debug stack traces: trigger a 404 and confirm the normal error page.

---

## 12. Change the demo passwords on the hosted site

If you seeded with the default `password`, change it now.

Fastest method — regenerate hashes locally and update the database:

```bash
php artisan tinker --execute="echo Hash::make('SomeStrongPassphrase2026!');"
```

Copy the `$2y$...` hash, then in the hosted phpMyAdmin run:

```sql
UPDATE users
SET password = 'PASTE_THE_BCRYPT_HASH_HERE'
WHERE email IN (
  'admin@cargotrace.test',
  'operator@cargotrace.test',
  'operator2@cargotrace.test',
  'customer@cargotrace.test',
  'customer2@cargotrace.test',
  'customer3@cargotrace.test'
);
```

Keep the value in single quotes and paste the hash exactly (the `$` characters
are part of the hash). Log in again to confirm.

---

## 13. Updating the site later

There is no Git pull, Composer, or Artisan on the server. To ship a change:

1. Edit and test locally.
2. Rebuild the archive (section 4.2) and upload only the changed files via FTP,
   or extract a fresh archive over the app folder.
3. Delete compiled Blade views so the new templates are used:
   `htdocs/cargotrace-app/storage/framework/views/*.php`.
4. If `.env` changed, edit it in place; no cache clear is required because
   configuration caching is never enabled here.
5. If the schema changed, run migrations locally, export those tables (or the
   whole database) and import them again.

---

## 14. Troubleshooting

| Symptom | Likely cause | Fix |
| ------- | ------------ | --- |
| 500 on every page | `.env` missing/typo, empty `APP_KEY`, storage not writable | Check `storage/logs/laravel.log`; regenerate `APP_KEY`; set 755 on `storage` and `bootstrap/cache` |
| "No application encryption key" | `APP_KEY` empty | Paste `php artisan key:generate --show` output |
| All routes 404 except `/` | `htdocs/.htaccess` missing (hidden file) or rewrite disabled | Upload `.htaccess`; enable hidden files in FTP |
| CSS/JS 404 | `public/` contents not copied to `htdocs` | Copy `cargotrace-app/public/*` into `htdocs/` |
| 419 Page Expired / login loop | Session directory not writable; secure cookie on HTTP; wrong domain | Fix permissions; `SESSION_SECURE_COOKIE=false` until SSL; correct `APP_URL` |
| DB connection error | `localhost` used, or import missing | Use `sqlXXX.infinityfree.com` and full `if0_...` names |
| "Class ... not found" / blank page | `vendor/` not fully uploaded, or stale `bootstrap/cache/config.php` | Re-upload `vendor/`; delete `bootstrap/cache/*.php` |
| 403 on every page | Deny-all `.htaccess` in the wrong folder, or IP blocked | Keep deny rules only in `cargotrace-app/`; check panel security logs |
| Site shows a JavaScript check | InfinityFree Browser Security System | Normal in a browser; cannot be passed by Postman/cURL |
| 401 on API with a valid token | `Authorization` header stripped | Confirm the rewrite rule in `htdocs/.htaccess` |
| "Disk quota / inode" errors | Free-plan limits | Remove ZIPs, logs, unused files; slim `vendor/` with `--no-dev` |
| PHP version too old | Fixed by the free host and cannot be changed | Confirm with `phpinfo.php`; if below 8.1, use another host |
| Weather widget shows "unavailable" | Outbound call blocked or slow | Confirm HTTPS on port 443; Open-Meteo/Nominatim may rate-limit; retry |

---

## 15. The REST API / Postman limitation

InfinityFree protects every site with a JavaScript challenge ("Browser Security
System"). Browsers solve it automatically and then receive a clearance cookie, so
the CargoTrace UI works. Postman, cURL, and other API clients cannot execute the
challenge and never reach `routes/api.php`; the free plan has no supported way to
disable it.

For the UAS API demonstration, choose one:

1. **Demo locally (recommended).** Run XAMPP + `php artisan serve` and show the
   Postman collection (`postman/`) against `http://localhost:8000`. Record it or
   take screenshots, and use the InfinityFree URL for the web UI.
2. **Use a free PHP host without a JS challenge.** For example Alwaysdata
   (SSH + Composer on the free tier), Railway/Render with a PHP buildpack, or an
   Oracle Cloud Always Free VM. The cPanel guide
   ([docs/DEPLOYMENT_CPANEL.md](DEPLOYMENT_CPANEL.md)) applies with minor path
   changes.
3. **Cloudflare Tunnel** from your local XAMPP to a public hostname you own, if
   you need a live API URL. This requires your own domain.

Do not waste time trying to bypass the challenge; it is intentional.

---

## 16. Final security and cleanup checklist

- [ ] `APP_DEBUG=false`, `APP_ENV=production`.
- [ ] Strong demo passwords (section 12) — never leave `password` on a public URL.
- [ ] `https://.../cargotrace-app/.env` returns 403; `vendor/` and
      `storage/` are not browsable.
- [ ] Delete `cargotrace-app.zip`, `cargotrace.sql`, and any temporary archive
      from the server.
- [ ] HTTrack protection / attribution notice visible (footer, per the brief).
- [ ] Rotate the MySQL password and `.env` if a screenshot or ZIP leaked it.
- [ ] Remember that InfinityFree is a demo host: no uptime guarantee, no SSH,
      daily hit limits, and the API challenge. Do not store real data.

Once these boxes are ticked, the live URL is ready to be included in the UAS
report and demo video, together with the local Postman API demonstration.

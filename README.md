# CargoTrace

**Shipment visibility and exception management for Southeast Asia → Australia
logistics.** Built with Laravel 10, MySQL, Blade, and Leaflet for the Web
Programming 2 final project (UAS), Group C scenario.

CargoTrace gives a logistics team and its customers one shared view of every
shipment: where it is, how late it is, what is blocking it, and who acted on it.
Operations staff manage the lifecycle and exceptions; customers see only their
own cargo and receive in-app notifications when something changes.

> **Group C scenario**
> Route: Southeast Asia → Australia · Delay threshold: **24 hours** ·
> Primary exception: **Documentation Issue** · KPI: **average exception
> resolution time**.

---

## Table of contents

- [Features](#features)
- [Role matrix](#role-matrix)
- [Business rules](#business-rules)
- [Tech stack](#tech-stack)
- [Getting started](#getting-started)
- [Demo accounts](#demo-accounts)
- [Screenshots](#screenshots)
- [Running the tests](#running-the-tests)
- [REST API and Postman](#rest-api-and-postman)
- [External integrations](#external-integrations)
- [Project structure](#project-structure)
- [Documentation](#documentation)
- [Deployment notes](#deployment-notes)
- [Security](#security)
- [Known limitations](#known-limitations)
- [Academic integrity and attribution](#academic-integrity-and-attribution)

---

## Features

**Shipments**

- Full lifecycle: `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`
  (DELIVERED is terminal; invalid transitions are rejected server-side).
- Search, filter (status, carrier, origin, destination, date range, delayed
  only), sortable columns, and server-side pagination.
- Cargo items (description, quantity, weight) per shipment.
- Soft deletion for administrators, with audit trail.

**Tracking**

- Immutable, append-only event timeline with status, location, coordinates,
  timestamp, and exception flag.
- Events cannot be dated in the future or earlier than the latest event.
- Lifecycle transitions and exception reports automatically append events.

**Delays**

- Deterministic ETA rule: effective arrival vs. expected arrival.
- Severity bands for Group C: `0–6 h LOW`, `>6–24 h MEDIUM`, `>24 h HIGH`
  (configurable through environment variables).
- Persisted delay snapshot (`delay_hours`, `delay_severity`) for filtering and
  dashboard aggregates.

**Exceptions**

- Six types: customs hold, weather delay, port congestion, damaged, misrouted,
  documentation issue.
- Severity (`LOW/MEDIUM/HIGH`) and workflow
  (`OPEN → INVESTIGATING → RESOLVED`, resolved records immutable).
- Detection and resolution timestamps; resolution time feeds the Group C KPI.

**Visibility and operations**

- Role-scoped dashboard with real data: totals, delayed shipments, open/high
  exceptions, on-time delivery rate, per-carrier/status/severity/type charts,
  recent shipments and exceptions.
- Leaflet + OpenStreetMap route map with origin, destination, and tracking
  markers.
- Live map of every active shipment, plotted from its latest geolocated event,
  coloured by delay severity and refreshed every 30 seconds (role-scoped for
  customers).
- Destination weather from Open-Meteo (context only).
- In-app notification inbox with unread badge and mark-as-read.
- Audit log of every sensitive action (shipments, tracking, exceptions, master
  data, role changes).
- Printable shipment detail page.
- Admin master data: carriers, locations (with Nominatim coordinate lookup),
  user roles.

**API**

- REST API under `/api` with Sanctum bearer tokens.
- Consistent JSON errors, validation messages, pagination metadata, and
  role-based authorization.
- Postman collection and environment included for an end-to-end demo.

---

## Role matrix

| Capability                            | Administrator | Logistics Operator | Customer          |
| ------------------------------------- | :-----------: | :----------------: | :---------------: |
| View dashboard                        | all data      | all data           | own data          |
| View shipments                        | all           | all                | own only          |
| Create / edit shipments               | yes           | yes                | no                |
| Delete shipments (soft)               | yes           | no                 | no                |
| Advance lifecycle / status            | yes           | yes                | no                |
| Add tracking events                   | yes           | yes                | no                |
| Report / update exceptions            | yes           | yes                | no                |
| Manage carriers, locations, users     | yes           | no                 | no                |
| View audit log                        | yes           | no                 | no                |
| Receive in-app notifications          | own           | own                | own               |

Authorization is enforced server-side with route middleware (`role:…`) plus
policies; hiding a button is never the only protection.

---

## Business rules

### Delivery lifecycle

```
CREATED ──► BOOKED ──► PICKED_UP ──► IN_TRANSIT ──► DELIVERED
```

Skipping or reversing a state returns `422`. `PICKED_UP` stamps
`actual_departure`; `DELIVERED` stamps `actual_arrival`.

### Delay calculation

```
effective_arrival = actual_arrival
                 ?? estimated_arrival
                 ?? now()           (only while IN_TRANSIT)
delay_hours       = (effective_arrival - expected_arrival) in hours, min 0
severity          = LOW    when delay_hours <= 6
                    MEDIUM when 6 < delay_hours <= 24
                    HIGH   when delay_hours > 24
```

Configured in `config/cargotrace.php` through `CARGOTRACE_*` environment
variables, so the same codebase can be reused for other group scenarios.

### Tracking integrity

`tracking_events` is append-only: the API exposes list and create only. The
service rejects timestamps earlier than the latest event or later than now.

### Exception workflow

```
OPEN ──► INVESTIGATING ──► RESOLVED (final)
  └────────────────────────► RESOLVED
```

Resolving records `resolved_at` and `resolved_by`; resolved exceptions cannot be
edited again.

---

## Tech stack

| Layer        | Technology                                            |
| ------------ | ----------------------------------------------------- |
| Backend      | PHP 8.1, Laravel 10.50                                |
| Database     | MySQL 8 / MariaDB (SQLite in-memory for tests)        |
| Auth         | Session guard (web), Sanctum tokens (API)             |
| Frontend     | Blade, Tailwind CSS (CDN), vanilla JS                 |
| Charts       | Chart.js                                              |
| Maps         | Leaflet 1.9.4 + OpenStreetMap tiles                   |
| HTTP client  | Laravel HTTP client (timeout + cache + graceful errors) |
| Tests        | PHPUnit 10, factories, `RefreshDatabase`              |
| API tooling  | Postman Collection v2.1                               |

No Node.js/npm build step is required for the assessment.

---

## Getting started

### Prerequisites

- PHP **8.1+** with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`
  (tested with PHP 8.1.25)
- Composer 2
- MySQL 8 or MariaDB (XAMPP/WAMP/Laragon work fine)

### Installation

```bash
# 1. Install PHP dependencies
composer install

# 2. Create the environment file and application key
cp .env.example .env
php artisan key:generate

# 3. Create the MySQL database
mysql -u root -e "CREATE DATABASE cargotrace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. Configure credentials in .env if they differ from the defaults
#    DB_DATABASE=cargotrace  DB_USERNAME=root  DB_PASSWORD=

# 5. Create the schema and load the Group C demo dataset
php artisan migrate --seed

# 6. Serve the application
php artisan serve
```

Open <http://127.0.0.1:8000> and sign in with one of the demo accounts below.

> **Composer advisory note.** Laravel 10 is past its security-support window, so
> Composer may block installation on security advisories. This project pins
> Laravel 10 for PHP 8.1 compatibility and sets
> `config.policy.advisories.block=false` in `composer.json`. For a production
> deployment, upgrade to a supported Laravel version and PHP 8.2+.

### Resetting the demo data

```bash
php artisan migrate:fresh --seed
```

This produces 13 shipments (`CT-SEA-AU-0001` … `0013`), 11 exceptions, tracking
timelines, notifications, and audit entries with realistic Group C data
(4 in transit, 3 delivered, 5 delayed active, 4 open exceptions, KPI ≈ 42.29 h).

---

## Demo accounts

All demo users share the password configured by `CARGOTRACE_DEMO_PASSWORD`
(default **`password`**). Set a strong value in `.env` **before** running
`php artisan db:seed` on any public server.

| Role       | Email                     | Name                |
| ---------- | ------------------------- | ------------------- |
| Admin      | `admin@cargotrace.test`   | Ayu Kartika         |
| Operator   | `operator@cargotrace.test`| Budi Santoso        |
| Operator   | `operator2@cargotrace.test`| Siti Rahma         |
| Customer   | `customer@cargotrace.test`| Nusantara Exports   |
| Customer   | `customer2@cargotrace.test`| Java Agri Traders  |
| Customer   | `customer3@cargotrace.test`| Lion City Electronics |

Customers can also self-register through `/register`; registrations are always
created with the `customer` role.

---

## Screenshots

Captured from the live deployment (<https://cargotrace-uas.infinityfreeapp.com>)
using the Group C demo dataset and the administrator account.

| | |
| --- | --- |
| **Login**<br><img src="docs/screenshots/01-login.png" alt="Login page" width="620"> | **Register**<br><img src="docs/screenshots/02-register.png" alt="Register page" width="620"> |
| **Dashboard**<br><img src="docs/screenshots/03-dashboard.png" alt="Dashboard with KPIs and charts" width="620"> | **Shipments**<br><img src="docs/screenshots/04-shipments.png" alt="Shipment list with filters" width="620"> |
| **Shipment detail**<br><img src="docs/screenshots/05-shipment-detail.png" alt="Shipment detail, timeline and route map" width="620"> | **Live map**<br><img src="docs/screenshots/06-live-map.png" alt="Live shipment map" width="620"> |
| **Exceptions**<br><img src="docs/screenshots/07-exceptions.png" alt="Exception list" width="620"> | **Notifications**<br><img src="docs/screenshots/08-notifications.png" alt="Notification inbox" width="620"> |
| **Carriers**<br><img src="docs/screenshots/09-carriers.png" alt="Carrier master data" width="620"> | **Locations**<br><img src="docs/screenshots/10-locations.png" alt="Location master data" width="620"> |
| **Users**<br><img src="docs/screenshots/11-users.png" alt="User roles" width="620"> | **Audit logs**<br><img src="docs/screenshots/12-audit-logs.png" alt="Audit log" width="620"> |

### API collection run (Newman)

The Postman collection was executed with Newman against the local API
(`http://127.0.0.1:8000`): **21 requests, 4 assertions, 0 failures**.

| | | |
| --- | --- | --- |
| **Run summary**<br><img src="docs/screenshots/13-postman-summary.png" alt="Newman run summary" width="470"> | **Request detail**<br><img src="docs/screenshots/14-postman-detail.png" alt="Postman request detail" width="470"> | **Response body**<br><img src="docs/screenshots/15-postman-response.png" alt="Postman response body" width="470"> |

The bearer token in the request headers is redacted in the screenshot.

---

## Running the tests

The test suite uses SQLite `:memory:` (configured in `phpunit.xml`), so it does
not touch the MySQL demo database.

```bash
php artisan test
```

Expected result: **39 tests, 195 assertions, all passing.**

Coverage highlights:

- API auth (register, login, token-protected routes, invalid credentials)
- Shipment CRUD, filtering, pagination, validation, and customer isolation
- Lifecycle happy path, terminal state, illegal skips, permission denial
- Tracking event ordering and immutability
- Exception workflow, resolution time, immutability, notifications
- Dashboard KPI and Group C configuration
- ETA severity boundaries (6 h, 24 h, and one minute past each)
- Blade page smoke tests for every role

---

## REST API and Postman

- **Base URL:** `http://127.0.0.1:8000/api`
- **Auth:** `Authorization: Bearer <token>` from `POST /api/login`
- **Full reference:** [docs/API.md](docs/API.md)

Replace `<demo-password>` with your `CARGOTRACE_DEMO_PASSWORD`; the Postman
environment exposes it as `demo_password`.

```bash
TOKEN=$(curl -s -X POST http://127.0.0.1:8000/api/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"admin@cargotrace.test","password":"<demo-password>"}' \
  | php -r "echo json_decode(stream_get_contents(STDIN), true)['token'];")

curl -s "http://127.0.0.1:8000/api/shipments?status=IN_TRANSIT&delayed=1" \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

Endpoints cover auth, dashboard, shipments, lifecycle, tracking, exceptions,
carriers, and locations. Import `postman/CargoTrace.postman_collection.json`
with `postman/CargoTrace.postman_environment.json` to run the full flow; the
test scripts capture the token and created shipment/exception IDs
automatically. Set `demo_password` to match your `CARGOTRACE_DEMO_PASSWORD`
(the default is `password`).

---

## External integrations

| Service              | Purpose                              | Configuration                         |
| -------------------- | ------------------------------------ | ------------------------------------- |
| OpenStreetMap Nominatim | Geocode locations (admin widget)  | `CARGOTRACE_GEOCODING_URL`            |
| Open-Meteo           | Destination weather context          | `CARGOTRACE_WEATHER_URL`              |

Both use a **5 second timeout** and **10 minute cache**, and degrade gracefully
(`{ "ok": false, "error": "…" }`) when the upstream service is unavailable.
No API keys are required.

Related environment variables: `CARGOTRACE_HTTP_TIMEOUT`,
`CARGOTRACE_HTTP_CACHE_SECONDS`, `CARGOTRACE_HTTP_USER_AGENT`.

---

## Project structure

```
app/
  Enums/          Five domain enums (roles, statuses, exception types/severity)
  Http/           Controllers (web + Api), FormRequests, Middleware, Resources
  Models/         User, Carrier, Location, Shipment, ShipmentItem,
                  TrackingEvent, ShipmentException, Notification, AuditLog
  Policies/       Shipment, ShipmentException, Carrier, Location, User
  Services/       EtaService, ShipmentService, TrackingService, ExceptionService,
                  DashboardService, NotificationService, AuditService,
                  GeocodingService, WeatherService
config/cargotrace.php   Scenario, delay bands, transitions, external APIs
database/         Migrations, factories, Group C seeder
deploy/cpanel/    Production .env template and public_html fallback files
deploy/infinityfree/  InfinityFree .env, htdocs front controller and .htaccess files
resources/views/  Blade pages (dashboard, shipments, exceptions, admin, auth)
public/           css/app.css, js/app.js
routes/           web.php, api.php
tests/            39 feature and unit tests
postman/          Collection + environment
docs/             ERD.md, ARCHITECTURE.md, API.md, deployment guides, screenshots/
```

The web and API controllers both call the same service layer, so business rules
cannot drift between interfaces.

---

## Documentation

| Document                                   | Contents |
| ------------------------------------------ | -------- |
| [docs/ERD.md](docs/ERD.md)                 | Mermaid ERD, data dictionary for all 9 domain tables, relationships, indexes, design decisions |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | System layers, service responsibilities, authorization, integrations, testing strategy, security |
| [docs/API.md](docs/API.md)                 | Authentication, error format, every endpoint with examples, role matrix, cURL and Postman instructions |
| [docs/DEPLOYMENT_CPANEL.md](docs/DEPLOYMENT_CPANEL.md) | Step-by-step cPanel shared-hosting deployment (with and without SSH), SSL, permissions, troubleshooting |
| [docs/DEPLOYMENT_INFINITYFREE.md](docs/DEPLOYMENT_INFINITYFREE.md) | Step-by-step free deployment on InfinityFree (fixed `htdocs` root, no SSH/Composer, SQL import, SSL, limitations) |

---

## Deployment notes

A complete cPanel walkthrough (document root options, no-SSH upload, database
import, permissions, SSL, and troubleshooting) is in
[docs/DEPLOYMENT_CPANEL.md](docs/DEPLOYMENT_CPANEL.md), with ready-to-copy files
under `deploy/cpanel/`.

For a zero-cost demo, [docs/DEPLOYMENT_INFINITYFREE.md](docs/DEPLOYMENT_INFINITYFREE.md)
covers InfinityFree with ready-to-copy files under `deploy/infinityfree/`. Note
that its free plan blocks Postman/cURL behind a JavaScript challenge, so the API
demo should run locally.

1. Provision PHP 8.1/8.2 with the required extensions and MySQL.
2. Upload the project outside the web root and point the virtual host document
   root to `public/` (or use a platform like Laravel Forge / cPanel).
3. Configure `.env` for production:

   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-domain.example
   DB_CONNECTION=mysql
   DB_DATABASE=cargotrace
   DB_USERNAME=cargotrace
   DB_PASSWORD=strong-password
   ```

4. Run:

   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan key:generate
   php artisan migrate --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

5. Ensure `storage/` and `bootstrap/cache/` are writable, and serve over HTTPS.
6. Seed demo data only for presentations: `php artisan migrate --seed`.

`QUEUE_CONNECTION=sync` is intentional — notifications are written directly to
the database and need no worker.

---

## Security

- Passwords hashed with bcrypt; Sanctum tokens for API access.
- CSRF protection on every web form; stateless token auth for `/api`.
- Login/register throttling (6/min web, 10/min API).
- Server-side authorization on every route; customer data is scoped by
  `customer_id`.
- FormRequest validation for enums, date ordering, coordinates, and unique
  codes.
- Eloquent parameter binding and Blade escaping mitigate SQL injection and XSS.
- Soft deletes and audit logging preserve history.
- `.env` is git-ignored; `.env.example` contains no real credentials.
- Production checklist: `APP_DEBUG=false`, HTTPS, strong database credentials,
  optimized caches.

---

## Known limitations

- **Laravel 10 / PHP 8.1** was chosen for the assessment environment (PHP 8.4 is
  blocked on the test machine and Laravel 12 requires PHP 8.2+). Upgrade before
  using this in production.
- **Tailwind is loaded from a CDN**, which prints a production-use warning in
  the browser console. Compile assets for production if required.
- **Notifications are in-app only** and refresh on navigation (no WebSocket or
  email delivery).
- **Weather is informational** and never influences delay severity.
- **No document uploads**; documentation issues are described in text.
- The demo dataset covers one route (SEA → Australia); other scenarios are
  supported through configuration and reseeding.

---

## Academic integrity and attribution

This project was built for the **Web Programming 2 UAS** assignment, Group C.
The application code, database design, tests, and documentation were written for
this project. Third-party components are used under their respective licenses:

- [Laravel](https://laravel.com) — MIT
- [Tailwind CSS](https://tailwindcss.com) — MIT
- [Chart.js](https://www.chartjs.org) — MIT
- [Leaflet](https://leafletjs.com) — BSD-2-Clause
- [OpenStreetMap](https://www.openstreetmap.org/copyright) data and tiles —
  ODbL / OSMF tile usage policy
- [Nominatim](https://nominatim.org) — GPL-3.0 service usage policy
- [Open-Meteo](https://open-meteo.com) — CC BY 4.0

Do not submit this work as another group's deliverable or copy it without
attribution. When referencing this project, cite the repository and author
(Maulidin) and retain this section.

---

**Author:** Maulidin · **Course:** Web Programming 2 · **Scenario:** Group C
(Southeast Asia → Australia)
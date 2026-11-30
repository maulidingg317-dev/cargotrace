# CargoTrace Architecture

## 1. System overview

CargoTrace is a server-rendered Laravel application that exposes both a web UI
(Blade) and a REST API (Sanctum tokens) on top of one service layer and one
MySQL database.

```
Browser (Blade + Tailwind + Chart.js + Leaflet)
        │  session auth / AJAX (weather, geocode)
        ▼
routes/web.php ──► Controllers ──► FormRequests ──► Policies
        │                              │
        │                              ▼
        └───────────────► Services (business rules, transactions)
                                       │
                                       ▼
                          Eloquent models / MySQL
                                       │
                    ┌──────────────────┼───────────────────┐
                    ▼                  ▼                   ▼
              Notifications        Audit logs       External HTTP
              (in-app)             (JSON meta)      Nominatim / Open-Meteo

API client (Postman / mobile / SPA)
        │  Bearer token
        ▼
routes/api.php (ForceJsonResponse) ──► Api\Controllers ──► same services
```

The web and API controllers are intentionally thin: validation and permission
checks live in FormRequests and Policies, while every business rule (status
machine, delay calculation, tracking ordering, exception resolution, audit and
notification side effects) lives in `app/Services`.

---

## 2. Technology stack

| Layer        | Choice                                             | Notes                                            |
| ------------ | -------------------------------------------------- | ------------------------------------------------ |
| Language     | PHP 8.1                                            | Tested on PHP 8.1.25                             |
| Framework    | Laravel 10.50                                      | Requires PHP ≥ 8.1                               |
| Database     | MySQL 8 / MariaDB (XAMPP)                          | SQLite `:memory:` for the test suite             |
| Web auth     | Laravel session guard + custom `AuthController`    | Login/register throttled                         |
| API auth     | Laravel Sanctum personal access tokens             | Bearer tokens, per-token logout                  |
| Views        | Blade + Tailwind CSS (CDN) + custom `app.css`      | No Node build step required                      |
| Charts       | Chart.js (CDN)                                     | Dashboard status/carrier charts                  |
| Maps         | Leaflet 1.9.4 + OpenStreetMap tiles                | Route map with origin/destination/event markers  |
| Front-end JS | Vanilla ES6 (`public/js/app.js`)                   | Sidebar, confirm dialogs, weather, geocode, items |
| HTTP client  | Laravel `Http` facade                              | 5 s timeout, 10 min cache, graceful failures     |
| Testing      | PHPUnit 10 + Laravel test helpers                  | SQLite in-memory, `RefreshDatabase`              |
| API tooling  | Postman Collection v2.1 + environment              | Auto-captures token/IDs                          |

---

## 3. Directory map (application code)

```
app/
├── Console/                     # Scheduled commands (none required)
├── Enums/
│   ├── DelaySeverity.php        # LOW | MEDIUM | HIGH
│   ├── ExceptionSeverity.php
│   ├── ExceptionStatus.php      # OPEN | INVESTIGATING | RESOLVED
│   ├── ExceptionType.php        # 6 types
│   ├── ShipmentStatus.php       # 5 lifecycle states
│   └── UserRole.php             # admin | operator | customer
├── Exceptions/Handler.php
├── Http/
│   ├── Controllers/
│   │   ├── Api/                 # Auth, Shipment, Exception, Dashboard, Carrier, Location
│   │   ├── Auth/                # Web login/register
│   │   ├── ShipmentController.php
│   │   ├── ExceptionController.php
│   │   ├── DashboardController.php
│   │   ├── MapController.php     # Live map page + JSON refresh
│   │   ├── NotificationController.php
│   │   ├── CarrierController.php
│   │   ├── LocationController.php
│   │   ├── UserController.php
│   │   ├── AuditLogController.php
│   │   └── IntegrationController.php
│   ├── Middleware/
│   │   ├── EnsureRole.php       # role:admin,operator
│   │   └── ForceJsonResponse.php
│   ├── Requests/                # FormRequests: validation + authorize()
│   └── Resources/               # API serialization
├── Models/                      # 9 domain models
├── Policies/                    # Shipment, ShipmentException, Carrier, Location, User
└── Services/                    # See section 4

config/cargotrace.php            # Scenario + delay bands + transitions + external APIs
database/
├── factories/                   # One factory per model
├── migrations/                  # 9 domain tables
└── seeders/DatabaseSeeder.php   # Group C demo dataset
resources/views/                 # auth, dashboard, map, shipments, exceptions,
                                 # notifications, carriers, locations, users, audit
routes/web.php, routes/api.php
tests/Feature, tests/Unit
postman/                         # Collection + environment
docs/                            # ERD, architecture, API
```

---

## 4. Service layer

| Service              | Responsibilities |
| -------------------- | ---------------- |
| `EtaService`         | Deterministic delay evaluation. `effectiveArrival()` = actual → estimated → now (IN_TRANSIT only); `severityFor()` uses configurable bands; `refresh()` persists `delay_hours`/`delay_severity`. |
| `ShipmentService`    | Scoped listing with filters/sort/pagination; transactional create (number, items, initial event, ETA, audit, notification); update (replace items, audit before/after); lifecycle transition (FSM, actual dates, event, ETA, audit, notifications); soft delete + audit; number generator (includes trashed). |
| `TrackingService`    | Append-only events; rejects future timestamps and timestamps earlier than the latest event; copies location coordinates; snapshots current status; audit + customer/staff notifications. |
| `ExceptionService`   | Opens exceptions (`OPEN`) with an `is_exception` tracking event, audit, and notifications; enforces the exception FSM; sets `resolved_at`/`resolved_by`; makes resolved exceptions immutable. |
| `DashboardService`   | Role-scoped aggregates: totals, delays, open/high exceptions, on-time rate, per-carrier/status/severity/type breakdowns, average resolution KPI, recent shipments/exceptions. |
| `NotificationService`| In-app notification writers: shipment created/status, delay alerts to staff, exception opened/updated, tracking updates. |
| `AuditService`       | Single writer for `audit_logs`: actor, action, entity type/id, JSON meta, timestamp. |
| `GeocodingService`   | Nominatim search, cached 10 minutes, descriptive User-Agent, timeout, uniform `{ok, data|error}` result. |
| `WeatherService`     | Open-Meteo current conditions, cached by rounded coordinates, weather-code mapping, uniform result shape. |

All multi-step operations run inside `DB::transaction`, so a shipment is never
persisted without its initial tracking event, and notifications/audit entries
are written atomically with the domain change.

---

## 5. Business rules

### 5.1 Shipment lifecycle

```
CREATED ──► BOOKED ──► PICKED_UP ──► IN_TRANSIT ──► DELIVERED (terminal)
```

- Allowed transitions are defined in `config('cargotrace.status_transitions')`.
- Skipping a state or moving backwards raises a `ValidationException` (`422`).
- `PICKED_UP` sets `actual_departure` when empty; `DELIVERED` sets
  `actual_arrival`.
- Every transition appends a tracking event and recalculates delay fields.

### 5.2 Delay / ETA rule

A shipment is **delayed** when its effective arrival is later than
`expected_arrival`.

```
effective_arrival = actual_arrival
                 ?? estimated_arrival
                 ?? now()            (only while IN_TRANSIT)
                 ?? null             (no ETA available → not delayed)

delay_hours = max(0, effective_arrival - expected_arrival) / 3600

severity = delay_hours <= low_max      → LOW      (default 0–6 h)
         : delay_hours <= medium_max   → MEDIUM   (>6–24 h)
         :                              HIGH     (>24 h)
```

Group C configuration (`config/cargotrace.php`, all env-overridable):

| Setting                   | Env var                            | Default |
| ------------------------- | ---------------------------------- | ------- |
| Delay threshold           | `CARGOTRACE_DELAY_THRESHOLD_HOURS` | 24      |
| LOW upper bound           | `CARGOTRACE_DELAY_LOW_MAX_HOURS`   | 6       |
| MEDIUM upper bound        | `CARGOTRACE_DELAY_MEDIUM_MAX_HOURS`| 24      |
| Primary exception         | `CARGOTRACE_PRIMARY_EXCEPTION`     | `DOCUMENTATION_ISSUE` |
| KPI                       | `CARGOTRACE_KPI`                   | `exception_resolution_time` |

The persisted `delay_hours`/`delay_severity` columns are a snapshot refreshed on
create, update, transition, and exception-driven recalculation. The dashboard
reads the columns instead of recalculating per request.

### 5.3 Tracking immutability

- Events are append-only; there is no update/delete route.
- `occurred_at` must be `<= now()` and `>=` the latest event's `occurred_at`.
- Each event snapshots the shipment status, description, location, coordinates,
  and `is_exception` flag.
- Status transitions and exception reports also append tracking events.

### 5.4 Exceptions

```
OPEN ──► INVESTIGATING ──► RESOLVED (terminal, immutable)
  └──────────────────────────► RESOLVED
```

- Types: `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`,
  `MISROUTED`, `DOCUMENTATION_ISSUE`.
- Severities: `LOW`, `MEDIUM`, `HIGH`.
- Resolving stamps `resolved_at` and `resolved_by`.
- `resolution_hours = (resolved_at - detected_at) / 3600`, rounded to 2 decimals.
- The Group C KPI is the average `resolution_hours` across resolved exceptions.

### 5.5 Notifications and audit

| Trigger                    | Recipients        | Notification type    |
| -------------------------- | ----------------- | -------------------- |
| Shipment created           | Customer          | `shipment_created`   |
| Lifecycle transition       | Customer          | `shipment_status`    |
| HIGH delay after transition| All staff         | `delay_alert`        |
| Tracking event added       | Customer          | `tracking_event`     |
| Exception-style event      | All staff         | `tracking_exception` |
| Exception opened           | Customer + staff  | `exception_opened`   |
| Exception status changed   | Customer          | `exception_updated`  |

Audit actions: `shipment.created`, `shipment.updated`,
`shipment.status_changed`, `shipment.deleted`, `tracking.added`,
`exception.opened`, `exception.updated`, `carrier.created/updated/deleted`,
`location.created/updated/deleted`, `user.role_changed`.

---

## 6. Authorization model

Two complementary layers:

1. **Route middleware** (`role:admin`, `role:admin,operator`, `auth`) for coarse
   access on web routes.
2. **Policies** for object-level decisions, also used by API FormRequests:
   - `ShipmentPolicy`: view = staff or owner; create/update/transition/tracking/
     exceptions = staff; delete = admin.
   - `ShipmentExceptionPolicy`: view = staff or owner; update = staff.
   - `CarrierPolicy` / `LocationPolicy`: view = any authenticated;
     create/update/delete = admin.
   - `UserPolicy`: user listing and role changes = admin; an admin cannot remove
     their own administrator role.

Web route access:

| Page                        | Admin | Operator | Customer       |
| --------------------------- | :---: | :------: | :------------: |
| Dashboard                   |  yes  |   yes    | own data       |
| Shipment list/filter        |  all  |   all    | own only       |
| Shipment detail             |  all  |   all    | own only       |
| Create / edit shipment      |  yes  |   yes    | no (403)       |
| Delete shipment             |  yes  |    no    | no             |
| Status/tracking/exceptions  |  yes  |   yes    | no             |
| Exceptions list             |  all  |   all    | own only       |
| Notifications               |  own  |   own    | own            |
| Carriers / Locations admin  |  yes  |    no    | no             |
| Users & roles               |  yes  |    no    | no             |
| Audit log                   |  yes  |    no    | no             |
| Geocode widget              |  yes  |    no    | no             |
| Weather widget              |  yes  |   yes    | yes            |

Customer scoping is enforced twice: `ShipmentService::listFor()` forces
`customer_id = user.id`, and `ShipmentPolicy::view()` checks ownership on
detail pages and API resources.

---

## 7. External integrations

Both integrations use Laravel's HTTP client with a **5 second timeout**, a
**10 minute cache**, and never throw to the UI — they return
`{ ok: false, error: "…" }` and the widgets render a friendly message.

### 7.1 Geocoding — OpenStreetMap Nominatim

- `GET /integrations/geocode` (web, admin) → `{ q }`.
- Used on the Locations admin page to fill latitude/longitude from a place name.
- Sends a descriptive `User-Agent` as required by Nominatim's usage policy.
- Handles connection errors, non-2xx responses, empty results, and malformed
  payloads.

### 7.2 Weather — Open-Meteo

- `POST /integrations/weather` (web, authenticated) → `{ latitude, longitude }`.
- Shown on the shipment detail page for the destination port.
- Maps WMO weather codes to human-readable conditions.
- Weather is **operational context only**; it is never used to predict delays
  (delay logic is deterministic and based on ETA vs expected arrival).

---

## 8. Front-end architecture

- **Layouts:** `layouts/app.blade.php` (authenticated shell with sidebar, badge
  counts, flash messages) and `layouts/guest.blade.php` (login/register).
- **Styling:** Tailwind via CDN with a custom `brand` palette, plus
  `public/css/app.css` for sidebar active state, stepper, timeline, map canvas,
  and print styles. No Node/npm build is required for the assessment.
- **Charts:** Chart.js renders status distribution and carrier volume on the
  dashboard from server-provided JSON.
- **Route map:** Leaflet + OSM tiles; origin/destination markers, tracking event
  markers, and a dashed polyline connecting the route. `scrollWheelZoom` is
  disabled for page usability.
- **Live map (`/map`):** every non-delivered shipment whose latest tracking
  event has coordinates, coloured by delay severity, refreshed every 30 seconds
  through a session-authenticated JSON endpoint (`/map/data`). Customers only
  receive their own shipments.
- **Interactivity (vanilla JS):** sidebar toggle, delete confirmations, items
  repeater on create/edit, weather widget, geocode widget, CSRF-aware `fetch`.
- **Print:** shipment detail includes a print button and `no-print` classes for
  a clean operational printout.

---

## 9. Configuration

`config/cargotrace.php` centralizes scenario settings:

```php
'group'              => env('CARGOTRACE_GROUP', 'C'),
'route_label'        => env('CARGOTRACE_ROUTE_LABEL', 'Southeast Asia to Australia'),
'primary_exception'  => env('CARGOTRACE_PRIMARY_EXCEPTION', 'DOCUMENTATION_ISSUE'),
'kpi'                => env('CARGOTRACE_KPI', 'exception_resolution_time'),
'delay'              => [ 'threshold_hours', 'low_max_hours', 'medium_max_hours' ],
'status_transitions' => [ ... ],
'exception_transitions' => [ ... ],
'external'           => [ 'geocoding_url', 'weather_url', 'timeout', 'cache_seconds', 'user_agent' ],
```

Using environment variables keeps one codebase reusable for other group
scenarios without touching code.

---

## 10. Testing strategy

The suite runs on **SQLite in-memory** (`phpunit.xml`) so tests are fast and do
not touch the demo MySQL database. `RefreshDatabase` + factories create isolated
data for every test.

Current status: **39 tests, 195 assertions, all passing** (`php artisan test`).

| File                              | Coverage |
| --------------------------------- | -------- |
| `Feature/AuthTest.php`            | API register/login/401, web login/register, password hashing |
| `Feature/ShipmentApiTest.php`     | Create/show/update/delete, validation, filtering/pagination, customer isolation, role denial |
| `Feature/ShipmentLifecycleTest.php`| Happy-path transitions, actual dates, events, terminal/skip rejection |
| `Feature/TrackingEventTest.php`   | Append event, snapshot status, future/earlier rejection, permissions |
| `Feature/ExceptionWorkflowTest.php`| Open exception, notifications, resolve with resolution time, immutability, invalid transitions |
| `Feature/DashboardTest.php`       | KPI value/sample size/unit, Group C config, customer scoping |
| `Feature/WebPagesTest.php`        | Smoke tests for every Blade page and role-based 403s |
| `Feature/LiveMapTest.php`         | Guest 401, active-only plotting, latest event position, customer scoping |
| `Unit/EtaServiceTest.php`         | On-time/early, band boundaries (6 h, 24 h, +1 min), actual precedence, IN_TRANSIT fallback |
| `Feature/ExampleTest.php`         | Guest redirected to login |

Run:

```bash
php artisan test                 # full suite
php artisan test --filter=EtaServiceTest
php artisan test --coverage      # requires Xdebug/PCOV
```

---

## 11. Security decisions

- Passwords hashed with bcrypt; API tokens are Sanctum personal access tokens.
- CSRF protection on all web forms; API is stateless and token-based.
- Rate limiting: 6 requests/min on web login/register, 10/min on API
  login/register.
- Server-side authorization via middleware and policies; customers cannot reach
  other customers' shipments by changing IDs.
- Validation on every write path (FormRequests), including enum whitelists,
  date ordering, coordinate ranges, and unique codes.
- Eloquent parameter binding eliminates SQL injection; Blade escaping and a
  `escapeHtml()` helper in JS prevent XSS.
- Mass assignment restricted via `$fillable`.
- Soft deletes for shipments; audit trail for sensitive actions.
- Secrets live in `.env` (git-ignored); `.env.example` contains placeholders
  only.
- Production checklist: `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, strong
  DB credentials, `config:cache`/`route:cache`/`view:cache`.

---

## 12. Known limitations and trade-offs

1. **Laravel 10 / PHP 8.1** was chosen because the assessment machine only
   permits PHP 8.1 (PHP 8.4 is blocked by Windows Device Guard and Laravel 12
   requires PHP 8.2+). The code uses no Laravel 11/12-only APIs.
2. **Tailwind via CDN** prints a browser console warning about production use.
   For a production deployment, compile assets with Vite/npm or use the Tailwind
   CLI; the CDN keeps the assessment setup zero-build.
3. **Notifications are in-app and pull-based.** There is no WebSocket/email
   delivery; the unread badge and inbox refresh on navigation.
4. **Weather is contextual only**, by design; delay severity remains
   deterministic per the brief.
5. **No document uploads.** Documentation issues are described in text; attaching
   files would require object storage.
6. **Single-region demo data** (Southeast Asia → Australia). Other scenarios can
   be configured through environment variables and reseeding.
7. **SQLite tests vs MySQL production.** Query behavior used here is portable,
   but MySQL-specific SQL is not exercised by the test suite.
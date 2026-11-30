# CargoTrace REST API

REST API for the CargoTrace shipment visibility platform. The API is version-less
for this academic project and is served under `/api`.

- **Local base URL:** `http://127.0.0.1:8000/api`
- **Authentication:** Laravel Sanctum personal access tokens (Bearer)
- **Content type:** `application/json` (requests and responses)
- **Postman:** import `postman/CargoTrace.postman_collection.json` and
  `postman/CargoTrace.postman_environment.json`

---

## 1. Authentication

### 1.1 Obtaining a token

`POST /api/login`

```json
{
  "email": "admin@cargotrace.test",
  "password": "<demo-password>"
}
```

`<demo-password>` is the value of `CARGOTRACE_DEMO_PASSWORD` (see
[Demo accounts](../README.md#demo-accounts)); the Postman collection reads it
from the `demo_password` environment variable.

Response `200 OK`:

```json
{
  "message": "Logged in successfully.",
  "user": {
    "id": 1,
    "name": "Ayu Kartika",
    "email": "admin@cargotrace.test",
    "role": "admin",
    "created_at": "2026-11-29T19:12:52+00:00"
  },
  "token": "1|examplePlainTextTokenIssuedBySanctum",
  "token_type": "Bearer"
}
```

Invalid credentials return `401 Unauthorized` with
`{"message": "Invalid credentials."}`.

Send the token on every protected request:

```
Authorization: Bearer <token>
Accept: application/json
```

### 1.2 Register (customer only)

`POST /api/register` — creates a `customer` account. Staff roles cannot be
self-assigned.

```json
{
  "name": "New Customer",
  "email": "new.customer@example.com",
  "password": "secret123",
  "password_confirmation": "secret123"
}
```

Returns `201 Created` with the same envelope as login (`message`, `user`,
`token`, `token_type`). Password rules: minimum 8 characters, confirmed.

### 1.3 Current user and logout

| Method | Endpoint       | Description                       |
| ------ | -------------- | --------------------------------- |
| GET    | `/api/user`    | Return the authenticated user     |
| POST   | `/api/logout`  | Revoke the current access token   |

`POST /api/logout` returns `200` with
`{"message": "Logged out successfully."}`.

### 1.4 Rate limiting

| Endpoint               | Limit                  |
| ---------------------- | ---------------------- |
| `POST /api/login`      | 10 requests per minute |
| `POST /api/register`   | 10 requests per minute |

Exceeding the limit returns `429 Too Many Requests`.

---

## 2. Error format

All API routes force JSON responses through the `ForceJsonResponse` middleware,
even when the client omits `Accept: application/json`.

| Status | Meaning                  | Body shape                                                                 |
| ------ | ------------------------ | -------------------------------------------------------------------------- |
| 401    | Missing/invalid token    | `{"message": "Unauthenticated."}`                                          |
| 403    | Role/ownership denied    | `{"message": "This action is unauthorized."}`                              |
| 404    | Model not found          | `{"message": "No query results for model [App\\Models\\Shipment] ..."}`     |
| 422    | Validation or rule error | `{"message": "...", "errors": {"field": ["message", "..."]}}`              |
| 429    | Too many requests        | `{"message": "Too Many Attempts."}`                                        |

Validation example (`POST /api/shipments` with an empty body):

```json
{
  "message": "The customer id field is required. (and 7 more errors)",
  "errors": {
    "customer_id": ["The customer id field is required."],
    "carrier_id": ["The carrier id field is required."],
    "expected_arrival": ["The expected arrival field is required."]
  }
}
```

Business-rule violations (invalid status transition, tracking event earlier
than the latest event, editing a resolved exception) are also returned as `422`
with an `errors` object so clients can handle them uniformly.

> When `APP_DEBUG=true` (local development), non-validation exceptions also
> include `exception`, `file`, `line`, and `trace` keys. Deploy with
> `APP_DEBUG=false` to expose only `message` (and `errors` for validation).

---

## 3. Pagination

List endpoints (`/shipments`, `/carriers`, `/locations`) are paginated with
Laravel's standard envelope:

```json
{
  "data": [],
  "links": {
    "first": "http://127.0.0.1:8000/api/shipments?page=1",
    "last": "http://127.0.0.1:8000/api/shipments?page=2",
    "prev": null,
    "next": "http://127.0.0.1:8000/api/shipments?page=2"
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 2,
    "per_page": 15,
    "to": 15,
    "total": 20
  }
}
```

`per_page` accepts `1–100` (default `15`). Invalid values are clamped.

---

## 4. Endpoint summary

| Method     | Endpoint                              | Access                | Description                         |
| ---------- | ------------------------------------- | --------------------- | ----------------------------------- |
| POST       | `/api/register`                       | Public                | Register a customer                 |
| POST       | `/api/login`                          | Public                | Issue a Sanctum token               |
| POST       | `/api/logout`                         | Authenticated         | Revoke current token                |
| GET        | `/api/user`                           | Authenticated         | Current user profile                |
| GET        | `/api/dashboard/summary`              | Authenticated         | Role-scoped KPI and totals          |
| GET        | `/api/shipments`                      | Authenticated         | List/filter/sort shipments          |
| POST       | `/api/shipments`                      | Admin, Operator       | Create a shipment                   |
| GET        | `/api/shipments/{shipment}`           | Owner or staff        | Shipment detail                     |
| PUT/PATCH  | `/api/shipments/{shipment}`           | Admin, Operator       | Update shipment                     |
| DELETE     | `/api/shipments/{shipment}`           | Admin                 | Soft-delete shipment                |
| POST       | `/api/shipments/{shipment}/status`    | Admin, Operator       | Advance lifecycle                   |
| GET        | `/api/shipments/{shipment}/tracking`  | Owner or staff        | Immutable tracking timeline         |
| POST       | `/api/shipments/{shipment}/tracking`  | Admin, Operator       | Append tracking event               |
| GET        | `/api/shipments/{shipment}/exceptions`| Owner or staff        | Shipment exceptions                 |
| POST       | `/api/shipments/{shipment}/exceptions`| Admin, Operator       | Report exception                    |
| PATCH      | `/api/exceptions/{exception}`         | Admin, Operator       | Update/resolve exception            |
| GET        | `/api/carriers`                       | Authenticated         | List carriers                       |
| POST       | `/api/carriers`                       | Admin                 | Create carrier                      |
| GET        | `/api/locations`                      | Authenticated         | List/search locations               |
| POST       | `/api/locations`                      | Admin                 | Create location                     |

"Owner" means the shipment belongs to the authenticated customer
(`shipments.customer_id`). Customers only ever see their own data.

---

## 5. Dashboard

### `GET /api/dashboard/summary`

Returns Group C KPIs and breakdowns. Customers receive figures scoped to their
own shipments; the KPI is `null` when there are no resolved exceptions.

```json
{
  "group": "C",
  "route": "Southeast Asia to Australia",
  "kpi": {
    "key": "exception_resolution_time",
    "label": "Average exception resolution time",
    "value": 42.29,
    "unit": "hours",
    "sample_size": 7
  },
  "totals": {
    "total": 13,
    "in_transit": 4,
    "delivered": 3,
    "delayed": 6,
    "delayed_active": 5,
    "open_exceptions": 4,
    "high_severity_open_exceptions": 3,
    "on_time_rate": 66.7
  },
  "by_status": {
    "CREATED": 2,
    "BOOKED": 2,
    "PICKED_UP": 2,
    "IN_TRANSIT": 4,
    "DELIVERED": 3
  },
  "by_carrier": [
    { "label": "OceanLink Shipping", "total": 4 },
    { "label": "AusFreight Logistics", "total": 3 },
    { "label": "TransAsia Cargo", "total": 3 },
    { "label": "Southern Cross Lines", "total": 3 }
  ],
  "by_severity": { "HIGH": 4, "MEDIUM": 2 },
  "by_exception_type": {
    "DOCUMENTATION_ISSUE": 7,
    "PORT_CONGESTION": 2,
    "CUSTOMS_HOLD": 1,
    "WEATHER_DELAY": 1
  }
}
```

---

## 6. Shipments

### 6.1 List shipments

`GET /api/shipments`

Query parameters:

| Parameter                | Type    | Description                                                              |
| ------------------------ | ------- | ------------------------------------------------------------------------ |
| `q`                      | string  | Searches shipment number, notes, and customer name                       |
| `status`                 | enum    | `CREATED`, `BOOKED`, `PICKED_UP`, `IN_TRANSIT`, `DELIVERED`              |
| `carrier_id`             | integer | Filter by carrier                                                        |
| `origin_location_id`     | integer | Filter by origin location                                                |
| `destination_location_id`| integer | Filter by destination location                                           |
| `date_from`              | date    | `expected_departure >= date`                                             |
| `date_to`                | date    | `expected_departure <= date`                                             |
| `delayed`                | boolean | `1`/`true` returns only shipments with a delay severity                  |
| `sort`                   | enum    | `shipment_number`, `current_status`, `expected_departure`, `expected_arrival`, `delay_hours`, `created_at` (default `created_at`) |
| `direction`              | enum    | `asc` or `desc` (default `desc`)                                         |
| `per_page`               | integer | 1–100 (default 15)                                                       |
| `page`                   | integer | Page number                                                              |

Example:

```
GET /api/shipments?status=IN_TRANSIT&delayed=1&sort=delay_hours&direction=desc&per_page=5
```

Each item in `data` has this shape (relations included when loaded):

```json
{
  "id": 10,
  "shipment_number": "CT-SEA-AU-0010",
  "status": "PICKED_UP",
  "status_label": "Picked Up",
  "customer": { "id": 4, "name": "Nusantara Exports", "email": "customer@cargotrace.test", "role": "customer", "created_at": "2026-11-29T19:12:53+00:00" },
  "carrier": { "id": 4, "name": "Southern Cross Lines", "code": "SCL", "contact_email": "operations@southerncross.example", "tracking_url": "https://southerncross.example/track", "is_active": true },
  "origin": { "id": 4, "name": "Port Klang", "code": "MYPKG", "city": "Klang", "country": "Malaysia", "type": "port", "latitude": 3, "longitude": 101.39 },
  "destination": { "id": 10, "name": "Port of Fremantle", "code": "AUFRE", "city": "Fremantle", "country": "Australia", "type": "port", "latitude": -32.05, "longitude": 115.74 },
  "cargo_type": "Construction Materials",
  "weight_kg": 22000,
  "volume_m3": 48,
  "expected_departure": "2026-11-26T19:12:52+00:00",
  "expected_arrival": "2026-12-01T19:12:52+00:00",
  "estimated_arrival": "2026-12-04T19:12:52+00:00",
  "actual_departure": null,
  "actual_arrival": null,
  "delay": {
    "hours": 72,
    "severity": "HIGH",
    "severity_label": "High",
    "is_delayed": true
  },
  "next_statuses": ["IN_TRANSIT"],
  "notes": "Missing fumigation certificate blocks vessel loading.",
  "items": [
    { "id": 12, "description": "Steel reinforcement bars", "quantity": 40, "weight_kg": 22000 }
  ],
  "created_at": "2026-11-26T19:12:52+00:00",
  "updated_at": "2026-11-29T19:12:52+00:00"
}
```

`tracking_events` and `exceptions` are included only on the detail endpoint
(`GET /api/shipments/{shipment}`).

### 6.2 Create shipment

`POST /api/shipments` — `admin` or `operator`.

```json
{
  "customer_id": 4,
  "carrier_id": 1,
  "origin_location_id": 1,
  "destination_location_id": 7,
  "cargo_type": "Refrigerated Produce",
  "weight_kg": 14500,
  "volume_m3": 32.5,
  "expected_departure": "2026-12-02 08:00:00",
  "expected_arrival": "2026-12-12 18:00:00",
  "estimated_arrival": "2026-12-13 06:00:00",
  "notes": "Keep between 2°C and 6°C.",
  "items": [
    { "description": "Fresh mangoes", "quantity": 1200, "weight_kg": 14500 }
  ]
}
```

Validation highlights:

- `customer_id` must reference a user with role `customer`.
- `destination_location_id` must differ from `origin_location_id`.
- `expected_arrival` must be after `expected_departure`.
- `items` is optional (max 50); each item requires a `description`.

Side effects (inside a transaction):

1. Shipment number generated as `CT-SEA-AU-####`.
2. Initial `CREATED` tracking event at the origin coordinates.
3. Delay fields recalculated by `EtaService`.
4. Audit log `shipment.created`.
5. In-app notification to the customer.

Returns `201 Created` with the shipment resource.

### 6.3 Shipment detail

`GET /api/shipments/{shipment}` — owner or staff. Includes items, ordered
tracking events, and exceptions (newest first).

### 6.4 Update shipment

`PUT/PATCH /api/shipments/{shipment}` — `admin` or `operator`. Send only the
fields to change. When `items` is present the item set is replaced. Delay fields
are recalculated and an audit log entry `shipment.updated` records before/after
values.

### 6.5 Delete shipment

`DELETE /api/shipments/{shipment}` — `admin` only. Soft deletes the record,
writes `shipment.deleted` to the audit log, and returns `204 No Content`.

---

## 7. Lifecycle

### `POST /api/shipments/{shipment}/status`

Allowed transitions (enforced by config and service):

```
CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED
```

`DELIVERED` is terminal. Any other transition returns `422`.

```json
{
  "status": "IN_TRANSIT",
  "description": "Vessel departed Port Klang.",
  "location_id": 4
}
```

- `status` is required and must be one of the five enum values.
- `description` and `location_id` are optional; the service creates a tracking
  event automatically (using the destination location when none is supplied).
- Transitioning to `PICKED_UP` sets `actual_departure` if empty.
- Transitioning to `DELIVERED` sets `actual_arrival` (defaults to now).
- Customers receive a status notification; a HIGH delay triggers a staff alert.

Returns the updated shipment resource. Invalid transitions:

```json
{
  "message": "Invalid status transition from CREATED to IN_TRANSIT.",
  "errors": { "status": ["Invalid status transition from CREATED to IN_TRANSIT."] }
}
```

---

## 8. Tracking events

Tracking events are **append-only**. There is no update or delete endpoint.

### `GET /api/shipments/{shipment}/tracking`

Returns events ordered by `occurred_at` ascending (ties broken by id):

```json
{
  "data": [
    {
      "id": 48,
      "shipment_id": 10,
      "status": "PICKED_UP",
      "status_label": "Picked Up",
      "description": "Container gated in at Port Klang.",
      "location": { "id": 4, "code": "MYPKG", "name": "Port Klang", "city": "Klang", "country": "Malaysia", "type": "port", "latitude": 3, "longitude": 101.39 },
      "latitude": 3,
      "longitude": 101.39,
      "occurred_at": "2026-11-28T06:00:00+00:00",
      "is_exception": false,
      "created_by": "Budi Santoso"
    }
  ]
}
```

### `POST /api/shipments/{shipment}/tracking`

```json
{
  "description": "Vessel arrived at Fremantle anchorage.",
  "location_id": 10,
  "occurred_at": "2026-11-30 04:15:00",
  "is_exception": false
}
```

Rules:

- `occurred_at` cannot be in the future and cannot precede the latest event.
- When `location_id` is supplied without coordinates, the location's
  coordinates are copied onto the event.
- The event snapshots the shipment's **current** status.
- Writes `tracking.added` to the audit log and notifies the customer
  (`tracking_exception` staff alert when `is_exception=true`).

Returns `201 Created` with the tracking event resource.

---

## 9. Exceptions

### 9.1 List shipment exceptions

`GET /api/shipments/{shipment}/exceptions` — owner or staff.

### 9.2 Report an exception

`POST /api/shipments/{shipment}/exceptions` — `admin` or `operator`.

```json
{
  "type": "DOCUMENTATION_ISSUE",
  "severity": "HIGH",
  "description": "Fumigation certificate missing for Australian customs.",
  "detected_at": "2026-11-29 10:00:00"
}
```

Types: `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`,
`MISROUTED`, `DOCUMENTATION_ISSUE`.

Severities: `LOW`, `MEDIUM`, `HIGH`.

Side effects: exception created with status `OPEN`, an `is_exception` tracking
event appended, audit log `exception.opened`, notifications to the customer and
all staff. Returns `201 Created`.

### 9.3 Update / resolve an exception

`PATCH /api/exceptions/{exception}` — `admin` or `operator`.

```json
{ "status": "INVESTIGATING" }
```

Allowed transitions: `OPEN -> INVESTIGATING|RESOLVED`,
`INVESTIGATING -> RESOLVED`; `RESOLVED` is final and immutable. Resolving sets
`resolved_at` and `resolved_by`. Other fields (`severity`, `description`) may be
edited while not resolved.

```json
{
  "id": 3,
  "shipment_id": 10,
  "type": "DOCUMENTATION_ISSUE",
  "type_label": "Documentation Issue",
  "severity": "HIGH",
  "status": "RESOLVED",
  "status_label": "Resolved",
  "description": "Fumigation certificate received and validated.",
  "detected_at": "2026-11-29T10:00:00+00:00",
  "resolved_at": "2026-11-30T04:00:00+00:00",
  "resolution_hours": 18,
  "created_by": "Budi Santoso",
  "resolved_by": "Ayu Kartika"
}
```

Attempting to change a resolved exception returns `422`:
`{"message": "Resolved exceptions are immutable.", ...}`.

---

## 10. Master data

### Carriers

| Method | Endpoint         | Notes                                            |
| ------ | ---------------- | ------------------------------------------------ |
| GET    | `/api/carriers`  | Any authenticated user; `q` (name/code), `per_page`, `page` |
| POST   | `/api/carriers`  | Admin only                                       |

```json
{
  "name": "New Line Shipping",
  "code": "NLS",
  "contact_email": "ops@nls.example",
  "tracking_url": "https://nls.example/track",
  "is_active": true
}
```

### Locations

| Method | Endpoint          | Notes                                                   |
| ------ | ----------------- | ------------------------------------------------------- |
| GET    | `/api/locations`  | Any authenticated user; `q` (name/code/city/country), `per_page`, `page` |
| POST   | `/api/locations`  | Admin only                                              |

```json
{
  "name": "Port of Brisbane",
  "code": "AUBNE",
  "city": "Brisbane",
  "country": "Australia",
  "type": "port",
  "latitude": -27.38,
  "longitude": 153.17
}
```

Location `type`: `port`, `airport`, `warehouse`, or `city`.

---

## 11. Role permissions (API)

| Capability                     | Admin | Operator | Customer        |
| ------------------------------ | :---: | :------: | :-------------: |
| Register / login / logout      |  yes  |   yes    |       yes       |
| View dashboard                 |  all  |   all    |   own data      |
| List / view shipments          |  all  |   all    |   own only      |
| Create / update shipments      |  yes  |   yes    |       no        |
| Delete shipments (soft)        |  yes  |    no    |       no        |
| Advance lifecycle              |  yes  |   yes    |       no        |
| Add tracking events            |  yes  |   yes    |       no        |
| Report / update exceptions     |  yes  |   yes    |       no        |
| Manage carriers / locations    |  yes  |    no    |       no        |
| List carriers / locations      |  yes  |   yes    |       yes       |

---

## 12. cURL quick start

```bash
BASE=http://127.0.0.1:8000/api

# 1) Login and capture the token
TOKEN=$(curl -s -X POST "$BASE/login" \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"admin@cargotrace.test","password":"<demo-password>"}' \
  | php -r "echo json_decode(stream_get_contents(STDIN), true)['token'];")

# 2) List delayed in-transit shipments
curl -s "$BASE/shipments?status=IN_TRANSIT&delayed=1" \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"

# 3) Advance shipment 10 to IN_TRANSIT
curl -s -X POST "$BASE/shipments/10/status" \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"status":"IN_TRANSIT","description":"Vessel departed Port Klang."}'
```

---

## 13. Postman

1. Import both files from `postman/`.
2. Select the **CargoTrace Local** environment.
3. Run **Auth → Login (Admin)** — the test script stores `{{token}}`.
4. Run **Shipments → Create Shipment** — the script stores `{{shipment_id}}`.
5. Run **Shipments → Report Exception** — the script stores `{{exception_id}}`
   for the **Exceptions → Resolve** request.

The collection uses `{{base_url}}`, defaulting to
`http://127.0.0.1:8000/api`.
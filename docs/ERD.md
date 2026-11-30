# CargoTrace Database Design (ERD)

CargoTrace stores all operational data in **MySQL 8 / MariaDB**. The schema has
**nine domain tables** (plus Laravel's framework tables such as `migrations`,
`password_reset_tokens`, `failed_jobs`, and Sanctum's
`personal_access_tokens`, which are not part of the business model).

- Migrations: `database/migrations/2026_01_01_000001` … `000008` plus the default
  `users` table.
- All timestamps are UTC. `occurred_at`, `detected_at`, `resolved_at`, and the
  expected/actual dates use `DATETIME`; `created_at`/`updated_at` use
  `TIMESTAMP`.

---

## 1. Entity-relationship diagram

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "is customer of"
    USERS ||--o{ NOTIFICATIONS : receives
    USERS ||--o{ AUDIT_LOGS : performs
    USERS ||--o{ TRACKING_EVENTS : creates
    USERS ||--o{ SHIPMENT_EXCEPTIONS : "creates / resolves"

    CARRIERS ||--o{ SHIPMENTS : transports
    LOCATIONS ||--o{ SHIPMENTS : "origin / destination"
    LOCATIONS ||--o{ TRACKING_EVENTS : "recorded at"

    SHIPMENTS ||--o{ SHIPMENT_ITEMS : contains
    SHIPMENTS ||--o{ TRACKING_EVENTS : "has timeline"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "raises"
    SHIPMENTS ||--o{ NOTIFICATIONS : "referenced by"

    USERS {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        string role "admin | operator | customer"
        string remember_token
        timestamp created_at
        timestamp updated_at
    }

    CARRIERS {
        bigint id PK
        string name
        string code UK
        string contact_email
        string tracking_url
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    LOCATIONS {
        bigint id PK
        string name
        string code UK
        string city
        string country
        string type "port | airport | warehouse | city"
        decimal latitude "9,6"
        decimal longitude "9,6"
        timestamp created_at
        timestamp updated_at
    }

    SHIPMENTS {
        bigint id PK
        string shipment_number UK
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_location_id FK
        bigint destination_location_id FK
        string cargo_type
        decimal weight_kg "10,2"
        decimal volume_m3 "10,3"
        datetime expected_departure
        datetime expected_arrival
        datetime estimated_arrival
        datetime actual_departure
        datetime actual_arrival
        string current_status "CREATED..DELIVERED"
        decimal delay_hours "8,2"
        string delay_severity "LOW | MEDIUM | HIGH"
        text notes
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    SHIPMENT_ITEMS {
        bigint id PK
        bigint shipment_id FK
        string description
        int quantity
        decimal weight_kg "10,2"
        timestamp created_at
        timestamp updated_at
    }

    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK
        string status "snapshot of shipment status"
        string description
        bigint location_id FK
        decimal latitude "9,6"
        decimal longitude "9,6"
        datetime occurred_at
        boolean is_exception
        bigint created_by FK
        timestamp created_at
        timestamp updated_at
    }

    SHIPMENT_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK
        string type "6 enum values"
        string severity "LOW | MEDIUM | HIGH"
        string status "OPEN | INVESTIGATING | RESOLVED"
        text description
        datetime detected_at
        datetime resolved_at
        bigint created_by FK
        bigint resolved_by FK
        timestamp created_at
        timestamp updated_at
    }

    NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
        bigint shipment_id FK
        string type
        string title
        text message
        datetime read_at
        timestamp created_at
        timestamp updated_at
    }

    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        string action
        string entity_type
        bigint entity_id
        longtext meta "JSON"
        timestamp created_at
    }
```

---

## 2. Data dictionary

### 2.1 `users`

| Column            | Type         | Null | Default    | Notes                                        |
| ----------------- | ------------ | ---- | ---------- | -------------------------------------------- |
| id                | BIGINT UNSIGNED PK | no | auto | |
| name              | VARCHAR(255) | no   |            | Display name; customers use company names    |
| email             | VARCHAR(255) | no   |            | Unique; login identifier                     |
| email_verified_at | TIMESTAMP    | yes  | null       |                                              |
| password          | VARCHAR(255) | no   |            | bcrypt hash                                  |
| role              | VARCHAR(20)  | no   | `customer` | Indexed; `admin`, `operator`, `customer`     |
| remember_token    | VARCHAR(100) | yes  | null       |                                              |
| created_at / updated_at | TIMESTAMP | yes | |                                           |

### 2.2 `carriers`

| Column        | Type         | Null | Default | Notes                          |
| ------------- | ------------ | ---- | ------- | ------------------------------ |
| id            | BIGINT PK    | no   | auto    |                                |
| name          | VARCHAR(255) | no   |         | Shipping line / forwarder      |
| code          | VARCHAR(20)  | no   |         | Unique short code (e.g. OCNL)  |
| contact_email | VARCHAR(255) | yes  | null    |                                |
| tracking_url  | VARCHAR(255) | yes  | null    | External carrier tracking page |
| is_active     | BOOLEAN      | no   | `1`     | Inactive carriers hidden in forms |
| created_at / updated_at | TIMESTAMP | yes | |                              |

### 2.3 `locations`

| Column    | Type          | Null | Default | Notes                                |
| --------- | ------------- | ---- | ------- | ------------------------------------ |
| id        | BIGINT PK     | no   | auto    |                                      |
| name      | VARCHAR(255)  | no   |         | e.g. "Port of Singapore"             |
| code      | VARCHAR(10)   | no   |         | Unique UN/LOCODE-style code          |
| city      | VARCHAR(255)  | no   |         |                                      |
| country   | VARCHAR(255)  | no   |         | Indexed with `city`                  |
| type      | VARCHAR(20)   | no   | `port`  | `port`, `airport`, `warehouse`, `city` |
| latitude  | DECIMAL(9,6)  | no   |         | Used by Leaflet map and weather API  |
| longitude | DECIMAL(9,6)  | no   |         |                                      |
| created_at / updated_at | TIMESTAMP | yes | |                                    |

### 2.4 `shipments`

| Column                 | Type           | Null | Default   | Notes                                              |
| ---------------------- | -------------- | ---- | --------- | -------------------------------------------------- |
| id                     | BIGINT PK      | no   | auto      |                                                    |
| shipment_number        | VARCHAR(30)    | no   |           | Unique; `CT-SEA-AU-####`                           |
| customer_id            | BIGINT FK users| no   |           | `RESTRICT` on delete                               |
| carrier_id             | BIGINT FK carriers | no |         | `RESTRICT` on delete                               |
| origin_location_id     | BIGINT FK locations | no |        | `RESTRICT` on delete                               |
| destination_location_id| BIGINT FK locations | no |        | `RESTRICT` on delete; must differ from origin      |
| cargo_type             | VARCHAR(50)    | no   |           | Free text (e.g. Electronics)                       |
| weight_kg              | DECIMAL(10,2)  | no   |           |                                                    |
| volume_m3              | DECIMAL(10,3)  | yes  | null      |                                                    |
| expected_departure     | DATETIME       | no   |           |                                                    |
| expected_arrival       | DATETIME       | no   |           | Indexed; expected arrival used for delay detection |
| estimated_arrival      | DATETIME       | yes  | null      | Current ETA provided by operations                 |
| actual_departure       | DATETIME       | yes  | null      | Set when status becomes `PICKED_UP`                |
| actual_arrival         | DATETIME       | yes  | null      | Set when status becomes `DELIVERED`                |
| current_status         | VARCHAR(20)    | no   | `CREATED` | Indexed; five lifecycle states                     |
| delay_hours            | DECIMAL(8,2)   | yes  | null      | Persisted result of `EtaService`                   |
| delay_severity         | VARCHAR(10)    | yes  | null      | Indexed; `LOW`, `MEDIUM`, `HIGH`                   |
| notes                  | TEXT           | yes  | null      |                                                    |
| created_at / updated_at| TIMESTAMP      | yes  |           |                                                    |
| deleted_at             | TIMESTAMP      | yes  | null      | Soft delete (admin only)                           |

Indexes: `current_status`, `(customer_id, current_status)`,
`(carrier_id, current_status)`, `expected_arrival`, `delay_severity`,
unique `shipment_number`.

### 2.5 `shipment_items`

| Column       | Type          | Null | Default | Notes                          |
| ------------ | ------------- | ---- | ------- | ------------------------------ |
| id           | BIGINT PK     | no   | auto    |                                |
| shipment_id  | BIGINT FK shipments | no |      | `CASCADE` on delete            |
| description  | VARCHAR(255)  | no   |         |                                |
| quantity     | INT UNSIGNED  | no   | `1`     |                                |
| weight_kg    | DECIMAL(10,2) | yes  | null    | Item-level weight is optional  |
| created_at / updated_at | TIMESTAMP | yes | |                                |

### 2.6 `tracking_events`

Append-only timeline. No update/delete endpoints exist.

| Column       | Type           | Null | Default | Notes                                    |
| ------------ | -------------- | ---- | ------- | ---------------------------------------- |
| id           | BIGINT PK      | no   | auto    |                                          |
| shipment_id  | BIGINT FK shipments | no |      | `CASCADE` on delete                      |
| status       | VARCHAR(20)    | no   |         | Status snapshot at event time            |
| description  | VARCHAR(255)   | yes  | null    |                                          |
| location_id  | BIGINT FK locations | yes | null  | `NULL` on location delete                |
| latitude     | DECIMAL(9,6)   | yes  | null    | Falls back to location coordinates       |
| longitude    | DECIMAL(9,6)   | yes  | null    |                                          |
| occurred_at  | DATETIME       | no   |         | Must be ≥ latest event and ≤ now         |
| is_exception | BOOLEAN        | no   | `0`     | Marks exception-style events             |
| created_by   | BIGINT FK users| yes  | null    | `NULL` if the user is removed            |
| created_at / updated_at | TIMESTAMP | yes | |                                          |

Index: `(shipment_id, occurred_at)` for timeline queries.

### 2.7 `shipment_exceptions`

| Column       | Type              | Null | Default | Notes                                   |
| ------------ | ----------------- | ---- | ------- | --------------------------------------- |
| id           | BIGINT PK         | no   | auto    |                                         |
| shipment_id  | BIGINT FK shipments | no |       | `CASCADE` on delete                     |
| type         | VARCHAR(30)       | no   |         | `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE` |
| severity     | VARCHAR(10)       | no   |         | `LOW`, `MEDIUM`, `HIGH`                  |
| status       | VARCHAR(20)       | no   | `OPEN`  | `OPEN`, `INVESTIGATING`, `RESOLVED`      |
| description  | TEXT              | yes  | null    |                                         |
| detected_at  | DATETIME          | no   |         | Used to compute resolution time         |
| resolved_at  | DATETIME          | yes  | null    | Set once when resolving                 |
| created_by   | BIGINT FK users   | yes  | null    | `NULL` on user delete                   |
| resolved_by  | BIGINT FK users   | yes  | null    | `NULL` on user delete                   |
| created_at / updated_at | TIMESTAMP | yes | |                                        |

Indexes: `(status, severity)` and `(shipment_id, status)`.

### 2.8 `notifications`

| Column      | Type             | Null | Default | Notes                                              |
| ----------- | ---------------- | ---- | ------- | -------------------------------------------------- |
| id          | BIGINT PK        | no   | auto    |                                                    |
| user_id     | BIGINT FK users  | no   |         | `CASCADE` on delete                                |
| shipment_id | BIGINT FK shipments | yes | null | `NULL` on shipment delete                          |
| type        | VARCHAR(40)      | no   |         | `shipment_created`, `shipment_status`, `delay_alert`, `exception_opened`, `exception_updated`, `tracking_event`, `tracking_exception` |
| title       | VARCHAR(255)     | no   |         |                                                    |
| message     | TEXT             | no   |         |                                                    |
| read_at     | DATETIME         | yes  | null    | `NULL` = unread                                    |
| created_at / updated_at | TIMESTAMP | yes | |                                                    |

Index: `(user_id, read_at)` for the unread badge and inbox listing.

### 2.9 `audit_logs`

| Column      | Type            | Null | Default | Notes                                                  |
| ----------- | --------------- | ---- | ------- | ------------------------------------------------------ |
| id          | BIGINT PK       | no   | auto    |                                                        |
| user_id     | BIGINT FK users | yes  | null    | `NULL` for system actions                              |
| action      | VARCHAR(50)     | no   |         | e.g. `shipment.created`, `exception.updated`           |
| entity_type | VARCHAR(60)     | no   |         | `class_basename` (e.g. `Shipment`, `TrackingEvent`)    |
| entity_id   | BIGINT UNSIGNED | yes  | null    |                                                        |
| meta        | LONGTEXT        | yes  | null    | JSON context (before/after values, actor notes)        |
| created_at  | TIMESTAMP       | no   | now     | Audit entries are never updated                        |

Indexes: `(entity_type, entity_id)`, `user_id`, `action`.

Audited actions: `shipment.created`, `shipment.updated`,
`shipment.status_changed`, `shipment.deleted`, `tracking.added`,
`exception.opened`, `exception.updated`, `carrier.created`, `carrier.updated`,
`carrier.deleted`, `location.created`, `location.updated`, `location.deleted`,
`user.role_changed`.

---

## 3. Relationship summary

| Parent     | Child                 | Cardinality | On delete  |
| ---------- | --------------------- | ----------- | ---------- |
| users      | shipments (customer)  | 1 : N       | RESTRICT   |
| users      | notifications         | 1 : N       | CASCADE    |
| users      | audit_logs            | 1 : N       | SET NULL   |
| users      | tracking_events       | 1 : N       | SET NULL   |
| users      | shipment_exceptions   | 1 : N       | SET NULL   |
| carriers   | shipments             | 1 : N       | RESTRICT   |
| locations  | shipments (origin)    | 1 : N       | RESTRICT   |
| locations  | shipments (destination) | 1 : N     | RESTRICT   |
| locations  | tracking_events       | 1 : N       | SET NULL   |
| shipments  | shipment_items        | 1 : N       | CASCADE    |
| shipments  | tracking_events       | 1 : N       | CASCADE    |
| shipments  | shipment_exceptions   | 1 : N       | CASCADE    |
| shipments  | notifications         | 1 : N       | SET NULL   |

---

## 4. Design decisions

1. **Status as an enum string, transitions in config.** The five lifecycle
   states live in `App\Enums\ShipmentStatus`, while allowed transitions are in
   `config/cargotrace.php`. This makes the rule set deterministic and testable
   without a state-machine package.
2. **Immutable tracking timeline.** `tracking_events` has no `updated_at`-based
   editing semantics: the API exposes only `index` and `store`. Ordering rules
   (never earlier than the latest event, never in the future) protect the
   timeline's integrity.
3. **Persisted delay snapshot.** `delay_hours` and `delay_severity` are
   recalculated and stored whenever a shipment is created, updated, or
   transitioned. Dashboard filters index these columns instead of recalculating
   at query time.
4. **Soft deletes for shipments.** Admin deletes set `deleted_at`, keeping
   audit history and shipment numbers consistent
   (`generateShipmentNumber()` includes trashed rows).
5. **SET NULL for actor references.** Deleting a staff user must not destroy
   shipment history, so `created_by` / `resolved_by` become `NULL`.
6. **RESTRICT on shipment master data.** Carriers and locations that are used
   by shipments cannot be deleted; the UI surfaces a validation message.
7. **Audit metadata as JSON.** `audit_logs.meta` stores structured context
   without a rigid schema, keeping the audit table small and flexible.
8. **No money columns.** The project tracks physical cargo (weight, volume) and
   times, not pricing, which keeps the domain focused on visibility and
   exceptions.
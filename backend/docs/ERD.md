# Entity-relationship diagram and data dictionary

Laravel's own tables (`sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`,
`personal_access_tokens`, `migrations`) are not shown. `personal_access_tokens` holds the mobile app's Sanctum tokens (hashed) for each user.

## ERD

```mermaid
erDiagram
    ROLES ||--o{ USERS : "has"
    USERS ||--o| DRIVERS : "has profile"
    DRIVERS ||--o{ SCHEDULES : "is assigned"
    TRUCKS ||--o{ SCHEDULES : "is used in"
    SCHEDULES |o--o{ SCHEDULES : "backload of"
    SCHEDULES ||--o{ DELIVERY_STATUS_LOGS : "has timeline"
    USERS ||--o{ DELIVERY_STATUS_LOGS : "logs"
    SCHEDULES ||--o{ LOCATION_PINGS : "is tracked by"
    DRIVERS ||--o{ LOCATION_PINGS : "sends"
    SCHEDULES ||--o{ REST_PERIODS : "has rest stops"
    SCHEDULES ||--o{ DRIVER_BREAKS : "has breaks"
    DRIVERS ||--o{ DRIVER_BREAKS : "takes"
    SCHEDULES ||--o| DELIVERY_PROOFS : "is proven by"
    SCHEDULES |o--o{ INCIDENTS : "has problems"
    DRIVERS ||--o{ INCIDENTS : "reports"
    USERS |o--o{ INCIDENTS : "resolves"

    ROLES {
        bigint id PK
        varchar name UK
    }
    USERS {
        bigint id PK
        bigint role_id FK
        varchar name
        varchar email UK
        varchar password
    }
    DRIVERS {
        bigint id PK
        bigint user_id FK, UK
        varchar license_no UK
        date license_expiry
        varchar contact_no
        text address
        varchar status
    }
    TRUCKS {
        bigint id PK
        varchar plate_no UK
        varchar model
        int capacity_kg
        varchar status
    }
    SCHEDULES {
        bigint id PK
        bigint driver_id FK
        bigint truck_id FK
        bigint backload_of_id FK
        text origin_address
        decimal origin_lat
        decimal origin_lng
        text destination_address
        decimal destination_lat
        decimal destination_lng
        timestamp departure_at
        timestamp expected_arrival_at
        varchar status
        timestamp assigned_at
    }
    DELIVERY_STATUS_LOGS {
        bigint id PK
        bigint schedule_id FK
        bigint logged_by FK
        varchar status
        text remarks
        timestamp logged_at
        boolean is_late
    }
    LOCATION_PINGS {
        bigint id PK
        bigint schedule_id FK
        bigint driver_id FK
        decimal latitude
        decimal longitude
        float accuracy
        float speed
        varchar activity
        smallint activity_confidence
        timestamp recorded_at
    }
    REST_PERIODS {
        bigint id PK
        bigint schedule_id FK
        timestamp started_at
        timestamp ended_at
        int duration_seconds
        decimal latitude
        decimal longitude
        int ping_count
    }
    DRIVER_BREAKS {
        bigint id PK
        bigint schedule_id FK
        bigint driver_id FK
        timestamp started_at
        timestamp ended_at
    }
    DELIVERY_PROOFS {
        bigint id PK
        bigint schedule_id FK, UK
        varchar photo_path
        varchar signature_path
        varchar received_by
        varchar note
        decimal latitude
        decimal longitude
        timestamp captured_at
    }
    INCIDENTS {
        bigint id PK
        bigint schedule_id FK
        bigint driver_id FK
        varchar type
        text note
        decimal latitude
        decimal longitude
        timestamp reported_at
        timestamp resolved_at
        bigint resolved_by FK
        varchar resolution_note
    }
```

All tables also have `created_at` and `updated_at`, except `delivery_status_logs` (has `logged_at`) and `location_pings` (has only `created_at`).

## Relationships

| Relationship                                                 | Rule                                                                                                                            |
| ------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------- |
| role to users (1 to many)                                    | A user has exactly one role. A role cannot be deleted while users have it (`ON DELETE RESTRICT`).                               |
| user to driver (1 to 0 or 1)                                 | A driver profile belongs to exactly one login account (`UNIQUE user_id`). Deleting the user deletes the profile (`CASCADE`).    |
| driver to schedules (1 to many)                              | A driver with trips cannot be deleted (`RESTRICT`), so history is never lost.                                                   |
| truck to schedules (1 to many)                               | Same protection for trucks (`RESTRICT`).                                                                                        |
| schedule to backload (0 or 1 to many)                        | A return-load trip points to the trip it follows (`backload_of_id`). If that trip is deleted, the link is cleared (`SET NULL`). |
| schedule to status logs (1 to many)                          | Deleting a (pending) trip also deletes its timeline (`CASCADE`).                                                                |
| user to status logs (1 to many)                              | Records who made each change (`RESTRICT`).                                                                                      |
| schedule to location pings, rest periods, breaks (1 to many) | Tracking data belongs to one trip and is deleted with it (`CASCADE`).                                                           |
| driver to location pings, breaks, incidents (1 to many)      | Records which driver actually sent the data (`RESTRICT`).                                                                       |
| schedule to delivery proof (1 to 0 or 1)                     | At most one proof per trip (`UNIQUE schedule_id`), deleted with the trip (`CASCADE`).                                           |
| schedule to incidents (0 or 1 to many)                       | A problem can be reported with or without a trip; deleting the trip keeps the report (`SET NULL`).                              |
| user to incidents (0 or 1 to many)                           | `resolved_by` records which staff member resolved it (`SET NULL` if that user is deleted).                                      |

## Data dictionary

**roles**: `id`, `name` (unique: admin, dispatcher, driver).

**users**: `id`, `role_id`, `name`, `email` (unique, the login), `password` (hashed), plus Laravel's `email_verified_at` and `remember_token`.

**drivers**: `id`, `user_id` (unique), `license_no` (unique), `license_expiry` (date), `contact_no` (20), `address`,
`status` (`available`, `on_trip`, `off_duty`, default `available`).

**trucks**: `id`, `plate_no` (unique, 20), `model`, `capacity_kg` (integer), `status` (`available`, `on_trip`, `maintenance`, default `available`).

**schedules**: `id`, `driver_id`, `truck_id`, `backload_of_id` (nullable, the trip this return load follows), `origin_address`,
`origin_lat`/`origin_lng` and `destination_lat`/`destination_lng` (map pins, nullable), `destination_address`, `departure_at`, `expected_arrival_at`,
`status` (`pending`, `accepted`, `en_route`, `needs_reassignment`, `delivered`, `cancelled`, default `pending`),
`assigned_at` (when the current driver was offered the trip).

**delivery_status_logs**: `id`, `schedule_id`, `logged_by`, `status` (same values as schedules), `remarks`, `logged_at`, `is_late` (a decline made close to departure).

**location_pings**: `id`, `schedule_id`, `driver_id`, `latitude`/`longitude` (10,7), `accuracy` and `speed` (from the phone),
`activity` (`still`, `walking`, `running`, `driving`, `cycling`, `unknown`) with `activity_confidence`, `recorded_at` (time on the phone), `created_at` (time received).

**rest_periods**: `id`, `schedule_id`, `started_at`, `ended_at`, `duration_seconds`, `latitude`/`longitude` (centre of the stop), `ping_count`.

**driver_breaks**: `id`, `schedule_id`, `driver_id`, `started_at`, `ended_at` (null while the break is still going).

**delivery_proofs**: `id`, `schedule_id` (unique), `photo_path` and `signature_path` (files in the private `proofs` storage),
`received_by` (100), `note` (300), `latitude`/`longitude`, `captured_at`. The older `photo`/`signature` base64 columns are kept, nullable, for proofs saved before the move to storage.

**incidents**: `id`, `schedule_id` (nullable), `driver_id`, `type` (`breakdown`, `flat_tire`, `accident`, `road_blocked`, `other`), `note`,
`latitude`/`longitude`/`accuracy`, `reported_at`, `resolved_at`, `resolved_by`, `resolution_note` (300).

## Constraints enforced by the database

| Table                | Constraint                                                                                            |
| -------------------- | ----------------------------------------------------------------------------------------------------- |
| drivers              | `drivers_status_check`: status is one of the three allowed values                                     |
| trucks               | `trucks_status_check`: status is one of the three allowed values                                      |
| schedules            | `schedules_status_check`: status is one of the six allowed values                                     |
| schedules            | `schedules_time_check`: `expected_arrival_at > departure_at`                                          |
| delivery_status_logs | `logs_status_check`: status is one of the six allowed values                                          |
| location_pings       | `UNIQUE (schedule_id, recorded_at)`: a batch re-sent after a lost connection cannot create duplicates |
| location_pings       | `location_pings_activity_check`: activity is empty or one of the six allowed values                   |
| driver_breaks        | `driver_breaks_order_check`: `ended_at` is empty or not before `started_at`                           |
| delivery_proofs      | `UNIQUE (schedule_id)`: one proof per trip                                                            |
| incidents            | `incidents_type_check`: type is one of the five problem types                                         |

## Normalization

The design is in **third normal form (3NF)**.

- **1NF:** every column holds one atomic value (no lists in a column); every table has a primary key.
- **2NF:** every table has a single-column key, so no column depends on only part of a key.
- **3NF:** non-key columns depend only on their own table's key, and nothing depends on another non-key column:
    - Role names live in `roles`, not repeated on every user.
    - A driver's name and email live in `users`, not copied into `drivers`; `drivers` holds only what is specific to a driver (license, phone, address, status).
    - Truck details live in `trucks`; a trip only stores `truck_id`.
    - The history of status changes is a separate table, so `schedules` does not need repeating columns such as `picked_up_at` and `delivered_at`.
    - GPS readings, rest stops, breaks, proofs, and incidents each have their own table instead of extra columns on `schedules`.
    - The proof of delivery is a separate 1-to-0-or-1 table, so the many trips without a proof do not carry empty columns.

**Deliberate trade-offs:**

- `schedules.status` repeats the status of the latest log entry. We keep it on purpose so the Schedules page can filter
  and count by status quickly (it is indexed), and the application updates both in a single transaction.
- `location_pings.driver_id`, `driver_breaks.driver_id`, and `incidents.driver_id` look derivable from the trip, but they are not:
  a trip can be **reassigned**, so the trip's current driver may not be the driver who sent that reading. These columns record who actually did it.
- `rest_periods` is calculated from `location_pings`. We store the result so the map and trip page do not recalculate every stop on each visit;
  it is recalculated when new pings arrive.

**Statuses as CHECK constraints instead of lookup tables:** the allowed values are fixed by the application's logic,
so a CHECK constraint keeps the schema simpler than extra lookup tables while still stopping invalid values.
If statuses ever needed to be edited by users, we would move them to lookup tables.

# Design decisions

Why FreightPath is built the way it is. Use this together with the [ERD](ERD.md) and the [database notes](DATABASE_ADMIN.md).

## Key decisions

| Decision                                                                                                  | Why                                                                                                                                                  | Trade-off                                                                                                         |
| --------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------- |
| One `users` table with a `role_id`, plus a separate `drivers` profile                                     | Everyone logs in the same way; only drivers need license and phone data. Avoids copying names and emails.                                            | A driver needs two rows, so creating one runs inside a transaction.                                               |
| Roles checked by route middleware (`role:admin,dispatcher`) and by ownership checks in the controller     | The route list shows at a glance who can open what; drivers can only open their own trips.                                                           | Policies would be the more standard Laravel tool for the ownership rule.                                          |
| Admin creates drivers; self-registration gives the `driver` role with no profile                          | Drivers should not create their own company accounts. A self-registered account has the least power and cannot open any staff page.                  | An admin must still create the driver profile. Registration can be switched off with a setting.                   |
| Status can only move forward (`Schedule::NEXT`), and drivers advance it while staff can only cancel       | Keeps the history truthful: a trip cannot jump from pending to delivered, and the dispatcher cannot mark a delivery the driver did not make.         | A dispatcher cannot fix a mistaken status; they cancel and recreate.                                              |
| Every status change writes a row to `delivery_status_logs` inside the same transaction                    | The timeline and Trip history are real records with who, when, and a remark.                                                                         | `schedules.status` repeats the latest status on purpose (see the ERD notes).                                      |
| A declined trip takes effect immediately (no approval step)                                               | A sick driver at 5 AM cannot wait for approval. The dispatcher's job is to find a replacement, and the system records and flags late declines.       | The system cannot stop a driver from declining. It gives managers the data (decline counts, late flag) instead.   |
| Reassignment is an offer: the trip goes back to Pending and the new driver must accept                    | A replacement who is caught off guard can say no, and the accept time is a record that they agreed.                                                  | One more tap for the new driver.                                                                                  |
| Availability is decided by time overlap, not by today's status                                            | Dispatchers must plan ahead, including for a driver who is on the road today.                                                                        | Overlap checks need a query; they are also backed by partial unique indexes.                                      |
| Rules in the database as well as in the application (CHECK constraints, triggers, partial unique indexes) | If the app has a bug or someone uses SQL directly, the data stays valid.                                                                             | The same rule exists in two places and must be kept in step (tests check both).                                   |
| Three database roles (owner, app, read-only) and two Laravel connections                                  | The running app cannot change the schema. Only migrations, seeding, and tests use the owner.                                                         | Slightly more setup, handled once by `setup.sql`.                                                                 |
| Trip history is a separate page; finished trips leave the Schedules page and become read-only             | The Schedules page stays a short to-do list, and history cannot be edited (enforced by a trigger).                                                   | Corrections are not possible after the fact.                                                                      |
| Drivers get a simplified, large-text interface                                                            | Drivers may be older and use a phone outdoors. One big action at a time, plain words, confirmation before each step.                                 | Staff and drivers see different views of the same trip.                                                           |
| GPS from the driver's phone (Expo app) instead of an ESP32 tracker                                        | No hardware to build or power; the phone already has GPS and mobile data. Readings are stored on the phone and sent in batches when there is signal. | The driver could leave the phone behind; walking is detected (Activity Recognition + speed) and shown as a break. |
| Row Level Security on every table, by database role                                                       | The second layer after Laravel: even with the read-only login or Supabase's public API key, sensitive rows stay hidden.                              | Not per logged-in user, because Laravel uses one database role for everyone; per-user rules stay in Laravel.      |
| Proof pictures in a private storage bucket, not in the database                                           | Keeps the database small and backups fast; files are served only through a role-checked Laravel route.                                               | Backups of the database do not include the pictures; the bucket is a separate thing to protect.                   |
| Three environments (dev, staging, production) with separate `.env` files                                  | Migrations are tried on staging before production; production secrets live only in Railway Variables.                                                | More settings to keep in step; `.env.*.example` files document them.                                              |
| Production app connects as `freightpath_app`, not `postgres`                                              | Least privilege: the live app cannot create, drop, or alter tables.                                                                                  | Migrations need the owner login separately (`DB_OWNER_*`).                                                        |

## Trip status flow

```mermaid
stateDiagram-v2
    [*] --> pending
    pending --> accepted: driver accepts
    pending --> needs_reassignment: driver declines
    pending --> cancelled: staff cancels
    accepted --> en_route: driver starts
    accepted --> needs_reassignment: driver declines
    accepted --> cancelled: staff cancels
    en_route --> delivered: driver delivers
    en_route --> cancelled: staff cancels
    needs_reassignment --> pending: staff reassigns to another driver
    needs_reassignment --> cancelled: staff cancels
    delivered --> [*]
    cancelled --> [*]
```

When a trip becomes `en_route`, the truck and driver become `on_trip`. When it is delivered or cancelled they become `available` again,
but only if they were `on_trip`, so a truck in maintenance or a driver off duty is never overridden.

## Who can do what

| Action                                  | Admin           | Dispatcher      | Driver      |
| --------------------------------------- | --------------- | --------------- | ----------- |
| View drivers and trucks                 | yes             | yes             | no          |
| Create, edit, delete drivers and trucks | yes             | no              | no          |
| Create and edit trips; reassign a trip  | yes             | yes             | no          |
| Delete a trip (pending only)            | yes             | yes             | no          |
| Cancel a trip                           | yes             | yes             | no          |
| View all trips and Trip history         | yes             | yes             | no          |
| View own trips                          | n/a             | n/a             | yes         |
| Accept, start, and deliver own trip     | no              | no              | yes         |
| Decline own trip (pending or accepted)  | no              | no              | yes         |
| Dashboard                               | staff dashboard | staff dashboard | driver home |

## Scheduling rules

A trip is rejected when:

- the departure is in the past, or the arrival is not after the departure;
- the driver is off duty or the truck is in maintenance;
- the driver's license expires before the departure date;
- the driver or the truck already has a pending, accepted, or en-route trip that overlaps in time (back-to-back trips are allowed).

Starting a trip is refused when the truck is in maintenance, the driver is off duty, or the driver or truck is already on another trip.
Only pending trips can be deleted. Finished trips, and trips on the road, cannot be edited.

## Known limitations

- GPS readings arrive at intervals, not continuously. With no signal, the phone stores them and sends them later, so the map shows the last known position.
- GPS accuracy depends on the driver's phone; a phone left behind or switched off stops the tracking (the dashboard shows "no signal").
- No push or SMS notifications; the dispatcher sees alerts on the dashboard, the bell, and the Schedules page.
- A trip cannot be handed over once it is on the road; staff cancel it and create a new one.
- The status flow is enforced by the application. The database blocks edits to finished trips and a second trip on the road, but not an out-of-order jump such as pending to delivered.
- RLS works by database role, not by logged-in user (see DATABASE_ADMIN.md section 7).
- Backups are manual, with no schedule, and do not include the storage bucket's files.
- Staging is a second local database, not a separate online server.
- Free map services (OpenStreetMap tiles, Nominatim, OSRM) have usage limits; a company would use a paid provider.
- English only; a Filipino interface is a possible improvement.
- Automated tests cover the main rules and the API, but not the browser interface or the mobile app's screens.

## Defense questions

### COMP 016 Web Development

**Walk through one request.** See the "How a request flows" section of the [README](../README.md): route, middleware, controller, model, view.

**What is mass assignment and how do you protect against it?** `Model::create($request->all())` would let a user set any column, including `role_id`.
Our models list `$fillable` columns, and `role_id` is set on the server (for example `Role::firstOrCreate(['name' => 'driver'])`), never from form input.

**Where is validation?** In the controllers (`$request->validate(...)`). Rules that need the database (overlaps, license date, availability) are in `ScheduleController::validated()`.

**Why a transaction when creating a driver?** The login account and the profile are two rows. In `DB::transaction`, either both are saved or neither is.

**How do roles work?** The `users.role_id` column points to `roles`. The `EnsureUserHasRole` middleware compares the logged-in user's role with the roles listed in the route and returns 403 if it is not allowed.

**How does `migrate:fresh --seed` work with two database roles?** `AppServiceProvider` switches the default connection to the owner role for `migrate*`, `db:seed`, and `db:wipe`.

**Why does a new registration get the driver role?** It is the least-privileged role. The account cannot open any staff page until an admin creates a driver profile.

**How do you prevent double-booking?** An overlap query when saving, plus partial unique indexes so the database refuses two en-route trips for the same driver or truck.

**How does the mobile app log in without CSRF?** It uses Sanctum bearer tokens (`POST /api/login`), not cookies. CSRF attacks rely on the browser sending cookies automatically, so token APIs are not exposed to it. Web forms still use `@csrf`.

**How are file uploads validated?** The app sends the photo and signature as base64. `Api\DeliveryProofController` decodes them, checks the first bytes are really JPEG/PNG (not just the file name), and checks the size (2 MB / 300 KB). Then it saves them to the private `proofs` disk.

**Where do the settings for each environment come from?** `.env` (dev), `.env.staging` (`--env=staging`), Railway Variables (production). Code reads them only through `config/*.php` with `env()`, so the same code runs everywhere.

**How is it deployed?** Railway builds from GitHub on every push to `main`, runs `php artisan migrate --force` before switching to the new version, and serves it over HTTPS (`trustProxies` is set because Railway sits in front of Laravel).

**How do you prevent SQL injection and XSS?** Eloquent and the query builder bind values as parameters; our `*Raw()` calls are fixed strings with no user input. Blade `{{ }}` escapes output, and the map builds tooltips with `textContent`.

### COMP 018 Database Administration

**Why is it in 3NF?** See the [ERD notes](ERD.md#normalization): roles, driver profiles, trucks, and status history each live in their own table, and the one deliberate repetition (`schedules.status`) is explained.

**Why three roles?** The app role cannot create or alter tables, and the read-only role cannot change data. Show `permission denied` for both (see the database notes, section 1).

**What does your trigger do?** `protect_finished_trips` runs before any update on `schedules` and refuses the change if the trip is delivered or cancelled. `block_log_updates` keeps the status history append-only.

**Why a CHECK constraint instead of an enum or lookup table?** The statuses are fixed by the program logic, so a CHECK constraint is simpler than extra tables and still rejects invalid values.

**What is a partial unique index?** An index over only the rows that match a condition. Ours covers only `status = 'en_route'`, so a driver can have many trips overall but only one on the road.

**Show and explain an EXPLAIN plan.** See the database notes, section 4: a Seq Scan on a tiny table, the index forced with `enable_seqscan = off`, and the planner choosing the index by itself with 5,000 rows.

**How do you back up and restore, and how do you know the restore worked?** `pg_dump -Fc` to a file, `pg_restore` into a separate database, then compare row counts.

**What does the view do and who can use it?** `active_schedules` joins four tables into the dispatcher's list of unfinished trips. The app role and read-only role can only read it.

**Where are the Laravel connection settings?** `config/database.php` (the `pgsql` and `pgsql_owner` connections) and `.env`.

## Who explains what

**What is RLS and how are your policies written?** Row Level Security makes PostgreSQL check a policy for every row. It is on for all 20 tables. `app_full_access` lets `freightpath_app` see every row; `readonly_finished_trips` lets the read-only role see only delivered or cancelled trips; tables with no policy for a role return 0 rows. Show it: log in as `freightpath_readonly`, `SELECT count(*) FROM users` gives 0.

**What is a storage bucket and what policy protects it?** A folder in Supabase Storage. `delivery-proofs` is private, limited to 2 MB, JPEG/PNG only. A **restrictive** policy on `storage.objects` blocks the public API roles from that bucket, so only our server (with its S3 key) can read or write.

**How does production differ from local?** Same migrations and roles, different server. Locally PostgreSQL 18 with `freightpath_owner`/`freightpath_app`; on Supabase `postgres` owns the tables and the app connects as `freightpath_app.<project ref>` through the session pooler with `sslmode=require`.

**How did you prove the restore?** We backed up Supabase with `backup-supabase.ps1`, restored it into `freightpath_restore`, and ran `compare-counts.sql` on both: every count matched, including 25 RLS policies and 20 tables with RLS on.

Every member should be able to explain their own part. Fill in the names.

| Area                                                                                              | Key files                                                                                               | Member   |
| ------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------- | -------- |
| Login, roles, route protection, security                                                          | `routes/web.php`, `routes/api.php`, `EnsureUserHasRole`, `LoginRequest`, `Api\AuthController`           | [name]   |
| Drivers, trucks, validation, dashboards, tests                                                    | `DriverController`, `TruckController`, `DashboardController`, `tests/`                                  | [name]   |
| Trips, status flow, decline/reassign, history, proof uploads                                      | `ScheduleController`, `Schedule` model, `TransactionController`, `DeliveryProofController`              | [name]   |
| Mobile app, GPS tracking, rest detection, map                                                     | `../mobile/src`, `Api\LocationController`, `RestDetector`, `MapController`                              | [name]   |
| Database administration: roles, RLS, constraints, trigger, indexes, storage, environments, backup | `setup.sql`, `supabase-*.sql`, `database/migrations/`, backup/restore scripts, `docs/DATABASE_ADMIN.md` | everyone |

## 10-minute demo checklist

1. Open the live site, log in as admin, and show the dashboard and the live map.
2. Add a driver (show validation with a duplicate license) and a truck.
3. Assign a trip with map pins (show an overlap being rejected).
4. On the phone: accept and start the trip; show the truck moving on the map; take a break; deliver with photo and signature.
5. As admin: open the trip and show the timeline, the driven route, rest stops, and the proof photo (then show the file in Supabase Storage).
6. Show a 403 (a driver opening `/drivers`) and `php artisan test` passing.
7. RLS: in psql, `freightpath_readonly` sees 1 trip and 0 users; `freightpath_app` sees everything. Show Supabase Security Advisor with 0 errors.
8. Show the trigger blocking an edit of a delivered trip, and an EXPLAIN plan.
9. Environments: `php artisan db:show` vs `--env=staging`; show Railway Variables (values hidden) and `.env.production.example`.
10. Back up Supabase, restore into `freightpath_restore`, and compare the row counts.

# FreightPath

**A Web and Mobile-Based Driver Management System for Trucking Operations**

FreightPath helps small and medium trucking businesses in the Philippines keep their drivers, trucks, trips, GPS tracking,
and delivery records in one place. This repository is the **finals project** for COMP 016 Web Development and
COMP 018 Database Administration, Polytechnic University of the Philippines, Calauan Campus, and the foundation of our Capstone.

**Team:** Aldred M, Recaña, Mark Eduard F. Boligor, Rafael Jaycief Dayot

**Live system:** https://freightpaths-production.up.railway.app

## What it does

| Area                     | What you can do                                                                                                           |
| ------------------------ | ------------------------------------------------------------------------------------------------------------------------- |
| Driver Management        | Admin creates drivers (login account and profile together); license-expiry warnings; log a driver's phone out             |
| Truck Management         | Admin manages trucks; statuses available, on trip, maintenance                                                            |
| Schedule Management      | Dispatcher plans trips with pickup/drop-off pins, overlap, license, and availability checks; backload (return-load) trips |
| Driver mobile app (Expo) | Drivers log in, see only their own trips, accept, start, and deliver them, or decline with a reason                       |
| GPS tracking             | The app sends location data at regular intervals (also with the screen locked); rest stops and breaks are detected        |
| Route visualization      | Leaflet + OpenStreetMap map of trucks on the road, the planned route, the driven route, and rest stops                    |
| Proof of delivery        | Photo and receiver's signature are required before Delivered; stored in a private storage bucket                          |
| Problem reports          | Drivers report a breakdown, flat tire, accident, or blocked road; the dispatcher is alerted and resolves it               |
| Transaction History      | Every status change is logged with who, when, and a remark; finished trips have a timeline                                |

## Roles

| Role         | Can do                                                                                       |
| ------------ | -------------------------------------------------------------------------------------------- |
| `admin`      | Everything: manage drivers and trucks, trips, reassignment, history, problem reports         |
| `dispatcher` | View drivers and trucks; create, edit, reassign, and cancel trips; live map; problem reports |
| `driver`     | Mobile app only: own trips, status updates, GPS, breaks, proof of delivery, problem reports  |

Public registration is **off in production** (`FREIGHTPATH_PUBLIC_REGISTRATION=false`); an admin creates driver accounts.

## Tech stack

| Part                      | Technology                                                                        |
| ------------------------- | --------------------------------------------------------------------------------- |
| Backend and staff website | Laravel 13 (PHP 8.3), Blade, Tailwind CSS, Alpine.js, Laravel Breeze              |
| Driver app API            | Laravel Sanctum tokens, JSON API Resources (`routes/api.php`)                     |
| Driver mobile app         | Expo (React Native, TypeScript) in `../mobile`                                    |
| Database                  | PostgreSQL: local for dev and staging, **Supabase** for production                |
| File storage              | Local private disk (dev), **Supabase Storage** private bucket via S3 (production) |
| Maps                      | Leaflet, OpenStreetMap tiles, Nominatim geocoding, OSRM road routing              |
| Hosting                   | Railway (Singapore)                                                               |
| Tests                     | PHPUnit on PostgreSQL                                                             |

## Environments

| Environment | Database                    | Settings                                                | Files                             |
| ----------- | --------------------------- | ------------------------------------------------------- | --------------------------------- |
| dev         | local `freightpath`         | `.env` (from `.env.example`)                            | `storage/app/private/proofs`      |
| staging     | local `freightpath_staging` | `.env.staging` (from `.env.staging.example`)            | `storage/app/private/proofs`      |
| tests       | local `freightpath_test`    | `phpunit.xml`                                           | fake disk                         |
| production  | Supabase                    | Railway Variables (template: `.env.production.example`) | Supabase bucket `delivery-proofs` |

Real `.env` files are never committed. Any Artisan command can target an environment with `--env`, for example
`php artisan migrate --env=staging`. New migrations are tried on staging first; on production, Railway runs
`php artisan migrate --force` before each deploy.

## Quick start (Windows)

You need: PHP 8.3+, Composer, Node.js, PostgreSQL 18, and Laravel Herd (or `php artisan serve`).

1. **Clone** the repository and open a terminal in the `backend` folder.
2. **Create the databases and roles.** Open `database-admin/setup.sql`, change the three `change_me_...` passwords, then run it once as the PostgreSQL superuser:
    ```powershell
    & "C:\Program Files\PostgreSQL\18\bin\psql.exe" -h 127.0.0.1 -U postgres -f database-admin\setup.sql
    ```
    It is safe to run again. It creates the roles and the `freightpath`, `freightpath_test`, and `freightpath_staging` databases.
3. **Configure the app.**
    ```powershell
    copy .env.example .env
    copy .env.staging.example .env.staging
    ```
    Put the same passwords in both (`DB_PASSWORD` for `freightpath_app`, `DB_OWNER_PASSWORD` for `freightpath_owner`).
4. **Install and build.**
    ```powershell
    composer install
    php artisan key:generate
    npm.cmd install
    npm.cmd run build
    ```
5. **Create the tables and demo data:**
    ```powershell
    php artisan migrate:fresh --seed
    php artisan migrate:fresh --seed --env=staging
    ```
6. **Run it:** open `http://freightpath.test` with Herd, or run `php artisan serve` and open `http://127.0.0.1:8000`.

## Demo accounts (local and staging)

Created by the seeders (log in on the **Dispatcher** tab for staff; drivers use the mobile app).

| Role                                 | Email                         | Password          |
| ------------------------------------ | ----------------------------- | ----------------- |
| Admin                                | `admin@freightpath.test`      | `Admin12345`      |
| Dispatcher                           | `dispatcher@freightpath.test` | `Dispatcher12345` |
| Driver (has a finished trip)         | `juan@freightpath.test`       | `Driver12345`     |
| Driver (has a pending trip)          | `maria@freightpath.test`      | `Driver12345`     |
| Driver (free, good for reassignment) | `pedro@freightpath.test`      | `Driver12345`     |

These are demo passwords for local use only.

## Useful commands

| Task                                  | Command                                                                       |
| ------------------------------------- | ----------------------------------------------------------------------------- |
| Rebuild everything from scratch       | `php artisan migrate:fresh --seed`                                            |
| Run the automated tests               | `php artisan test`                                                            |
| Check/fix code style (Laravel Pint)   | `php vendor/bin/pint --test` / `php vendor/bin/pint`                          |
| Back up the local database            | `.\database-admin\backup.bat`                                                 |
| Back up production (Supabase)         | `powershell -ExecutionPolicy Bypass -File database-admin\backup-supabase.ps1` |
| Restore a backup into a test database | `.\database-admin\restore.bat <backup file name>`                             |
| Prove a restore                       | run `database-admin\compare-counts.sql` on both databases                     |

`migrate*`, `db:seed`, and the tests connect as the **owner** database role (the only one allowed to create tables);
the running web app connects as the restricted **app** role. See [docs/DATABASE_ADMIN.md](docs/DATABASE_ADMIN.md).

## How a request flows (MVC)

Example: the admin adds a driver.

1. The browser sends `POST /drivers` with a CSRF token (`@csrf`).
2. **Route** (`routes/web.php`) matches it and runs the **middleware** `auth` (must be logged in) and `role:admin` (`App\Http\Middleware\EnsureUserHasRole`, which returns 403 otherwise).
3. **Controller** `DriverController@store` validates the input.
4. Inside one database transaction, the **models** `User` and `Driver` create both rows (`$fillable` limits mass assignment, and `role_id` is set on the server, never taken from the form).
5. The controller redirects to the driver list, a **view** (Blade) that shows the data the controller prepared, and a success message appears.

The mobile app follows the same path through `routes/api.php`, with `auth:sanctum` instead of a session and JSON instead of a Blade view.

## Security

| Threat              | Protection                                                                                                                        |
| ------------------- | --------------------------------------------------------------------------------------------------------------------------------- |
| CSRF                | `@csrf` on every web form; the API uses Sanctum bearer tokens instead of cookies                                                  |
| XSS                 | Blade `{{ }}` escapes output; map tooltips are built with `textContent`, not HTML strings                                         |
| SQL injection       | Eloquent and the query builder bind parameters; raw SQL pieces are fixed strings with no user input                               |
| Brute force         | Login throttling (website and API), wait time after repeated wrong passwords                                                      |
| Unauthorized access | `role:` middleware on every route, ownership checks for drivers' own trips, PostgreSQL RLS as a second layer                      |
| File uploads        | Photo and signature checked by real file type (JPEG/PNG bytes) and size; private bucket, served only through a role-checked route |

## Project map

| Path                                        | What is there                                                                                                                                |
| ------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------- |
| `app/Http/Controllers/`                     | Website controllers; `Api/` holds the mobile app's API                                                                                       |
| `app/Http/Middleware/EnsureUserHasRole.php` | Role check used by the routes                                                                                                                |
| `app/Models/`                               | `User`, `Role`, `Driver`, `Truck`, `Schedule`, `DeliveryStatusLog`, `LocationPing`, `RestPeriod`, `Incident`, `DeliveryProof`, `DriverBreak` |
| `database/migrations/`                      | Tables, constraints, triggers, indexes, the view, and RLS policies                                                                           |
| `database/seeders/`                         | Roles, admin account, demo drivers/trucks/trips                                                                                              |
| `database-admin/`                           | `setup.sql`, `supabase-roles.sql`, `supabase-storage.sql`, backup/restore scripts, `compare-counts.sql`                                      |
| `resources/views/`                          | Blade pages and shared components                                                                                                            |
| `routes/web.php`, `routes/api.php`          | Website and mobile API routes with their role protection                                                                                     |
| `tests/`                                    | Automated tests (PHPUnit, run on PostgreSQL)                                                                                                 |
| `docs/`                                     | ERD, database administration notes, design decisions                                                                                         |
| `../mobile/`                                | The drivers' Expo app                                                                                                                        |

## Documentation

- [docs/ERD.md](docs/ERD.md): entity-relationship diagram, data dictionary, normalization
- [docs/DATABASE_ADMIN.md](docs/DATABASE_ADMIN.md): roles and privileges, constraints, indexes, EXPLAIN, backup and restore, RLS, environments, storage
- [docs/DESIGN_DECISIONS.md](docs/DESIGN_DECISIONS.md): decisions and why, trip status flow, role matrix, limitations, defense questions

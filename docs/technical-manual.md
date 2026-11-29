# Visitor Management System — Technical Manual

**Audience:** developers and system administrators who install, deploy, maintain or extend the application.
**Applies to:** the `main` branch as of November 2026.
**See also:** [user-manual.md](user-manual.md) for end-user instructions.

---

## Contents

1. [Overview](#1-overview)
2. [Technology stack](#2-technology-stack)
3. [Project structure](#3-project-structure)
4. [Roles, routes and access control](#4-roles-routes-and-access-control)
5. [Data model](#5-data-model)
6. [Core flows](#6-core-flows)
7. [Installation](#7-installation)
8. [Configuration](#8-configuration)
9. [Deployment and upgrades](#9-deployment-and-upgrades)
10. [Artisan commands](#10-artisan-commands)
11. [Testing](#11-testing)
12. [Security](#12-security)
13. [Extending the system](#13-extending-the-system)
14. [Known limitations and open items](#14-known-limitations-and-open-items)
15. [Troubleshooting](#15-troubleshooting)

---

## 1. Overview

A Laravel application with two parts:

- **Public kiosk** (`/`): visitors self-register with a photo, an assigned visitor card and optional accompanying guests. No login.
- **Admin panel** (`/dashboard` and below): signed-in staff see and check out visitors; administrators manage departments, employees, users and view the activity log.

There is also one read-only JSON endpoint, `GET /api/complaints`, which reads from a **separate** database (see [8.2](#82-second-database-complaints-api)).

---

## 2. Technology stack

| Layer | Technology |
|---|---|
| Language / framework | PHP ≥ 8.2 (developed on 8.3), Laravel 11.x |
| Database | MySQL 8 / MariaDB (strict mode); SQLite in-memory for tests |
| Admin UI | AdminBSB (Bootstrap 3) + jQuery, DataTables, Toastr (`brian2694/laravel-toastr`), Material Icons |
| Kiosk UI | Tailwind (loaded from `cdn.tailwindcss.com`), jQuery, webcam capture in the browser |
| Images | `intervention/image-laravel` v1 (Intervention Image v3, GD driver) |
| Sessions / cache / queue | `database` driver for all three |
| API auth scaffold | `laravel/sanctum` (only the default `/api/user` route uses it) |
| Local server | WAMP (Apache + MySQL) on Windows |

There is **no front-end build step**: no `package.json`, Vite or npm. All CSS/JS is served from `public/` or CDNs.

Required PHP extensions: `gd`, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `intl` (recommended); `pdo_sqlite` for running tests.

---

## 3. Project structure

Only application-specific files are listed.

```
app/
  Console/Commands/MoveVisitorPhotos.php   visitors:move-photos (legacy public photos → private storage)
  Http/
    Controllers/
      FrontendController.php               kiosk: page, register, phone autofill, live card check
      DashboardController.php              dashboard counters + today's list
      VisitorController.php                visitor list (DataTables JSON), pending, add, show, photo, checkout
      DepartmentController.php             departments CRUD (admin)
      EmployeeController.php               employees CRUD + enable/disable (admin)
      UserController.php                   users CRUD + enable/disable (admin)
      ActivityLogController.php            audit log viewer (admin)
      Auth/AuthenticatedSessionController  login / logout
      Auth/PasswordController              change own password
      Api/ComplaintsController.php         GET /api/complaints (second DB)
    Middleware/
      CheckRole.php                        alias `role` — role:admin etc.
      EnsureUserIsActive.php               signs out disabled users (web group)
    Requests/
      StoreVisitorRequest.php              validation shared by kiosk and admin "add visitor"
      Auth/LoginRequest.php                login, rate limit, disabled-account check, auth logging
  Models/
    User, Role, Department, Employee, Visitor, VisitorGuest, ActivityLog, Complaint
  Services/
    VisitorRegistrar.php                   card lock + re-check + transaction for new visitors/guests
    VisitorPhotoService.php                decode/resize/store/serve private visitor photos
bootstrap/app.php                          routing, middleware aliases and web-group middleware
database/migrations/                       schema (see §5)
database/seeders/                          RoleSeeder, UserSeeder (demo accounts — see §7)
resources/views/
  frontend/visitor-register.blade.php      kiosk page
  layouts/backend/                         admin layout, sidebar, top bar
  backend/admin/...                        admin pages
  backend/account/password.blade.php       change password
  auth/login.blade.php
routes/web.php, routes/auth.php, routes/api.php
storage/app/visitor-photos/                private visitor photos (not web-accessible)
public/images/employee/                    employee photos (public)
public/images/users/                       user avatars (public)
public/images/no-image.png                 visitor photo placeholder
tests/Feature/                             feature tests (see §11)
```

---

## 4. Roles, routes and access control

### 4.1 Roles

Roles live in the `roles` table and are referenced by `users.role_id`. Code checks the **slug**:

| Slug | Name | Access |
|---|---|---|
| `admin` | Admin | Everything |
| `author` | Author | Dashboard, visitors, checkout, own password |

Helpers on `User`: `hasRole(string ...$slugs)`, `isAdmin()`. Route protection uses the `role` middleware alias (`CheckRole`): `->middleware('role:admin')`. A denied request gets a **403 JSON** response for AJAX, or a redirect to the dashboard with an "Access Denied" toast.

Disabled users (`users.is_active = false`) cannot sign in and are signed out by `EnsureUserIsActive` on their next request.

### 4.2 Routes

**Public (no login)**

| Method | URI | Name | Throttle | Purpose |
|---|---|---|---|---|
| GET | `/` | `home` | — | Kiosk page |
| POST | `/visitor` | `visitor.store` | 20/min | Register visitor (+ guests) |
| POST | `/get-visitor-by-phone` | `visitor.getByPhone` | 30/min | Autofill fields from the last visit |
| POST | `/check-card-id` | `visitor.checkCardId` | 60/min | Live card availability |
| GET | `/csrf-token` | `csrf.token` | 30/min | Refresh the kiosk's CSRF token |
| GET/POST | `/login` | `login` | login rate limit | Sign in (guest only) |
| GET | `/api/complaints` | — | — | Complaints JSON (second DB) |
| GET | `/up` | — | — | Health check |

**Signed in (any role)**

| Method | URI | Name |
|---|---|---|
| GET | `/dashboard` | `dashboard` |
| GET | `/visitors` | `visitors.index` |
| GET | `/visitors/data` | `visitors.data` (DataTables JSON) |
| GET | `/visitors/create` | `visitors.create` (not linked from the menu) |
| POST | `/visitors` | `visitors.store` |
| GET | `/visitors/{id}` | `visitors.show` |
| GET | `/visitors/{visitor}/photo` | `visitors.photo` |
| GET | `/pending-visitors` | `visitors.pending` |
| POST | `/visitors/checkout/{id}` | `visitors.checkout` (`with_guests` flag, default true) |
| POST | `/visitors/guest-checkout/{id}` | `visitors.guest.checkout` |
| GET | `/visitors/guests/{id}` | `visitors.guest.list` |
| GET / PUT | `/password` | `password.edit` / `password.update` (PUT throttled 6/min) |
| POST | `/logout` | `logout` |

**Admin only** (`role:admin`)

| Method | URI | Name |
|---|---|---|
| GET/POST | `/departments` | `departments.index` / `departments.store` |
| GET/PUT/DELETE | `/departments/{id}` | `departments.edit` (JSON) / `.update` / `.destroy` |
| GET | `/employees`, `/employees/create`, `/employees/{id}`, `/employees/{id}/edit` | `employees.*` |
| POST | `/employees` | `employees.store` |
| PUT | `/employees/{id}` | `employees.update` |
| POST | `/employees/status/{id}` | `employees.status` (toggle; JSON for AJAX) |
| GET | `/users`, `/users/create`, `/users/{user}/edit` | `users.*` |
| POST | `/users` | `users.store` |
| PUT | `/users/{user}` | `users.update` |
| POST | `/users/{user}/status` | `users.status` (toggle) |
| GET | `/activity-log` | `activity.index` |

There are intentionally **no** routes for registration, password reset, email verification, profile, deleting employees/users, or editing/deleting visitors.

---

## 5. Data model

### 5.1 Tables

| Table | Purpose | Key columns |
|---|---|---|
| `roles` | Role list | `name`, `slug` (`admin`, `author`) |
| `users` | Staff accounts | `role_id` → roles, `is_active` (default 1), `name`, `username`, `email` (unique), `phone`, `image`, `password` |
| `departments` | Departments | `name`, `short_name`, `slug` |
| `employees` | People who can receive visitors | `department_id` → departments, `emply_id`, `name`, `designation`, `phone`, `email`, `status` (1 active / 0 disabled, default 1), `image`, `date_of_join`, `resign_date` (strings, `dd-mm-yyyy`) |
| `visitors` | One row per visit | `employee_id`, `department_id`, `visitor_card_id`, `name`, `visitor_type`, `organization`, `phone`, `email`, `reason`, `address`, `remarks`, `image`, `checkout` (bool), `in_time`, `out_time` |
| `visitor_guests` | People accompanying a visitor | `visitor_id` → visitors, `name`, `organization`, `phone`, `email` (nullable), `visitor_card_id`, `address`, `is_checkin`, `is_checkout`, `in_time`, `out_time` |
| `activity_logs` | Audit trail | `user_id` (nullable, null on user delete), `action`, `subject_type`, `subject_id`, `description`, `properties` (JSON), `ip_address`, `created_at` |
| `sessions`, `cache`, `cache_locks`, `jobs`, `failed_jobs`, `job_batches` | Laravel infrastructure (database drivers) | |
| `personal_access_tokens` | Sanctum (unused) | |
| `password_reset_tokens` | Laravel default (unused — no reset flow) | |
| `factories` | Legacy, unused (`id`, timestamps only) | |

`visitor_type` values: `factory`, `brand`, `trade-union`, `official` (shown as "Others").

### 5.2 Indexes added for performance

| Table | Index | Serves |
|---|---|---|
| visitors | `visitors_card_checkout_index (visitor_card_id, checkout)` | card availability check |
| visitors | `visitors_checkout_in_time_index (checkout, in_time)` | pending list, "on site" count |
| visitors | `visitors_in_time_index (in_time)` | dashboard counts, date filters, default sort |
| visitors | `visitors_phone_created_at_index (phone, created_at)` | kiosk phone autofill |
| visitor_guests | `visitor_guests_card_checkout_index (visitor_card_id, is_checkout)` | card availability check |
| activity_logs | `action`, `created_at`, `(subject_type, subject_id)` | log filters |

### 5.3 Rules that the code relies on

- **"On site" is defined only by the flag**: `visitors.checkout = 0` / `visitor_guests.is_checkout = 0`. `out_time` is just the timestamp written at checkout. Use the scopes `Visitor::active()` and `VisitorGuest::active()`; never test `out_time IS NULL`.
- **A card is busy** while any active visitor or active guest holds it. `Visitor::cardHolder($cardId)` returns `'visitor'`, `'guest'` or `null`, and is the only implementation used by the live check, both forms and the save-time re-check.
- **Date filtering** uses `Visitor::checkedInBetween($from, $to)` (inclusive whole days, implemented as `in_time >= start AND in_time < next day`). Do not use `whereDate()`; it prevents index use.
- **Photo column** (`visitors.image`) holds one of:
  - `visitor-photos/<file>.jpg` — private file on the `local` disk (current format);
  - `uploads/visitors/<file>` — legacy public file (until `visitors:move-photos` is run);
  - `no-image.png` or empty — no photo.
  Always render with the `$visitor->photo_url` accessor.

### 5.4 Migrations of note

| Migration | Effect |
|---|---|
| `2026_11_29_000000_sync_visitor_checkout_state` | Data fix: makes `checkout` and `out_time` consistent on old rows |
| `2026_11_29_000001_align_schema_with_production` | `users.role_id` → unsigned bigint, `visitor_guests.email` nullable, `employees.status` default 1 |
| `2026_11_29_000002_add_visitor_query_indexes` | Indexes in §5.2 (skips existing ones) |
| `2026_11_29_000003_add_user_status_and_activity_logs` | `users.is_active`, `activity_logs` table |

---

## 6. Core flows

### 6.1 Visitor registration (kiosk and admin form)

```
Browser ──POST /visitor──▶ StoreVisitorRequest (validation, incl. Visitor::cardHolder)
                                   │
                                   ▼
                          VisitorRegistrar::register($visitorData, $guests, $photo)
                                   │ 1. Employee::findOrFail (active employee already validated)
                                   │ 2. Cache::lock('visitor-card-registration', 10)->block(5)
                                   │ 3. ensureCardsAreFree()  ← re-check inside the lock
                                   │ 4. VisitorPhotoService::store($dataUri)
                                   │ 5. DB::transaction: create Visitor (+ VisitorGuest rows)
                                   │ 6. on any exception: delete stored photo; always release lock
                                   ▼
                          JSON {"message":"Visitor registration successful","status":201}
```

- The **same** FormRequest and service handle `POST /visitors` (admin form, no guests); that path redirects to the visitor list and writes a `visitor.created` activity entry.
- Only whitelisted fields are taken from the request (`visitorData()`); `checkout`, `out_time` etc. cannot be set by clients.
- A card conflict found inside the lock is returned as a normal validation error on `visitor_card_id`.
- The lock uses the default cache store (`database`); a store that supports atomic locks is required.

### 6.2 Visitor photos

- The kiosk sends a base64 data URI (PNG/JPEG, ≤ ~6 MB).
- `VisitorPhotoService::put()` decodes it with GD, scales it down to **max 640 px wide**, re-encodes it as **JPEG quality 80**, and stores it as `storage/app/visitor-photos/{slug}-{YmdHis}-{random}.jpg`.
- Photos are served only via `GET /visitors/{visitor}/photo` (login required, `Cache-Control: private`). Legacy or missing files return 404; the UI falls back to `public/images/no-image.png`.
- `php artisan visitors:move-photos` migrates legacy `public/uploads/visitors/*` files referenced by visitors into private storage, updates the rows and deletes the public copy. Rows whose file is missing are set to `no-image.png`. Use `--dry-run` first.

Employee photos (`public/images/employee/`) and user avatars (`public/images/users/`) remain public; they are staff photos, not visitor data.

### 6.3 Checkout

`POST /visitors/checkout/{id}` sets `checkout = 1`, `out_time = now()` and, unless `with_guests=0`, checks out all still-active guests of that visitor. `POST /visitors/guest-checkout/{id}` checks out one guest. Both write activity entries recording the signed-in user.

### 6.4 Authentication and sessions

- **Login** (`LoginRequest::authenticate`):
  1. rate limit (5 attempts per email + IP);
  2. `Auth::validate()` the credentials — on failure, log `auth.failed`, generic error;
  3. if the user is disabled, log `auth.blocked` and show "account disabled" (only after a correct password, so disabled accounts are not revealed);
  4. `Auth::login()`, log `auth.login`.
- **Web middleware group** (configured in `bootstrap/app.php`) appends:
  - `AuthenticateSession` — stores the password hash in the session; any session whose hash no longer matches (password changed or reset) is logged out.
  - `EnsureUserIsActive` — logs out users with `is_active = false`.
- **Change password** (`PasswordController`): requires the current password; new one min 8, confirmed, different; calls `Auth::logoutOtherDevices()` and regenerates the session.
- **Admin password reset** (`UserController@update`): optional password fields; other sessions of that user end automatically through `AuthenticateSession`.

### 6.5 Activity log

`App\Models\ActivityLog` provides:

```php
// Before save(): collect old → new values (ignores password, remember_token, timestamps, hidden fields)
$changes = ActivityLog::changes($model);
$model->save();

// Record an entry (user and IP are taken from the current request)
ActivityLog::record('employee.updated', "Updated employee {$model->name}", $model, ['changes' => $changes]);
```

Current actions are listed in `ActivityLog::ACTIONS` (also used for the filter drop-down and labels). Updates with no changes are not logged. Kiosk registrations are intentionally not logged. There is no UI for deleting entries.

### 6.6 Kiosk session keep-alive

The kiosk page stays open all day. It calls `GET /csrf-token` every 10 minutes and when the tab becomes visible, and updates the token used by its AJAX calls. A global AJAX handler shows friendly messages for **419** (session expired — retry) and **429** (rate limited — wait).

---

## 7. Installation

### 7.1 Requirements

- PHP 8.2+ with the extensions in §2, Composer 2
- MySQL 8 (or MariaDB 10.6+)
- Apache or Nginx with the document root set to **`public/`**
- For tests: `pdo_sqlite`

### 7.2 Steps

```bash
git clone <repository-url> visitor-management
cd visitor-management
composer install --no-dev --optimize-autoloader   # omit --no-dev on a development machine
cp .env.example .env
php artisan key:generate
# edit .env (see §8), create the database, then:
php artisan migrate
php artisan db:seed            # creates roles and two demo users (see warning)
```

Make sure the web server user can write to `storage/` and `bootstrap/cache/`.

> **Warning — demo accounts.** `UserSeeder` creates `admin@example.com` (Admin) and `user@example.com` (Author), both with password `12345678`. On any real installation, sign in immediately, create real accounts under **Users**, then **disable** the demo accounts (or change their passwords). Alternatively seed only roles: `php artisan db:seed --class=RoleSeeder` and create the first admin with tinker.

Creating the first admin without the demo seeder:

```bash
php artisan tinker
>>> App\Models\User::forceCreate(['role_id' => App\Models\Role::where('slug','admin')->value('id'),
...   'name' => 'Admin Name', 'username' => 'admin', 'phone' => '01XXXXXXXXX',
...   'email' => 'admin@your-domain', 'password' => bcrypt('a-strong-password'), 'image' => 'avater.png']);
```

---

## 8. Configuration

### 8.1 `.env` keys

| Key | Recommended (production) | Notes |
|---|---|---|
| `APP_ENV` | `production` | |
| `APP_DEBUG` | `false` | Never `true` in production — exposes stack traces and config |
| `APP_URL` | `https://visitors.your-domain` | Used in generated links |
| `APP_KEY` | generated | Changing it logs everyone out |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL | Main database |
| `DB_DATABASE_API`, `DB_USERNAME_API`, `DB_PASSWORD_API` | | Second connection `mysql_api` (§8.2) |
| `SESSION_DRIVER` | `database` | |
| `SESSION_LIFETIME` | `120` (minutes) | The kiosk refreshes its token, so it survives long idle periods |
| `CACHE_STORE` | `database` | Must support atomic locks (database, redis, memcached) — used by the card lock |
| `QUEUE_CONNECTION` | `database` | No queued jobs exist yet |
| `FILESYSTEM_DISK` | `local` | Private photos use the `local` disk (`storage/app`) |
| `MAIL_*` | — | Not used by any feature yet (`MAIL_MAILER=log` locally) |

The application time zone is hard-coded to `Asia/Dhaka` in `config/app.php`. `in_time`/`out_time` are stored in that zone.

### 8.2 Second database (complaints API)

`App\Models\Complaint` uses connection `mysql_api` (configured in `config/database.php`) and table `mcd_rsc_complaints`. `GET /api/complaints` accepts `search`, `factory`, `status`, `year`, `limit` (1–100, default 10) and `page`, excludes `status = 'Non OSH'`, orders by `date` desc and returns Laravel pagination JSON. It is **unauthenticated** (see §14).

---

## 9. Deployment and upgrades

### 9.1 Routine deployment

```bash
php artisan down                                   # optional maintenance page
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```

Back up the database (and `storage/app/visitor-photos/`) before migrating.

### 9.2 One-time steps when upgrading an older installation

Run these once, in this order, on servers that pre-date the November 2026 changes:

1. `php artisan migrate --force` — applies the four migrations in §5.4. They are safe on databases that already have some of the changes.
2. `php artisan visitors:move-photos --dry-run` — review the counts.
3. `php artisan visitors:move-photos` — moves public visitor photos into private storage.
4. Optionally delete leftover, unreferenced files in `public/uploads/visitors/` (they are no longer used by any record).
5. `php artisan optimize:clear`.

Existing sessions continue to work after the upgrade; nobody is logged out by `AuthenticateSession` until their password changes.

### 9.3 Backups

| What | Where |
|---|---|
| Database | main DB (all tables) |
| Visitor photos | `storage/app/visitor-photos/` |
| Employee photos / user avatars | `public/images/employee/`, `public/images/users/` |
| Configuration | `.env` (keep it out of git) |

---

## 10. Artisan commands

| Command | Purpose |
|---|---|
| `php artisan visitors:move-photos [--dry-run]` | Move legacy public visitor photos to private storage |
| `php artisan migrate [--force]` | Apply migrations |
| `php artisan db:seed [--class=RoleSeeder]` | Seed roles (and demo users with the default seeder) |
| `php artisan optimize:clear` | Clear config/route/view/cache |
| `php artisan test` | Run the test suite (SQLite in memory) |
| `php artisan tinker` | Console (e.g. create the first admin) |

No scheduled tasks or queue workers are required at present.

---

## 11. Testing

```bash
php artisan test
```

- `phpunit.xml` forces `DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:` (`force="true"`).
- `tests/TestCase.php` **refuses to run** unless the connection is SQLite in memory, so `RefreshDatabase` can never wipe the real MySQL database.
- `withoutVite()` is enabled in the base test case.
- `UserFactory` creates users with the author role by default; states `admin()` and `disabled()` exist.

| Test file | Covers |
|---|---|
| `VisitorRegistrationTest` | kiosk registration, card rules, inactive employees, phone autofill, removed routes |
| `VisitorPhotoTest` | private JPEG storage, resize, photo route auth, cleanup on failure, move command, admin form |
| `VisitorDateRangeTest` | date-range boundaries, dashboard counts, list filter, indexes |
| `AccessControlTest` | author vs admin access, employee toggle/edit, validation |
| `UserManagementTest` | user CRUD, self-protection, disabled sign-in, session sign-out, auth logging |
| `ActivityLogTest` | logging of employees, departments, checkouts, admin visitors, password change; log page filters |
| `Auth/AuthenticationTest`, `Auth/RegistrationTest`, `Auth/PasswordChangeTest` | login/logout, no registration, change password |

---

## 12. Security

| Area | Measure |
|---|---|
| CSRF | Enabled for all routes, including the kiosk (no exceptions); kiosk token refresh via `/csrf-token` |
| Brute force | Login: 5 attempts per email+IP; password change 6/min; kiosk endpoints throttled (§4.2) |
| Authorization | `role:admin` middleware on admin routes; menu items hidden for authors |
| Accounts | No self-registration or reset; disabled accounts blocked and signed out; password change/reset ends other sessions |
| Mass assignment | Visitor data comes only from `StoreVisitorRequest::visitorData()`; checkout fields not fillable |
| Personal data | Visitor photos private and auth-only; phone autofill returns only name, email, organization, address, type |
| Output | Blade escaping; DataTables cells built with `e()` |
| Audit | `activity_logs` for sign-ins, admin changes and checkouts |
| Tests | Guard against running against MySQL |

---

## 13. Extending the system

**Add an admin page:** create the controller and views (extend `layouts.backend.app`), register routes inside the `Route::middleware('role:admin')` group in `routes/web.php`, and add a menu item inside the `@if(auth()->user()?->isAdmin())` block in `resources/views/layouts/backend/partial/sidebar.blade.php`.

**Log a new action:**
1. Add `'thing.did' => 'Readable label'` to `ActivityLog::ACTIONS`.
2. Call `ActivityLog::record('thing.did', 'Description', $model, [...])` after the change succeeds (use `ActivityLog::changes()` before `save()` for updates).
3. Add a test in `ActivityLogTest`.

**Add a role:** insert a row into `roles` with a new slug and use `role:admin,<slug>` (comma-separated) on routes, or `hasRole('<slug>')` in code/views.

**Change visitor fields:** update the migration, `Visitor::$fillable`, `StoreVisitorRequest` (rules + `visitorData()`), the kiosk and admin views, and the tests.

**Visitor queries:** use `Visitor::active()`, `VisitorGuest::active()`, `Visitor::cardHolder()` and `Visitor::checkedInBetween()` rather than re-implementing the conditions.

---

## 14. Known limitations and open items

| Item | Detail / suggestion |
|---|---|
| Complaints API is public | `GET /api/complaints` needs no authentication and returns all columns of the complaint rows. Restrict it (token or IP allow-list) and select only needed columns if the data is sensitive. |
| Phone autofill is public | Anyone with kiosk access can look up name/organization/address by phone number (rate limited to 30/min). |
| Tailwind from CDN | The kiosk needs internet access for styling; `cdn.tailwindcss.com` is a development build. Consider a compiled CSS file. |
| `laravel/breeze` in `require-dev` | Unused; can be removed with `composer remove laravel/breeze --dev`. |
| Admin "add visitor" form not linked | Reachable only at `/visitors/create`; add a button to the visitor list if it should be used. |
| Employee dates are strings | `date_of_join` / `resign_date` are stored as `dd-mm-yyyy` text. Convert to `date` columns if date queries are needed. |
| Historic visit durations | Some old rows had `out_time` filled by a data fix, and some visitors were never checked out. Exclude unrealistic durations from any duration report. |
| Visitor photos in git history | Old commits contain uploaded visitor photos; purge history (e.g. `git filter-repo`) if the repository is shared. |
| No data retention | Visitor personal data and photos are kept indefinitely. |
| No notifications / reports / export | Not implemented. |

---

## 15. Troubleshooting

| Symptom | Likely cause / fix |
|---|---|
| Kiosk shows "Session Expired" repeatedly | Session table not writable or `APP_KEY` changed; check `sessions` table and logs. |
| "Too many requests" on the kiosk | More than 20 registrations/min from one IP (e.g. kiosks behind one NAT). Raise the throttle in `routes/web.php` if legitimate. |
| Registration fails with a server error | Check `storage/logs/laravel.log`. Common: GD missing, `storage/app` not writable, cache lock store unavailable. |
| Photos show the placeholder | Legacy photo files missing, or `visitors:move-photos` reported missing files. Private photos require login. |
| Photo URL returns 404 | The row points to a legacy/missing file; only `visitor-photos/...` files are served by the route. |
| Users logged out after deploy | `APP_KEY` changed or sessions table cleared. Password changes log out other sessions by design. |
| "Access Denied" for a user | Their role is `author`; change it under **Users** if appropriate. |
| Admin locked out (all admins disabled) | Re-enable via tinker: `App\Models\User::where('email','...')->update(['is_active' => 1]);` |
| Forgotten admin password with no other admin | `php artisan tinker` → `$u = App\Models\User::where('email','...')->first(); $u->password = bcrypt('new-password'); $u->save();` |
| Tests refuse to run | `phpunit.xml` was changed or env vars override it; tests run only on SQLite `:memory:`. |
| Dashboard counts look wrong | Check the server/PHP time zone versus `Asia/Dhaka` and the stored `in_time` values. |

# Office Plant Rentals — Implementation Plan (Approach A, Separate Module Folder)

> **Goal:** Add a standalone **Plant Rentals** module inside its own separate folder (`app/Modules/Rentals/`) while reusing all main Gift Desk resources (database, login/users, roles, `ActivityLogService`, `layouts/app.blade.php`, and file storage). This lets the team manage **office rental sites**, **new site survey visits**, and **recurring maintenance visits** without mixing rental files into the main orders/shipments code.

---

## 0. Folder Structure (Everything Inside One Folder)

Because `composer.json` already maps `App\` → `app/`, we can keep the entire Rentals module in `app/Modules/Rentals/` with **no extra packages** and **no `composer.json` changes**. One small `RentalsServiceProvider` connects it to Laravel automatically.

```text
app/Modules/Rentals/
├── RentalsServiceProvider.php          # Loads routes, migrations, views (`rentals::`) & middleware
├── Routes/
│   └── web.php                         # All /rentals/* routes
├── Database/
│   ├── Migrations/
│   │   ├── 2026_12_26_000001_create_rental_sites_table.php
│   │   ├── 2026_12_26_000002_create_rental_visits_table.php
│   │   └── 2026_12_26_000003_create_rental_visit_photos_table.php
│   └── Factories/
│       ├── RentalSiteFactory.php
│       ├── RentalVisitFactory.php
│       └── RentalVisitPhotoFactory.php
├── Models/
│   ├── RentalSite.php
│   ├── RentalVisit.php
│   └── RentalVisitPhoto.php
├── Services/
│   └── RentalVisitService.php
├── Http/
│   ├── Controllers/
│   │   ├── RentalSiteController.php
│   │   ├── RentalVisitController.php
│   │   └── RentalVisitPhotoController.php
│   ├── Middleware/
│   │   └── EnsureOfficeAccess.php
│   └── Requests/
│       ├── StoreRentalSiteRequest.php
│       ├── UpdateRentalSiteRequest.php
│       ├── StoreRentalVisitRequest.php
│       └── CompleteRentalVisitRequest.php
└── Resources/
    └── Views/
        ├── sites/
        │   ├── index.blade.php
        │   ├── create.blade.php
        │   ├── edit.blade.php
        │   ├── show.blade.php
        │   └── _form.blade.php
        └── visits/
            ├── index.blade.php
            ├── my-visits.blade.php
            ├── create.blade.php
            ├── show.blade.php
            └── complete.blade.php
```

**Gift Desk Resources Reused (Nothing Duplicated):**
- Same MySQL database (`gift_desk`) and Laravel app (`composer.json`, `.env`, session/cookies)
- Same `users` table, login, logout, password reset (`AuthenticatedSessionController`, `User`)
- Same `admin` middleware (`App\Http\Middleware\EnsureAdmin`)
- Same audit logging (`App\Services\ActivityLogs\ActivityLogService`)
- Same main UI shell (`@extends('layouts.app')` — navbar, sidebar, styles, flash alerts)
- Same `public` storage disk (`storage/app/public/rental-visits/{visit_id}/`)
- Same PHPUnit test runner (`tests/Feature/Rentals/`)

---

## 1. How It Works (In Simple Words)

1. **Create an Office Site** — Admin or Back Office adds an office client (company name, address, contact person, plant count, monthly rent, contract dates, and visit frequency like Weekly, Bi-weekly, Monthly, or custom days).
2. **Schedule a Visit** — A visit can be one of two types:
   - **Site Survey / Onboarding** — first visit for a new prospect or setting up a new office.
   - **Maintenance** — regular visit (watering, pruning, cleaning, replacing dead plants).
3. **Field Staff Completes the Visit on Mobile** — The assigned gardener/field staff logs in, opens **My Visits**, ticks off the checklist, enters plant replacement/issue notes, uploads **before/after photos**, and taps **Complete Visit**.
4. **Next Visit Is Automatically Scheduled** — When a **Maintenance** visit is marked completed and the site has a repeat schedule (e.g. every 7 or 14 days), the system suggests/creates the next visit automatically and updates the site's `next_visit_date`.
5. **Track History** — Admin and Back Office can see overdue visits, upcoming visits, every site's visit history, total plant changes, and all photos in one place.

---

## 2. Who Can Do What (User Roles)

We add one new user role to `users.role` (which is already a `string` column, so no column-type migration is needed):

- `User::ROLE_FIELD_STAFF = 'field_staff'`

| Action | Admin | Back Office | Field Staff (Gardener) |
| --- | :---: | :---: | :---: |
| Create / edit / delete office sites | Yes | Yes | No |
| View all sites & contract/rent details | Yes | Yes | Assigned sites only (basic address/contact, no rent amount) |
| Schedule / edit / cancel visits | Yes | Yes | No |
| Assign field staff to a visit | Yes | Yes | No |
| View **My Visits** (mobile screen) | Yes | Yes | Yes (own visits only) |
| Complete visit, fill checklist, add notes | Yes | Yes | Yes (own assigned visits only) |
| Upload before / after / issue photos | Yes | Yes | Yes (own assigned visits only) |
| Delete uploaded photos | Yes | Yes | Only photos on their own active/unclosed visit |
| Access Orders / Shipments / Manifest / Projects | Yes | Yes | **Blocked** (redirects to My Visits) |
| Manage Users & Settings | Yes | No | No |

---

## 3. Database Tables (3 New Tables)

### Table 1: `rental_sites`
Stores each office client site and its rental plan summary.

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint PK | Auto increment |
| `site_code` | string (unique) | e.g. `RS-0001` (auto-generated) |
| `project_id` | bigint nullable FK | Optional link to `projects.id` (`nullOnDelete`) |
| `company_name` | string | Office / client company name |
| `site_name` | string | Branch or floor label (e.g. "Baner HQ - 4th Floor") |
| `status` | string (indexed) | `prospect`, `active`, `paused`, `closed` (default `prospect`) |
| `contact_name` | string nullable | Site point of contact |
| `contact_phone` | string nullable | Phone number |
| `contact_email` | string nullable | Email |
| `address` | text nullable | Full street address |
| `city` | string nullable | City |
| `pincode` | string(10) nullable | Pincode |
| `map_link` | string nullable | Google Maps URL for field staff |
| `assigned_staff_id` | bigint nullable FK | Default gardener (`users.id`, `nullOnDelete`) |
| `total_plants` | unsigned int | Current plant count at the office (default `0`) |
| `monthly_rent` | decimal(10,2) nullable | Monthly rent summary (hidden from field staff) |
| `contract_start_date` | date nullable | Contract start date |
| `contract_end_date` | date nullable | Contract end date |
| `visit_frequency` | string | `none`, `weekly`, `bi_weekly`, `monthly`, `custom` (default `weekly`) |
| `visit_interval_days` | unsigned smallint nullable | Used when `visit_frequency = 'custom'` (e.g. `10`) |
| `next_visit_date` | date nullable (indexed) | Quick field for dashboard & overdue alerts |
| `notes` | text nullable | General site access/parking/timing notes |
| `created_by` | bigint nullable FK | `users.id` (`nullOnDelete`) |
| `created_at` / `updated_at` / `deleted_at` | timestamps | Includes soft deletes |

### Table 2: `rental_visits`
Stores both **new site survey** visits and **recurring maintenance** visits.

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint PK | Auto increment |
| `rental_site_id` | bigint FK | Links to `rental_sites.id` (`cascadeOnDelete`) |
| `assigned_staff_id` | bigint nullable FK | Assigned field staff (`users.id`, `nullOnDelete`) |
| `visit_type` | string (indexed) | `survey` (new site survey/onboarding) or `maintenance` |
| `status` | string (indexed) | `scheduled`, `in_progress`, `completed`, `missed`, `cancelled` |
| `scheduled_date` | date (indexed) | Planned visit date |
| `scheduled_time_slot` | string nullable | e.g. `10:00 AM - 12:00 PM` |
| `completed_at` | timestamp nullable | Set automatically when marked completed |
| `completed_by` | bigint nullable FK | `users.id` (`nullOnDelete`) |
| `checklist` | json nullable | Checkbox items and true/false values (see below) |
| `plants_checked` | unsigned int nullable | Number of plants inspected |
| `plants_healthy` | unsigned int nullable | Healthy plants count |
| `plants_replaced` | unsigned int nullable | Plants replaced during visit (default `0`) |
| `plants_added` | unsigned int nullable | New plants added during visit (default `0`) |
| `plants_removed` | unsigned int nullable | Dead/removed plants not yet replaced (default `0`) |
| `replacement_notes` | text nullable | Details on what was replaced or needs replacement next time |
| `visit_notes` | text nullable | General remarks or survey observations |
| `survey_details` | json nullable | Used for `survey` visits (lighting, AC vents, estimated plants, water source, preferred setup date) |
| `client_feedback` | string nullable | Optional short feedback from office contact |
| `next_visit_date` | date nullable | Suggested/created date for the next maintenance visit |
| `next_visit_id` | bigint nullable FK | Links to the auto-generated follow-up `rental_visits.id` (`nullOnDelete`) |
| `created_by` | bigint nullable FK | `users.id` (`nullOnDelete`) |
| `created_at` / `updated_at` / `deleted_at` | timestamps | Includes soft deletes |

**Default JSON structure for `checklist` (maintenance visits):**
```json
{
  "watering_done": false,
  "pruning_cleaning_done": false,
  "fertilizer_pest_check": false,
  "pots_cleaned": false,
  "damaged_plants_reported": false
}
```

**Default JSON structure for `survey_details` (survey visits):**
```json
{
  "estimated_plants": 0,
  "lighting_condition": "good | moderate | low",
  "ac_exposure": "low | moderate | high",
  "water_source_available": true,
  "preferred_install_date": "2026-01-10"
}
```

### Table 3: `rental_visit_photos`
Stores individual before/after/issue photos for each visit so they can be viewed, labeled, or deleted cleanly.

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint PK | Auto increment |
| `rental_visit_id` | bigint FK | Links to `rental_visits.id` (`cascadeOnDelete`) |
| `uploaded_by` | bigint nullable FK | `users.id` (`nullOnDelete`) |
| `category` | string | `before`, `after`, `issue`, `survey` |
| `file_path` | string | Relative path on `public` disk: `rental-visits/{visit_id}/{uuid}.jpg` |
| `original_name` | string nullable | Original filename for reference |
| `caption` | string nullable | Short note (e.g. "Reception desk corner") |
| `created_at` / `updated_at` | timestamps | — |

---

## 4. Every Resource / File We Will Add or Update

### Part 1: New Files Inside `app/Modules/Rentals/`

#### Module Boot File (1 new file)
1. `app/Modules/Rentals/RentalsServiceProvider.php`
   - Loads routes from `Routes/web.php` (inside `web` middleware group)
   - Loads migrations from `Database/Migrations`
   - Registers Blade views namespace `rentals` pointing to `Resources/Views` (so controllers return `view('rentals::sites.index')`)
   - Registers middleware alias `office` → `App\Modules\Rentals\Http\Middleware\EnsureOfficeAccess`

#### Database Migrations (3 new files)
1. `app/Modules/Rentals/Database/Migrations/2026_12_26_000001_create_rental_sites_table.php`
2. `app/Modules/Rentals/Database/Migrations/2026_12_26_000002_create_rental_visits_table.php`
3. `app/Modules/Rentals/Database/Migrations/2026_12_26_000003_create_rental_visit_photos_table.php`

#### Models (3 new files)
1. `app/Modules/Rentals/Models/RentalSite.php`
   - Relationships: `project()` (links to `App\Models\Project`), `assignedStaff()` (`App\Models\User`), `visits()`, `latestVisit()`, `creator()` (`App\Models\User`)
   - Helpers: `intervalDays(): ?int`, `calculateNextVisitDate(?Carbon $from = null): ?Carbon`, `generateSiteCode(): string`
   - Uses `newFactory()` pointing to `RentalSiteFactory`
   - Constants for statuses (`prospect`, `active`, `paused`, `closed`) and frequencies (`none`, `weekly`, `bi_weekly`, `monthly`, `custom`)
2. `app/Modules/Rentals/Models/RentalVisit.php`
   - Relationships: `site()`, `assignedStaff()`, `completedBy()`, `creator()`, `photos()`, `nextVisit()`
   - Uses `newFactory()` pointing to `RentalVisitFactory`
   - Constants for types (`survey`, `maintenance`), statuses (`scheduled`, `in_progress`, `completed`, `missed`, `cancelled`), and default checklist keys
   - Query scopes: `overdue()`, `upcoming()`, `forStaff($userId)`
3. `app/Modules/Rentals/Models/RentalVisitPhoto.php`
   - Relationships: `visit()`, `uploader()`
   - Uses `newFactory()` pointing to `RentalVisitPhotoFactory`
   - Accessor: `url` (returns `Storage::disk('public')->url($this->file_path)`)

#### Factories (3 new files — for automated tests)
1. `app/Modules/Rentals/Database/Factories/RentalSiteFactory.php`
2. `app/Modules/Rentals/Database/Factories/RentalVisitFactory.php`
3. `app/Modules/Rentals/Database/Factories/RentalVisitPhotoFactory.php`

#### Middleware (1 new file)
1. `app/Modules/Rentals/Http/Middleware/EnsureOfficeAccess.php`
   - Allows only `admin` and `back_office`.
   - If a `field_staff` user tries to open Orders, Shipments, Manifest, Projects, or Dashboard, redirects them to `rentals.my-visits` (or returns `403` for API/JSON requests).

#### Service Layer (1 new file)
1. `app/Modules/Rentals/Services/RentalVisitService.php`
   - `createSite(array $data, User $actor): RentalSite` — generates `site_code`, logs activity via `App\Services\ActivityLogs\ActivityLogService`
   - `updateSite(RentalSite $site, array $data, User $actor): RentalSite` — updates site, logs activity
   - `scheduleVisit(RentalSite $site, array $data, User $actor): RentalVisit` — creates visit, updates `site.next_visit_date` if earlier/empty
   - `completeVisit(RentalVisit $visit, array $data, array $photos, User $actor): RentalVisit`
     - Runs inside `DB::transaction`
     - Saves checklist, plant counts, replacement/visit/survey notes, `completed_at`, `completed_by`
     - Updates `site.total_plants` when `plants_added` or `plants_removed` > 0
     - Stores uploaded photos on `public` disk under `rental-visits/{visit_id}/`
     - If `visit_type === 'maintenance'` and `auto_schedule_next` is true (default), creates the next scheduled maintenance visit using the requested `next_visit_date` or `site->calculateNextVisitDate($completedDate)`
     - Updates `site.next_visit_date`
     - Logs the completion via Gift Desk's `ActivityLogService`
   - `storePhotos(RentalVisit $visit, array $photos, string $category, User $actor, ?string $caption = null): void`
   - `deletePhoto(RentalVisitPhoto $photo, User $actor): void` — deletes file from disk + DB row + logs activity

#### Form Requests / Validation (4 new files)
1. `app/Modules/Rentals/Http/Requests/StoreRentalSiteRequest.php`
2. `app/Modules/Rentals/Http/Requests/UpdateRentalSiteRequest.php`
3. `app/Modules/Rentals/Http/Requests/StoreRentalVisitRequest.php`
4. `app/Modules/Rentals/Http/Requests/CompleteRentalVisitRequest.php` (validates checklist booleans, plant counts, survey details, and photo uploads: `image|mimes:jpg,jpeg,png,webp|max:5120`, max 10 photos per submission)

#### Controllers (3 new files)
1. `app/Modules/Rentals/Http/Controllers/RentalSiteController.php`
   - `index` — list/filter sites (by status, city, assigned staff, search, overdue visits) + summary cards
   - `create` / `store` — add new office site
   - `show` — site details, contract/rent summary, visit history timeline, photos gallery, quick "Schedule Visit" button
   - `edit` / `update` — edit site
   - `destroy` — soft-delete site (Admin only)
2. `app/Modules/Rentals/Http/Controllers/RentalVisitController.php`
   - `index` — all visits (tabs/filters: Today, Overdue, Upcoming, Completed, Survey vs Maintenance, Staff)
   - `myVisits` — **mobile-first** list for `field_staff` showing Today, Overdue, and Upcoming assigned visits
   - `create` / `store` — schedule a new survey or maintenance visit
   - `show` — view visit details, checklist, plant counts, survey info, photo gallery
   - `completeForm` / `complete` — mobile-friendly form to complete a visit, upload photos, and optionally schedule the next visit
   - `markMissed` / `cancel` — Admin & Back Office status shortcuts
   - `destroy` — soft-delete visit (Admin only)
3. `app/Modules/Rentals/Http/Controllers/RentalVisitPhotoController.php`
   - `store` — upload additional photo(s) to an existing visit
   - `destroy` — remove a single photo (Admin, Back Office, or uploading staff on non-cancelled visit)

#### Module Routes (`app/Modules/Rentals/Routes/web.php`)
All under `auth` middleware:
- **Rental Office routes** (`middleware('office')`, prefix `/rentals`):
  - `GET /rentals/sites` (`rentals.sites.index`)
  - `GET /rentals/sites/create` (`rentals.sites.create`)
  - `POST /rentals/sites` (`rentals.sites.store`)
  - `GET /rentals/sites/{site}` (`rentals.sites.show`)
  - `GET /rentals/sites/{site}/edit` (`rentals.sites.edit`)
  - `PUT /rentals/sites/{site}` (`rentals.sites.update`)
  - `DELETE /rentals/sites/{site}` (`rentals.sites.destroy`, Admin only)
  - `GET /rentals/visits` (`rentals.visits.index`)
  - `GET /rentals/visits/create` (`rentals.visits.create`)
  - `POST /rentals/visits` (`rentals.visits.store`)
  - `POST /rentals/visits/{visit}/mark-missed` (`rentals.visits.mark-missed`)
  - `POST /rentals/visits/{visit}/cancel` (`rentals.visits.cancel`)
  - `DELETE /rentals/visits/{visit}` (`rentals.visits.destroy`, Admin only)
- **Shared Rental routes** (`auth`, checked per-visit so `field_staff` can only access their own assigned visits):
  - `GET /rentals/my-visits` (`rentals.my-visits`)
  - `GET /rentals/visits/{visit}` (`rentals.visits.show`)
  - `GET /rentals/visits/{visit}/complete` (`rentals.visits.complete-form`)
  - `POST /rentals/visits/{visit}/complete` (`rentals.visits.complete`)
  - `POST /rentals/visits/{visit}/photos` (`rentals.visits.photos.store`)
  - `DELETE /rentals/photos/{photo}` (`rentals.photos.destroy`)

#### Blade Views (10 new files — all extend Gift Desk's `layouts.app`)
- **Sites (`app/Modules/Rentals/Resources/Views/sites/`):**
  1. `index.blade.php` — sites table, search & status/city/staff filters, overdue badge, summary counts
  2. `create.blade.php` — add site form
  3. `edit.blade.php` — edit site form
  4. `show.blade.php` — site profile card, contract/rent summary, plant count, visit timeline, photos, "Schedule Visit" action
  5. `_form.blade.php` — shared form fields for create/edit
- **Visits (`app/Modules/Rentals/Resources/Views/visits/`):**
  6. `index.blade.php` — office visits board with filters (Today, Overdue, Upcoming, Completed, Type, Staff)
  7. `my-visits.blade.php` — clean **mobile-first** card layout for Field Staff (tap to open map, call contact, or log visit)
  8. `create.blade.php` — schedule new Survey or Maintenance visit
  9. `show.blade.php` — full visit report with checklist ticks, plant summary, replacement notes, survey box, before/after photo gallery
  10. `complete.blade.php` — **mobile-first** visit completion screen (checklist toggles, plant count inputs, conditional Survey fields, camera/file photo picker with category selector, "Auto-schedule next visit" checkbox + date)

---

### Part 2: Tiny Touchpoints in Existing Gift Desk Files (Only What's Needed)

1. `bootstrap/providers.php` — add `App\Modules\Rentals\RentalsServiceProvider::class,` (1 line)
2. `routes/web.php` — wrap existing office routes (Dashboard, Projects, Orders, Shipments, Manifest) in `middleware('office')` so `field_staff` cannot open them
3. `app/Models/User.php` — add `ROLE_FIELD_STAFF = 'field_staff'`, `isFieldStaff()`, `canManageOffice()`, `assignedRentalSites()`, `assignedRentalVisits()`
4. `app/Models/Project.php` *(optional)* — add `rentalSites(): HasMany` relationship
5. `app/Http/Controllers/UserController.php` — allow `'field_staff'` in `role` validation (`in:admin,back_office,field_staff`)
6. `app/Http/Controllers/Auth/AuthenticatedSessionController.php` — redirect `field_staff` users to `rentals.my-visits` after login (Admin & Back Office still go to `dashboard`)
7. `resources/views/layouts/app.blade.php` — add **Plant Rentals** links (Sites, Visits, My Visits) for Admin/Back Office; show only **My Visits** & Logout for Field Staff (desktop + mobile nav)
8. `resources/views/users/create.blade.php`, `edit.blade.php`, `index.blade.php` — add `Field Staff` option and badge label

---

### Part 3: File Storage Requirement
- Photos are saved to `storage/app/public/rental-visits/{visit_id}/`.
- Ensure the storage symlink exists on local and production EC2:
  ```bash
  php artisan storage:link
  ```
- Allowed image formats: `jpg`, `jpeg`, `png`, `webp`, max **5 MB** per photo, up to **10 photos** per submit.
- Photos are ignored by git (inside `storage/app/public/`).

### Part 4: Automated Tests (4 new files under `tests/Feature/Rentals/`)
*(Kept in Laravel's standard `tests/Feature/` folder so `php artisan test` runs them automatically without editing `phpunit.xml`.)*
1. `tests/Feature/Rentals/RentalSiteTest.php` — create, edit, filter, soft-delete (Admin only), `site_code` auto-generation, optional `project_id` link
2. `tests/Feature/Rentals/RentalVisitTest.php` — schedule survey & maintenance visits, complete visit updates checklist/plants/notes, auto-creates next maintenance visit using site frequency, updates `site.next_visit_date`, marks missed/cancelled
3. `tests/Feature/Rentals/RentalPhotoTest.php` — upload before/after/survey photos (using `Storage::fake('public')`), reject invalid file types/oversized files, delete removes DB row + file
4. `tests/Feature/Rentals/RentalAccessControlTest.php` — `field_staff` login redirects to `rentals.my-visits`, cannot access `/orders`, `/shipments`, `/manifest`, `/projects`, `/rentals/sites`, can only view/complete their own assigned visits, cannot delete sites/visits

---

## 5. Step-by-Step Build Order

1. **Module Skeleton & Roles Foundation** — Create `app/Modules/Rentals/RentalsServiceProvider.php` and `EnsureOfficeAccess.php`, register the provider in `bootstrap/providers.php`, update `User`, `UserController`, user views, `AuthenticatedSessionController`, and protect existing office routes in `routes/web.php`.
2. **Database & Models** — Create the 3 migrations, 3 models, and 3 factories inside `app/Modules/Rentals/`, plus optional `Project::rentalSites()`. Run `php artisan migrate`.
3. **Business Logic Service** — Create `RentalVisitService` and the 4 Form Request classes inside `app/Modules/Rentals/`.
4. **Controllers & Module Routes** — Add the 3 controllers and `app/Modules/Rentals/Routes/web.php`.
5. **Admin & Back Office UI** — Build `sites/*` views, `visits/index`, `visits/create`, `visits/show` inside `app/Modules/Rentals/Resources/Views/`, and update `resources/views/layouts/app.blade.php` navigation.
6. **Field Staff Mobile UI** — Build `visits/my-visits` and `visits/complete` with large tap targets, direct `tel:` call button, map link, and mobile camera capture (`accept="image/*" capture="environment"` optional toggle).
7. **Storage Setup** — Run `php artisan storage:link` and verify photo upload/preview/delete works locally.
8. **Automated Tests & Verification** — Write and run the 4 feature test suites (`php artisan test tests/Feature/Rentals`) plus existing tests to confirm nothing broke (`php artisan test`).

---

## 6. Out of Scope for v1 (Easy to Add Later)
- Automated monthly GST invoicing / payment tracking
- Per-plant SKU / pot inventory catalog
- Client-facing rental portal (like the existing token-based gifting portal)
- WhatsApp / SMS visit reminders
- GPS check-in coordinates on visit completion
- Cron-based pre-generation of visits months ahead

---

## 7. Quick Production Checklist (When Deploying Later)
1. Back up the live `gift_desk` database before running migrations.
2. Run `php artisan migrate --force`.
3. Run `php artisan storage:link` (if not already linked on EC2) and verify `storage/app/public` is writable by the web server user.
4. Create at least one `field_staff` user from **Users** to verify login redirect and mobile visit logging.

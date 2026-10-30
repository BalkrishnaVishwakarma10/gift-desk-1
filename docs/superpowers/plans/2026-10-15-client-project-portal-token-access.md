# Client Project Details Portal (Client ID & Token Based) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build a high-performance, lightweight Client Project Details Portal where clients can log in using their unique Client ID (`PG-PRJ####`) to view live project shipment progress (pending, ready for pick up, on the way, delivered, rto) on a graphical interface, download filtered reports, with a strict 10-logins/day access limit and automatic token/access expiration upon project completion. Provide a "Send to Client" action button for Admins on the Project page.

**Branch:** `feature/client-project-portal` (branched from `origin/main`).

**Architecture:**
1. **Credentials & Rate Limit Storage**:
   - Migration adds to `projects`:
     - `client_access_id` (string(32), unique, indexed, format: `PG-PRJ####` e.g. `PG-PRJ1234`)
     - `client_token` (string(64), unique, indexed)
     - `client_passcode` (string(16), nullable; unused/omitted in favor of Client ID authentication)
     - `client_token_created_at` (timestamp, nullable)
     - `client_token_expires_at` (timestamp, nullable)
     - `daily_access_limit` (integer, default 10)
     - `today_views_count` (integer, default 0)
     - `last_viewed_date` (date, nullable)
2. **Access Security & Expiration**:
   - Clients authenticate via `/portal/login` with their unique Client ID (`PG-PRJ####`).
   - Successful login creates a 30-minute portal session and redirects to the authenticated project dashboard at `/portal/projects/{token}`.
   - Direct requests to `/portal/projects/{token}` without an active authenticated session redirect to `/portal/login`.
   - Once project status becomes `completed` (or `archived`/`cancelled`), client access is invalidated. Attempting access displays an "Access Expired — Project Completed" notice.
   - Login rate limit: strictly limited to 10 logins per day (enforced via `recordClientPortalVisit()` during login or re-login after session expiry). Daily counter automatically resets each day based on `last_viewed_date`. Exceeding the daily limit displays a 429 rate limit screen. Page reloads/GET requests within an active session do not increment the counter.
   - Failed login responses never disclose or leak the project token.
3. **Admin "Send to Client" Action**:
   - In `resources/views/projects/show.blade.php`, add a "Send to Client" button in page actions (visible only to Admins).
   - Clicking fetches credentials via `POST /projects/{project}/send-to-client` and opens a clean modal showing:
     - Client Portal URL
     - Client ID (`PG-PRJ####`)
     - 1-Click copy buttons for link, Client ID, and WhatsApp/Email message snippet.
     - Dynamic access quota display showing today's used count and daily limit (`stc-views-badge` and `stc-limit-label` populated from server `daily_access_limit`).
     - Regenerate credentials action.
4. **Graphical Dashboard & Client View**:
   - Visual KPI metric cards: Pending, Ready For Pick Up, On The Way, Delivered, RTO with large percentages and counts.
   - Shipment distribution chart and summary progress bar.
   - Filterable & searchable shipment details table (S.No, Recipient, Destination with City and Pincode, Courier, AWB Number, Shipment Status).
5. **Filtered CSV Export**:
   - `/portal/projects/{token}/export` streaming CSV with zero memory overhead, filterable by status, date range, and search.
   - Clean columns: `Serial No`, `Customer Name`, `Destination` ("City, Pincode"), `Courier`, `AWB Number` (formatted as `="<AWB>"` to prevent scientific notation), `Shipment Status`, `Booked Date`.

**Tech Stack:** Laravel 11, PHP 8.2+, Blade, Vanilla CSS with project design system, PHPUnit.

**Global Constraints:**
- Branch: `feature/client-project-portal`
- Do NOT touch or commit `.env`.
- Do NOT commit or push without explicit user approval.
- Zero server overhead: 1 grouped SQL query for metrics, chunked streaming for CSV export.
- Strictly adhere to daily access limit (default 10 logins per day).

---

### Task 1: Migration & Model Methods for Client Access Credentials & Rate Limiting

**Files:**
- Create: `database/migrations/2026_10_15_000000_add_client_portal_fields_to_projects_table.php`
- Modify: `app/Models/Project.php`
- Test: `tests/Feature/Portal/ClientProjectPortalTest.php`

**Interfaces:**
- `Project::generateClientCredentials(int $dailyLimit = 10, ?\Carbon\Carbon $expiresAt = null): array`
  - Generates `client_access_id` (`PG-PRJ` + 4 random digits, unique) and `client_token` (48-char random hex).
  - Returns `['client_id' => $clientId, 'token' => $token]`.
- `Project::revokeClientCredentials(): void`
- `Project::isClientAccessValid(?string $tokenOrId): bool`
- `Project::recordClientPortalVisit(): bool` (increments and enforces daily access limit)
- `Project::getShipmentMetrics(): array` (1 single grouped query)

- [x] **Step 1: Write model unit tests**

In `tests/Feature/Portal/ClientProjectPortalTest.php`:
```php
<?php

declare(strict_types=1);

namespace Tests\Feature\Portal;

use App\Models\Order;
use App\Models\Project;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ClientProjectPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_generates_and_validates_client_credentials(): void
    {
        $project = Project::query()->create([
            'name' => 'Corporate Gifting Project',
            'code' => 'PRJ-PORTAL-01',
            'client_name' => 'Acme Corp',
            'status' => 'in_progress',
        ]);

        $creds = $project->generateClientCredentials(dailyLimit: 10);

        $this->assertNotEmpty($creds['token']);
        $this->assertNotEmpty($creds['client_id']);
        $this->assertMatchesRegularExpression('/^PG-PRJ\d{4}$/', $creds['client_id']);
        $this->assertEquals(10, $project->daily_access_limit);
        $this->assertTrue($project->isClientAccessValid($creds['token']));
        $this->assertTrue($project->isClientAccessValid($creds['client_id']));

        // Invalid credentials return false
        $this->assertFalse($project->isClientAccessValid('invalid-token'));
    }

    public function test_token_is_invalidated_when_project_is_completed(): void
    {
        $project = Project::query()->create([
            'name' => 'Corporate Gifting Project',
            'code' => 'PRJ-PORTAL-02',
            'client_name' => 'Acme Corp',
            'status' => 'in_progress',
        ]);

        $creds = $project->generateClientCredentials();
        $this->assertTrue($project->isClientAccessValid($creds['token']));

        // Mark project as completed
        $project->update(['status' => 'completed']);
        $this->assertFalse($project->fresh()->isClientAccessValid($creds['token']));
    }

    public function test_daily_access_limit_is_strictly_10_and_resets_next_day(): void
    {
        Carbon::setTestNow('2026-10-15 10:00:00');

        $project = Project::query()->create([
            'name' => 'Corporate Gifting Project',
            'code' => 'PRJ-PORTAL-03',
            'client_name' => 'Acme Corp',
            'status' => 'in_progress',
            'daily_access_limit' => 10,
        ]);
        $project->generateClientCredentials(dailyLimit: 10);

        // 1 to 10 visits allowed
        for ($i = 1; $i <= 10; $i++) {
            $this->assertTrue($project->recordClientPortalVisit(), "Visit {$i} should be allowed");
            $this->assertEquals($i, $project->fresh()->today_views_count);
        }

        // 11th visit exceeds limit
        $this->assertFalse($project->recordClientPortalVisit());
        $this->assertEquals(11, $project->fresh()->today_views_count);

        // Next day resets count
        Carbon::setTestNow('2026-10-16 09:00:00');
        $this->assertTrue($project->fresh()->recordClientPortalVisit());
        $this->assertEquals(1, $project->fresh()->today_views_count);

        Carbon::setTestNow();
    }
}
```

- [x] **Step 2: Create migration and implement model methods**

Create `database/migrations/2026_10_15_000000_add_client_portal_fields_to_projects_table.php`:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('client_access_id', 32)->nullable()->unique()->after('status');
            $table->string('client_token', 64)->nullable()->unique()->after('client_access_id');
            $table->string('client_passcode', 16)->nullable()->after('client_token');
            $table->timestamp('client_token_created_at')->nullable()->after('client_passcode');
            $table->timestamp('client_token_expires_at')->nullable()->after('client_token_created_at');
            $table->unsignedInteger('daily_access_limit')->default(10)->after('client_token_expires_at');
            $table->unsignedInteger('today_views_count')->default(0)->after('daily_access_limit');
            $table->date('last_viewed_date')->nullable()->after('today_views_count');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn([
                'client_access_id',
                'client_token',
                'client_passcode',
                'client_token_created_at',
                'client_token_expires_at',
                'daily_access_limit',
                'today_views_count',
                'last_viewed_date',
            ]);
        });
    }
};
```

In `app/Models/Project.php`, add to `$fillable` and implement helper methods:
```php
    public function generateClientCredentials(int $dailyLimit = 10, ?\Carbon\Carbon $expiresAt = null): array
    {
        do {
            $randomDigits = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
            $clientId = 'PG-PRJ' . $randomDigits;
        } while (self::query()->where('client_access_id', $clientId)->where('id', '!=', $this->id)->exists());

        $token = bin2hex(random_bytes(24));

        $this->forceFill([
            'client_access_id' => $clientId,
            'client_token' => $token,
            'client_passcode' => null,
            'client_token_created_at' => now(),
            'client_token_expires_at' => $expiresAt,
            'daily_access_limit' => max(1, $dailyLimit),
            'today_views_count' => 0,
            'last_viewed_date' => now()->toDateString(),
        ])->save();

        return [
            'client_id' => $clientId,
            'token' => $token,
        ];
    }

    public function revokeClientCredentials(): void
    {
        $this->forceFill([
            'client_access_id' => null,
            'client_token' => null,
            'client_passcode' => null,
            'client_token_created_at' => null,
            'client_token_expires_at' => null,
            'today_views_count' => 0,
        ])->save();
    }

    public function isClientAccessValid(?string $tokenOrId): bool
    {
        if (empty($tokenOrId)) {
            return false;
        }

        if (in_array(strtolower((string) $this->status), ['completed', 'archived', 'cancelled'], true)) {
            return false;
        }

        if ($this->client_token_expires_at && now()->greaterThan($this->client_token_expires_at)) {
            return false;
        }

        if ($this->client_token === $tokenOrId || $this->client_access_id === $tokenOrId) {
            return true;
        }

        return false;
    }

    public function recordClientPortalVisit(): bool
    {
        $today = now()->toDateString();
        $currentDate = $this->last_viewed_date ? \Carbon\Carbon::parse($this->last_viewed_date)->toDateString() : null;

        if ($currentDate !== $today) {
            $this->today_views_count = 1;
            $this->last_viewed_date = $today;
            $this->save();

            return true;
        }

        $this->today_views_count++;
        $this->save();

        return $this->today_views_count <= $this->daily_access_limit;
    }
```

- [x] **Step 3: Run test to verify it passes**

Run: `php artisan test tests/Feature/Portal/ClientProjectPortalTest.php`

---

### Task 2: Client Portal Login & Dashboard Endpoints (with Session Authentication & Login-Only Visit Counting)

**Files:**
- Create: `app/Http/Controllers/ClientPortalController.php`
- Modify: `routes/web.php`
- Create: `resources/views/portal/login.blade.php`
- Create: `resources/views/portal/project-details.blade.php`
- Create: `resources/views/portal/expired.blade.php`
- Create: `resources/views/portal/rate-limited.blade.php`
- Test: `tests/Feature/Portal/ClientProjectPortalTest.php`

**Interfaces:**
- `GET /portal/login` -> Client login form (input: Client ID `PG-PRJ####`).
- `POST /portal/login` -> Validates Client ID, checks project status, increments daily visit counter, creates 30-minute session, and redirects to `/portal/projects/{token}`.
- `GET /portal/logout` -> Clears portal session.
- `GET /portal/projects/{token}` -> Checks active session (redirects to login if unauthenticated or session expired > 30 mins). Does NOT increment daily visit counter on page refresh. Renders KPI cards, metrics, shipment table.
- `GET /portal/projects/{token}/export` -> Streamed CSV export with status & date filters.

- [x] **Step 1: Write controller tests in `ClientProjectPortalTest.php`**

```php
    public function test_client_can_login_with_client_id_only(): void
    {
        $project = Project::query()->create([
            'name' => 'Client ID Test Project',
            'code' => 'PRJ-CLI-LOGIN',
            'client_name' => 'Wipro',
            'status' => 'in_progress',
        ]);
        $creds = $project->generateClientCredentials();

        $this->get(route('portal.login'))->assertOk();

        $response = $this->post(route('portal.login.submit'), [
            'client_id' => $creds['client_id'],
        ]);

        $response->assertRedirect(route('portal.project.show', $creds['token']));
    }

    public function test_client_cannot_access_portal_without_entering_client_id(): void
    {
        $project = Project::query()->create([
            'name' => 'Protected Project',
            'code' => 'PRJ-PROTECTED',
            'client_name' => 'Infosys',
            'status' => 'in_progress',
        ]);
        $creds = $project->generateClientCredentials();

        $response = $this->get(route('portal.project.show', $creds['token']));
        $response->assertRedirect(route('portal.login'));
    }

    public function test_failed_login_response_does_not_reveal_project_token(): void
    {
        $project = Project::query()->create([
            'name' => 'Secret Project',
            'code' => 'PRJ-SECRET',
            'client_name' => 'Secret Corp',
            'status' => 'in_progress',
        ]);
        $creds = $project->generateClientCredentials();

        $response = $this->from(route('portal.login'))->post(route('portal.login.submit'), [
            'client_id' => 'PG-PRJ9999',
        ]);

        $response->assertRedirect(route('portal.login'));
        $response->assertSessionHasErrors('client_id');
        $this->assertStringNotContainsString($creds['token'], session('errors')->first('client_id'));

        $loginPage = $this->get(route('portal.login'));
        $loginPage->assertDontSee($creds['token']);
    }

    public function test_access_count_increments_on_login_and_does_not_increment_on_page_refresh(): void
    {
        $project = Project::query()->create([
            'name' => 'Refresh Test Project',
            'code' => 'PRJ-REFRESH',
            'client_name' => 'Adani',
            'status' => 'in_progress',
            'daily_access_limit' => 10,
        ]);
        $creds = $project->generateClientCredentials(dailyLimit: 10);

        $this->assertEquals(0, $project->fresh()->today_views_count);

        // Login increments count to 1
        $this->post(route('portal.login.submit'), [
            'client_id' => $creds['client_id'],
        ])->assertRedirect(route('portal.project.show', $creds['token']));

        $this->assertEquals(1, $project->fresh()->today_views_count);

        // Refreshing page 5 times within active session does not increment count
        for ($i = 0; $i < 5; $i++) {
            $this->get(route('portal.project.show', $creds['token']))->assertOk();
        }

        $this->assertEquals(1, $project->fresh()->today_views_count);
    }

    public function test_portal_enforces_10_visits_limit_and_displays_rate_limited_view(): void
    {
        $project = Project::query()->create([
            'name' => 'Rate Limit 10 Test',
            'code' => 'PRJ-LIMIT-10',
            'client_name' => 'Infosys',
            'status' => 'in_progress',
            'daily_access_limit' => 10,
        ]);
        $creds = $project->generateClientCredentials(dailyLimit: 10);

        for ($i = 1; $i <= 10; $i++) {
            $this->post(route('portal.login.submit'), [
                'client_id' => $creds['client_id'],
            ])->assertRedirect(route('portal.project.show', $creds['token']));
            $this->assertEquals($i, $project->fresh()->today_views_count);
        }

        $response = $this->post(route('portal.login.submit'), [
            'client_id' => $creds['client_id'],
        ]);
        $response->assertStatus(429);
        $response->assertSee('Daily Access Limit Reached');
    }
```

- [x] **Step 2: Implement `ClientPortalController.php`, routes, and views**

In `app/Http/Controllers/ClientPortalController.php`:
- `showLoginForm()`
- `login(Request $request)`: looks up `Project::where('client_access_id', $clientId)->first()`, verifies valid status, records visit against `daily_access_limit`, sets session keys (`portal_authenticated_project_id`, `portal_authenticated_at`).
- `show(Request $request, string $token)`: checks active session and 30-min timeout, loads orders & metrics, renders view.
- `export(Request $request, string $token)`: streams CSV report.
- `logout(Request $request)`: clears session.

In `routes/web.php`:
```php
Route::get('/portal/login', [ClientPortalController::class, 'showLoginForm'])->name('portal.login');
Route::post('/portal/login', [ClientPortalController::class, 'login'])->middleware('throttle:20,1')->name('portal.login.submit');
Route::get('/portal/logout', [ClientPortalController::class, 'logout'])->name('portal.logout');
Route::get('/portal/projects/{token}', [ClientPortalController::class, 'show'])->name('portal.project.show');
Route::get('/portal/projects/{token}/export', [ClientPortalController::class, 'export'])->name('portal.project.export');
```

- [x] **Step 3: Run test to verify it passes**

Run: `php artisan test tests/Feature/Portal/ClientProjectPortalTest.php`

---

### Task 3: Admin "Send to Client" Action & Modal on Project Show Page

**Files:**
- Modify: `app/Http/Controllers/ProjectController.php`
- Modify: `routes/web.php`
- Modify: `resources/views/projects/show.blade.php`
- Create: `resources/views/projects/partials/send-to-client-modal.blade.php`
- Test: `tests/Feature/Portal/AdminSendToClientTest.php`

**Interfaces:**
- `POST /projects/{project}/send-to-client` -> `ProjectController::sendToClient` (admin only)
  - Ensures credentials exist (or generates them if not present).
  - Supports `regenerate` flag to generate new credentials.
  - Returns JSON payload:
    ```json
    {
        "status": "success",
        "client_id": "PG-PRJ1234",
        "portal_url": "https://.../portal/projects/{token}",
        "login_url": "https://.../portal/login",
        "daily_access_limit": 10,
        "today_views_count": 0,
        "client_name": "Acme Corp",
        "client_email": "client@example.com",
        "client_phone": "9876543210",
        "is_completed": false
    }
    ```
- In `resources/views/projects/show.blade.php` & `partials/send-to-client-modal.blade.php`:
  - "Send to Client" button in page actions for admins.
  - Modal with dynamic elements:
    - `#stc-client-id`: shows `PG-PRJ####`.
    - `#stc-portal-url`: shows portal URL.
    - `#stc-views-badge`: populated with `Used: ${data.today_views_count}/${data.daily_access_limit}`.
    - `#stc-limit-label`: populated with `${data.daily_access_limit} visits / day`.
    - 1-click copy buttons for URL, Client ID, and WhatsApp snippet.

- [x] **Step 1: Write feature test in `tests/Feature/Portal/AdminSendToClientTest.php`**

```php
    public function test_admin_can_generate_and_fetch_client_credentials_via_send_to_client(): void
    {
        $this->signInAdmin();

        $project = Project::query()->create([
            'name' => 'VIP Corporate Gifting',
            'code' => 'PRJ-VIP-GIFT',
            'client_name' => 'Google India',
            'client_email' => 'contact@google.com',
            'client_phone' => '9876543210',
            'status' => 'in_progress',
        ]);

        $response = $this->postJson(route('projects.send-to-client', $project));

        $response->assertOk();
        $response->assertJsonStructure([
            'status',
            'client_id',
            'portal_url',
            'login_url',
            'daily_access_limit',
            'today_views_count',
            'client_name',
            'client_email',
            'client_phone',
            'is_completed',
        ]);

        $json = $response->json();
        $this->assertEquals('success', $json['status']);
        $this->assertNotEmpty($json['client_id']);
        $this->assertMatchesRegularExpression('/^PG-PRJ\d{4}$/', $json['client_id']);
        $this->assertEquals(10, $json['daily_access_limit']);
    }
```

- [x] **Step 2: Implement controller method in `ProjectController.php` & UI modal**

In `app/Http/Controllers/ProjectController.php`:
```php
    public function sendToClient(Request $request, Project $project)
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403);
        }

        if ($request->boolean('regenerate') || empty($project->client_access_id) || empty($project->client_token)) {
            $project->generateClientCredentials();
            $project->refresh();
        }

        $portalUrl = route('portal.project.show', $project->client_token);
        $loginUrl = route('portal.login');

        return response()->json([
            'status' => 'success',
            'client_id' => $project->client_access_id,
            'portal_url' => $portalUrl,
            'login_url' => $loginUrl,
            'daily_access_limit' => $project->daily_access_limit,
            'today_views_count' => $project->today_views_count,
            'client_name' => $project->client_name,
            'client_email' => $project->client_email,
            'client_phone' => $project->client_phone,
            'is_completed' => in_array(strtolower((string) $project->status), ['completed', 'archived', 'cancelled'], true),
        ]);
    }
```

- [x] **Step 3: Run test to verify it passes**

Run: `php artisan test tests/Feature/Portal/AdminSendToClientTest.php`

---

### Task 4: Complete System Validation & Regression Testing

**Files:**
- Test: `tests/Feature/Portal/`
- Test: `tests/Feature/Orders/OrderImportExportTest.php`

- [x] **Step 1: Run all portal feature tests**
Run: `php artisan test tests/Feature/Portal/`
Expected: ALL PASS

- [x] **Step 2: Run orders and export tests**
Run: `php artisan test tests/Feature/Orders/OrderImportExportTest.php`
Expected: ALL PASS

- [x] **Step 3: Check git status to ensure .env is not touched**
Run: `git status`
Verify: `.env` is never staged or committed.

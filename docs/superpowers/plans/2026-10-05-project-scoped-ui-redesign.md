# Project-Scoped UI Redesign Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Redesign the primary navigation into a minimal global navbar (Dashboard, Projects, Activity) with clickable project table rows that activate a project context, dynamically revealing project-scoped tabs (Orders, Manifest, Fulfillment) strictly isolated to the opened project.

**Architecture:** Session-driven project context (`active_project_id`) activated via `/projects/{project}/select` and cleared via `/projects/clear-active`. A global View Composer provides `$activeProject` to `layouts.app` to render contextual navigation pills and tabs. `OrderController`, `OrderRepository`, and `ManifestController` automatically scope records to `session('active_project_id')`.

**Tech Stack:** Laravel 11, Blade templates, TailwindCSS 4, PHPUnit.

**Spec:** [docs/superpowers/specs/2026-10-05-project-scoped-ui-redesign.md](file:///Users/mac/Workspace/Plantsguru/plantsguru-order-system/docs/superpowers/specs/2026-10-05-project-scoped-ui-redesign.md)

## Global Constraints
- Default navbar links: Dashboard, Projects, Activity Logs (Admin only).
- When a project is active, top navbar shows an Active Project badge with an exit `✕` button, plus `Orders`, `Manifest`, and `Fulfillment` (Admin only).
- Projects table rows behave as full clickable rows to open the project, while checkboxes and action dropdowns do not trigger navigation (`stopPropagation`).
- All orders, manifests, and fulfillment data must belong strictly to the active project when one is selected.
- Existing tests and functionality must not be broken when no project is active.

---

### Task 1: Project Activation Endpoints & Session Management

**Files:**
- Create: `tests/Feature/ProjectActivationTest.php`
- Modify: `routes/web.php`
- Modify: `app/Http/Controllers/ProjectController.php`

**Interfaces:**
- Consumes: `App\Models\Project`
- Produces:
  - Route `projects.select`: `GET /projects/{project}/select` -> sets `session('active_project_id')` and redirects to `orders.index`.
  - Route `projects.clear-active`: `GET /projects/clear-active` -> forgets `session('active_project_id')` and redirects to `projects.index`.

- [ ] **Step 1: Write the failing feature test**

Create `tests/Feature/ProjectActivationTest.php`:
```php
<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectActivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_select_project_and_it_is_stored_in_session(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['name' => 'Alpha Project', 'code' => 'PRJ-ALPHA']);

        $response = $this->actingAs($user)
            ->get(route('projects.select', $project));

        $response->assertRedirect(route('orders.index'));
        $this->assertEquals($project->id, session('active_project_id'));
    }

    public function test_user_can_clear_active_project_from_session(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();

        $response = $this->actingAs($user)
            ->withSession(['active_project_id' => $project->id])
            ->get(route('projects.clear-active'));

        $response->assertRedirect(route('projects.index'));
        $this->assertFalse(session()->has('active_project_id'));
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/ProjectActivationTest.php`  
Expected: FAIL with route not defined (`Route [projects.select] not defined`).

- [ ] **Step 3: Implement `select` and `clearActive` routes and controller methods**

In `routes/web.php`:
```php
// Projects: View Only for Back Office (Index & Show) & Selection
Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/projects/clear-active', [ProjectController::class, 'clearActive'])->name('projects.clear-active');
Route::get('/projects/{project}/select', [ProjectController::class, 'select'])->name('projects.select');
Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
```

In `app/Http/Controllers/ProjectController.php`:
```php
public function select(Project $project): RedirectResponse
{
    session(['active_project_id' => $project->id]);

    return redirect()->route('orders.index');
}

public function clearActive(): RedirectResponse
{
    session()->forget('active_project_id');

    return redirect()->route('projects.index');
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test tests/Feature/ProjectActivationTest.php`  
Expected: PASS (2 tests, 4 assertions).

- [ ] **Step 5: Commit changes**

```bash
git add tests/Feature/ProjectActivationTest.php routes/web.php app/Http/Controllers/ProjectController.php
git commit -m "feat(projects): add select and clear-active session endpoints"
```

---

### Task 2: Global View Composer & Top Navigation Redesign

**Files:**
- Create: `tests/Feature/ProjectNavigationTest.php`
- Modify: `app/Providers/AppServiceProvider.php`
- Modify: `resources/views/layouts/app.blade.php`

**Interfaces:**
- Consumes: `session('active_project_id')`, `App\Models\Project`
- Produces: `$activeProject` shared globally with `resources/views/layouts/app.blade.php`.

- [ ] **Step 1: Write the failing feature test for navigation rendering**

Create `tests/Feature/ProjectNavigationTest.php`:
```php
<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_navigation_shows_only_dashboard_projects_and_activity(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard');
        $response->assertSee('Projects');
        $response->assertSee('Activity Logs');
        $response->assertDontSee('id="active-project-pill"', false);
    }

    public function test_navigation_displays_active_project_pill_and_project_tabs_when_active(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create(['name' => 'Festive Diwali', 'code' => 'DIWALI-2026']);

        $response = $this->actingAs($admin)
            ->withSession(['active_project_id' => $project->id])
            ->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('id="active-project-pill"', false);
        $response->assertSee('Festive Diwali');
        $response->assertSee('Orders');
        $response->assertSee('Manifest');
        $response->assertSee('Fulfillment');
        $response->assertSee(route('projects.clear-active'));
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/ProjectNavigationTest.php`  
Expected: FAIL.

- [ ] **Step 3: Register View Composer in `AppServiceProvider.php`**

In `app/Providers/AppServiceProvider.php`, within `boot()`:
```php
use App\Models\Project;
use Illuminate\Support\Facades\View;

View::composer('layouts.app', function ($view) {
    $activeProjectId = session('active_project_id');
    $activeProject = null;

    if ($activeProjectId) {
        $activeProject = Project::find($activeProjectId);
        if (! $activeProject) {
            session()->forget('active_project_id');
        }
    }

    $view->with('activeProject', $activeProject);
});
```

- [ ] **Step 4: Update `resources/views/layouts/app.blade.php`**

Update the desktop `<nav class="topnav-links">` and mobile `<nav class="mobile-nav">`:
```blade
<nav class="topnav-links">
    <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
        Dashboard
    </a>
    <a class="nav-link {{ request()->routeIs('projects.*') ? 'active' : '' }}" href="{{ route('projects.index') }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/></svg>
        Projects
    </a>
    @if(auth()->user()?->isAdmin())
        <a class="nav-link {{ request()->routeIs('activity-logs.*') ? 'active' : '' }}" href="{{ route('activity-logs.index') }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></svg>
            Activity Logs
        </a>
    @endif

    {{-- Active Project Contextual Navigation --}}
    @if(isset($activeProject) && $activeProject)
        <div class="h-5 w-px bg-white/15 mx-1.5 self-center"></div>

        <div id="active-project-pill" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
            <span class="truncate max-w-[150px]" title="{{ $activeProject->name }} ({{ $activeProject->code }})">📁 {{ $activeProject->name }}</span>
            <a href="{{ route('projects.clear-active') }}" class="inline-flex items-center justify-center w-4 h-4 rounded-full hover:bg-emerald-500/40 text-emerald-200 hover:text-white transition-colors" title="Exit Project Context">✕</a>
        </div>

        <a class="nav-link {{ request()->routeIs('orders.*') ? 'active' : '' }}" href="{{ route('orders.index') }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8 12 3 3 8v8l9 5 9-5V8Z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/></svg>
            Orders
        </a>
        <a class="nav-link {{ request()->routeIs('manifest.*') ? 'active' : '' }}" href="{{ route('manifest.index') }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/></svg>
            Manifest
        </a>
        @if(auth()->user()?->isAdmin())
            <a class="nav-link {{ request()->routeIs('fulfillment.*') ? 'active' : '' }}" href="{{ route('fulfillment.show', $activeProject) }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                Fulfillment
            </a>
        @endif
    @endif
</nav>
```
Also update `mobile-nav` similarly with identical active project logic.

- [ ] **Step 5: Run test to verify it passes**

Run: `php artisan test tests/Feature/ProjectNavigationTest.php`  
Expected: PASS (2 tests, 10 assertions).

- [ ] **Step 6: Commit changes**

```bash
git add tests/Feature/ProjectNavigationTest.php app/Providers/AppServiceProvider.php resources/views/layouts/app.blade.php
git commit -m "feat(nav): implement project-scoped contextual navigation"
```

---

### Task 3: Projects Table Full-Row Clickable UX

**Files:**
- Modify: `resources/views/projects/index.blade.php`

**Interfaces:**
- Consumes: `route('projects.select', $project)`
- Produces: Clickable `<tr>` elements triggering navigation to project selection, with checkbox and dropdown propagation halted.

- [ ] **Step 1: Update `resources/views/projects/index.blade.php` table rows**

Add `clickable-project-row` class and `data-href="{{ route('projects.select', $project) }}"` to `<tr>`:
```blade
<tr class="clickable-project-row cursor-pointer transition-colors hover:bg-emerald-50/40" data-href="{{ route('projects.select', $project) }}">
    @if(auth()->user()?->isAdmin())
        <td onclick="event.stopPropagation()">
            <input type="checkbox" class="project-cb row-cb" name="ids[]" value="{{ $project->id }}" onclick="event.stopPropagation()">
        </td>
    @endif
    <td>
        <strong class="text-emerald-900 hover:underline">{{ $project->name }}</strong>
        <div class="muted" style="font-size:0.8rem; margin-top:2px;">{{ Str::limit($project->description, 60) ?: 'No description' }}</div>
    </td>
    ...
    <td style="text-align:right;" onclick="event.stopPropagation()">
        <div class="options-dropdown" style="position:relative; display:inline-block;" onclick="event.stopPropagation()">
            <button type="button" class="btn btn-icon options-trigger" onclick="toggleOptionsDropdown(event, {{ $project->id }})">
                •••
            </button>
            <div id="options-menu-{{ $project->id }}" class="dropdown-menu" onclick="event.stopPropagation()">
                <a class="dropdown-item" href="{{ route('projects.show', $project) }}">View Details</a>
                ...
            </div>
        </div>
    </td>
</tr>
```

- [ ] **Step 2: Add row click JavaScript in `resources/views/projects/index.blade.php`**

```javascript
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.clickable-project-row').forEach(function (row) {
        row.addEventListener('click', function (e) {
            // Do not navigate if user clicked an interactive control or selected text
            if (e.target.closest('input, button, a, .dropdown-menu, .options-trigger')) {
                return;
            }
            const href = row.getAttribute('data-href');
            if (href) {
                window.location.href = href;
            }
        });
    });
});
```

- [ ] **Step 3: Verify blade syntax and view rendering**

Run: `php artisan view:cache && php artisan view:clear`  
Expected: Blade templates compile with zero syntax errors.

- [ ] **Step 4: Commit changes**

```bash
git add resources/views/projects/index.blade.php
git commit -m "feat(projects): make project table rows full-width clickable buttons"
```

---

### Task 4: Orders Scoping to Active Project

**Files:**
- Create: `tests/Feature/ProjectScopedOrdersTest.php`
- Modify: `app/Repositories/Eloquent/OrderRepository.php:21-30`
- Modify: `app/Http/Controllers/OrderController.php:109-130`

**Interfaces:**
- Consumes: `session('active_project_id')`
- Produces: Orders index filtered to only orders where `orders.project_id == session('active_project_id')`.

- [ ] **Step 1: Write failing test for orders scoping**

Create `tests/Feature/ProjectScopedOrdersTest.php`:
```php
<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectScopedOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_orders_are_scoped_to_active_project(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $projectA = Project::factory()->create(['name' => 'Project Alpha']);
        $projectB = Project::factory()->create(['name' => 'Project Beta']);

        $orderA = Order::factory()->create([
            'project_id' => $projectA->id,
            'order_number' => 'ORD-AAA-001',
            'customer_name' => 'Alice in Alpha',
        ]);
        $orderB = Order::factory()->create([
            'project_id' => $projectB->id,
            'order_number' => 'ORD-BBB-002',
            'customer_name' => 'Bob in Beta',
        ]);

        $response = $this->actingAs($admin)
            ->withSession(['active_project_id' => $projectA->id])
            ->get(route('orders.index'));

        $response->assertOk();
        $response->assertSee('ORD-AAA-001');
        $response->assertDontSee('ORD-BBB-002');
    }

    public function test_all_orders_visible_when_no_active_project(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $projectA = Project::factory()->create();
        $projectB = Project::factory()->create();

        $orderA = Order::factory()->create(['project_id' => $projectA->id, 'order_number' => 'ORD-AAA-001']);
        $orderB = Order::factory()->create(['project_id' => $projectB->id, 'order_number' => 'ORD-BBB-002']);

        $response = $this->actingAs($admin)->get(route('orders.index'));

        $response->assertOk();
        $response->assertSee('ORD-AAA-001');
        $response->assertSee('ORD-BBB-002');
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/ProjectScopedOrdersTest.php`  
Expected: FAIL (Alice and Bob both appear when Project Alpha is active).

- [ ] **Step 3: Update `OrderRepository.php` to filter by `project_id`**

In `app/Repositories/Eloquent/OrderRepository.php`:
```php
return Order::query()
    ->with(['project', 'labels', 'latestShipmentLog', 'manifest'])
    ->when($filters['project_id'] ?? null, fn ($query, $pId) => $query->where('project_id', $pId))
    ->when($filters['project_name'] ?? null, fn ($query, $name) => $query->whereHas(
        'project', fn ($q) => $q->where('name', 'like', '%'.$name.'%')
    ))
```

- [ ] **Step 4: Update `OrderController.php` to pass active project to filters**

In `app/Http/Controllers/OrderController.php` in `index()`:
```php
$filters = $request->only(['project_name', 'printing_status', 'shipment_status', 'target_date_filter', 'dob_filter', 'search', 'zone', 'zones']);

if (session()->has('active_project_id')) {
    $filters['project_id'] = session('active_project_id');
} elseif ($request->filled('project_id')) {
    $filters['project_id'] = $request->input('project_id');
}
```

- [ ] **Step 5: Run test to verify it passes**

Run: `php artisan test tests/Feature/ProjectScopedOrdersTest.php`  
Expected: PASS (2 tests, 6 assertions).

- [ ] **Step 6: Commit changes**

```bash
git add tests/Feature/ProjectScopedOrdersTest.php app/Repositories/Eloquent/OrderRepository.php app/Http/Controllers/OrderController.php
git commit -m "feat(orders): scope order queries to active project session"
```

---

### Task 5: Manifest & Fulfillment Scoping to Active Project

**Files:**
- Create: `tests/Feature/ProjectScopedManifestTest.php`
- Modify: `app/Http/Controllers/ManifestController.php:48-60`

**Interfaces:**
- Consumes: `session('active_project_id')`
- Produces: Manifest listings and creation forms scoped to `session('active_project_id')`.

- [ ] **Step 1: Write failing test for manifest scoping**

Create `tests/Feature/ProjectScopedManifestTest.php`:
```php
<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Manifest;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectScopedManifestTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifests_are_scoped_to_active_project(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $projectA = Project::factory()->create(['name' => 'Project A']);
        $projectB = Project::factory()->create(['name' => 'Project B']);

        $manifestA = Manifest::create([
            'project_id' => $projectA->id,
            'pickup_location' => 'Main Warehouse',
            'courier_name' => 'Blue Dart',
            'manager_name' => 'John',
            'created_by' => $admin->id,
            'status' => 'draft',
        ]);

        $manifestB = Manifest::create([
            'project_id' => $projectB->id,
            'pickup_location' => 'Main Warehouse',
            'courier_name' => 'Shree Maruti',
            'manager_name' => 'Dave',
            'created_by' => $admin->id,
            'status' => 'draft',
        ]);

        $response = $this->actingAs($admin)
            ->withSession(['active_project_id' => $projectA->id])
            ->get(route('manifest.index'));

        $response->assertOk();
        $response->assertSee($manifestA->formatted_id);
        $response->assertDontSee($manifestB->formatted_id);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/ProjectScopedManifestTest.php`  
Expected: FAIL.

- [ ] **Step 3: Update `ManifestController::index` to scope by `active_project_id`**

In `app/Http/Controllers/ManifestController.php`:
```php
$activeProjectId = session('active_project_id') ?: $request->input('project_id');

$baseQuery = Manifest::query()
    ->with(['project', 'creator', 'items.order'])
    ->withCount('items')
    ->when($activeProjectId, fn ($q) => $q->where('project_id', $activeProjectId))
    ...
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test tests/Feature/ProjectScopedManifestTest.php`  
Expected: PASS (1 test, 3 assertions).

- [ ] **Step 5: Commit changes**

```bash
git add tests/Feature/ProjectScopedManifestTest.php app/Http/Controllers/ManifestController.php
git commit -m "feat(manifest): scope manifest queries to active project session"
```

---

### Task 6: Comprehensive Regression & Verification Suite

**Files:**
- Create: `tests/Feature/ProjectWorkflowIntegrationTest.php`

**Interfaces:**
- Consumes: Complete navigation and data scoping workflow
- Produces: Verified end-to-end user story without regressions.

- [ ] **Step 1: Write comprehensive workflow integration test**

Create `tests/Feature/ProjectWorkflowIntegrationTest.php`:
```php
<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectWorkflowIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_project_scoped_ui_workflow(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $project1 = Project::factory()->create(['name' => 'Corporate Gift Desk']);
        $project2 = Project::factory()->create(['name' => 'Retail Hampers']);

        Order::factory()->create(['project_id' => $project1->id, 'order_number' => 'ORD-CGD-101']);
        Order::factory()->create(['project_id' => $project2->id, 'order_number' => 'ORD-RET-202']);

        // 1. Visit dashboard without active project
        $dashRes = $this->actingAs($admin)->get(route('dashboard'));
        $dashRes->assertOk();
        $dashRes->assertDontSee('id="active-project-pill"', false);

        // 2. Select project 1
        $selectRes = $this->actingAs($admin)->get(route('projects.select', $project1));
        $selectRes->assertRedirect(route('orders.index'));

        // 3. Visit orders - should show only project 1 orders
        $ordersRes = $this->actingAs($admin)
            ->withSession(['active_project_id' => $project1->id])
            ->get(route('orders.index'));
        $ordersRes->assertOk();
        $ordersRes->assertSee('ORD-CGD-101');
        $ordersRes->assertDontSee('ORD-RET-202');
        $ordersRes->assertSee('Corporate Gift Desk');

        // 4. Clear active project
        $clearRes = $this->actingAs($admin)
            ->withSession(['active_project_id' => $project1->id])
            ->get(route('projects.clear-active'));
        $clearRes->assertRedirect(route('projects.index'));

        // 5. Visit orders again without active project
        $ordersAllRes = $this->actingAs($admin)->get(route('orders.index'));
        $ordersAllRes->assertOk();
        $ordersAllRes->assertSee('ORD-CGD-101');
        $ordersAllRes->assertSee('ORD-RET-202');
    }
}
```

- [ ] **Step 2: Run workflow integration test**

Run: `php artisan test tests/Feature/ProjectWorkflowIntegrationTest.php`  
Expected: PASS.

- [ ] **Step 3: Run full test suite for regression check**

Run: `php artisan test`  
Expected: All tests pass with 0 errors/failures.

- [ ] **Step 4: Commit changes**

```bash
git add tests/Feature/ProjectWorkflowIntegrationTest.php
git commit -m "test: add comprehensive project workflow integration test"
```

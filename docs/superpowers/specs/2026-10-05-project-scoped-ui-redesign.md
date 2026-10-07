# Project-Scoped UI Redesign Specification

**Date:** 2026-10-05  
**Topic:** Project-Scoped UI Navigation & Data Isolation Flow  
**Status:** Approved  

---

## 1. Overview
This redesign streamlines the top-level navigation and establishes a project-first workflow across the application:
1. **Global Landing Experience:**
   - Landing page is the main Dashboard.
   - Primary navbar is minimal: **Dashboard**, **Projects**, and **Activity Logs** (Admin only).
2. **Project Table Interaction:**
   - On the Projects index page (`/projects`), each table row behaves as a full clickable row. Clicking anywhere on a project row immediately opens that project and navigates to its Orders.
   - Checkboxes (for bulk delete) and the action dropdown menu (`•••`) retain isolated click handling without triggering row navigation.
3. **Active Project Scoped Navigation:**
   - Once a project is opened, it is stored in session (`active_project_id`).
   - The top navbar dynamically reveals an Active Project indicator (with name/code and an `✕ Exit` button) and contextual project links: **Orders**, **Manifest**, and **Fulfillment** (Admin only).
   - All data on the Orders, Manifest, and Fulfillment pages are strictly scoped to the currently active project.
   - The user can switch to another project at any time from the Projects table or click `✕` to clear the active project context.

---

## 2. Architecture & State Management

### 2.1 Active Project State
- **Session Key:** `active_project_id` (integer | null).
- **Global View Sharing:**
  A view composer or helper shared with `layouts.app` resolves `$activeProject` if `session('active_project_id')` is set in the session:
  ```php
  $activeProject = session()->has('active_project_id') 
      ? \App\Models\Project::find(session('active_project_id')) 
      : null;
  ```
  If the project does not exist (e.g. deleted), `active_project_id` is automatically forgotten.

### 2.2 Routes & Endpoints
- `GET /projects/{project}/select`:
  - Controller: `ProjectController@select`
  - Logic: Validates project exists, sets `session(['active_project_id' => $project->id])`, and redirects to `route('orders.index')`.
- `GET /projects/clear-active`:
  - Controller: `ProjectController@clearActive`
  - Logic: Forgets `active_project_id` from session, redirects back or to `route('projects.index')`.

---

## 3. UI Component Specifications

### 3.1 Top Navigation (`resources/views/layouts/app.blade.php`)
- **Default (No Active Project):**
  - **Brand Logo:** Links to `/dashboard`
  - **Links:**
    - `Dashboard` (`route('dashboard')`)
    - `Projects` (`route('projects.index')`)
    - `Activity Logs` (`route('activity-logs.index')`, visible to Admin only)
  - **Profile Menu:** Right-aligned (Edit Profile, Users, Courier Settings, Logout)
- **When Active Project Exists:**
  - **Active Project Badge:**
    - Visual badge in topnav: `📁 [Project Name]` with an `✕` exit button.
    - Title tooltip showing project code and client name.
    - Clicking `✕` hits `route('projects.clear-active')`.
  - **Contextual Links:**
    - `Orders` (`route('orders.index')`)
    - `Manifest` (`route('manifest.index')`)
    - `Fulfillment` (`route('fulfillment.show', $activeProject)`, visible to Admin only)
- **Mobile Navigation:**
  - Mirrors the desktop items conditionally, with clear indentation or grouping for project-specific tabs when active.

### 3.2 Projects Table (`resources/views/projects/index.blade.php`)
- **Row Clickability:**
  - `tbody tr`: Styled with `cursor-pointer transition-colors hover:bg-slate-50`.
  - Has attribute `data-project-select-url="{{ route('projects.select', $project) }}"`.
  - Clicking any cell navigates `window.location.href` to the select URL.
- **Event Delegation & Propagation:**
  - Checkboxes (`.project-cb`, `input[type="checkbox"]`): `onclick="event.stopPropagation()"`
  - Options trigger (`.options-trigger`) and dropdown (`.dropdown-menu`): `onclick="event.stopPropagation()"`
  - Action buttons (`View Details`, `Edit Project`, `Delete Project`): `onclick="event.stopPropagation()"`
  - Text selection / double click prevented from firing unwanted navigation.

---

## 4. Data Scoping Specifications

### 4.1 Orders Scoping
- **`OrderController::index`**:
  - When `active_project_id` is in session (or `project_id` in request), force-applies `project_id` to `$filters`.
  - Orders table displays orders belonging to the active project.
  - Search and filter queries within this page retain the `project_id` constraint.
  - Orders count, stats, and download sample remain consistent with the active project.
- **`OrderRepository::search`**:
  - Adds filter:
    ```php
    ->when($filters['project_id'] ?? null, function ($query, $projectId) {
        $query->where('project_id', $projectId);
    })
    ```
- **Order Creation & Import (`OrderController::create`, `OrderController::import`)**:
  - When active project is set, default project dropdown to the active project.

### 4.2 Manifest Scoping
- **`ManifestController::index`**:
  - When `active_project_id` is in session, filters manifests:
    ```php
    ->when(session('active_project_id'), fn ($q, $pId) => $q->where('project_id', $pId))
    ```
  - Only manifests belonging to this project appear in the table.
- **`ManifestController::create` & Scan**:
  - New manifest creation and scan validation automatically scopes orders to the active project.

### 4.3 Fulfillment Scoping
- **`FulfillmentController`**:
  - The navbar link goes directly to `route('fulfillment.show', $activeProject)`.
  - Shows requirements, procurement logs, and progress for the opened project.

---

## 5. Backward Compatibility & Error Handling
- **No Active Project fallback:**
  - If a user navigates directly to `/orders` or `/manifest` without an active project selected, it displays all records (standard fallback) or gently reminds the user to select a project.
  - Automated tests and existing direct API calls continue to pass without regression.
- **Project Deleted / Invalidated:**
  - If a project stored in session is deleted or invalidated, the system gracefully clears the session key and redirects to `/projects`.

---

## 6. Verification & Testing Plan
1. **Automated Unit & Feature Tests:**
   - Test `projects.select` sets session and redirects to `/orders`.
   - Test `projects.clear-active` clears session and redirects.
   - Test `orders.index` filters by active project when session is present.
   - Test `manifest.index` filters by active project when session is present.
   - Run existing test suite (`php artisan test`) to ensure zero regressions.
2. **Manual & Browser Verification:**
   - Visit `/dashboard` -> Verify topnav shows only Dashboard, Projects, Activity (Admin).
   - Visit `/projects` -> Verify row click opens Orders page.
   - Checkbox click does not navigate to orders; three-dots menu does not navigate to orders.
   - Verify active project badge appears with `✕` exit button in navbar.
   - Verify Orders, Manifest, and Fulfillment tabs are visible and only show data for the selected project.
   - Click `✕` exit button -> Verify active project is cleared, user returns to Projects table, and navbar returns to minimal state.

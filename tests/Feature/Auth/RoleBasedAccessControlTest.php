<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\Manifest;
use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class RoleBasedAccessControlTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $backOffice;
    private Project $project;
    private Order $order;
    private Manifest $manifest;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_ADMIN,
        ]);

        $this->backOffice = User::query()->create([
            'name' => 'Back Office User',
            'email' => 'backoffice@example.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_BACK_OFFICE,
        ]);

        $this->project = Project::query()->create([
            'name' => 'Test Project',
            'code' => 'PRJ-TEST-001',
            'client_name' => 'Test Client',
            'status' => 'active',
        ]);

        $this->order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-1001',
            'order_date' => now()->toDateString(),
            'customer_name' => 'Test Customer',
            'customer_email' => 'customer@example.com',
            'customer_phone' => '9876543210',
            'address_line1' => '123 Main St',
            'city' => 'Mumbai',
            'pincode' => '400001',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'amount' => 500.00,
        ]);

        $this->manifest = Manifest::query()->create([
            'courier_name' => 'Blue Dart',
            'status' => 'open',
            'total_orders' => 1,
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_admin_has_access_to_all_modules(): void
    {
        // Dashboard
        $this->actingAs($this->admin)->get(route('dashboard'))->assertOk();

        // Projects
        $this->actingAs($this->admin)->get(route('projects.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('projects.show', $this->project))->assertOk();
        $this->actingAs($this->admin)->get(route('projects.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('projects.edit', $this->project))->assertOk();

        // Orders
        $this->actingAs($this->admin)->get(route('orders.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('orders.show', $this->order))->assertOk();
        $this->actingAs($this->admin)->get(route('orders.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('orders.edit', $this->order))->assertOk();

        // Manifest
        $this->actingAs($this->admin)->get(route('manifest.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('manifest.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('manifest.show', $this->manifest))->assertOk();

        // Shipments
        $this->actingAs($this->admin)->get(route('shipments.index'))->assertRedirect(route('orders.index'));

        // Admin-only modules
        $this->actingAs($this->admin)->get(route('profile.edit'))->assertOk();
        $this->actingAs($this->admin)->get(route('warehouses.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('activity-logs.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('users.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('courier-settings.edit'))->assertOk();
        $this->actingAs($this->admin)->get(route('fulfillment.index'))->assertOk();
    }

    public function test_back_office_can_access_allowed_modules(): void
    {
        // Dashboard view
        $this->actingAs($this->backOffice)->get(route('dashboard'))->assertOk();

        // Projects view only
        $this->actingAs($this->backOffice)->get(route('projects.index'))->assertOk();
        $this->actingAs($this->backOffice)->get(route('projects.show', $this->project))->assertOk();

        // Orders view and shipment routes
        $this->actingAs($this->backOffice)->get(route('orders.index'))->assertOk();
        $this->actingAs($this->backOffice)->get(route('orders.show', $this->order))->assertOk();
        $this->actingAs($this->backOffice)->get(route('orders.shipment.form', $this->order))->assertOk();
        $this->actingAs($this->backOffice)->get(route('shipments.index'))->assertRedirect(route('orders.index'));

        // Manifest all
        $this->actingAs($this->backOffice)->get(route('manifest.index'))->assertOk();
        $this->actingAs($this->backOffice)->get(route('manifest.create'))->assertOk();
        $this->actingAs($this->backOffice)->get(route('manifest.show', $this->manifest))->assertOk();
    }

    public function test_back_office_is_forbidden_from_admin_modules(): void
    {
        // Profile Edit
        $this->actingAs($this->backOffice)->get(route('profile.edit'))->assertForbidden();

        // Warehouses
        $this->actingAs($this->backOffice)->get(route('warehouses.index'))->assertForbidden();

        // Activity Logs
        $this->actingAs($this->backOffice)->get(route('activity-logs.index'))->assertForbidden();

        // User Management
        $this->actingAs($this->backOffice)->get(route('users.index'))->assertForbidden();
        $this->actingAs($this->backOffice)->get(route('users.create'))->assertForbidden();

        // Courier Settings
        $this->actingAs($this->backOffice)->get(route('courier-settings.edit'))->assertForbidden();

        // Fulfillment
        $this->actingAs($this->backOffice)->get(route('fulfillment.index'))->assertForbidden();
        $this->actingAs($this->backOffice)->get(route('fulfillment.show', $this->project))->assertForbidden();
    }

    public function test_back_office_is_forbidden_from_project_modifications(): void
    {
        // Project create / store
        $this->actingAs($this->backOffice)->get(route('projects.create'))->assertForbidden();
        $this->actingAs($this->backOffice)->post(route('projects.store'), [
            'name' => 'Forbidden Project',
            'code' => 'PRJ-FORBID',
            'status' => 'active',
        ])->assertForbidden();

        // Project edit / update
        $this->actingAs($this->backOffice)->get(route('projects.edit', $this->project))->assertForbidden();
        $this->actingAs($this->backOffice)->put(route('projects.update', $this->project), [
            'name' => 'Updated Project',
            'code' => $this->project->code,
            'status' => 'active',
        ])->assertForbidden();

        // Project delete / bulk delete
        $this->actingAs($this->backOffice)->delete(route('projects.destroy', $this->project))->assertForbidden();
        $this->actingAs($this->backOffice)->post(route('projects.bulk-delete'), [
            'ids' => [$this->project->id],
        ])->assertForbidden();
    }

    public function test_back_office_is_forbidden_from_order_crud_and_deletion(): void
    {
        // Order create / store
        $this->actingAs($this->backOffice)->get(route('orders.create'))->assertForbidden();
        $this->actingAs($this->backOffice)->post(route('orders.store'), [
            'project_id' => $this->project->id,
            'order_number' => 'ORD-FORBID',
            'customer_name' => 'Customer',
            'customer_phone' => '9876543210',
            'address_line1' => 'Address',
            'city' => 'City',
            'pincode' => '400001',
        ])->assertForbidden();

        // Order edit / update
        $this->actingAs($this->backOffice)->get(route('orders.edit', $this->order))->assertForbidden();
        $this->actingAs($this->backOffice)->put(route('orders.update', $this->order), [
            'customer_name' => 'New Name',
        ])->assertForbidden();

        // Order delete
        $this->actingAs($this->backOffice)->delete(route('orders.destroy', $this->order))->assertForbidden();

        // Order bulk delete
        $this->actingAs($this->backOffice)->post(route('orders.bulk-delete'), [
            'ids' => [$this->order->id],
        ])->assertForbidden();

        // Order bulkAction with delete action
        $this->actingAs($this->backOffice)->post(route('orders.bulk-action'), [
            'ids' => [$this->order->id],
            'bulk_action' => 'delete',
        ])->assertForbidden();
    }

    public function test_navigation_and_ui_elements_render_differently_per_role(): void
    {
        $project = \App\Models\Project::factory()->create();

        // Admin layout rendering (global context)
        $adminRespGlobal = $this->actingAs($this->admin)->get(route('dashboard'));
        $adminRespGlobal->assertOk();
        $adminRespGlobal->assertSee('Activity Logs');
        $adminRespGlobal->assertSee('Courier Settings');
        $adminRespGlobal->assertSee('Users');
        $adminRespGlobal->assertSee('Admin');
        $adminRespGlobal->assertSee('New Order');
        $adminRespGlobal->assertSee('New Project');

        // Admin layout rendering (with active project to verify project-scoped elements)
        $adminRespProject = $this->actingAs($this->admin)
            ->withSession(['active_project_id' => $project->id])
            ->get(route('dashboard'));
        $adminRespProject->assertOk();
        $adminRespProject->assertSee('Fulfillment');

        // Back office layout rendering
        $boResp = $this->actingAs($this->backOffice)->get(route('dashboard'));
        $boResp->assertOk();
        $boResp->assertDontSee('href="'.route('fulfillment.index').'"', false);
        $boResp->assertDontSee('href="'.route('activity-logs.index').'"', false);
        $boResp->assertDontSee('href="'.route('courier-settings.edit').'"', false);
        $boResp->assertDontSee('href="'.route('users.index').'"', false);
        $boResp->assertDontSee('href="'.route('profile.edit').'"', false);
        $boResp->assertDontSee('New Order');
        $boResp->assertDontSee('New Project');
        $boResp->assertSee('Back Office');
        $boResp->assertSee('Logout');

        // Projects page for back office
        $projResp = $this->actingAs($this->backOffice)->get(route('projects.index'));
        $projResp->assertOk();
        $projResp->assertDontSee('Create Project');
        $projResp->assertDontSee('id="bulk-bar"', false);

        // Orders page for back office
        $orderResp = $this->actingAs($this->backOffice)->get(route('orders.index'));
        $orderResp->assertOk();
        $orderResp->assertDontSee('Create Order');
        $orderResp->assertDontSee('Import Orders');
        $orderResp->assertDontSee('id="bulk-delete-btn"', false);

        // Orders page for admin
        $adminOrderResp = $this->actingAs($this->admin)->get(route('orders.index'));
        $adminOrderResp->assertOk();
        $adminOrderResp->assertSee('Create Order');
        $adminOrderResp->assertSee('Import Orders');
        $adminOrderResp->assertSee('id="bulk-delete-btn"', false);
    }

    public function test_back_office_can_see_warehouses_and_persisted_filters_when_navigating_orders(): void
    {
        // 1. Create a warehouse by Admin
        $warehouse = \App\Models\Warehouse::query()->create([
            'warehouse_id' => 'WH-PUNE-01',
            'name' => 'Main Pune Facility',
            'address_title' => 'Pune Central Hub',
            'phone' => 9876543210,
            'email' => 'pune@plantsguru.com',
            'address_line_one' => 'Gat 123, Hadapsar',
            'pin_code' => 412201,
            'is_default' => true,
            'user_id' => $this->admin->id,
        ]);

        // 2. Back office loads orders index with a filter (e.g. project_name)
        $filterUrl = route('orders.index', ['project_name' => $this->project->name]);
        $response = $this->actingAs($this->backOffice)->get($filterUrl);

        $response->assertOk();
        // Back office can see the warehouse in the dropdown
        $response->assertSee('Pune Central Hub');
        $response->assertSee('WH-PUNE-01');

        // Session retains filter URL
        $this->assertEquals($filterUrl, session('orders_last_url'));

        // 3. Back office views order details
        $showResponse = $this->actingAs($this->backOffice)->get(route('orders.show', [$this->order, 'from' => 'orders']));
        $showResponse->assertOk();

        // The Back to Orders button points back to the filtered URL
        $showResponse->assertSee($filterUrl, false);
    }
}

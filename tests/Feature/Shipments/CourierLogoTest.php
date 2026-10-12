<?php

declare(strict_types=1);

namespace Tests\Feature\Shipments;

use App\Models\Order;
use App\Models\Project;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class CourierLogoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->createAdminUser();

        $this->project = Project::create([
            'name' => 'Logo Test Project',
            'code' => 'LTP-01',
            'client_name' => 'Plantsguru Client',
            'status' => 'active',
        ]);
    }

    public function test_it_allows_uploading_and_removing_courier_logo(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->get(route('courier-settings.edit'));

        $json = Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true);
        $bluedart = collect($partners)->firstWhere('name', 'Bluedart');

        $fakeLogo = UploadedFile::fake()->image('bluedart_logo.png', 200, 100);

        $response = $this->actingAs($this->admin)->put(route('courier-settings.update', $bluedart['id']), [
            'active_environment' => 'production',
            'is_active' => '1',
            'logo' => $fakeLogo,
            'production' => $bluedart['production'],
            'test' => $bluedart['test'],
        ]);

        $response->assertRedirect(route('courier-settings.edit'));
        $response->assertSessionHas('status', 'partner-updated');

        $updatedPartners = json_decode(Setting::getValue('courier_partners', '[]'), true);
        $updatedBluedart = collect($updatedPartners)->firstWhere('name', 'Bluedart');

        $this->assertNotNull($updatedBluedart['logo_path']);
        $this->assertStringContainsString('courier-logos/', $updatedBluedart['logo_path']);

        Storage::disk('public')->assertExists($updatedBluedart['logo_path']);

        // Now test removing the logo
        $removeResponse = $this->actingAs($this->admin)->put(route('courier-settings.update', $bluedart['id']), [
            'active_environment' => 'production',
            'is_active' => '1',
            'remove_logo' => '1',
            'production' => $bluedart['production'],
            'test' => $bluedart['test'],
        ]);

        $removeResponse->assertRedirect(route('courier-settings.edit'));

        $clearedPartners = json_decode(Setting::getValue('courier_partners', '[]'), true);
        $clearedBluedart = collect($clearedPartners)->firstWhere('name', 'Bluedart');
        $this->assertNull($clearedBluedart['logo_path']);
    }

    public function test_label_sheet_renders_courier_logo_when_available(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->get(route('courier-settings.edit'));
        $json = Setting::getValue('courier_partners', '[]');
        $partners = json_decode($json, true);

        // Upload logo for Shree Maruti
        $maruti = collect($partners)->firstWhere('name', 'Shree Maruti');
        $fakeLogo = UploadedFile::fake()->image('maruti_logo.png', 150, 60);

        $this->actingAs($this->admin)->put(route('courier-settings.update', $maruti['id']), [
            'active_environment' => 'production',
            'is_active' => '1',
            'logo' => $fakeLogo,
            'production' => $maruti['production'],
            'test' => $maruti['test'],
        ]);

        $order = Order::create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-LOGO-01',
            'order_date' => now()->toDateString(),
            'customer_name' => 'John Doe',
            'shipping_address' => '123 Green Street, Pune',
            'pincode' => '411001',
            'courier_name' => 'Shree Maruti',
            'awb_number' => 'MRTI123456789',
            'status' => 'processing',
            'shipment_status' => 'booked',
            'printing_status' => 'downloaded',
        ]);

        $response = $this->actingAs($this->admin)->post(route('orders.bulk-label-sheet'), [
            'ids' => [$order->id],
            'mode' => 'print_labels',
        ]);

        $response->assertOk();
        $response->assertViewIs('labels.sheet');
        $response->assertSee('alt="Shree Maruti"', false);
    }

    public function test_label_sheet_falls_back_to_plantsguru_when_no_logo(): void
    {
        $order = Order::create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-NOLOGO-01',
            'order_date' => now()->toDateString(),
            'customer_name' => 'Jane Doe',
            'shipping_address' => '456 Flora Way, Mumbai',
            'pincode' => '400001',
            'courier_name' => 'Courier',
            'status' => 'pending',
            'printing_status' => 'downloaded',
        ]);

        $response = $this->actingAs($this->admin)->post(route('orders.bulk-label-sheet'), [
            'ids' => [$order->id],
            'mode' => 'print_labels',
        ]);

        $response->assertOk();
        $response->assertViewIs('labels.sheet');
        $response->assertSee('Plantsguru');
    }
}

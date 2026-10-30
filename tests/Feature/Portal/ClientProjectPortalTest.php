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

    public function test_client_can_login_with_client_id_only(): void
    {
        $project = Project::query()->create([
            'name' => 'Client ID Test Project',
            'code' => 'PRJ-CLI-LOGIN',
            'client_name' => 'Wipro',
            'status' => 'in_progress',
        ]);
        $creds = $project->generateClientCredentials();

        // Visit login page
        $this->get(route('portal.login'))->assertOk();

        // Submit login with Client ID only (no passcode required)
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

        // Directly opening the link without client_id redirects to login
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

        // Failed login with invalid client ID
        $response = $this->from(route('portal.login'))->post(route('portal.login.submit'), [
            'client_id' => 'PG-PRJ9999',
        ]);

        $response->assertRedirect(route('portal.login'));
        $response->assertSessionHasErrors('client_id');

        $errorMessage = session('errors')->first('client_id');
        $this->assertStringNotContainsString($creds['token'], $errorMessage);

        // Rendered login page after redirect does not contain project token
        $loginPage = $this->get(route('portal.login'));
        $loginPage->assertDontSee($creds['token']);

        // Failed login with completed project ID
        $project->update(['status' => 'completed']);
        $responseCompleted = $this->from(route('portal.login'))->post(route('portal.login.submit'), [
            'client_id' => $creds['client_id'],
        ]);

        $responseCompleted->assertRedirect(route('portal.login'));
        $responseCompleted->assertSessionHasErrors('client_id');
        $this->assertStringNotContainsString($creds['token'], session('errors')->first('client_id'));

        $loginPageCompleted = $this->get(route('portal.login'));
        $loginPageCompleted->assertDontSee($creds['token']);
    }

    public function test_client_portal_page_renders_after_entering_client_id(): void
    {
        $project = Project::query()->create([
            'name' => 'Diwali Corporate Gift',
            'code' => 'PRJ-DIWALI',
            'client_name' => 'Tata Consultancy Services',
            'status' => 'in_progress',
        ]);
        $creds = $project->generateClientCredentials();

        Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-001',
            'customer_name' => 'Alice',
            'city' => 'Mumbai',
            'shipment_status' => 'delivered',
            'awb_number' => 'BD-123456',
            'courier_name' => 'Blue Dart',
            'status' => 'confirmed',
            'order_date' => now(),
        ]);

        // Login with Client ID
        $this->post(route('portal.login.submit'), [
            'client_id' => $creds['client_id'],
        ])->assertRedirect(route('portal.project.show', $creds['token']));

        $response = $this->get(route('portal.project.show', $creds['token']));

        $response->assertOk();
        $response->assertSee('Diwali Corporate Gift');
        $response->assertSee('Tata Consultancy Services');
        $response->assertSee('S.No');
        $response->assertSee('projectStatusChart');
        $response->assertSee('Delivered');
        $response->assertSee('100%');
        $response->assertSee('BD-123456');
        $response->assertSee('Mumbai');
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

        // Login via POST increments access count to 1
        $this->post(route('portal.login.submit'), [
            'client_id' => $creds['client_id'],
        ])->assertRedirect(route('portal.project.show', $creds['token']));

        $this->assertEquals(1, $project->fresh()->today_views_count);

        // Refreshing the page 5 times within active session does NOT increment access count
        for ($i = 0; $i < 5; $i++) {
            $this->get(route('portal.project.show', $creds['token']))->assertOk();
        }

        $this->assertEquals(1, $project->fresh()->today_views_count, 'Access count must not increase on page refresh');
    }

    public function test_portal_session_expires_after_30_minutes_requiring_re_login(): void
    {
        Carbon::setTestNow('2026-10-28 10:00:00');

        $project = Project::query()->create([
            'name' => 'Session Timeout Project',
            'code' => 'PRJ-TIMEOUT',
            'client_name' => 'Mahindra',
            'status' => 'in_progress',
            'daily_access_limit' => 10,
        ]);
        $creds = $project->generateClientCredentials(dailyLimit: 10);

        // Client logs in
        $this->post(route('portal.login.submit'), [
            'client_id' => $creds['client_id'],
        ])->assertRedirect(route('portal.project.show', $creds['token']));

        $this->assertEquals(1, $project->fresh()->today_views_count);

        // 25 minutes later, session is still valid
        Carbon::setTestNow('2026-10-28 10:25:00');
        $this->get(route('portal.project.show', $creds['token']))->assertOk();
        $this->assertEquals(1, $project->fresh()->today_views_count);

        // 31 minutes after login (exceeding 30 min limit), session expires cleanly without error alert
        Carbon::setTestNow('2026-10-28 10:31:00');
        $response = $this->get(route('portal.project.show', $creds['token']));
        $response->assertRedirect(route('portal.login'));
        $response->assertSessionMissing('errors');

        // Re-login after expiration increments the access count by 1
        $this->post(route('portal.login.submit'), [
            'client_id' => $creds['client_id'],
        ])->assertRedirect(route('portal.project.show', $creds['token']));

        $this->assertEquals(2, $project->fresh()->today_views_count);

        Carbon::setTestNow();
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

        // 10 logins succeed
        for ($i = 1; $i <= 10; $i++) {
            $this->post(route('portal.login.submit'), [
                'client_id' => $creds['client_id'],
            ])->assertRedirect(route('portal.project.show', $creds['token']));
            $this->assertEquals($i, $project->fresh()->today_views_count);
        }

        // 11th login returns 429 rate limited view
        $response = $this->post(route('portal.login.submit'), [
            'client_id' => $creds['client_id'],
        ]);
        $response->assertStatus(429);
        $response->assertSee('Daily Access Limit Reached');
    }

    public function test_portal_shows_expired_when_project_is_completed(): void
    {
        $project = Project::query()->create([
            'name' => 'Completed Project',
            'code' => 'PRJ-DONE',
            'client_name' => 'HCL',
            'status' => 'completed',
        ]);
        $creds = $project->generateClientCredentials();

        $response = $this->get(route('portal.project.show', $creds['token']));
        $response->assertStatus(403);
        $response->assertSee('Access Expired');
    }

    public function test_client_can_download_filtered_csv_report(): void
    {
        $project = Project::query()->create([
            'name' => 'Export Project',
            'code' => 'PRJ-EXP',
            'client_name' => 'Reliance',
            'status' => 'in_progress',
        ]);
        $creds = $project->generateClientCredentials();

        Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-EXP-1',
            'customer_name' => 'Ramesh',
            'city' => 'Bengaluru',
            'pincode' => '560001',
            'shipment_status' => 'in_transit',
            'awb_number' => '26010200094360',
            'courier_name' => 'Shree Maruti',
            'status' => 'confirmed',
            'order_date' => now(),
        ]);

        Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-EXP-2',
            'customer_name' => 'Suresh',
            'city' => 'Pune',
            'pincode' => '421201',
            'shipment_status' => 'not_booked',
            'status' => 'confirmed',
            'order_date' => now(),
        ]);

        $this->withSession([
            'portal_authenticated_project_id' => $project->id,
            'portal_authenticated_at' => now()->timestamp,
        ]);

        $response = $this->get(route('portal.project.export', [
            'token' => $creds['token'],
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();

        // Check new column headers
        $this->assertStringContainsString('Serial No', $csv);
        $this->assertStringContainsString('Destination', $csv);
        $this->assertStringNotContainsString('Order ID', $csv);
        $this->assertStringNotContainsString('Dispatched Date', $csv);
        $this->assertStringNotContainsString('Delivery Date', $csv);

        // Check merged city + comma + pincode cell
        $this->assertStringContainsString('Bengaluru, 560001', $csv);
        $this->assertStringContainsString('Pune, 421201', $csv);

        // Check status labels: in_transit -> On The Way, not_booked -> Pending
        $this->assertStringContainsString('On The Way', $csv);
        $this->assertStringContainsString('Pending', $csv);

        // Check long numeric AWB is formatted to prevent scientific notation in Excel
        $this->assertStringContainsString('26010200094360', $csv);
        $this->assertStringContainsString('="', $csv);
        // Ensure no garbled characters
        $this->assertStringNotContainsString('‚Äî', $csv);
        $this->assertStringNotContainsString(',Äî', $csv);
    }

    public function test_shipping_status_boxes_consolidated_into_four_categories_with_percentage_and_count(): void
    {
        $project = Project::query()->create([
            'name' => 'Consolidated Status Project',
            'code' => 'PRJ-CONSOL',
            'client_name' => 'Infosys',
            'status' => 'in_progress',
        ]);
        $creds = $project->generateClientCredentials();

        // 1 not booked (Pending)
        Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-C-1',
            'customer_name' => 'Alice',
            'city' => 'Delhi',
            'shipment_status' => 'not_booked',
            'status' => 'confirmed',
            'order_date' => now(),
        ]);
        // 1 booked (Ready For Pick Up)
        Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-C-2',
            'customer_name' => 'Bob',
            'city' => 'Pune',
            'shipment_status' => 'booked',
            'status' => 'confirmed',
            'order_date' => now(),
        ]);
        // 1 manifested (On The Way)
        Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-C-3',
            'customer_name' => 'Charlie',
            'city' => 'Mumbai',
            'shipment_status' => 'manifested',
            'status' => 'confirmed',
            'order_date' => now(),
        ]);
        // 1 in_transit (On The Way)
        Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-C-4',
            'customer_name' => 'Diana',
            'city' => 'Chennai',
            'shipment_status' => 'in_transit',
            'status' => 'confirmed',
            'order_date' => now(),
        ]);
        // 1 delivered (Delivered)
        Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-C-5',
            'customer_name' => 'Evan',
            'city' => 'Kolkata',
            'shipment_status' => 'delivered',
            'status' => 'confirmed',
            'order_date' => now(),
        ]);
        // 1 rto (RTO)
        Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-C-6',
            'customer_name' => 'Fiona',
            'city' => 'Jaipur',
            'shipment_status' => 'rto',
            'status' => 'confirmed',
            'order_date' => now(),
        ]);

        $this->withSession([
            'portal_authenticated_project_id' => $project->id,
            'portal_authenticated_at' => now()->timestamp,
        ]);

        $response = $this->get(route('portal.project.show', $creds['token']));

        $response->assertOk();
        $response->assertSee('Pending');
        $response->assertSee('Ready For Pick Up');
        $response->assertSee('On The Way');
        $response->assertSee('Delivered');
        $response->assertSee('RTO');
        $response->assertSeeText('33.3%'); // On The Way (2 out of 6)
        $response->assertSeeText('16.7%'); // Pending, Ready For Pick Up, Delivered, RTO (1 out of 6)
        $response->assertSeeText('2 orders');
        $response->assertSeeText('1 order');
        $response->assertDontSee('of total');
    }

    public function test_ready_for_pickup_card_is_omitted_when_zero_and_responsive_column_classes_exist(): void
    {
        $project = Project::query()->create([
            'name' => 'Zero Booked Project',
            'code' => 'PRJ-ZERO-BOOKED',
            'client_name' => 'Acme',
            'status' => 'in_progress',
        ]);
        $creds = $project->generateClientCredentials();

        // Create 1 delivered order, 0 booked orders
        Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-Z-1',
            'customer_name' => 'Jane Doe',
            'city' => 'Delhi',
            'shipment_status' => 'delivered',
            'status' => 'confirmed',
            'order_date' => now(),
        ]);

        $this->withSession([
            'portal_authenticated_project_id' => $project->id,
            'portal_authenticated_at' => now()->timestamp,
        ]);

        $response = $this->get(route('portal.project.show', $creds['token']));

        $response->assertOk();
        // Since booked count is 0, Ready For Pick Up card must be dynamically omitted
        $response->assertDontSee('Ready For Pick Up');
        $response->assertSee('Pending');
        $response->assertSee('On The Way');
        $response->assertSee('Delivered');
        $response->assertSee('RTO');

        // Verify column classes and table-card
        $response->assertSee('col-sno');
        $response->assertSee('table-card');
        $response->assertSee('Status');
        $response->assertSee('Courier');
    }
}

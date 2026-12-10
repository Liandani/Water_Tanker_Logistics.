<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Customer;
use App\Models\DeliveryLocation;
use App\Models\Driver;
use App\Models\Order;
use App\Models\TariffScheme;
use App\Models\TariffSetting;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LogisticsImprovementsTest extends TestCase
{
    use RefreshDatabase;

    private function fakePng(string $name): UploadedFile
    {
        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        return UploadedFile::fake()->createWithContent($name, $pngBinary);
    }

    private function createAdmin(array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'Admin 1 Pusat',
            'email' => 'admin1@test.local',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'phone' => '08110000111',
            'status' => 'active',
            'branch_name' => 'Kantor Pusat - Jakarta Pusat',
            'position' => 'Admin 1',
            'employee_code' => 'ADM-001',
            'address' => 'Jl. Gambir No. 10',
        ], $overrides));
    }

    private function createVerifiedDriver(string $name = 'Budi Santoso', string $email = 'budi@test.local'): Driver
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => 'driver',
            'phone' => '08123456789',
            'status' => 'active',
        ]);

        return Driver::create([
            'user_id' => $user->id,
            'license_number' => 'SIM-B2-998877',
            'identity_number' => '3171010101900001',
            'availability_status' => 'Aktif',
            'verification_status' => 'verified',
            'current_latitude' => -6.2088,
            'current_longitude' => 106.8456,
        ]);
    }

    private function createCustomerOrder(string $status = 'Pending'): array
    {
        $custUser = User::create([
            'name' => 'Pemesan Test',
            'email' => 'cust-'.uniqid().'@test.local',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'phone' => '08198765432',
            'status' => 'active',
        ]);

        $customer = Customer::create([
            'user_id' => $custUser->id,
            'company_name' => 'PT Uji Air Bersih',
            'contact_person' => 'Pemesan Test',
            'address' => 'Jl. Sudirman Kav. 10',
            'latitude' => -6.2150,
            'longitude' => 106.8200,
        ]);

        $order = Order::create([
            'order_number' => 'ORD-'.strtoupper(uniqid()),
            'customer_id' => $customer->id,
            'volume' => 5000,
            'fleet_category_recommendation' => 'Tangki 7.000 L',
            'trips_count' => 1,
            'delivery_address' => 'Jl. Sudirman Kav. 10',
            'latitude' => -6.2150,
            'longitude' => 106.8200,
            'delivery_date' => now()->toDateString(),
            'recipient_name' => 'Pak Joko',
            'recipient_phone' => '08198765432',
            'estimated_distance' => 3.5,
            'water_price_rate' => 50,
            'delivery_price_rate' => 15000,
            'water_price' => 250000,
            'delivery_price' => 102500,
            'total_price' => 352500,
            'status' => $status,
            'payment_status' => 'Unpaid',
        ]);

        return [$custUser, $customer, $order];
    }

    public function test_driver_registration_requires_license_number(): void
    {
        $failRes = $this->post(route('register.driver'), [
            'name' => 'Driver Tanpa SIM',
            'email' => 'nosim@test.local',
            'phone' => '08123456780',
            'license_number' => '',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $failRes->assertSessionHasErrors('license_number');
        $this->assertDatabaseMissing('users', ['email' => 'nosim@test.local']);

        $okRes = $this->post(route('register.driver'), [
            'name' => 'Driver Dengan SIM',
            'email' => 'withsim@test.local',
            'phone' => '08123456781',
            'license_number' => 'SIM-B2-11223344',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $okRes->assertRedirect(route('driver.pending'));
        $this->assertDatabaseHas('drivers', ['license_number' => 'SIM-B2-11223344']);
    }

    public function test_admin_can_assign_budi_santoso_on_approve_and_budi_can_run_job_on_driver_dashboard(): void
    {
        $admin = $this->createAdmin();
        $budi = $this->createVerifiedDriver('Budi Santoso', 'budi.driver@test.local');
        [$custUser, $customer, $existingOrder] = $this->createCustomerOrder('Diproses');
        [$custUser2, $customer2, $pendingOrder] = $this->createCustomerOrder('Pending');

        $vehicle1 = Vehicle::create([
            'plate_number' => 'B 1001 AAA',
            'capacity' => 7000,
            'vehicle_type' => 'Tangki 7.000 L',
            'status' => 'Ready',
        ]);
        $vehicle2 = Vehicle::create([
            'plate_number' => 'B 1002 BBB',
            'capacity' => 7000,
            'vehicle_type' => 'Tangki 7.000 L',
            'status' => 'Ready',
        ]);

        // Pre-existing Accepted assignment on Budi (simulating seeded state)
        Assignment::create([
            'order_id' => $existingOrder->id,
            'driver_id' => $budi->id,
            'vehicle_id' => $vehicle1->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now()->subHour(),
            'status' => 'Accepted',
        ]);

        $showRes = $this->actingAs($admin)->get(route('admin.orders.show', $pendingOrder->id));
        $showRes->assertOk();
        $showRes->assertSee('Budi Santoso');

        $approveRes = $this->actingAs($admin)->post(route('admin.orders.approve', $pendingOrder->id), [
            'driver_id' => $budi->id,
            'vehicle_id' => $vehicle2->id,
        ]);
        $approveRes->assertRedirect();
        $approveRes->assertSessionHas('success');

        $driverDash = $this->actingAs($budi->user)->get(route('driver.dashboard'));
        $driverDash->assertOk();
        $driverDash->assertSee($pendingOrder->order_number);

        $newAssignment = Assignment::where('order_id', $pendingOrder->id)->firstOrFail();
        $this->actingAs($budi->user)->post(route('driver.jobs.accept', $newAssignment->id))->assertRedirect();
        $this->actingAs($budi->user)->post(route('driver.jobs.status', $newAssignment->id), [
            'action' => 'start_transit',
        ])->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'id' => $pendingOrder->id,
            'status' => 'Dikirim',
        ]);
    }

    public function test_admin_can_mark_order_batal_terkendala_and_reassign_driver(): void
    {
        $admin = $this->createAdmin();
        $driver1 = $this->createVerifiedDriver('Budi Santoso', 'budi1@test.local');
        $driver2 = $this->createVerifiedDriver('Agus Pengganti', 'agus2@test.local');
        [, , $order] = $this->createCustomerOrder('Diproses');

        $vehicle = Vehicle::create([
            'plate_number' => 'B 2222 CC',
            'capacity' => 8000,
            'vehicle_type' => 'Tangki 8.000 L',
            'status' => 'On Duty',
        ]);

        Assignment::create([
            'order_id' => $order->id,
            'driver_id' => $driver1->id,
            'vehicle_id' => $vehicle->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'status' => 'Accepted',
        ]);

        $cancelRes = $this->actingAs($admin)->post(route('admin.orders.constrainedCancel', $order->id), [
            'reason' => 'Driver berhalangan sakit mendadak, perlu ganti driver.',
        ]);
        $cancelRes->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'Batal Terkendala',
        ]);

        $orderIndex = $this->actingAs($admin)->get(route('admin.orders.index', ['status' => 'Batal Terkendala']));
        $orderIndex->assertOk();
        $orderIndex->assertSee($order->order_number);

        $orderShow = $this->actingAs($admin)->get(route('admin.orders.show', $order->id));
        $orderShow->assertOk();
        $orderShow->assertSee('Ganti Driver');

        $reassignRes = $this->actingAs($admin)->post(route('admin.orders.reassign', $order->id), [
            'driver_id' => $driver2->id,
            'vehicle_id' => $vehicle->id,
        ]);
        $reassignRes->assertRedirect();
        $reassignRes->assertSessionHas('success');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'Diproses',
        ]);
        $this->assertDatabaseHas('assignments', [
            'order_id' => $order->id,
            'driver_id' => $driver2->id,
            'status' => 'Assigned',
        ]);
    }

    public function test_admin_can_assign_driver_when_creating_and_editing_vehicle(): void
    {
        $admin = $this->createAdmin();
        $driver1 = $this->createVerifiedDriver('Budi Santoso', 'drv1@test.local');
        $driver2 = $this->createVerifiedDriver('Rahmat Hidayat', 'drv2@test.local');

        $storeRes = $this->actingAs($admin)->post(route('admin.vehicles.store'), [
            'plate_number' => 'B 7777 TM',
            'capacity' => 8000,
            'vehicle_type' => 'Tangki 8.000 L',
            'brand_model' => 'Hino Dutro',
            'driver_id' => $driver1->id,
            'status' => 'Ready',
            'notes' => 'Armada baru',
        ]);
        $storeRes->assertRedirect(route('admin.vehicles.index'));

        $vehicle = Vehicle::where('plate_number', 'B 7777 TM')->firstOrFail();
        $this->assertEquals($driver1->id, $vehicle->driver_id);

        $indexRes = $this->actingAs($admin)->get(route('admin.vehicles.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('Budi Santoso');

        $updateRes = $this->actingAs($admin)->put(route('admin.vehicles.update', $vehicle->id), [
            'plate_number' => 'B 7777 TM',
            'capacity' => 8000,
            'vehicle_type' => 'Tangki 8.000 L',
            'brand_model' => 'Hino Dutro',
            'driver_id' => $driver2->id,
            'status' => 'Ready',
            'notes' => 'Ganti driver tetap',
        ]);
        $updateRes->assertRedirect(route('admin.vehicles.index'));
        $this->assertDatabaseHas('vehicles', [
            'id' => $vehicle->id,
            'driver_id' => $driver2->id,
        ]);
    }

    public function test_admin_can_activate_multiple_tariff_schemes_simultaneously_and_deactivate_independently(): void
    {
        $admin = $this->createAdmin();
        TariffSetting::current();

        $this->actingAs($admin)->post(route('admin.tariff.schemes.store'), [
            'name' => 'Biaya Sterilisasi',
            'category' => 'biaya_tambahan',
            'type' => 'addition',
            'calculation_type' => 'fixed',
            'amount' => 25000,
            'is_active' => 1,
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.tariff.schemes.store'), [
            'name' => 'Biaya Selang Panjang',
            'category' => 'biaya_tambahan',
            'type' => 'addition',
            'calculation_type' => 'fixed',
            'amount' => 15000,
            'is_active' => 1,
        ])->assertRedirect();

        $s1 = TariffScheme::where('name', 'Biaya Sterilisasi')->firstOrFail();
        $s2 = TariffScheme::where('name', 'Biaya Selang Panjang')->firstOrFail();

        $this->assertTrue($s1->is_active);
        $this->assertTrue($s2->is_active);

        // Toggle s1 off; s2 stays active
        $this->actingAs($admin)->post(route('admin.tariff.schemes.toggle', $s1->id))->assertRedirect();
        $this->assertFalse($s1->fresh()->is_active);
        $this->assertTrue($s2->fresh()->is_active);

        // Bulk activate both simultaneously
        $this->actingAs($admin)->post(route('admin.tariff.schemes.bulkStatus'), [
            'bulk_action' => 'save_selected',
            'active_ids' => [$s1->id, $s2->id],
        ])->assertRedirect();

        $this->assertTrue($s1->fresh()->is_active);
        $this->assertTrue($s2->fresh()->is_active);

        $tariffView = $this->actingAs($admin)->get(route('admin.tariff.index'));
        $tariffView->assertOk();
        $tariffView->assertSee('2 dari 2 Skema Aktif Bersamaan');
    }

    public function test_admin_profile_monitors_multiple_admins_login_status_and_branch(): void
    {
        $admin1 = $this->createAdmin([
            'is_online' => true,
            'last_login_at' => now(),
            'last_seen_at' => now(),
        ]);

        $admin2 = $this->createAdmin([
            'name' => 'Admin 2 Bekasi',
            'email' => 'admin2@test.local',
            'branch_name' => 'Cabang Bekasi',
            'position' => 'Admin 2',
            'employee_code' => 'ADM-002',
            'address' => 'Jl. Ahmad Yani Bekasi',
            'is_online' => false,
            'last_login_at' => now()->subHours(2),
            'last_seen_at' => null,
        ]);

        $profilePage = $this->actingAs($admin1)->get(route('admin.profile.index'));
        $profilePage->assertOk();
        $profilePage->assertSee('Admin 1 Pusat');
        $profilePage->assertSee('Admin 2 Bekasi');
        $profilePage->assertSee('Cabang Bekasi');
        $profilePage->assertSee('Sedang Login');
        $profilePage->assertSee('Tidak Login (Offline)');

        // Create Admin 3 directly from Admin Profile
        $this->actingAs($admin1)->post(route('admin.profile.storeAdmin'), [
            'name' => 'Admin 3 Bogor',
            'email' => 'admin3@test.local',
            'phone' => '0812999888',
            'branch_name' => 'Cabang Bogor',
            'position' => 'Admin 3',
            'employee_code' => 'ADM-003',
            'address' => 'Jl. Pajajaran Bogor',
            'password' => 'password123',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'admin3@test.local',
            'branch_name' => 'Cabang Bogor',
            'role' => 'admin',
        ]);

        // Logout clears online status
        $this->actingAs($admin1)->post(route('logout'))->assertRedirect(route('login'));
        $this->assertFalse((bool) $admin1->fresh()->is_online);
    }

    public function test_driver_profile_photo_and_proof_required_for_completion_page(): void
    {
        Storage::fake('public');

        $admin = $this->createAdmin();
        $driver = $this->createVerifiedDriver('Budi Santoso', 'budi.photo@test.local');
        [, , $order] = $this->createCustomerOrder('Dikirim');
        $vehicle = Vehicle::create([
            'plate_number' => 'B 5555 DD',
            'capacity' => 8000,
            'vehicle_type' => 'Tangki 8.000 L',
            'status' => 'On Duty',
        ]);

        $assignment = Assignment::create([
            'order_id' => $order->id,
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'status' => 'Filling Water',
        ]);

        // 1. Driver profile photo upload
        $avatarRes = $this->actingAs($driver->user)->post(route('driver.profile.update'), [
            'name' => 'Budi Santoso',
            'phone' => '08123456789',
            'license_number' => 'SIM-B2-998877',
            'avatar' => $this->fakePng('driver-avatar.png'),
        ]);
        $avatarRes->assertRedirect();
        $this->assertNotNull($driver->user->fresh()->avatar);
        Storage::disk('public')->assertExists($driver->user->fresh()->avatar);

        // 2. Completing without photo fails & keeps status unchanged
        $failComplete = $this->actingAs($driver->user)->post(route('driver.jobs.complete', $assignment->id), [
            'recipient_name' => 'Pak Joko',
        ]);
        $failComplete->assertSessionHasErrors('photo');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'Dikirim']);

        // 3. Completing WITH photo redirects to dedicated Pengiriman Selesai page
        $okComplete = $this->actingAs($driver->user)->post(route('driver.jobs.complete', $assignment->id), [
            'photo' => $this->fakePng('bukti.png'),
            'recipient_name' => 'Pak Joko',
            'notes' => 'Selesai penuh',
        ]);
        $okComplete->assertRedirect(route('driver.jobs.completed', $assignment->id));

        $completedView = $this->actingAs($driver->user)->get(route('driver.jobs.completed', $assignment->id));
        $completedView->assertOk();
        $completedView->assertSee('Pengiriman Selesai');
        $completedView->assertSee('Kembali ke Dashboard Driver');
    }

    public function test_customer_live_tracking_map_and_api_return_live_driver_data(): void
    {
        TariffSetting::current();
        $admin = $this->createAdmin();
        $driver = $this->createVerifiedDriver('Budi Santoso', 'budi.track@test.local');
        [$custUser, , $order] = $this->createCustomerOrder('Dikirim');

        $vehicle = Vehicle::create([
            'plate_number' => 'B 8888 EE',
            'capacity' => 8000,
            'vehicle_type' => 'Tangki 8.000 L',
            'status' => 'On Duty',
        ]);

        $assignment = Assignment::create([
            'order_id' => $order->id,
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'status' => 'In Transit',
        ]);

        DeliveryLocation::create([
            'assignment_id' => $assignment->id,
            'driver_id' => $driver->id,
            'latitude' => -6.2100,
            'longitude' => 106.8350,
            'speed' => 35,
            'heading' => 90,
            'recorded_at' => now(),
        ]);

        $showPage = $this->actingAs($custUser)->get(route('customer.orders.show', $order->id));
        $showPage->assertOk();
        $showPage->assertSee('Peta Pemantauan Live Driver');

        $trackPage = $this->actingAs($custUser)->get(route('customer.orders.tracking', $order->id));
        $trackPage->assertOk();
        $trackPage->assertSee('Live Maps Pemantauan Driver');

        $apiRes = $this->actingAs($custUser)->getJson(route('customer.orders.tracking.api', $order->id));
        $apiRes->assertOk()
            ->assertJson([
                'live_tracking_active' => true,
                'driver_name' => 'Budi Santoso',
                'plate_number' => 'B 8888 EE',
            ])
            ->assertJsonStructure([
                'eta_minutes',
                'remaining_distance_km',
                'breadcrumbs',
            ]);
    }
}

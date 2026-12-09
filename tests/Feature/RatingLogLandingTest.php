<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Order;
use App\Models\Review;
use App\Models\TariffSetting;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RatingLogLandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_tirtamandiri_branding_login_and_contact(): void
    {
        TariffSetting::create([
            'water_price_per_liter' => 50,
            'delivery_price_per_km' => 15000,
            'base_fee' => 50000,
            'company_name' => 'Tirta Mandiri Water Tanker Logistics',
            'company_phone' => '+62 811-9876-5432',
            'company_email' => 'operasional@tirtamandiri.co.id',
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('TIRTAMANDIRI WATER TANKER LOGISTICS');
        $response->assertSee('Kontak Admin');
        $response->assertSee(route('login'), false);
    }

    public function test_customer_rating_and_app_survey_saves_review_logs_and_notifications(): void
    {
        $admin = User::create([
            'name' => 'Admin Utama',
            'email' => 'admin@tirtamandiri.local',
            'password' => 'password',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $customerUser = User::create([
            'name' => 'Customer A',
            'email' => 'cust@tirtamandiri.local',
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);
        $customer = Customer::create([
            'user_id' => $customerUser->id,
            'company_name' => 'PT Hotel Bahari',
            'contact_person' => 'Siti',
            'address' => 'Jl. Merdeka 10',
        ]);

        $driverUser = User::create([
            'name' => 'Driver Budi',
            'email' => 'drv@tirtamandiri.local',
            'password' => 'password',
            'role' => 'driver',
            'status' => 'active',
        ]);
        $driver = Driver::create([
            'user_id' => $driverUser->id,
            'availability_status' => 'Aktif',
            'verification_status' => 'verified',
        ]);

        $vehicle = Vehicle::create([
            'plate_number' => 'B 9999 TM',
            'capacity' => 8000,
            'vehicle_type' => 'Tangki 8.000 L',
            'status' => 'Ready',
        ]);

        $order = Order::create([
            'order_number' => 'ORD-REV-001',
            'customer_id' => $customer->id,
            'volume' => 8000,
            'fleet_category_recommendation' => 'Tangki 8.000 L',
            'delivery_address' => 'Jl. Merdeka 10',
            'latitude' => -6.2088,
            'longitude' => 106.8456,
            'delivery_date' => now()->toDateString(),
            'total_price' => 500000,
            'status' => 'Selesai',
            'payment_status' => 'Paid',
        ]);

        Assignment::create([
            'order_id' => $order->id,
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'status' => 'Completed',
        ]);

        $response = $this->actingAs($customerUser)->post(route('customer.orders.rate', $order->id), [
            'rating' => 5,
            'app_satisfaction' => 5,
            'ease_of_use' => 'Sangat Mudah',
            'service_speed' => 'Sangat Cepat',
            'recommend_app' => 1,
            'review' => 'Driver sangat ramah dan aplikasi mudah digunakan.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('reviews', [
            'order_id' => $order->id,
            'driver_id' => $driver->id,
            'driver_rating' => 5,
            'app_satisfaction' => 5,
            'ease_of_use' => 'Sangat Mudah',
        ]);
        $this->assertDatabaseHas('ratings', [
            'order_id' => $order->id,
            'rating' => 5,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'RATING_SUBMITTED',
        ]);
        $this->assertGreaterThan(0, $driverUser->notifications()->count());
        $this->assertGreaterThan(0, $admin->notifications()->count());

        $review = Review::where('order_id', $order->id)->firstOrFail();

        $adminRatingsRes = $this->actingAs($admin)->get(route('admin.ratings.index'));
        $adminRatingsRes->assertOk();
        $adminRatingsRes->assertSee('Driver Budi');

        $evalRes = $this->actingAs($admin)->post(route('admin.ratings.evaluate', $review->id), [
            'admin_notes' => 'Pertahankan kinerja prima.',
            'is_featured' => 1,
        ]);
        $evalRes->assertRedirect();
        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'admin_notes' => 'Pertahankan kinerja prima.',
            'is_featured' => 1,
        ]);

        $logsRes = $this->actingAs($admin)->get(route('admin.activity-logs.index'));
        $logsRes->assertOk();
        $logsRes->assertSee('DRIVER_EVALUATED');

        $notifRes = $this->actingAs($admin)->get(route('notifications.index'));
        $notifRes->assertOk();
        $notifRes->assertSee('Rating & Survei Baru');
    }
}

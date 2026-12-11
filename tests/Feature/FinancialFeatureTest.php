<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\FinancialTransaction;
use App\Models\Income;
use App\Models\Order;
use App\Models\TariffSetting;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinancialFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function fakePng(string $name): UploadedFile
    {
        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        return UploadedFile::fake()->createWithContent($name, $pngBinary);
    }

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin Keuangan',
            'email' => 'admin@test.local',
            'password' => 'password',
            'role' => 'admin',
            'status' => 'active',
        ]);
    }

    public function test_completing_order_automatically_records_income_in_incomes_and_ledger(): void
    {
        Storage::fake('public');

        $admin = $this->createAdmin();

        $customerUser = User::create([
            'name' => 'Customer User',
            'email' => 'customer@test.local',
            'password' => 'password',
            'role' => 'customer',
            'status' => 'active',
        ]);
        $customer = Customer::create([
            'user_id' => $customerUser->id,
            'company_name' => 'PT Air Sejahtera',
            'contact_person' => 'Budi',
            'address' => 'Jl. Sudirman No. 1',
        ]);

        $driverUser = User::create([
            'name' => 'Driver Satu',
            'email' => 'driver@test.local',
            'password' => 'password',
            'role' => 'driver',
            'status' => 'active',
        ]);
        $driver = Driver::create([
            'user_id' => $driverUser->id,
            'availability_status' => 'On Delivery',
            'verification_status' => 'verified',
        ]);

        $vehicle = Vehicle::create([
            'plate_number' => 'B 1234 XYZ',
            'capacity' => 8000,
            'vehicle_type' => 'Tangki 8.000 L',
            'status' => 'On Duty',
        ]);

        $order = Order::create([
            'order_number' => 'ORD-TEST-0001',
            'customer_id' => $customer->id,
            'volume' => 8000,
            'fleet_category_recommendation' => 'Tangki 8.000 L',
            'delivery_address' => 'Jl. Sudirman No. 1',
            'latitude' => -6.2088,
            'longitude' => 106.8456,
            'delivery_date' => now()->toDateString(),
            'total_price' => 650000,
            'status' => 'Dikirim',
            'payment_status' => 'Unpaid',
        ]);

        $assignment = Assignment::create([
            'order_id' => $order->id,
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'status' => 'Filling Water',
        ]);

        $response = $this->actingAs($driverUser)->post(route('driver.jobs.complete', $assignment->id), [
            'photo' => $this->fakePng('proof.png'),
            'recipient_name' => 'Budi',
            'notes' => 'Selesai kirim',
        ]);

        $response->assertRedirect(route('driver.jobs.completed', $assignment->id));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'Selesai',
            'payment_status' => 'Paid',
        ]);

        $this->assertDatabaseHas('incomes', [
            'order_id' => $order->id,
            'category' => 'Penjualan Air',
            'amount' => 650000,
        ]);

        $this->assertDatabaseHas('financial_transactions', [
            'order_id' => $order->id,
            'type' => 'income',
            'category' => 'Penjualan Air',
            'amount' => 650000,
        ]);
    }

    public function test_admin_can_view_bookkeeping_store_and_delete_expense_with_receipt(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();

        Income::create([
            'category' => 'Penjualan Air',
            'amount' => 1000000,
            'transaction_date' => now()->toDateString(),
            'description' => 'Order selesai',
            'created_by' => $admin->id,
        ]);

        FinancialTransaction::create([
            'type' => 'income',
            'category' => 'Penjualan Air',
            'amount' => 1000000,
            'transaction_date' => now()->toDateString(),
            'description' => 'Order selesai',
            'created_by' => $admin->id,
        ]);

        $receipt = $this->fakePng('nota-solar.png');

        $storeResponse = $this->actingAs($admin)->post(route('admin.financial.storeExpense'), [
            'category' => 'Bensin/Solar',
            'amount' => 350000,
            'transaction_date' => now()->toDateString(),
            'description' => 'Solar truk B 1234 XYZ',
            'receipt_photo' => $receipt,
        ]);

        $storeResponse->assertRedirect();
        $storeResponse->assertSessionHas('success');

        $expense = Expense::first();
        $this->assertNotNull($expense);
        $this->assertEquals('Bensin/Solar', $expense->category);
        $this->assertEquals(350000, (float) $expense->amount);
        $this->assertNotNull($expense->receipt_photo);
        Storage::disk('public')->assertExists($expense->receipt_photo);

        $indexResponse = $this->actingAs($admin)->get(route('admin.financial.index'));
        $indexResponse->assertOk();
        $indexResponse->assertViewHas('totalIncome', 1000000.0);
        $indexResponse->assertViewHas('totalExpense', 350000.0);
        $indexResponse->assertViewHas('netProfit', 650000.0);

        $expenseTx = FinancialTransaction::where('type', 'expense')->first();
        $deleteResponse = $this->actingAs($admin)->delete(route('admin.financial.destroyExpense', $expenseTx->id));
        $deleteResponse->assertRedirect();
        $deleteResponse->assertSessionHas('success');

        $this->assertDatabaseCount('expenses', 0);
        $this->assertDatabaseMissing('financial_transactions', ['id' => $expenseTx->id]);
        Storage::disk('public')->assertMissing($expense->receipt_photo);
    }

    public function test_admin_can_view_profit_loss_report_and_export_pdf_and_excel(): void
    {
        $admin = $this->createAdmin();
        TariffSetting::create([
            'water_price_per_liter' => 50,
            'delivery_price_per_km' => 15000,
            'base_fee' => 50000,
            'company_name' => 'Tirta Mandiri Water Logistics',
        ]);

        $today = now()->toDateString();

        Income::create([
            'category' => 'Penjualan Air',
            'amount' => 1500000,
            'transaction_date' => $today,
            'description' => 'Penjualan 1',
            'created_by' => $admin->id,
        ]);
        FinancialTransaction::create([
            'type' => 'income',
            'category' => 'Penjualan Air',
            'amount' => 1500000,
            'transaction_date' => $today,
            'description' => 'Penjualan 1',
            'created_by' => $admin->id,
        ]);

        Expense::create([
            'category' => 'Tol/Uang Jalan',
            'amount' => 200000,
            'transaction_date' => $today,
            'description' => 'Uang jalan driver',
            'created_by' => $admin->id,
        ]);
        FinancialTransaction::create([
            'type' => 'expense',
            'category' => 'Tol/Uang Jalan',
            'amount' => 200000,
            'transaction_date' => $today,
            'description' => 'Uang jalan driver',
            'created_by' => $admin->id,
        ]);

        $reportResponse = $this->actingAs($admin)->get(route('admin.financial.reports', [
            'period' => 'monthly',
            'month' => now()->format('Y-m'),
        ]));
        $reportResponse->assertOk();
        $reportResponse->assertViewHas('totalIncome', 1500000.0);
        $reportResponse->assertViewHas('totalExpense', 200000.0);
        $reportResponse->assertViewHas('netProfit', 1300000.0);

        $pdfResponse = $this->actingAs($admin)->get(route('admin.financial.exportPdf', [
            'period' => 'monthly',
            'month' => now()->format('Y-m'),
        ]));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', $pdfResponse->headers->get('content-type'));

        $excelResponse = $this->actingAs($admin)->get(route('admin.financial.exportExcel', [
            'period' => 'monthly',
            'month' => now()->format('Y-m'),
        ]));
        $excelResponse->assertOk();
        $this->assertStringContainsString('text/csv', $excelResponse->headers->get('content-type'));
        $csvContent = $excelResponse->streamedContent();
        $this->assertStringContainsString('LABA BERSIH', $csvContent);
        $this->assertStringContainsString('1300000', $csvContent);
    }
}

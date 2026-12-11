<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\Customer;
use App\Models\DeliveryDocument;
use App\Models\DeliveryLocation;
use App\Models\DeliveryProof;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\FinancialTransaction;
use App\Models\Income;
use App\Models\Order;
use App\Models\Rating;
use App\Models\Review;
use App\Models\TariffScheme;
use App\Models\TariffSetting;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Tariff Settings (Depo Pusat: Ganting, Gedangan, Sidoarjo)
        $tariff = TariffSetting::create([
            'water_price_per_liter' => 50.00, // Rp 50/L
            'delivery_price_per_km' => 15000.00, // Rp 15.000/km
            'base_fee' => 50000.00, // Rp 50.000
            'company_name' => 'Tirta Mandiri Water Logistics',
            'company_address' => 'Jl. Raya Sukodono No.27-3, Dusun Malang Ganting, Ganting, Kec. Gedangan, Kabupaten Sidoarjo, Jawa Timur 61254',
            'company_phone' => '+62 811-9876-5432',
            'company_email' => 'operasional@tirtamandiri.co.id',
            'depot_latitude' => -7.3964000,
            'depot_longitude' => 112.7050000,
        ]);

        // 1b. Default Tariff Schemes (bisa aktif bersamaan / dinonaktifkan sesuai keinginan)
        TariffScheme::create([
            'name' => 'Biaya Sterilisasi & Segel Tangki',
            'category' => 'biaya_tambahan',
            'type' => 'addition',
            'calculation_type' => 'fixed',
            'amount' => 25000.00,
            'description' => 'Sterilisasi food-grade dan segel keamanan tangki sebelum pengiriman.',
            'is_active' => true,
        ]);
        TariffScheme::create([
            'name' => 'Biaya Administrasi Surat Jalan Digital',
            'category' => 'biaya_tambahan',
            'type' => 'addition',
            'calculation_type' => 'fixed',
            'amount' => 15000.00,
            'description' => 'Penerbitan dokumen SJJ resmi dan monitoring GPS pengiriman.',
            'is_active' => true,
        ]);
        TariffScheme::create([
            'name' => 'Layanan Prioritas / Pengiriman Malam',
            'category' => 'biaya_tambahan',
            'type' => 'addition',
            'calculation_type' => 'percentage',
            'amount' => 10.00,
            'description' => 'Tambahan tarif 10% untuk pengiriman ekspres di luar jam operasional reguler.',
            'is_active' => false,
        ]);
        TariffScheme::create([
            'name' => 'Promo Diskon Mitra Proyek & Industri',
            'category' => 'diskon',
            'type' => 'discount',
            'calculation_type' => 'fixed',
            'amount' => 30000.00,
            'description' => 'Potongan harga khusus untuk mitra proyek dan kawasan industri Sidoarjo - Surabaya.',
            'is_active' => false,
        ]);

        // 2. Admin Users (Admin 1 Pusat Sidoarjo, Admin 2 Cabang Surabaya, Admin 3 Cabang Sidoarjo Selatan)
        $admin = User::create([
            'name' => 'Administrator Tirta Mandiri',
            'email' => 'admin@tirtamandiri.co.id',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'phone' => '081198765432',
            'status' => 'active',
            'branch_name' => 'Kantor Pusat - Gedangan, Sidoarjo',
            'position' => 'Admin 1 (Super Admin / Pusat)',
            'employee_code' => 'ADM-001',
            'address' => 'Jl. Raya Sukodono No.27-3, Dusun Malang Ganting, Ganting, Kec. Gedangan, Kabupaten Sidoarjo, Jawa Timur 61254',
            'is_online' => false,
            'last_login_at' => now()->subMinutes(20),
        ]);

        User::create([
            'name' => 'Sari Wulandari',
            'email' => 'admin2.surabaya@tirtamandiri.co.id',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'phone' => '081288990011',
            'status' => 'active',
            'branch_name' => 'Cabang Surabaya Barat (Tandes)',
            'position' => 'Admin 2 (Operasional Cabang)',
            'employee_code' => 'ADM-002',
            'address' => 'Jl. Margomulyo Indah Blok A No. 12, Kec. Tandes, Kota Surabaya, Jawa Timur',
            'is_online' => true,
            'last_login_at' => now()->subMinutes(10),
            'last_seen_at' => now()->subMinutes(2),
        ]);

        User::create([
            'name' => 'Rizky Pratama',
            'email' => 'admin3.sidoarjo@tirtamandiri.co.id',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'phone' => '081377665522',
            'status' => 'active',
            'branch_name' => 'Cabang Sidoarjo Selatan (Candi & Buduran)',
            'position' => 'Admin 3 (Admin Keuangan & Armada)',
            'employee_code' => 'ADM-003',
            'address' => 'Jl. Raya Candi No. 45, Kec. Candi, Kabupaten Sidoarjo, Jawa Timur 61271',
            'is_online' => false,
            'last_login_at' => now()->subHours(5),
            'last_seen_at' => now()->subHours(4),
        ]);

        // 3. Vehicles (Armada Truk Tangki wilayah Sidoarjo - Surabaya)
        $v1 = Vehicle::create([
            'plate_number' => 'W 9101 SDA',
            'capacity' => 7000,
            'vehicle_type' => 'Tangki 7.000 L',
            'brand_model' => 'Isuzu Elf NMR 71 HD',
            'status' => 'Ready',
            'current_latitude' => -7.3964000,
            'current_longitude' => 112.7050000,
            'notes' => 'Kondisi prima di Depo Ganting Gedangan, pompa hisap baru diservis.',
        ]);

        $v2 = Vehicle::create([
            'plate_number' => 'W 9102 SDB',
            'capacity' => 8000,
            'vehicle_type' => 'Tangki 8.000 L',
            'brand_model' => 'Hino Dutro 130 HD Tanker',
            'status' => 'On Duty',
            'current_latitude' => -7.4340000,
            'current_longitude' => 112.6680000,
            'notes' => 'Sedang dalam pengiriman menuju PT Hisamitsu Pharma Indonesia (Buduran, Sidoarjo).',
        ]);

        $v3 = Vehicle::create([
            'plate_number' => 'L 9201 SBC',
            'capacity' => 16000,
            'vehicle_type' => 'Tangki 16.000 L',
            'brand_model' => 'Mitsubishi Fuso Fighter FN 61',
            'status' => 'Ready',
            'current_latitude' => -7.3964000,
            'current_longitude' => 112.7050000,
            'notes' => 'Tangki stainless food-grade siap operasi untuk kawasan industri Sidoarjo - Surabaya.',
        ]);

        $v4 = Vehicle::create([
            'plate_number' => 'W 9202 SDD',
            'capacity' => 20000,
            'vehicle_type' => 'Tangki 20.000 L',
            'brand_model' => 'Hino Ranger FM 260 JD Tanker',
            'status' => 'Ready',
            'current_latitude' => -7.3964000,
            'current_longitude' => 112.7050000,
            'notes' => 'Kapasitas besar untuk batching plant & proyek konstruksi Surabaya-Sidoarjo.',
        ]);

        $v5 = Vehicle::create([
            'plate_number' => 'L 9301 SBE',
            'capacity' => 8000,
            'vehicle_type' => 'Tangki 8.000 L',
            'brand_model' => 'Mitsubishi Fuso Canter 125 PS',
            'status' => 'Maintenance',
            'current_latitude' => -7.3980000,
            'current_longitude' => 112.7065000,
            'notes' => 'Sedang penggantian kampas rem dan seal pompa di bengkel Gedangan.',
        ]);

        // 4. Drivers
        $uDriver1 = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi.driver@tirtamandiri.co.id',
            'password' => Hash::make('password123'),
            'role' => 'driver',
            'phone' => '08123456701',
            'status' => 'active',
        ]);
        $driver1 = Driver::create([
            'user_id' => $uDriver1->id,
            'license_number' => 'SIM-B2-8829102',
            'identity_number' => '3515012304850001',
            'availability_status' => 'Aktif',
            'verification_status' => 'verified',
            'current_latitude' => -7.3964000,
            'current_longitude' => 112.7050000,
            'last_location_update' => now(),
        ]);

        $uDriver2 = User::create([
            'name' => 'Agus Prasetyo',
            'email' => 'agus.driver@tirtamandiri.co.id',
            'password' => Hash::make('password123'),
            'role' => 'driver',
            'phone' => '08123456702',
            'status' => 'active',
        ]);
        $driver2 = Driver::create([
            'user_id' => $uDriver2->id,
            'license_number' => 'SIM-B2-8829103',
            'identity_number' => '3515012405870002',
            'availability_status' => 'On Delivery',
            'verification_status' => 'verified',
            'current_latitude' => -7.4340000,
            'current_longitude' => 112.6680000,
            'last_location_update' => now(),
        ]);

        $uDriver3 = User::create([
            'name' => 'Rahmat Hidayat',
            'email' => 'rahmat.driver@tirtamandiri.co.id',
            'password' => Hash::make('password123'),
            'role' => 'driver',
            'phone' => '08123456703',
            'status' => 'active',
        ]);
        $driver3 = Driver::create([
            'user_id' => $uDriver3->id,
            'license_number' => 'SIM-B2-8829104',
            'identity_number' => '3578011508890003',
            'availability_status' => 'Aktif',
            'verification_status' => 'verified',
            'current_latitude' => -7.3964000,
            'current_longitude' => 112.7050000,
            'last_location_update' => now(),
        ]);

        $uDriver4 = User::create([
            'name' => 'Deden Kurnia (Baru)',
            'email' => 'deden.driver@tirtamandiri.co.id',
            'password' => Hash::make('password123'),
            'role' => 'driver',
            'phone' => '08123456704',
            'status' => 'pending',
        ]);
        $driver4 = Driver::create([
            'user_id' => $uDriver4->id,
            'license_number' => 'SIM-B2-8829105',
            'identity_number' => '3515011909920004',
            'availability_status' => 'Libur',
            'verification_status' => 'pending',
        ]);

        // 5. Customers (Wilayah Surabaya & Sidoarjo: Proyek Batching Plant & Industri)
        $uCust1 = User::create([
            'name' => 'Hendri Kurniawan',
            'email' => 'hendri@holcimbeton.co.id',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'phone' => '08198765431',
            'status' => 'active',
        ]);
        $cust1 = Customer::create([
            'user_id' => $uCust1->id,
            'company_name' => 'Holcim Batching Plant (PT Solusi Bangun Beton)',
            'contact_person' => 'Hendri Kurniawan (Plant Manager)',
            'address' => 'Jl. Tanjungsari No. 20A, Kec. Tandes, Kota Surabaya, Jawa Timur',
            'latitude' => -7.2450000,
            'longitude' => 112.7120000,
            'business_category' => 'Proyek Konstruksi',
        ]);

        $uCust2 = User::create([
            'name' => 'Ir. Dedi Sulaeman',
            'email' => 'dedi@variabeton.co.id',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'phone' => '08198765432',
            'status' => 'active',
        ]);
        $cust2 = Customer::create([
            'user_id' => $uCust2->id,
            'company_name' => 'PT Varia Usaha Beton (Plant Sidoarjo)',
            'contact_person' => 'Ir. Dedi Sulaeman (Site Project Manager)',
            'address' => 'Jl. Lingkar Timur No. 33, Desa Gebang, Kec. Candi, Kabupaten Sidoarjo, Jawa Timur 61271',
            'latitude' => -7.4750000,
            'longitude' => 112.7180000,
            'business_category' => 'Proyek Konstruksi',
        ]);

        $uCust3 = User::create([
            'name' => 'Siti Rahmawati',
            'email' => 'siti@hisamitsu.co.id',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'phone' => '08198765433',
            'status' => 'active',
        ]);
        $cust3 = Customer::create([
            'user_id' => $uCust3->id,
            'company_name' => 'PT Hisamitsu Pharma Indonesia',
            'contact_person' => 'Siti Rahmawati (Procurement)',
            'address' => 'Jl. HR. Moch. Mangundiprojo, Banjarkemantren, Kec. Buduran, Kabupaten Sidoarjo, Jawa Timur 61252',
            'latitude' => -7.4460000,
            'longitude' => 112.6540000,
            'business_category' => 'Pabrik/Industri',
        ]);

        $uCust4 = User::create([
            'name' => 'Agus Wijaya',
            'email' => 'agus@japfacomfeed.co.id',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'phone' => '08198765434',
            'status' => 'active',
        ]);
        $cust4 = Customer::create([
            'user_id' => $uCust4->id,
            'company_name' => 'PT Japfa Comfeed Indonesia Tbk',
            'contact_person' => 'Agus Wijaya (Factory Utility)',
            'address' => 'Jl. HR. Moch. Mangundiprojo KM 3.5, Kec. Buduran, Kabupaten Sidoarjo, Jawa Timur 61252',
            'latitude' => -7.4163890,
            'longitude' => 112.7277780,
            'business_category' => 'Pabrik/Industri',
        ]);

        // 6. Orders in various workflows

        // Order 1: Pending (Holcim Batching Plant Surabaya, 5.000 L -> Tangki 7.000 L)
        $dist1 = Order::calculateHaversineDistance($tariff->depot_latitude, $tariff->depot_longitude, $cust1->latitude, $cust1->longitude);
        $wPrice1 = 5000 * $tariff->water_price_per_liter;
        $dPrice1 = $tariff->base_fee + ($dist1 * $tariff->delivery_price_per_km);
        $ord1 = Order::create([
            'order_number' => 'ORD-20261106-0001',
            'customer_id' => $cust1->id,
            'volume' => 5000,
            'fleet_category_recommendation' => 'Tangki 7.000 L',
            'trips_count' => 1,
            'delivery_address' => $cust1->address,
            'latitude' => $cust1->latitude,
            'longitude' => $cust1->longitude,
            'delivery_date' => Carbon::today(),
            'recipient_name' => 'Pak Joko (Operator Batching Plant)',
            'recipient_phone' => '081299887711',
            'notes' => 'Pengisian bak penampungan air produksi beton siap pakai.',
            'estimated_distance' => $dist1,
            'water_price_rate' => $tariff->water_price_per_liter,
            'delivery_price_rate' => $tariff->delivery_price_per_km,
            'water_price' => $wPrice1,
            'delivery_price' => $dPrice1,
            'total_price' => $wPrice1 + $dPrice1,
            'status' => 'Pending',
            'payment_status' => 'Unpaid',
        ]);

        // Order 2: Diproses (PT Varia Usaha Beton Sidoarjo, 10.000 L -> Tangki 16.000 L, assigned to Driver 1 & Vehicle 3)
        $dist2 = Order::calculateHaversineDistance($tariff->depot_latitude, $tariff->depot_longitude, $cust2->latitude, $cust2->longitude);
        $wPrice2 = 10000 * $tariff->water_price_per_liter;
        $dPrice2 = $tariff->base_fee + ($dist2 * $tariff->delivery_price_per_km);
        $ord2 = Order::create([
            'order_number' => 'ORD-20261106-0002',
            'customer_id' => $cust2->id,
            'volume' => 10000,
            'fleet_category_recommendation' => 'Tangki 16.000 L',
            'trips_count' => 1,
            'delivery_address' => $cust2->address,
            'latitude' => $cust2->latitude,
            'longitude' => $cust2->longitude,
            'delivery_date' => Carbon::today(),
            'recipient_name' => 'Mandor Proyek Bambang',
            'recipient_phone' => '081388776655',
            'notes' => 'Pengisian ke ground tank batching plant Varia Usaha Beton Candi.',
            'estimated_distance' => $dist2,
            'water_price_rate' => $tariff->water_price_per_liter,
            'delivery_price_rate' => $tariff->delivery_price_per_km,
            'water_price' => $wPrice2,
            'delivery_price' => $dPrice2,
            'total_price' => $wPrice2 + $dPrice2,
            'status' => 'Diproses',
            'payment_status' => 'Down Payment',
        ]);

        $assign2 = Assignment::create([
            'order_id' => $ord2->id,
            'driver_id' => $driver1->id,
            'vehicle_id' => $v3->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now()->subHours(2),
            'accepted_at' => now()->subHours(1)->addMinutes(30),
            'status' => 'Accepted',
        ]);

        $sjjNumber2 = 'SJJ/'.date('Y/m').'/0001';
        DeliveryDocument::create([
            'order_id' => $ord2->id,
            'assignment_id' => $assign2->id,
            'document_number' => $sjjNumber2,
            'revision' => 1,
            'issued_at' => now()->subHours(2),
            'issued_by' => $admin->id,
        ]);

        // Order 3: Dikirim (PT Hisamitsu Pharma Indonesia, 8.000 L -> Tangki 8.000 L, assigned to Driver 2 & Vehicle 2)
        $dist3 = Order::calculateHaversineDistance($tariff->depot_latitude, $tariff->depot_longitude, $cust3->latitude, $cust3->longitude);
        $wPrice3 = 8000 * $tariff->water_price_per_liter;
        $dPrice3 = $tariff->base_fee + ($dist3 * $tariff->delivery_price_per_km);
        $ord3 = Order::create([
            'order_number' => 'ORD-20261106-0003',
            'customer_id' => $cust3->id,
            'volume' => 8000,
            'fleet_category_recommendation' => 'Tangki 8.000 L',
            'trips_count' => 1,
            'delivery_address' => $cust3->address,
            'latitude' => $cust3->latitude,
            'longitude' => $cust3->longitude,
            'delivery_date' => Carbon::today(),
            'recipient_name' => 'Operator Bak Penampungan Bu Rina',
            'recipient_phone' => '081577665544',
            'notes' => 'Harap konfirmasi sebelum masuk pos keamanan pabrik Hisamitsu Buduran.',
            'estimated_distance' => $dist3,
            'water_price_rate' => $tariff->water_price_per_liter,
            'delivery_price_rate' => $tariff->delivery_price_per_km,
            'water_price' => $wPrice3,
            'delivery_price' => $dPrice3,
            'total_price' => $wPrice3 + $dPrice3,
            'status' => 'Dikirim',
            'payment_status' => 'Paid',
        ]);

        $assign3 = Assignment::create([
            'order_id' => $ord3->id,
            'driver_id' => $driver2->id,
            'vehicle_id' => $v2->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now()->subHours(3),
            'accepted_at' => now()->subHours(2)->addMinutes(45),
            'started_at' => now()->subHour(),
            'status' => 'In Transit',
        ]);

        $sjjNumber3 = 'SJJ/'.date('Y/m').'/0002';
        DeliveryDocument::create([
            'order_id' => $ord3->id,
            'assignment_id' => $assign3->id,
            'document_number' => $sjjNumber3,
            'revision' => 1,
            'issued_at' => now()->subHours(3),
            'issued_by' => $admin->id,
        ]);

        // GPS Tracking breadcrumbs for Order 3 (Gedangan -> Buduran Sidoarjo)
        DeliveryLocation::create([
            'assignment_id' => $assign3->id,
            'driver_id' => $driver2->id,
            'latitude' => -7.3964000,
            'longitude' => 112.7050000,
            'speed' => 0,
            'heading' => 225,
            'recorded_at' => now()->subMinutes(40),
        ]);
        DeliveryLocation::create([
            'assignment_id' => $assign3->id,
            'driver_id' => $driver2->id,
            'latitude' => -7.4180000,
            'longitude' => 112.6850000,
            'speed' => 36.5,
            'heading' => 220,
            'recorded_at' => now()->subMinutes(20),
        ]);
        DeliveryLocation::create([
            'assignment_id' => $assign3->id,
            'driver_id' => $driver2->id,
            'latitude' => -7.4340000,
            'longitude' => 112.6680000,
            'speed' => 28.0,
            'heading' => 215,
            'recorded_at' => now()->subMinutes(4),
        ]);

        // Order 4: Selesai (PT Japfa Comfeed Indonesia Tbk, 16.000 L -> Tangki 16.000 L)
        $dist4 = Order::calculateHaversineDistance($tariff->depot_latitude, $tariff->depot_longitude, $cust4->latitude, $cust4->longitude);
        $wPrice4 = 16000 * $tariff->water_price_per_liter;
        $dPrice4 = $tariff->base_fee + ($dist4 * $tariff->delivery_price_per_km);
        $total4 = $wPrice4 + $dPrice4;
        $ord4 = Order::create([
            'order_number' => 'ORD-20261105-0001',
            'customer_id' => $cust4->id,
            'volume' => 16000,
            'fleet_category_recommendation' => 'Tangki 16.000 L',
            'trips_count' => 1,
            'delivery_address' => $cust4->address,
            'latitude' => $cust4->latitude,
            'longitude' => $cust4->longitude,
            'delivery_date' => Carbon::yesterday(),
            'recipient_name' => 'Agus Wijaya (Utility)',
            'recipient_phone' => '08198765434',
            'notes' => 'Pengisian reservoir cadangan air bersih pabrik Japfa Buduran.',
            'estimated_distance' => $dist4,
            'water_price_rate' => $tariff->water_price_per_liter,
            'delivery_price_rate' => $tariff->delivery_price_per_km,
            'water_price' => $wPrice4,
            'delivery_price' => $dPrice4,
            'total_price' => $total4,
            'status' => 'Selesai',
            'payment_status' => 'Paid',
        ]);

        $assign4 = Assignment::create([
            'order_id' => $ord4->id,
            'driver_id' => $driver1->id,
            'vehicle_id' => $v3->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now()->subDay()->subHours(6),
            'accepted_at' => now()->subDay()->subHours(5),
            'started_at' => now()->subDay()->subHours(4),
            'arrived_at' => now()->subDay()->subHours(3),
            'completed_at' => now()->subDay()->subHours(2),
            'status' => 'Completed',
        ]);

        $sjjNumber4 = 'SJJ/'.date('Y/m').'/0000';
        DeliveryDocument::create([
            'order_id' => $ord4->id,
            'assignment_id' => $assign4->id,
            'document_number' => $sjjNumber4,
            'revision' => 1,
            'issued_at' => now()->subDay()->subHours(6),
            'issued_by' => $admin->id,
        ]);

        DeliveryProof::create([
            'order_id' => $ord4->id,
            'assignment_id' => $assign4->id,
            'driver_id' => $driver1->id,
            'photo_path' => 'proofs/sample_proof.jpg',
            'recipient_name' => 'Agus Wijaya',
            'notes' => 'Pengisian 16.000 L air bersih di PT Japfa Comfeed Buduran selesai tanpa kendala.',
            'completed_at' => now()->subDay()->subHours(2),
        ]);

        FinancialTransaction::create([
            'order_id' => $ord4->id,
            'type' => 'income',
            'category' => 'Penjualan Air',
            'amount' => $total4,
            'transaction_date' => Carbon::yesterday(),
            'description' => "Pemasukan otomatis dari pesanan selesai {$ord4->order_number} (16.000 L ke {$cust4->company_name})",
            'created_by' => $admin->id,
        ]);

        Income::create([
            'order_id' => $ord4->id,
            'category' => 'Penjualan Air',
            'amount' => $total4,
            'transaction_date' => Carbon::yesterday(),
            'description' => "Pemasukan otomatis dari pesanan selesai {$ord4->order_number} (16.000 L ke {$cust4->company_name})",
            'created_by' => $admin->id,
        ]);

        Rating::create([
            'order_id' => $ord4->id,
            'customer_id' => $cust4->id,
            'driver_id' => $driver1->id,
            'rating' => 5,
            'review' => 'Pelayanan sangat cepat, driver ramah dan profesional, air sangat jernih dan berkualitas.',
        ]);

        Review::create([
            'order_id' => $ord4->id,
            'customer_id' => $cust4->id,
            'driver_id' => $driver1->id,
            'driver_rating' => 5,
            'app_satisfaction' => 5,
            'ease_of_use' => 'Sangat Mudah',
            'service_speed' => 'Sangat Cepat',
            'recommend_app' => true,
            'review' => 'Pelayanan sangat cepat, driver ramah dan profesional, air sangat jernih dan berkualitas.',
            'is_featured' => true,
        ]);

        // Order 5: Pending Review / Kendala (PT Varia Usaha Beton, Driver 3)
        $dist5 = Order::calculateHaversineDistance($tariff->depot_latitude, $tariff->depot_longitude, $cust2->latitude, $cust2->longitude);
        $wPrice5 = 18000 * $tariff->water_price_per_liter;
        $dPrice5 = $tariff->base_fee + ($dist5 * $tariff->delivery_price_per_km);
        $ord5 = Order::create([
            'order_number' => 'ORD-20261106-0004',
            'customer_id' => $cust2->id,
            'volume' => 18000,
            'fleet_category_recommendation' => 'Tangki 20.000 L',
            'trips_count' => 1,
            'delivery_address' => $cust2->address,
            'latitude' => $cust2->latitude,
            'longitude' => $cust2->longitude,
            'delivery_date' => Carbon::today(),
            'recipient_name' => 'Pak Dedi',
            'recipient_phone' => '08198765432',
            'notes' => 'Pengiriman mendesak untuk pengecoran sore.',
            'estimated_distance' => $dist5,
            'water_price_rate' => $tariff->water_price_per_liter,
            'delivery_price_rate' => $tariff->delivery_price_per_km,
            'water_price' => $wPrice5,
            'delivery_price' => $dPrice5,
            'total_price' => $wPrice5 + $dPrice5,
            'status' => 'Pending Review',
            'payment_status' => 'Unpaid',
            'pending_reason' => 'Driver melaporkan kendala di jalan Lingkar Timur Sidoarjo: ban kiri belakang bocor saat perjalanan.',
        ]);

        Assignment::create([
            'order_id' => $ord5->id,
            'driver_id' => $driver3->id,
            'vehicle_id' => $v4->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now()->subHours(2),
            'accepted_at' => now()->subHours(1)->addMinutes(45),
            'started_at' => now()->subHour(),
            'status' => 'Cancelled',
            'driver_issue_reason' => 'Ban kiri belakang armada bocor di Jl. Lingkar Timur Candi, Sidoarjo. Menunggu penggantian driver/armada.',
        ]);

        // 7. Manual Expenses
        FinancialTransaction::create([
            'type' => 'expense',
            'category' => 'Bensin/Solar',
            'amount' => 450000.00,
            'transaction_date' => Carbon::today(),
            'description' => 'Pengisian Solar Dexlite 35 Liter armada W 9102 SDB',
            'created_by' => $admin->id,
        ]);
        Expense::create([
            'category' => 'Bensin/Solar',
            'amount' => 450000.00,
            'transaction_date' => Carbon::today(),
            'description' => 'Pengisian Solar Dexlite 35 Liter armada W 9102 SDB',
            'created_by' => $admin->id,
        ]);

        FinancialTransaction::create([
            'type' => 'expense',
            'category' => 'Perawatan Armada',
            'amount' => 1850000.00,
            'transaction_date' => Carbon::today()->subDays(2),
            'description' => 'Penggantian filter air, pembersihan tangki food-grade armada L 9301 SBE',
            'created_by' => $admin->id,
        ]);
        Expense::create([
            'category' => 'Perawatan Armada',
            'amount' => 1850000.00,
            'transaction_date' => Carbon::today()->subDays(2),
            'description' => 'Penggantian filter air, pembersihan tangki food-grade armada L 9301 SBE',
            'created_by' => $admin->id,
        ]);

        FinancialTransaction::create([
            'type' => 'expense',
            'category' => 'Tol/Uang Jalan',
            'amount' => 250000.00,
            'transaction_date' => Carbon::today(),
            'description' => 'Uang saku dan e-toll rute pengiriman Gedangan - Tandes Surabaya',
            'created_by' => $admin->id,
        ]);
        Expense::create([
            'category' => 'Tol/Uang Jalan',
            'amount' => 250000.00,
            'transaction_date' => Carbon::today(),
            'description' => 'Uang saku dan e-toll rute pengiriman Gedangan - Tandes Surabaya',
            'created_by' => $admin->id,
        ]);

        // Link default drivers to vehicles for demo visibility
        $v2->update(['driver_id' => $driver2->id]);
        $v3->update(['driver_id' => $driver1->id]);

        // 8. Activity Logs
        ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'SYSTEM_INIT',
            'description' => 'Sistem Water Tanker Management Logistics diinisialisasi di Depo Ganting Gedangan, Sidoarjo.',
            'ip_address' => '127.0.0.1',
        ]);
        ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'ORDER_APPROVED',
            'description' => "Menyetujui pesanan {$ord2->order_number} dan menugaskan Driver Budi Santoso serta armada L 9201 SBC.",
            'ip_address' => '127.0.0.1',
        ]);
    }
}

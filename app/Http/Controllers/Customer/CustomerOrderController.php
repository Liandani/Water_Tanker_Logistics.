<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Rating;
use App\Models\Review;
use App\Models\TariffScheme;
use App\Models\TariffSetting;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    public function index(Request $request): View
    {
        $customer = Auth::user()->customer;
        $query = Order::where('customer_id', $customer->id)
            ->with(['activeAssignment.driver.user', 'activeAssignment.vehicle', 'rating'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('recipient_name', 'like', "%{$search}%")
                    ->orWhere('delivery_address', 'like', "%{$search}%");
            });
        }

        $orders = $query->paginate(10)->withQueryString();

        return view('customer.orders.index', compact('orders'));
    }

    public function create(): View
    {
        $customer = Auth::user()->customer;
        $tariff = TariffSetting::current();
        $activeSchemes = TariffScheme::where('is_active', true)->orderBy('id')->get();

        return view('customer.orders.create', compact('customer', 'tariff', 'activeSchemes'));
    }

    public function calculateApi(Request $request): JsonResponse
    {
        $request->validate([
            'volume' => ['required', 'integer', 'min:500'],
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
        ]);

        $tariff = TariffSetting::current();
        $volume = (int) $request->volume;
        $destLat = (float) $request->latitude;
        $destLng = (float) $request->longitude;

        $distance = Order::calculateHaversineDistance(
            (float) $tariff->depot_latitude,
            (float) $tariff->depot_longitude,
            $destLat,
            $destLng
        );

        $fleetInfo = Order::determineFleetCategory($volume);
        $pricing = Order::calculatePricing($volume, $distance, $tariff);

        return response()->json([
            'success' => true,
            'volume' => $volume,
            'distance_km' => $distance,
            'fleet_recommendation' => $fleetInfo['category'],
            'trips_count' => $fleetInfo['trips'],
            'water_price_rate' => (float) $tariff->water_price_per_liter,
            'delivery_price_rate' => (float) $tariff->delivery_price_per_km,
            'base_fee' => (float) $tariff->base_fee,
            'water_price' => $pricing['water_price'],
            'delivery_price' => $pricing['delivery_price'],
            'scheme_adjustment' => $pricing['scheme_adjustment'],
            'applied_schemes' => $pricing['applied_schemes'],
            'total_price' => $pricing['total_price'],
            'formatted' => [
                'water_price' => 'Rp '.number_format($pricing['water_price'], 0, ',', '.'),
                'delivery_price' => 'Rp '.number_format($pricing['delivery_price'], 0, ',', '.'),
                'scheme_adjustment' => ($pricing['scheme_adjustment'] < 0 ? '- ' : '+ ').'Rp '.number_format(abs($pricing['scheme_adjustment']), 0, ',', '.'),
                'total_price' => 'Rp '.number_format($pricing['total_price'], 0, ',', '.'),
                'distance' => number_format($distance, 1, ',', '.').' km',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = Auth::user()->customer;
        $tariff = TariffSetting::current();

        $validated = $request->validate([
            'volume' => ['required', 'integer', 'min:500'],
            'delivery_address' => ['required', 'string'],
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'delivery_date' => ['required', 'date', 'after_or_equal:today'],
            'recipient_name' => ['nullable', 'string', 'max:255'],
            'recipient_phone' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string'],
        ]);

        $volume = (int) $validated['volume'];
        $distance = Order::calculateHaversineDistance(
            (float) $tariff->depot_latitude,
            (float) $tariff->depot_longitude,
            (float) $validated['latitude'],
            (float) $validated['longitude']
        );

        $fleetInfo = Order::determineFleetCategory($volume);
        $pricing = Order::calculatePricing($volume, $distance, $tariff);

        $orderNumber = 'ORD-'.date('Ymd').'-'.str_pad((string) (Order::whereDate('created_at', today())->count() + 1), 4, '0', STR_PAD_LEFT);

        $order = Order::create([
            'order_number' => $orderNumber,
            'customer_id' => $customer->id,
            'volume' => $volume,
            'fleet_category_recommendation' => $fleetInfo['category'],
            'trips_count' => $fleetInfo['trips'],
            'delivery_address' => $validated['delivery_address'],
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'delivery_date' => $validated['delivery_date'],
            'recipient_name' => $validated['recipient_name'] ?? $customer->contact_person,
            'recipient_phone' => $validated['recipient_phone'] ?? Auth::user()->phone,
            'notes' => $validated['notes'] ?? null,
            'estimated_distance' => $distance,
            'water_price_rate' => $tariff->water_price_per_liter,
            'delivery_price_rate' => $tariff->delivery_price_per_km,
            'water_price' => $pricing['water_price'],
            'delivery_price' => $pricing['delivery_price'],
            'total_price' => $pricing['total_price'],
            'status' => 'Pending',
            'payment_status' => 'Unpaid',
        ]);

        NotificationService::notifyAdmins(
            'Pesanan Air Baru Masuk',
            "Pesanan {$order->order_number} ({$order->volume} L) dibuat oleh {$customer->company_name}.",
            route('admin.orders.show', $order->id),
            'info',
            $order->id
        );

        NotificationService::notifyCustomer(
            $order,
            'Pesanan Berhasil Dibuat',
            "Pesanan {$order->order_number} berhasil dibuat dan sedang menunggu validasi admin.",
            route('customer.orders.show', $order->id),
            'success'
        );

        ActivityLog::log('ORDER_CREATED', "Pesanan {$order->order_number} dibuat oleh {$customer->company_name}.", Auth::id());

        return redirect()->route('customer.orders.show', $order->id)
            ->with('success', 'Pesanan air berhasil dibuat dan sedang menunggu verifikasi Admin.');
    }

    public function show(Order $order): View
    {
        $this->authorizeCustomer($order);

        $order->load([
            'customer.user',
            'activeAssignment.driver.user',
            'activeAssignment.vehicle',
            'activeAssignment.latestLocation',
            'activeAssignment.locations',
            'activeAssignment.proof',
            'document',
            'rating',
            'review',
        ]);

        $tariff = TariffSetting::current();

        return view('customer.orders.show', compact('order', 'tariff'));
    }

    public function tracking(Order $order): View
    {
        $this->authorizeCustomer($order);

        $order->load([
            'customer',
            'activeAssignment.driver.user',
            'activeAssignment.vehicle',
            'activeAssignment.latestLocation',
            'activeAssignment.locations',
            'activeAssignment.proof',
        ]);

        $tariff = TariffSetting::current();

        return view('customer.orders.tracking', compact('order', 'tariff'));
    }

    public function trackingLocationApi(Order $order): JsonResponse
    {
        $this->authorizeCustomer($order);

        $tariff = TariffSetting::current();
        $assignment = $order->activeAssignment;

        if (! $assignment || ! $assignment->driver || ! in_array($order->status, ['Diproses', 'Dikirim', 'Selesai'], true)) {
            return response()->json([
                'live_tracking_active' => false,
                'is_moving' => false,
                'status' => $order->status,
                'assignment_status' => $assignment?->status,
                'status_label' => 'Menunggu penugasan driver & armada oleh Admin',
                'depot_latitude' => (float) $tariff->depot_latitude,
                'depot_longitude' => (float) $tariff->depot_longitude,
                'dest_latitude' => (float) $order->latitude,
                'dest_longitude' => (float) $order->longitude,
                'dest_address' => $order->delivery_address,
                'message' => 'Tracking aktif setelah Admin menugaskan driver dan armada.',
            ]);
        }

        $assignment->loadMissing(['driver.user', 'vehicle', 'latestLocation']);
        $latestLocation = $assignment->latestLocation;

        $driverLat = $latestLocation
            ? (float) $latestLocation->latitude
            : (float) ($assignment->driver->current_latitude ?? $tariff->depot_latitude);

        $driverLng = $latestLocation
            ? (float) $latestLocation->longitude
            : (float) ($assignment->driver->current_longitude ?? $tariff->depot_longitude);

        $remainingDistance = Order::calculateHaversineDistance(
            $driverLat,
            $driverLng,
            (float) $order->latitude,
            (float) $order->longitude
        );

        $speedKmh = $latestLocation && $latestLocation->speed !== null && (float) $latestLocation->speed > 5
            ? (float) $latestLocation->speed
            : 30.0;

        $etaMinutes = $order->status === 'Selesai'
            ? 0
            : max(1, (int) ceil(($remainingDistance / $speedKmh) * 60));

        $statusLabel = match (true) {
            $order->status === 'Selesai' || $assignment->status === 'Completed' => 'Pengiriman telah selesai dan air telah diterima',
            $assignment->status === 'Filling Water' => 'Driver tiba di lokasi — proses pengisian air ke tangki Anda',
            $order->status === 'Dikirim' || $assignment->status === 'In Transit' => 'Driver sedang dalam perjalanan menuju lokasi Anda',
            $assignment->status === 'Accepted' => 'Driver menerima tugas & bersiap berangkat dari Depo',
            default => 'Armada & Driver telah ditugaskan, menunggu konfirmasi keberangkatan',
        };

        $breadcrumbs = $assignment->locations()
            ->orderBy('recorded_at')
            ->get(['latitude', 'longitude', 'speed', 'heading', 'recorded_at'])
            ->map(fn ($loc): array => [
                'lat' => (float) $loc->latitude,
                'lng' => (float) $loc->longitude,
                'recorded_at' => $loc->recorded_at?->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'live_tracking_active' => true,
            'is_moving' => $order->status === 'Dikirim',
            'status' => $order->status,
            'assignment_status' => $assignment->status,
            'status_label' => $statusLabel,
            'driver_name' => $assignment->driver->user->name,
            'driver_phone' => $assignment->driver->user->phone,
            'driver_avatar' => $assignment->driver->user->avatar ? asset('storage/'.$assignment->driver->user->avatar) : null,
            'driver_rating' => $assignment->driver->averageRating(),
            'plate_number' => $assignment->vehicle->plate_number,
            'vehicle_type' => $assignment->vehicle->vehicle_type,
            'brand_model' => $assignment->vehicle->brand_model,
            'driver_latitude' => $driverLat,
            'driver_longitude' => $driverLng,
            'speed' => $latestLocation?->speed !== null ? (float) $latestLocation->speed : null,
            'heading' => $latestLocation?->heading !== null ? (float) $latestLocation->heading : null,
            'depot_latitude' => (float) $tariff->depot_latitude,
            'depot_longitude' => (float) $tariff->depot_longitude,
            'dest_latitude' => (float) $order->latitude,
            'dest_longitude' => (float) $order->longitude,
            'dest_address' => $order->delivery_address,
            'remaining_distance_km' => $remainingDistance,
            'eta_minutes' => $etaMinutes,
            'breadcrumbs' => $breadcrumbs,
            'last_update' => $latestLocation?->recorded_at
                ? $latestLocation->recorded_at->diffForHumans()
                : ($assignment->driver->last_location_update?->diffForHumans() ?? 'Baru saja'),
        ]);
    }

    public function invoice(Order $order): View
    {
        $this->authorizeCustomer($order);

        $order->load(['customer.user', 'activeAssignment.driver.user', 'activeAssignment.vehicle', 'document']);
        $tariff = TariffSetting::current();

        return view('customer.orders.invoice', compact('order', 'tariff'));
    }

    public function rate(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeCustomer($order);

        if ($order->status !== 'Selesai') {
            return back()->with('error', 'Rating hanya dapat diberikan pada pesanan yang telah selesai.');
        }

        if ($order->rating || $order->review) {
            return back()->with('error', 'Anda telah memberikan rating untuk pesanan ini.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'app_satisfaction' => ['nullable', 'integer', 'min:1', 'max:5'],
            'ease_of_use' => ['nullable', 'string', 'max:100'],
            'service_speed' => ['nullable', 'string', 'max:100'],
            'recommend_app' => ['nullable', 'boolean'],
            'review' => ['nullable', 'string', 'max:1000'],
        ]);

        $assignment = $order->activeAssignment;
        if (! $assignment || ! $assignment->driver_id) {
            return back()->with('error', 'Driver tidak ditemukan untuk pesanan ini.');
        }

        $appSatisfaction = (int) ($validated['app_satisfaction'] ?? $validated['rating']);
        $easeOfUse = $validated['ease_of_use'] ?? 'Mudah';
        $serviceSpeed = $validated['service_speed'] ?? 'Cepat';
        $recommendApp = $request->has('recommend_app')
            ? $request->boolean('recommend_app')
            : ($validated['rating'] >= 4);

        DB::transaction(function () use ($order, $assignment, $validated, $appSatisfaction, $easeOfUse, $serviceSpeed, $recommendApp): void {
            Rating::create([
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'driver_id' => $assignment->driver_id,
                'rating' => $validated['rating'],
                'review' => $validated['review'] ?? null,
            ]);

            Review::create([
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'driver_id' => $assignment->driver_id,
                'driver_rating' => $validated['rating'],
                'app_satisfaction' => $appSatisfaction,
                'ease_of_use' => $easeOfUse,
                'service_speed' => $serviceSpeed,
                'recommend_app' => $recommendApp,
                'review' => $validated['review'] ?? null,
            ]);
        });

        $driverName = $assignment->driver->user->name;

        NotificationService::notifyDriver(
            $assignment->driver->user,
            'Penilaian Pelanggan Diterima',
            "Pelanggan {$order->customer->company_name} memberikan rating {$validated['rating']} bintang untuk pesanan {$order->order_number}.",
            route('driver.jobs.show', $assignment->id),
            'success',
            $order->id
        );

        NotificationService::notifyAdmins(
            'Rating & Survei Baru',
            "Pelanggan {$order->customer->company_name} memberikan rating {$validated['rating']}/5 untuk driver {$driverName} (Order {$order->order_number}).",
            route('admin.ratings.index'),
            'info',
            $order->id
        );

        ActivityLog::log(
            'RATING_SUBMITTED',
            "Rating {$validated['rating']} bintang untuk driver {$driverName} pada pesanan {$order->order_number}.",
            Auth::id()
        );

        return back()->with('success', 'Terima kasih! Ulasan driver dan survei kepuasan Anda berhasil disimpan.');
    }

    protected function authorizeCustomer(Order $order): void
    {
        $customer = Auth::user()->customer;
        if (! $customer || $order->customer_id !== $customer->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk pesanan ini.');
        }
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\DeliveryDocument;
use App\Models\Driver;
use App\Models\Order;
use App\Models\Vehicle;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderManagementController extends Controller
{
    public function index(Request $request): View
    {
        $query = Order::with(['customer.user', 'activeAssignment.driver.user', 'activeAssignment.vehicle'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('recipient_name', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('company_name', 'like', "%{$search}%")
                            ->orWhere('contact_person', 'like', "%{$search}%");
                    });
            });
        }

        $orders = $query->paginate(10)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order): View
    {
        $order->load([
            'customer.user',
            'assignments.driver.user',
            'assignments.vehicle',
            'assignments.proof',
            'documents',
            'financialTransaction',
            'rating',
        ]);

        // Verified non-off-duty drivers so demo driver Budi Santoso & others are always selectable
        $availableDrivers = Driver::where('verification_status', 'verified')
            ->where('availability_status', '!=', 'Libur')
            ->with('user')
            ->withCount([
                'assignments as active_jobs_count' => function ($q): void {
                    $q->whereIn('status', ['Assigned', 'Accepted', 'In Transit', 'Filling Water']);
                },
            ])
            ->get()
            ->sortBy(function (Driver $driver): array {
                $name = (string) ($driver->user?->name ?? '');
                $isDemoBudi = stripos($name, 'Budi Santoso') !== false ? 0 : 1;

                return [$isDemoBudi, $driver->active_jobs_count, $name];
            })
            ->values();

        // Available ready vehicles for new approval
        $availableVehicles = Vehicle::where('status', 'Ready')
            ->whereDoesntHave('assignments', function ($q): void {
                $q->whereIn('status', ['Assigned', 'Accepted', 'In Transit', 'Filling Water']);
            })
            ->with('driver.user')
            ->get();

        // Vehicles eligible for reassign (ready vehicles + currently assigned vehicle on this order)
        $currentVehicleId = $order->activeAssignment?->vehicle_id;
        $reassignVehicles = Vehicle::where(function ($q) use ($currentVehicleId): void {
            $q->where('status', 'Ready')
                ->whereDoesntHave('assignments', function ($aq): void {
                    $aq->whereIn('status', ['Assigned', 'Accepted', 'In Transit', 'Filling Water']);
                });

            if ($currentVehicleId) {
                $q->orWhere('id', $currentVehicleId);
            }
        })
            ->with('driver.user')
            ->get();

        return view('admin.orders.show', compact(
            'order',
            'availableDrivers',
            'availableVehicles',
            'reassignVehicles'
        ));
    }

    public function approve(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'driver_id' => ['required', 'exists:drivers,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
        ]);

        $driver = Driver::with('user')->findOrFail($validated['driver_id']);
        $vehicle = Vehicle::findOrFail($validated['vehicle_id']);

        if ($driver->verification_status !== 'verified') {
            return back()->with('error', "Driver {$driver->user->name} belum terverifikasi.");
        }

        if ($driver->availability_status === 'Libur') {
            return back()->with('error', "Driver {$driver->user->name} sedang berstatus Libur.");
        }

        if ($vehicle->status !== 'Ready') {
            return back()->with('error', "Armada {$vehicle->plate_number} sedang {$vehicle->status} dan tidak dapat ditugaskan.");
        }

        if ($order->volume > $vehicle->capacity && $order->trips_count <= 1) {
            return back()->with('error', "Kapasitas armada ({$vehicle->capacity} L) kurang dari volume pesanan ({$order->volume} L). Silakan pilih armada berkapasitas lebih besar.");
        }

        $vehicleBusy = Assignment::where('vehicle_id', $vehicle->id)
            ->whereIn('status', ['Assigned', 'Accepted', 'In Transit', 'Filling Water'])
            ->exists();

        if ($vehicleBusy) {
            return back()->with('error', "Armada {$vehicle->plate_number} sedang ditugaskan pada order lain.");
        }

        DB::transaction(function () use ($order, $driver, $vehicle): void {
            $assignment = Assignment::create([
                'order_id' => $order->id,
                'driver_id' => $driver->id,
                'vehicle_id' => $vehicle->id,
                'assigned_by' => Auth::id(),
                'assigned_at' => now(),
                'status' => 'Assigned',
            ]);

            $order->update([
                'status' => 'Diproses',
                'pending_reason' => null,
                'cancellation_reason' => null,
            ]);

            $vehicle->update(['status' => 'On Duty']);

            $documentNumber = DeliveryDocument::generateDocumentNumber();
            DeliveryDocument::create([
                'order_id' => $order->id,
                'assignment_id' => $assignment->id,
                'document_number' => $documentNumber,
                'revision' => 1,
                'issued_at' => now(),
                'issued_by' => Auth::id(),
            ]);

            ActivityLog::log(
                'ORDER_APPROVED',
                "Menyetujui order {$order->order_number}, menugaskan Driver {$driver->user->name} dan armada {$vehicle->plate_number}. Surat Jalan {$documentNumber} diterbitkan."
            );
        });

        NotificationService::notifyDriver(
            $driver->user,
            'Penugasan Pengiriman Baru!',
            "Anda mendapatkan tugas baru untuk order {$order->order_number} ({$order->volume} L ke {$order->customer->company_name}). Harap segera konfirmasi.",
            route('driver.jobs.index'),
            'info',
            $order->id
        );

        NotificationService::notifyCustomer(
            $order,
            'Pesanan Disetujui',
            "Pesanan {$order->order_number} telah disetujui. Armada {$vehicle->plate_number} dan Driver {$driver->user->name} telah ditugaskan.",
            route('customer.orders.show', $order->id),
            'success'
        );

        return back()->with('success', "Pesanan {$order->order_number} berhasil disetujui. Driver {$driver->user->name} & Armada {$vehicle->plate_number} telah ditugaskan.");
    }

    public function pending(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $order->update([
            'status' => 'Pending',
            'pending_reason' => $validated['reason'],
        ]);

        NotificationService::notifyCustomer(
            $order,
            'Pesanan Ditunda',
            "Pesanan {$order->order_number} ditunda oleh Admin. Alasan: {$validated['reason']}",
            route('customer.orders.show', $order->id),
            'warning'
        );

        ActivityLog::log('ORDER_PENDING', "Menunda order {$order->order_number}. Alasan: {$validated['reason']}");

        return back()->with('warning', "Status pesanan {$order->order_number} diubah menjadi Pending dengan alasan tersimpan.");
    }

    public function markConstrainedCancel(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        DB::transaction(function () use ($order, $validated): void {
            $activeAssignment = $order->activeAssignment;
            if ($activeAssignment) {
                $activeAssignment->update([
                    'status' => 'Cancelled',
                    'driver_issue_reason' => $validated['reason'],
                ]);

                $otherActiveForVehicle = Assignment::where('vehicle_id', $activeAssignment->vehicle_id)
                    ->where('id', '!=', $activeAssignment->id)
                    ->whereIn('status', ['Assigned', 'Accepted', 'In Transit', 'Filling Water'])
                    ->exists();

                if (! $otherActiveForVehicle) {
                    $activeAssignment->vehicle->update(['status' => 'Ready']);
                }

                $otherActiveForDriver = Assignment::where('driver_id', $activeAssignment->driver_id)
                    ->where('id', '!=', $activeAssignment->id)
                    ->whereIn('status', ['In Transit', 'Filling Water'])
                    ->exists();

                $activeAssignment->driver->update([
                    'availability_status' => $otherActiveForDriver ? 'On Delivery' : 'Aktif',
                ]);
            }

            $order->update([
                'status' => 'Batal Terkendala',
                'cancellation_reason' => $validated['reason'],
                'pending_reason' => $validated['reason'],
            ]);

            ActivityLog::log(
                'ORDER_BATAL_TERKENDALA',
                "Status pesanan {$order->order_number} diubah menjadi Batal Terkendala. Alasan: {$validated['reason']}"
            );
        });

        NotificationService::notifyCustomer(
            $order,
            'Pesanan Batal Terkendala - Penjadwalan Driver Pengganti',
            "Pesanan {$order->order_number} mengalami kendala ({$validated['reason']}). Admin akan segera menugaskan driver pengganti.",
            route('customer.orders.show', $order->id),
            'warning'
        );

        return back()->with('warning', "Status pesanan {$order->order_number} diubah menjadi Batal Terkendala. Anda sekarang dapat mengganti driver.");
    }

    public function reject(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        DB::transaction(function () use ($order, $validated): void {
            $order->update([
                'status' => 'Dibatalkan',
                'rejection_reason' => $validated['reason'],
            ]);

            if ($activeAssignment = $order->activeAssignment) {
                $activeAssignment->update(['status' => 'Cancelled']);
                $activeAssignment->vehicle->update(['status' => 'Ready']);
                $activeAssignment->driver->update(['availability_status' => 'Aktif']);
            }

            ActivityLog::log('ORDER_REJECTED', "Menolak order {$order->order_number}. Alasan: {$validated['reason']}");
        });

        NotificationService::notifyCustomer(
            $order,
            'Pesanan Ditolak',
            "Mohon maaf, pesanan {$order->order_number} ditolak oleh Admin. Alasan: {$validated['reason']}",
            route('customer.orders.show', $order->id),
            'danger'
        );

        return back()->with('info', "Pesanan {$order->order_number} berhasil ditolak.");
    }

    public function reassign(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'driver_id' => ['required', 'exists:drivers,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
        ]);

        if (! in_array($order->status, ['Pending Review', 'Batal Terkendala', 'Diproses', 'Dikirim'], true)) {
            return back()->with('error', "Status pesanan {$order->status} tidak dapat diganti driver.");
        }

        $driver = Driver::with('user')->findOrFail($validated['driver_id']);
        $vehicle = Vehicle::findOrFail($validated['vehicle_id']);
        $oldAssignment = $order->activeAssignment;

        if ($driver->verification_status !== 'verified') {
            return back()->with('error', "Driver {$driver->user->name} belum terverifikasi.");
        }

        if ($driver->availability_status === 'Libur') {
            return back()->with('error', "Driver {$driver->user->name} sedang berstatus Libur.");
        }

        $isSameVehicle = $oldAssignment && (int) $oldAssignment->vehicle_id === (int) $vehicle->id;
        if (! $isSameVehicle && $vehicle->status !== 'Ready') {
            return back()->with('error', "Armada {$vehicle->plate_number} sedang {$vehicle->status}.");
        }

        if ($order->volume > $vehicle->capacity && $order->trips_count <= 1) {
            return back()->with('error', "Kapasitas armada ({$vehicle->capacity} L) kurang dari volume pesanan ({$order->volume} L).");
        }

        DB::transaction(function () use ($order, $driver, $vehicle, $oldAssignment, $isSameVehicle): void {
            if ($oldAssignment) {
                $oldAssignment->update(['status' => 'Cancelled']);

                if (! $isSameVehicle) {
                    $oldAssignment->vehicle->update(['status' => 'Ready']);
                }

                $otherActiveForOldDriver = Assignment::where('driver_id', $oldAssignment->driver_id)
                    ->where('id', '!=', $oldAssignment->id)
                    ->whereIn('status', ['In Transit', 'Filling Water'])
                    ->exists();

                $oldAssignment->driver->update([
                    'availability_status' => $otherActiveForOldDriver ? 'On Delivery' : 'Aktif',
                ]);
            }

            $assignment = Assignment::create([
                'order_id' => $order->id,
                'driver_id' => $driver->id,
                'vehicle_id' => $vehicle->id,
                'assigned_by' => Auth::id(),
                'assigned_at' => now(),
                'status' => 'Assigned',
            ]);

            $order->update([
                'status' => 'Diproses',
                'pending_reason' => null,
                'cancellation_reason' => null,
            ]);

            $vehicle->update(['status' => 'On Duty']);

            $revisionCount = DeliveryDocument::where('order_id', $order->id)->count() + 1;
            $documentNumber = DeliveryDocument::generateDocumentNumber();

            DeliveryDocument::create([
                'order_id' => $order->id,
                'assignment_id' => $assignment->id,
                'document_number' => $documentNumber,
                'revision' => $revisionCount,
                'issued_at' => now(),
                'issued_by' => Auth::id(),
            ]);

            ActivityLog::log(
                'ORDER_REASSIGNED',
                "Penggantian driver / penugasan ulang order {$order->order_number} kepada Driver {$driver->user->name} & armada {$vehicle->plate_number}. Surat Jalan {$documentNumber} revisi {$revisionCount} diterbitkan."
            );
        });

        NotificationService::notifyDriver(
            $driver->user,
            'Penugasan Pengiriman Baru (Pengganti)',
            "Anda mendapatkan tugas pengiriman pesanan {$order->order_number} ({$order->volume} L).",
            route('driver.jobs.index'),
            'info',
            $order->id
        );

        NotificationService::notifyCustomer(
            $order,
            'Driver & Armada Diperbarui',
            "Pesanan {$order->order_number} kini ditugaskan kepada armada {$vehicle->plate_number} dan driver {$driver->user->name}.",
            route('customer.orders.show', $order->id),
            'info'
        );

        return back()->with('success', "Penggantian driver kepada {$driver->user->name} berhasil dilakukan dan Surat Izin Jalan revisi telah dibuat.");
    }
}

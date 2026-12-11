<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Driver;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VehicleManagementController extends Controller
{
    public function index(Request $request): View
    {
        $query = Vehicle::with([
            'driver.user',
            'currentAssignment.driver.user',
            'currentAssignment.order',
        ])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('capacity')) {
            $query->where('capacity', $request->capacity);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('plate_number', 'like', "%{$search}%")
                    ->orWhere('brand_model', 'like', "%{$search}%")
                    ->orWhere('vehicle_type', 'like', "%{$search}%");
            });
        }

        $vehicles = $query->paginate(10)->withQueryString();

        return view('admin.vehicles.index', compact('vehicles'));
    }

    public function create(): View
    {
        $drivers = Driver::with('user')->orderBy('id')->get();

        return view('admin.vehicles.create', compact('drivers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plate_number' => ['required', 'string', 'max:20', 'unique:vehicles'],
            'capacity' => ['required', 'integer', 'min:1000'],
            'vehicle_type' => ['required', 'string'],
            'brand_model' => ['nullable', 'string', 'max:255'],
            'driver_id' => ['nullable', 'exists:drivers,id'],
            'status' => ['required', 'in:Ready,On Duty,Maintenance'],
            'notes' => ['nullable', 'string'],
        ]);

        $vehicle = Vehicle::create([
            'plate_number' => strtoupper(trim($validated['plate_number'])),
            'capacity' => $validated['capacity'],
            'vehicle_type' => $validated['vehicle_type'],
            'brand_model' => $validated['brand_model'],
            'driver_id' => $validated['driver_id'] ?? null,
            'status' => $validated['status'],
            'notes' => $validated['notes'],
            'current_latitude' => -7.3964000,
            'current_longitude' => 112.7050000,
        ]);

        $driverName = $vehicle->driver?->user?->name;
        $driverDesc = $driverName ? " dengan driver {$driverName}" : '';

        ActivityLog::log(
            'VEHICLE_CREATED_ADMIN',
            "Admin menambahkan armada baru {$vehicle->plate_number} ({$vehicle->vehicle_type}){$driverDesc}."
        );

        return redirect()->route('admin.vehicles.index')
            ->with('success', "Armada {$vehicle->plate_number} berhasil ditambahkan.");
    }

    public function edit(Vehicle $vehicle): View
    {
        $vehicle->load(['driver.user', 'currentAssignment.driver.user', 'currentAssignment.order']);
        $drivers = Driver::with('user')->orderBy('id')->get();

        return view('admin.vehicles.edit', compact('vehicle', 'drivers'));
    }

    public function update(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $validated = $request->validate([
            'plate_number' => ['required', 'string', 'max:20', 'unique:vehicles,plate_number,'.$vehicle->id],
            'capacity' => ['required', 'integer', 'min:1000'],
            'vehicle_type' => ['required', 'string'],
            'brand_model' => ['nullable', 'string', 'max:255'],
            'driver_id' => ['nullable', 'exists:drivers,id'],
            'status' => ['required', 'in:Ready,On Duty,Maintenance'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($vehicle, $validated): void {
            $vehicle->update([
                'plate_number' => strtoupper(trim($validated['plate_number'])),
                'capacity' => $validated['capacity'],
                'vehicle_type' => $validated['vehicle_type'],
                'brand_model' => $validated['brand_model'],
                'driver_id' => $validated['driver_id'] ?? null,
                'status' => $validated['status'],
                'notes' => $validated['notes'],
            ]);

            if (! empty($validated['driver_id']) && ($activeAssignment = $vehicle->currentAssignment)) {
                if ((int) $activeAssignment->driver_id !== (int) $validated['driver_id']) {
                    $activeAssignment->update(['driver_id' => $validated['driver_id']]);
                }
            }
        });

        ActivityLog::log('VEHICLE_UPDATED_ADMIN', "Admin memperbarui data armada {$vehicle->plate_number}.");

        return redirect()->route('admin.vehicles.index')
            ->with('success', "Armada {$vehicle->plate_number} berhasil diperbarui.");
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        if ($vehicle->status === 'On Duty') {
            return back()->with('error', 'Tidak dapat menghapus armada yang sedang bertugas (On Duty).');
        }

        $plate = $vehicle->plate_number;
        $vehicle->delete();

        ActivityLog::log('VEHICLE_DELETED_ADMIN', "Admin menghapus data armada {$plate}.");

        return redirect()->route('admin.vehicles.index')
            ->with('success', "Armada {$plate} berhasil dihapus.");
    }
}

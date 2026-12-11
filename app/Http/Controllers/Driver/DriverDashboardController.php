<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DriverDashboardController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $user = Auth::user();
        $driver = $user->driver;

        if (! $driver) {
            return redirect()->route('login')->with('error', 'Profil driver tidak ditemukan.');
        }

        if ($driver->verification_status === 'pending') {
            return redirect()->route('driver.pending');
        }

        // All active / ongoing tasks (newest first so newly approved order appears right at the top)
        $activeJobs = Assignment::where('driver_id', $driver->id)
            ->whereIn('status', ['Assigned', 'Accepted', 'In Transit', 'Filling Water'])
            ->with(['order.customer.user', 'vehicle', 'document'])
            ->latest('id')
            ->get();

        $activeJob = $activeJobs->first();

        $tasksToday = Assignment::where('driver_id', $driver->id)
            ->whereDate('assigned_at', today())
            ->count();

        $completedTotal = Assignment::where('driver_id', $driver->id)
            ->where('status', 'Completed')
            ->count();

        $recentJobs = Assignment::where('driver_id', $driver->id)
            ->with(['order.customer', 'vehicle', 'proof'])
            ->latest()
            ->take(5)
            ->get();

        return view('driver.dashboard', compact(
            'driver',
            'activeJob',
            'activeJobs',
            'tasksToday',
            'completedTotal',
            'recentJobs'
        ));
    }

    public function toggleAvailability(Request $request): RedirectResponse
    {
        $driver = Auth::user()->driver;

        $hasActiveJob = Assignment::where('driver_id', $driver->id)
            ->whereIn('status', ['Accepted', 'In Transit', 'Filling Water'])
            ->exists();

        if ($hasActiveJob) {
            return back()->with('error', 'Anda tidak dapat mengubah status menjadi Libur saat sedang menjalankan tugas pengiriman.');
        }

        $newStatus = $driver->availability_status === 'Aktif' ? 'Libur' : 'Aktif';
        $driver->update(['availability_status' => $newStatus]);

        ActivityLog::log('DRIVER_STATUS_CHANGE', "Driver {$driver->user->name} mengubah status kerja menjadi {$newStatus}.", Auth::id());

        return back()->with('success', "Status kerja berhasil diubah menjadi: {$newStatus}");
    }

    public function profile(): View
    {
        $driver = Auth::user()->driver;

        return view('driver.profile', compact('driver'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $driver = $user->driver;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'license_number' => ['nullable', 'string', 'max:50'],
            'identity_number' => ['nullable', 'string', 'max:50'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],
        ]);

        $userData = [
            'name' => $validated['name'],
            'phone' => $validated['phone'],
        ];

        if ($request->hasFile('avatar')) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $userData['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($userData);

        $driver->update([
            'license_number' => $validated['license_number'] ?? $driver->license_number,
            'identity_number' => $validated['identity_number'] ?? $driver->identity_number,
        ]);

        ActivityLog::log('DRIVER_PROFILE_UPDATED', "Driver {$user->name} memperbarui profil/foto.", $user->id);

        return back()->with('success', 'Profil dan foto driver berhasil diperbarui.');
    }
}

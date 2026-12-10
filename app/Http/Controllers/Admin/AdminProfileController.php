<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminProfileController extends Controller
{
    public function index(Request $request): View
    {
        $currentAdmin = Auth::user();

        $activeThreshold = now()->subMinutes(15);
        $activeSessionUserIds = DB::table('sessions')
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', $activeThreshold->timestamp)
            ->pluck('user_id')
            ->unique()
            ->map(fn ($id): int => (int) $id)
            ->all();

        $allAdmins = User::where('role', 'admin')
            ->orderBy('id')
            ->get()
            ->map(function (User $admin) use ($activeSessionUserIds, $activeThreshold): User {
                $isSessionActive = in_array($admin->id, $activeSessionUserIds, true);
                $isRecentlySeen = $admin->last_seen_at !== null && $admin->last_seen_at->greaterThanOrEqualTo($activeThreshold);
                $admin->setAttribute('is_currently_online', (bool) ($admin->is_online || $isSessionActive || $isRecentlySeen));

                return $admin;
            });

        $branches = $allAdmins
            ->pluck('branch_name')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $totalAdmins = $allAdmins->count();
        $onlineCount = $allAdmins->where('is_currently_online', true)->count();
        $offlineCount = $totalAdmins - $onlineCount;

        $admins = $allAdmins->filter(function (User $admin) use ($request): bool {
            if ($request->filled('branch') && $admin->branch_name !== $request->branch) {
                return false;
            }

            if ($request->filled('login_status')) {
                $wantOnline = $request->login_status === 'online';
                if ((bool) $admin->getAttribute('is_currently_online') !== $wantOnline) {
                    return false;
                }
            }

            if ($request->filled('search')) {
                $needle = mb_strtolower((string) $request->search);
                $haystack = mb_strtolower(
                    ($admin->name ?? '').' '.
                    ($admin->email ?? '').' '.
                    ($admin->branch_name ?? '').' '.
                    ($admin->position ?? '').' '.
                    ($admin->employee_code ?? '')
                );

                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        })->values();

        return view('admin.profile.index', compact(
            'currentAdmin',
            'admins',
            'branches',
            'totalAdmins',
            'onlineCount',
            'offlineCount'
        ));
    }

    public function updateSelf(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'branch_name' => ['required', 'string', 'max:150'],
            'position' => ['nullable', 'string', 'max:150'],
            'employee_code' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $data = [
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'branch_name' => $validated['branch_name'],
            'position' => $validated['position'] ?? null,
            'employee_code' => $validated['employee_code'] ?? null,
            'address' => $validated['address'] ?? null,
        ];

        if ($request->hasFile('avatar')) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        ActivityLog::log(
            'ADMIN_PROFILE_UPDATED',
            "Admin {$user->name} memperbarui profil & data cabang ({$user->branch_name})."
        );

        return back()->with('success', 'Profil admin Anda berhasil diperbarui.');
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'branch_name' => ['required', 'string', 'max:150'],
            'position' => ['nullable', 'string', 'max:150'],
            'employee_code' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $newAdmin = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'branch_name' => $validated['branch_name'],
            'position' => $validated['position'] ?? 'Admin Cabang',
            'employee_code' => $validated['employee_code'] ?? null,
            'address' => $validated['address'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => 'admin',
            'status' => 'active',
            'is_online' => false,
        ]);

        ActivityLog::log(
            'ADMIN_CREATED',
            "Menambahkan akun admin baru {$newAdmin->name} ({$newAdmin->branch_name})."
        );

        return back()->with('success', "Akun admin {$newAdmin->name} ({$newAdmin->branch_name}) berhasil ditambahkan.");
    }

    public function updateAdmin(Request $request, User $adminUser): RedirectResponse
    {
        if ($adminUser->role !== 'admin') {
            abort(404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'branch_name' => ['required', 'string', 'max:150'],
            'position' => ['nullable', 'string', 'max:150'],
            'employee_code' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        if ($adminUser->id === Auth::id() && $validated['status'] === 'inactive') {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $adminUser->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'branch_name' => $validated['branch_name'],
            'position' => $validated['position'] ?? null,
            'employee_code' => $validated['employee_code'] ?? null,
            'address' => $validated['address'] ?? null,
            'status' => $validated['status'],
        ]);

        ActivityLog::log(
            'ADMIN_DATA_UPDATED',
            "Memperbarui data admin {$adminUser->name} ({$adminUser->branch_name})."
        );

        return back()->with('success', "Data diri dan cabang admin {$adminUser->name} berhasil diperbarui.");
    }
}

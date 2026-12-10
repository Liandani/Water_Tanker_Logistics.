<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\TariffScheme;
use App\Models\TariffSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TariffController extends Controller
{
    public function index(): View
    {
        $tariff = TariffSetting::current();
        $schemes = TariffScheme::orderBy('id')->get();
        $activeCount = $schemes->where('is_active', true)->count();

        return view('admin.tariff.index', compact('tariff', 'schemes', 'activeCount'));
    }

    public function update(Request $request): RedirectResponse
    {
        $tariff = TariffSetting::current();

        $validated = $request->validate([
            'water_price_per_liter' => ['required', 'numeric', 'min:1'],
            'delivery_price_per_km' => ['required', 'numeric', 'min:0'],
            'base_fee' => ['required', 'numeric', 'min:0'],
            'company_name' => ['required', 'string', 'max:255'],
            'company_address' => ['nullable', 'string'],
            'company_phone' => ['nullable', 'string', 'max:50'],
            'company_email' => ['nullable', 'email', 'max:100'],
            'depot_latitude' => ['required', 'numeric'],
            'depot_longitude' => ['required', 'numeric'],
        ]);

        $tariff->update($validated);

        ActivityLog::log(
            'TARIFF_UPDATED',
            "Admin memperbarui tarif: Air Rp {$tariff->water_price_per_liter}/L, Ongkir Rp {$tariff->delivery_price_per_km}/km, Base Fee Rp {$tariff->base_fee}."
        );

        return back()->with('success', 'Konfigurasi tarif dasar dan operasional berhasil diperbarui.');
    }

    public function storeScheme(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'in:tarif_dasar,biaya_tambahan,diskon'],
            'type' => ['required', 'in:addition,discount'],
            'calculation_type' => ['required', 'in:fixed,per_liter,per_km,percentage'],
            'amount' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $scheme = TariffScheme::create([
            'name' => $validated['name'],
            'category' => $validated['category'],
            'type' => $validated['type'],
            'calculation_type' => $validated['calculation_type'],
            'amount' => $validated['amount'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLog::log(
            'TARIFF_SCHEME_CREATED',
            "Admin menambahkan skema tarif '{$scheme->name}' (".($scheme->is_active ? 'Aktif' : 'Nonaktif').').'
        );

        return back()->with('success', "Skema tarif \"{$scheme->name}\" berhasil ditambahkan.");
    }

    public function updateScheme(Request $request, TariffScheme $scheme): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'in:tarif_dasar,biaya_tambahan,diskon'],
            'type' => ['required', 'in:addition,discount'],
            'calculation_type' => ['required', 'in:fixed,per_liter,per_km,percentage'],
            'amount' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $scheme->update([
            'name' => $validated['name'],
            'category' => $validated['category'],
            'type' => $validated['type'],
            'calculation_type' => $validated['calculation_type'],
            'amount' => $validated['amount'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        ActivityLog::log('TARIFF_SCHEME_UPDATED', "Admin memperbarui skema tarif '{$scheme->name}'.");

        return back()->with('success', "Skema tarif \"{$scheme->name}\" berhasil diperbarui.");
    }

    public function toggleScheme(TariffScheme $scheme): RedirectResponse
    {
        $scheme->update([
            'is_active' => ! $scheme->is_active,
        ]);

        $statusLabel = $scheme->is_active ? 'Diaktifkan' : 'Dinonaktifkan';
        ActivityLog::log('TARIFF_SCHEME_TOGGLED', "Skema tarif '{$scheme->name}' {$statusLabel} oleh Admin.");

        return back()->with('success', "Skema tarif \"{$scheme->name}\" berhasil {$statusLabel}.");
    }

    public function bulkStatus(Request $request): RedirectResponse
    {
        $action = (string) $request->input('bulk_action', 'save_selected');

        if ($action === 'activate_all') {
            TariffScheme::query()->update(['is_active' => true]);
            ActivityLog::log('TARIFF_SCHEMES_BULK_ON', 'Admin mengaktifkan seluruh daftar skema tarif secara bersamaan.');

            return back()->with('success', 'Seluruh skema tarif berhasil diaktifkan bersamaan.');
        }

        if ($action === 'deactivate_all') {
            TariffScheme::query()->update(['is_active' => false]);
            ActivityLog::log('TARIFF_SCHEMES_BULK_OFF', 'Admin menonaktifkan seluruh daftar skema tarif.');

            return back()->with('success', 'Seluruh skema tarif berhasil dinonaktifkan.');
        }

        $activeIds = array_map('intval', (array) $request->input('active_ids', []));
        TariffScheme::whereIn('id', $activeIds)->update(['is_active' => true]);
        TariffScheme::whereNotIn('id', $activeIds)->update(['is_active' => false]);

        ActivityLog::log(
            'TARIFF_SCHEMES_SYNCED',
            'Admin memperbarui status aktif skema tarif secara bersamaan ('.count($activeIds).' skema aktif).'
        );

        return back()->with('success', 'Status aktif daftar skema tarif berhasil disimpan.');
    }

    public function destroyScheme(TariffScheme $scheme): RedirectResponse
    {
        $name = $scheme->name;
        $scheme->delete();

        ActivityLog::log('TARIFF_SCHEME_DELETED', "Admin menghapus skema tarif '{$name}'.");

        return back()->with('success', "Skema tarif \"{$name}\" berhasil dihapus.");
    }
}

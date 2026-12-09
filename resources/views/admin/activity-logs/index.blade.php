@extends('layouts.admin')

@section('title', 'Log Aktivitas Sistem')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark-blue mb-1">Log Aktivitas Sistem (Audit Trail)</h3>
        <p class="text-muted small mb-0">Rekam jejak seluruh aktivitas pengguna dan operasional sistem untuk transparansi Owner &amp; Admin</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('notifications.index') }}" class="btn btn-outline-primary-blue">
            <i class="bi bi-bell-fill me-1"></i> Riwayat Notifikasi
        </a>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card card-fresh p-4 border-start border-4 border-primary">
            <span class="text-muted small fw-bold text-uppercase">Aktivitas Hari Ini</span>
            <h3 class="fw-bold text-primary-blue mt-2 mb-0">{{ number_format($todayCount, 0, ',', '.') }} Log</h3>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card card-fresh p-4 border-start border-4 border-info">
            <span class="text-muted small fw-bold text-uppercase">Total Audit Trail Tersimpan</span>
            <h3 class="fw-bold text-dark-blue mt-2 mb-0">{{ number_format($totalCount, 0, ',', '.') }} Log</h3>
        </div>
    </div>
</div>

<!-- Filter Card -->
<div class="card card-fresh p-3 mb-4">
    <form method="GET" action="{{ route('admin.activity-logs.index') }}" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-semibold text-muted mb-1">Cari Deskripsi / User / IP</label>
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                <input type="text" name="search" class="form-control border-start-0" placeholder="Cari aktivitas, nama user, atau IP..." value="{{ request('search') }}">
            </div>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold text-muted mb-1">Tipe Aksi</label>
            <select name="action" class="form-select">
                <option value="">Semua Tipe Aksi</option>
                @foreach($actionTypes as $act)
                    <option value="{{ $act }}" {{ request('action') === $act ? 'selected' : '' }}>{{ $act }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary-blue flex-grow-1">Filter</button>
            @if(request()->hasAny(['search', 'action']))
                <a href="{{ route('admin.activity-logs.index') }}" class="btn btn-outline-secondary">Reset</a>
            @endif
        </div>
    </form>
</div>

<!-- Activity Log Table -->
<div class="card card-fresh">
    <div class="table-responsive">
        <table class="table table-fresh align-middle mb-0">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Pengguna</th>
                    <th>Aksi</th>
                    <th>Deskripsi Aktivitas</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="small text-nowrap text-muted">
                            <div class="fw-semibold text-dark">{{ $log->created_at->format('d/m/Y H:i:s') }}</div>
                            <small>{{ $log->created_at->diffForHumans() }}</small>
                        </td>
                        <td class="small">
                            @if($log->user)
                                <div class="fw-bold text-dark">{{ $log->user->name }}</div>
                                <span class="badge bg-light text-dark border text-uppercase" style="font-size: 0.68rem;">
                                    {{ $log->user->role }}
                                </span>
                            @else
                                <span class="text-muted">Sistem</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary-blue border border-primary-subtle">
                                {{ $log->action }}
                            </span>
                        </td>
                        <td class="small text-dark">{{ $log->description }}</td>
                        <td class="small text-muted text-nowrap">{{ $log->ip_address ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">Belum ada log aktivitas sistem yang tercatat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($logs->hasPages())
        <div class="card-footer bg-white border-top p-3">
            {{ $logs->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection

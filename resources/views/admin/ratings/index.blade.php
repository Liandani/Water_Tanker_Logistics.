@extends('layouts.admin')

@section('title', 'Rating Driver & Survei Aplikasi')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark-blue mb-1">Rating Driver &amp; Survei Kepuasan Aplikasi</h3>
        <p class="text-muted small mb-0">Kelola hasil rating pelanggan untuk evaluasi kinerja driver dan kualitas layanan aplikasi</p>
    </div>
</div>

<!-- KPI Summary -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card card-fresh p-4 h-100 border-start border-4 border-warning">
            <span class="text-muted small fw-bold text-uppercase">Rata-rata Rating Driver</span>
            <h3 class="fw-bold text-dark-blue mt-2 mb-1">
                <i class="bi bi-star-fill text-warning me-1"></i> {{ number_format($avgRating, 1) }} <small class="fs-6 text-muted">/ 5.0</small>
            </h3>
            <small class="text-muted">Dari {{ $totalReviews }} ulasan pelanggan</small>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card card-fresh p-4 h-100 border-start border-4 border-primary">
            <span class="text-muted small fw-bold text-uppercase">Kepuasan Aplikasi</span>
            <h3 class="fw-bold text-primary-blue mt-2 mb-1">
                <i class="bi bi-emoji-smile-fill me-1"></i> {{ number_format($avgAppSatisfaction, 1) }} <small class="fs-6 text-muted">/ 5.0</small>
            </h3>
            <small class="text-muted">Skor survei pengalaman pengguna</small>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card card-fresh p-4 h-100 border-start border-4 border-success">
            <span class="text-muted small fw-bold text-uppercase">Bintang 5 Sempurna</span>
            <h3 class="fw-bold text-success mt-2 mb-1">{{ $fiveStarCount }}</h3>
            <small class="text-muted">Penilaian tertinggi dari pelanggan</small>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card card-fresh p-4 h-100 border-start border-4 border-info">
            <span class="text-muted small fw-bold text-uppercase">Tingkat Rekomendasi</span>
            <h3 class="fw-bold text-info mt-2 mb-1">{{ $recommendRate }}%</h3>
            <small class="text-muted">Pelanggan merekomendasikan layanan</small>
        </div>
    </div>
</div>

<!-- Per-Driver Evaluation Summary -->
@if($driverEvaluations->isNotEmpty())
<div class="card card-fresh p-4 mb-4">
    <h6 class="fw-bold text-dark-blue mb-3">
        <i class="bi bi-award-fill text-warning me-1"></i> Rekap Evaluasi Kinerja Driver (Penilaian Owner)
    </h6>
    <div class="row g-3">
        @foreach($driverEvaluations as $drv)
            @php
                $drvAvg = round((float) $drv->reviews_avg_driver_rating, 1);
            @endphp
            <div class="col-md-4 col-sm-6">
                <div class="p-3 rounded-3 bg-light border d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        @if($drv->user?->avatar)
                            <img src="{{ asset('storage/' . $drv->user->avatar) }}" alt="{{ $drv->user->name }}" class="rounded-circle object-fit-cover border" style="width: 40px; height: 40px;">
                        @else
                            <div class="rounded-circle bg-primary-blue text-white d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                                {{ substr($drv->user?->name ?? 'D', 0, 1) }}
                            </div>
                        @endif
                        <div>
                            <div class="fw-bold text-dark">{{ $drv->user?->name ?? 'Driver #' . $drv->id }}</div>
                            <small class="text-muted">{{ $drv->reviews_count }} ulasan &bull; SIM: {{ $drv->license_number ?? '-' }}</small>
                        </div>
                    </div>
                    <div class="text-end">
                        <span class="badge {{ $drvAvg >= 4.5 ? 'bg-success' : ($drvAvg >= 3.5 ? 'bg-warning text-dark' : 'bg-danger') }} fs-6 px-3 py-1">
                            <i class="bi bi-star-fill me-1"></i> {{ number_format($drvAvg, 1) }}
                        </span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif

<!-- Filter Card -->
<div class="card card-fresh p-3 mb-4">
    <form method="GET" action="{{ route('admin.ratings.index') }}" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold text-muted mb-1">Filter Driver</label>
            <select name="driver_id" class="form-select">
                <option value="">Semua Driver</option>
                @foreach($drivers as $drv)
                    <option value="{{ $drv->id }}" {{ (string) request('driver_id') === (string) $drv->id ? 'selected' : '' }}>
                        {{ $drv->user?->name ?? 'Driver #' . $drv->id }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold text-muted mb-1">Filter Bintang</label>
            <select name="rating" class="form-select">
                <option value="">Semua Bintang (1–5)</option>
                @for($i = 5; $i >= 1; $i--)
                    <option value="{{ $i }}" {{ (string) request('rating') === (string) $i ? 'selected' : '' }}>{{ $i }} Bintang</option>
                @endfor
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary-blue flex-grow-1">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            @if(request()->hasAny(['driver_id', 'rating']))
                <a href="{{ route('admin.ratings.index') }}" class="btn btn-outline-secondary">Reset</a>
            @endif
        </div>
    </form>
</div>

<!-- Reviews Table -->
<div class="card card-fresh">
    <div class="table-responsive">
        <table class="table table-fresh align-middle mb-0">
            <thead>
                <tr>
                    <th>Tanggal &amp; Order</th>
                    <th>Pelanggan</th>
                    <th>Driver yang Mengantar</th>
                    <th>Rating Driver</th>
                    <th>Survei Aplikasi</th>
                    <th>Ulasan &amp; Evaluasi Owner/Admin</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reviews as $rev)
                    <tr>
                        <td class="small">
                            <div class="fw-semibold text-dark">{{ $rev->created_at->format('d/m/Y H:i') }}</div>
                            @if($rev->order)
                                <a href="{{ route('admin.orders.show', $rev->order_id) }}" class="text-primary-blue text-decoration-none fw-semibold">
                                    {{ $rev->order->order_number }}
                                </a>
                            @endif
                        </td>
                        <td class="small fw-semibold text-dark">
                            {{ $rev->order?->customer?->company_name ?? '-' }}
                        </td>
                        <td class="small fw-semibold text-dark">
                            <div class="d-flex align-items-center gap-2">
                                @if($rev->driver?->user?->avatar)
                                    <img src="{{ asset('storage/' . $rev->driver->user->avatar) }}" alt="{{ $rev->driver->user->name }}" class="rounded-circle object-fit-cover border" style="width: 32px; height: 32px;">
                                @else
                                    <div class="rounded-circle bg-primary-blue text-white d-flex align-items-center justify-content-center fw-bold" style="width: 32px; height: 32px; font-size: 0.78rem;">
                                        {{ substr($rev->driver?->user?->name ?? 'D', 0, 1) }}
                                    </div>
                                @endif
                                <div>
                                    <div class="fw-bold text-dark-blue">{{ $rev->driver?->user?->name ?? '-' }}</div>
                                    <small class="text-muted d-block">
                                        @if($rev->order?->activeAssignment?->vehicle)
                                            Armada: {{ $rev->order->activeAssignment->vehicle->plate_number }}
                                        @elseif($rev->driver?->license_number)
                                            SIM: {{ $rev->driver->license_number }}
                                        @endif
                                    </small>
                                </div>
                            </div>
                        </td>
                        <td class="text-nowrap">
                            <div class="text-warning">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="bi bi-star{{ $i <= $rev->driver_rating ? '-fill' : '' }}"></i>
                                @endfor
                            </div>
                            <small class="text-muted fw-semibold">{{ $rev->driver_rating }} / 5</small>
                        </td>
                        <td class="small">
                            <span class="badge bg-primary-subtle text-primary-blue mb-1">Kepuasan: {{ $rev->app_satisfaction }}/5</span>
                            <div class="text-muted">
                                {{ $rev->ease_of_use ?? '-' }} &bull; {{ $rev->service_speed ?? '-' }}
                            </div>
                            @if($rev->recommend_app)
                                <span class="badge bg-success-subtle text-success">Direkomendasikan</span>
                            @endif
                        </td>
                        <td class="small" style="max-width: 280px;">
                            <div class="text-dark fst-italic">"{{ $rev->review ?: 'Tidak ada catatan teks.' }}"</div>
                            @if($rev->admin_notes)
                                <div class="mt-1 p-2 rounded bg-light border-start border-3 border-primary text-dark">
                                    <strong>Evaluasi Owner/Admin:</strong> {{ $rev->admin_notes }}
                                </div>
                            @endif
                            @if($rev->is_featured)
                                <span class="badge bg-warning text-dark mt-1"><i class="bi bi-megaphone-fill me-1"></i> Tampil di Landing Page</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <button type="button"
                                class="btn btn-sm btn-outline-primary-blue evaluate-btn"
                                data-bs-toggle="modal"
                                data-bs-target="#evaluateModal"
                                data-action="{{ route('admin.ratings.evaluate', $rev->id) }}"
                                data-driver="{{ $rev->driver?->user?->name ?? '-' }}"
                                data-notes="{{ $rev->admin_notes }}"
                                data-featured="{{ $rev->is_featured ? '1' : '0' }}">
                                <i class="bi bi-pencil-square me-1"></i> Evaluasi
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            Belum ada rating driver atau survei kepuasan aplikasi dari pelanggan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($reviews->hasPages())
        <div class="card-footer bg-white border-top p-3">
            {{ $reviews->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>

<!-- Modal: Evaluasi Driver oleh Admin -->
<div class="modal fade" id="evaluateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="evaluateForm" method="POST" action="">
                @csrf
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold text-dark-blue">
                        <i class="bi bi-clipboard-check-fill text-primary-blue me-1"></i> Evaluasi Driver
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <span class="small text-muted d-block">Driver yang Dinilai:</span>
                        <strong id="evalDriverName" class="text-dark"></strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Catatan Evaluasi Admin</label>
                        <textarea name="admin_notes" id="evalAdminNotes" class="form-control" rows="3" placeholder="Tuliskan catatan penilaian / tindak lanjut terhadap driver..."></textarea>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_featured" id="evalFeatured" value="1">
                        <label class="form-check-label small fw-semibold" for="evalFeatured">
                            Tampilkan sebagai Testimoni Unggulan di Landing Page
                        </label>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-blue">Simpan Evaluasi</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.evaluate-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('evaluateForm').action = this.dataset.action;
                document.getElementById('evalDriverName').textContent = this.dataset.driver;
                document.getElementById('evalAdminNotes').value = this.dataset.notes || '';
                document.getElementById('evalFeatured').checked = this.dataset.featured === '1';
            });
        });
    });
</script>
@endpush

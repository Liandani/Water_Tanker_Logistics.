@extends('layouts.admin')

@section('title', 'Pembukuan Keuangan')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark-blue mb-1">Pembukuan Keuangan &amp; Arus Kas</h3>
        <p class="text-muted small mb-0">Pemasukan otomatis dari pesanan selesai, pencatatan pengeluaran operasional, dan rekapitulasi kas</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-primary-blue shadow-sm" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
            <i class="bi bi-plus-circle-fill me-1"></i> Catat Pengeluaran
        </button>
        <a href="{{ route('admin.financial.reports') }}" class="btn btn-outline-primary-blue">
            <i class="bi bi-bar-chart-line-fill me-1"></i> Laporan Laba-Rugi
        </a>
        <a href="{{ route('admin.financial.exportPdf', ['period' => 'monthly', 'month' => date('Y-m')]) }}" class="btn btn-outline-danger">
            <i class="bi bi-file-earmark-pdf-fill me-1"></i> Ekspor PDF
        </a>
        <a href="{{ route('admin.financial.exportExcel', ['period' => 'monthly', 'month' => date('Y-m')]) }}" class="btn btn-outline-success">
            <i class="bi bi-file-earmark-excel-fill me-1"></i> Ekspor Excel
        </a>
    </div>
</div>

<!-- Summary KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card card-fresh p-4 h-100 border-start border-4 border-success">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="text-muted small fw-bold text-uppercase">Total Pemasukan (Kas Masuk)</span>
                    <h3 class="fw-bold text-success mt-2 mb-1">+ Rp {{ number_format($totalIncome, 0, ',', '.') }}</h3>
                    <small class="text-muted">Tercatat otomatis saat pesanan selesai</small>
                </div>
                <span class="stat-icon bg-success-subtle text-success">
                    <i class="bi bi-arrow-down-left-circle-fill fs-4"></i>
                </span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-fresh p-4 h-100 border-start border-4 border-danger">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="text-muted small fw-bold text-uppercase">Total Pengeluaran (Kas Keluar)</span>
                    <h3 class="fw-bold text-danger mt-2 mb-1">- Rp {{ number_format($totalExpense, 0, ',', '.') }}</h3>
                    <small class="text-muted">Biaya operasional, solar, servis &amp; armada</small>
                </div>
                <span class="stat-icon bg-danger-subtle text-danger">
                    <i class="bi bi-arrow-up-right-circle-fill fs-4"></i>
                </span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-fresh p-4 h-100 border-start border-4 border-primary">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <span class="text-muted small fw-bold text-uppercase">Laba Bersih (Pemasukan - Pengeluaran)</span>
                    <h3 class="fw-bold {{ $netProfit >= 0 ? 'text-primary-blue' : 'text-danger' }} mt-2 mb-1">
                        Rp {{ number_format($netProfit, 0, ',', '.') }}
                    </h3>
                    <small class="{{ $netProfit >= 0 ? 'text-success' : 'text-danger' }} fw-semibold">
                        {{ $netProfit >= 0 ? 'Surplus / Laba Operasional' : 'Defisit / Rugi Operasional' }}
                    </small>
                </div>
                <span class="stat-icon bg-primary-subtle text-primary">
                    <i class="bi bi-wallet2 fs-4"></i>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Operational Sync & Expense Breakdown Bar -->
<div class="card card-fresh p-3 mb-4 bg-light-blue border-0">
    <div class="row g-3 align-items-center">
        <div class="col-md-4">
            <div class="small text-muted">Sinkronisasi Order Selesai</div>
            <div class="fw-bold text-dark-blue">
                <i class="bi bi-check-circle-fill text-success me-1"></i> {{ $completedOrdersCount ?? 0 }} Pesanan Selesai
                <span class="text-muted fw-normal">(Otomatis Masuk Kas)</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="small text-muted">Potensi Pemasukan Order Berjalan</div>
            <div class="fw-bold text-primary-blue">
                <i class="bi bi-hourglass-split me-1"></i> Rp {{ number_format($pendingRevenue ?? 0, 0, ',', '.') }}
            </div>
        </div>
        <div class="col-md-4">
            <div class="small text-muted">Kategori Pengeluaran Terbesar</div>
            @php
                $topExpenseCat = isset($expenseByCategory) && $expenseByCategory->isNotEmpty()
                    ? $expenseByCategory->sortDesc()->keys()->first()
                    : '-';
                $topExpenseVal = isset($expenseByCategory) && $expenseByCategory->isNotEmpty()
                    ? $expenseByCategory->sortDesc()->first()
                    : 0;
            @endphp
            <div class="fw-bold text-danger">
                {{ $topExpenseCat }} @if($topExpenseVal > 0) (Rp {{ number_format($topExpenseVal, 0, ',', '.') }}) @endif
            </div>
        </div>
    </div>
</div>

<!-- Filter Card -->
<div class="card card-fresh p-3 mb-4">
    <form method="GET" action="{{ route('admin.financial.index') }}" class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label small fw-semibold text-muted mb-1">Tipe Transaksi</label>
            <select name="type" class="form-select">
                <option value="">Semua Tipe</option>
                <option value="income" {{ request('type') === 'income' ? 'selected' : '' }}>Pemasukan (Kas Masuk)</option>
                <option value="expense" {{ request('type') === 'expense' ? 'selected' : '' }}>Pengeluaran (Kas Keluar)</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted mb-1">Kategori</label>
            <select name="category" class="form-select">
                <option value="">Semua Kategori</option>
                <option value="Penjualan Air" {{ request('category') === 'Penjualan Air' ? 'selected' : '' }}>Penjualan Air</option>
                @foreach($expenseCategories as $cat)
                    <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold text-muted mb-1">Dari Tanggal</label>
            <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold text-muted mb-1">Sampai Tanggal</label>
            <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary-blue flex-grow-1">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            @if(request()->hasAny(['type', 'category', 'start_date', 'end_date']))
                <a href="{{ route('admin.financial.index') }}" class="btn btn-outline-secondary">Reset</a>
            @endif
        </div>
    </form>
</div>

<!-- Ledger Table -->
<div class="card card-fresh">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold text-dark-blue mb-0">
            <i class="bi bi-journal-text me-1"></i> Buku Kas Masuk &amp; Pengeluaran
        </h6>
        <span class="badge bg-light text-dark border">{{ $transactions->total() }} Transaksi</span>
    </div>
    <div class="table-responsive">
        <table class="table table-fresh align-middle mb-0">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Tipe</th>
                    <th>Kategori</th>
                    <th>Keterangan &amp; Referensi</th>
                    <th class="text-end">Nominal</th>
                    <th class="text-center">Nota / Bukti</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $tx)
                    <tr>
                        <td class="small text-dark fw-semibold text-nowrap">
                            {{ $tx->transaction_date->format('d/m/Y') }}
                        </td>
                        <td>
                            @if($tx->type === 'income')
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill">
                                    <i class="bi bi-arrow-down-left me-1"></i> Kas Masuk
                                </span>
                            @else
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1 rounded-pill">
                                    <i class="bi bi-arrow-up-right me-1"></i> Pengeluaran
                                </span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $tx->category }}</span>
                        </td>
                        <td>
                            <div class="small text-dark">{{ $tx->description }}</div>
                            @if($tx->order)
                                <a href="{{ route('admin.orders.show', $tx->order_id) }}" class="small text-primary-blue text-decoration-none fw-semibold">
                                    <i class="bi bi-link-45deg"></i> {{ $tx->order->order_number }}
                                    @if($tx->order->customer)
                                        &bull; {{ $tx->order->customer->company_name }}
                                    @endif
                                </a>
                            @elseif($tx->creator)
                                <small class="text-muted">Dicatat oleh: {{ $tx->creator->name }}</small>
                            @endif
                        </td>
                        <td class="text-end fw-bold text-nowrap {{ $tx->type === 'income' ? 'text-success' : 'text-danger' }}">
                            {{ $tx->type === 'income' ? '+' : '-' }} Rp {{ number_format($tx->amount, 0, ',', '.') }}
                        </td>
                        <td class="text-center">
                            @if($tx->receipt_photo)
                                <button type="button"
                                    class="btn btn-sm btn-outline-primary view-receipt-btn"
                                    data-bs-toggle="modal"
                                    data-bs-target="#receiptPreviewModal"
                                    data-image="{{ asset('storage/' . $tx->receipt_photo) }}"
                                    data-title="{{ $tx->category }} - {{ $tx->transaction_date->format('d/m/Y') }}">
                                    <i class="bi bi-receipt me-1"></i> Lihat Nota
                                </button>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                        <td class="text-end">
                            @if($tx->type === 'expense')
                                <form action="{{ route('admin.financial.destroyExpense', $tx->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus catatan pengeluaran ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Pengeluaran">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">Otomatis</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            Belum ada transaksi keuangan yang tercatat.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($transactions->hasPages())
        <div class="card-footer bg-white border-top p-3">
            {{ $transactions->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>

<!-- Modal: Input Pengeluaran Manual + Unggah Nota -->
<div class="modal fade" id="addExpenseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('admin.financial.storeExpense') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold text-dark-blue">
                        <i class="bi bi-receipt-cutoff me-1 text-danger"></i> Catat Pengeluaran Operasional
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Kategori Pengeluaran <span class="text-danger">*</span></label>
                        <select name="category" class="form-select" required>
                            <option value="">-- Pilih Kategori --</option>
                            @foreach($expenseCategories as $cat)
                                <option value="{{ $cat }}" {{ old('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Nominal (Rp) <span class="text-danger">*</span></label>
                            <input type="number" name="amount" class="form-control" min="1000" step="100" placeholder="Contoh: 250000" value="{{ old('amount') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Tanggal Transaksi <span class="text-danger">*</span></label>
                            <input type="date" name="transaction_date" class="form-control" value="{{ old('transaction_date', date('Y-m-d')) }}" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Keterangan Pengeluaran <span class="text-danger">*</span></label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Contoh: Pengisian Solar Dexlite armada B 9102 TTB" required>{{ old('description') }}</textarea>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-semibold small">Unggah Foto Nota / Struk (Opsional)</label>
                        <input type="file" name="receipt_photo" id="receiptPhotoInput" class="form-control" accept="image/jpeg,image/png,image/jpg,image/webp">
                        <small class="text-muted">Format: JPG, PNG, WEBP. Maksimal 5MB.</small>
                    </div>

                    <div id="receiptPreviewWrapper" class="mt-2 d-none">
                        <img id="receiptPreviewImg" src="" alt="Preview Nota" class="img-fluid rounded border" style="max-height: 180px;">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-blue">
                        <i class="bi bi-save me-1"></i> Simpan Pengeluaran
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Preview Nota -->
<div class="modal fade" id="receiptPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h6 class="modal-title fw-bold text-dark-blue" id="receiptModalTitle">Bukti Nota Pengeluaran</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center bg-dark-subtle p-3">
                <img id="receiptModalImg" src="" alt="Bukti Nota" class="img-fluid rounded shadow-sm" style="max-height: 70vh;">
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const receiptInput = document.getElementById('receiptPhotoInput');
        const previewWrapper = document.getElementById('receiptPreviewWrapper');
        const previewImg = document.getElementById('receiptPreviewImg');

        if (receiptInput) {
            receiptInput.addEventListener('change', function (e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function (ev) {
                        previewImg.src = ev.target.result;
                        previewWrapper.classList.remove('d-none');
                    };
                    reader.readAsDataURL(file);
                } else {
                    previewWrapper.classList.add('d-none');
                }
            });
        }

        document.querySelectorAll('.view-receipt-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('receiptModalImg').src = this.dataset.image;
                document.getElementById('receiptModalTitle').textContent = 'Nota: ' + this.dataset.title;
            });
        });

        @if($errors->any())
            const expenseModal = document.getElementById('addExpenseModal');
            if (expenseModal && typeof bootstrap !== 'undefined') {
                new bootstrap.Modal(expenseModal).show();
            }
        @endif
    });
</script>
@endpush

@extends('layouts.admin')

@section('title', 'Laporan Laba-Rugi Keuangan')

@section('content')
@php
    $exportParams = [
        'period' => $filterType,
        'date' => $date ?? request('date', date('Y-m-d')),
        'month' => $month ?? request('month', date('Y-m')),
        'start_date' => $startDate,
        'end_date' => $endDate,
    ];
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark-blue mb-1">Laporan Laba-Rugi Keuangan</h3>
        <p class="text-muted small mb-0">{{ $reportTitle }}</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.financial.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Pembukuan Kas
        </a>
        <a href="{{ route('admin.financial.exportPdf', $exportParams) }}" class="btn btn-danger shadow-sm">
            <i class="bi bi-file-earmark-pdf-fill me-1"></i> Ekspor PDF
        </a>
        <a href="{{ route('admin.financial.exportExcel', $exportParams) }}" class="btn btn-success shadow-sm">
            <i class="bi bi-file-earmark-excel-fill me-1"></i> Ekspor Excel
        </a>
    </div>
</div>

<!-- Period Filter Card -->
<div class="card card-fresh p-3 mb-4">
    <form method="GET" action="{{ route('admin.financial.reports') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted mb-1">Jenis Periode</label>
            <select name="period" id="periodSelect" class="form-select">
                <option value="daily" {{ $filterType === 'daily' ? 'selected' : '' }}>Harian</option>
                <option value="monthly" {{ $filterType === 'monthly' ? 'selected' : '' }}>Bulanan</option>
                <option value="custom" {{ $filterType === 'custom' ? 'selected' : '' }}>Rentang Tanggal Kustom</option>
            </select>
        </div>

        <div class="col-md-3 period-field {{ $filterType === 'daily' ? '' : 'd-none' }}" id="dailyField">
            <label class="form-label small fw-semibold text-muted mb-1">Pilih Tanggal</label>
            <input type="date" name="date" class="form-control" value="{{ $date ?? date('Y-m-d') }}">
        </div>

        <div class="col-md-3 period-field {{ $filterType === 'monthly' ? '' : 'd-none' }}" id="monthlyField">
            <label class="form-label small fw-semibold text-muted mb-1">Pilih Bulan</label>
            <input type="month" name="month" class="form-control" value="{{ $month ?? date('Y-m') }}">
        </div>

        <div class="col-md-3 period-field {{ $filterType === 'custom' ? '' : 'd-none' }}" id="customStartField">
            <label class="form-label small fw-semibold text-muted mb-1">Dari Tanggal</label>
            <input type="date" name="start_date" class="form-control" value="{{ $startDate }}">
        </div>

        <div class="col-md-3 period-field {{ $filterType === 'custom' ? '' : 'd-none' }}" id="customEndField">
            <label class="form-label small fw-semibold text-muted mb-1">Sampai Tanggal</label>
            <input type="date" name="end_date" class="form-control" value="{{ $endDate }}">
        </div>

        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary-blue flex-grow-1">
                <i class="bi bi-search me-1"></i> Tampilkan Laporan
            </button>
        </div>
    </form>
</div>

<!-- Profit & Loss Summary -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card card-fresh p-4 h-100 border-start border-4 border-success">
            <span class="text-muted small fw-bold text-uppercase">Total Pemasukan</span>
            <h3 class="fw-bold text-success mt-2 mb-1">+ Rp {{ number_format($totalIncome, 0, ',', '.') }}</h3>
            <small class="text-muted">Periode {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</small>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-fresh p-4 h-100 border-start border-4 border-danger">
            <span class="text-muted small fw-bold text-uppercase">Total Pengeluaran</span>
            <h3 class="fw-bold text-danger mt-2 mb-1">- Rp {{ number_format($totalExpense, 0, ',', '.') }}</h3>
            <small class="text-muted">Biaya operasional pada periode terpilih</small>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-fresh p-4 h-100 border-start border-4 border-primary">
            <span class="text-muted small fw-bold text-uppercase">Rekapitulasi Laba Bersih</span>
            <h3 class="fw-bold {{ $netProfit >= 0 ? 'text-primary-blue' : 'text-danger' }} mt-2 mb-1">
                Rp {{ number_format($netProfit, 0, ',', '.') }}
            </h3>
            <small class="{{ $netProfit >= 0 ? 'text-success' : 'text-danger' }} fw-semibold">
                Rumus: Pemasukan - Pengeluaran ({{ $netProfit >= 0 ? 'Laba' : 'Rugi' }})
            </small>
        </div>
    </div>
</div>

<!-- Category Breakdown -->
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card card-fresh p-4 h-100">
            <h6 class="fw-bold text-dark-blue mb-3">
                <i class="bi bi-arrow-down-left-circle-fill text-success me-1"></i> Rincian Pemasukan per Kategori
            </h6>
            @if($incomeByCategory->isNotEmpty())
                <ul class="list-group list-group-flush">
                    @foreach($incomeByCategory as $category => $amount)
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <span class="small fw-semibold text-dark">{{ $category }}</span>
                            <span class="fw-bold text-success">+ Rp {{ number_format($amount, 0, ',', '.') }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-muted small mb-0">Tidak ada pemasukan pada periode ini.</p>
            @endif
        </div>
    </div>
    <div class="col-md-6">
        <div class="card card-fresh p-4 h-100">
            <h6 class="fw-bold text-dark-blue mb-3">
                <i class="bi bi-arrow-up-right-circle-fill text-danger me-1"></i> Rincian Pengeluaran per Kategori
            </h6>
            @if($expenseByCategory->isNotEmpty())
                <ul class="list-group list-group-flush">
                    @foreach($expenseByCategory as $category => $amount)
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <span class="small fw-semibold text-dark">{{ $category }}</span>
                            <span class="fw-bold text-danger">- Rp {{ number_format($amount, 0, ',', '.') }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-muted small mb-0">Tidak ada pengeluaran pada periode ini.</p>
            @endif
        </div>
    </div>
</div>

<!-- Detailed Report Table -->
<div class="card card-fresh">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold text-dark-blue mb-0">Rincian Transaksi Laba-Rugi</h6>
        <span class="badge bg-light text-dark border">{{ $transactions->count() }} Transaksi</span>
    </div>
    <div class="table-responsive">
        <table class="table table-fresh align-middle mb-0">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Tipe</th>
                    <th>Kategori</th>
                    <th>Keterangan</th>
                    <th>Ref Order</th>
                    <th class="text-end">Pemasukan (Rp)</th>
                    <th class="text-end">Pengeluaran (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $tx)
                    <tr>
                        <td class="small fw-semibold text-nowrap">{{ $tx->transaction_date->format('d/m/Y') }}</td>
                        <td>
                            @if($tx->type === 'income')
                                <span class="badge bg-success-subtle text-success">Pemasukan</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger">Pengeluaran</span>
                            @endif
                        </td>
                        <td><span class="badge bg-light text-dark border">{{ $tx->category }}</span></td>
                        <td class="small">{{ $tx->description }}</td>
                        <td class="small">
                            @if($tx->order)
                                <a href="{{ route('admin.orders.show', $tx->order_id) }}" class="text-primary-blue fw-semibold text-decoration-none">
                                    {{ $tx->order->order_number }}
                                </a>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-end fw-semibold text-success text-nowrap">
                            {{ $tx->type === 'income' ? 'Rp ' . number_format($tx->amount, 0, ',', '.') : '-' }}
                        </td>
                        <td class="text-end fw-semibold text-danger text-nowrap">
                            {{ $tx->type === 'expense' ? 'Rp ' . number_format($tx->amount, 0, ',', '.') : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            Tidak ada data transaksi keuangan pada periode yang dipilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot class="table-light fw-bold">
                <tr>
                    <td colspan="5" class="text-end text-dark-blue">TOTAL PERIODE</td>
                    <td class="text-end text-success">Rp {{ number_format($totalIncome, 0, ',', '.') }}</td>
                    <td class="text-end text-danger">Rp {{ number_format($totalExpense, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td colspan="5" class="text-end text-dark-blue">LABA BERSIH (PEMASUKAN - PENGELUARAN)</td>
                    <td colspan="2" class="text-end {{ $netProfit >= 0 ? 'text-primary-blue' : 'text-danger' }} fs-6">
                        Rp {{ number_format($netProfit, 0, ',', '.') }}
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const periodSelect = document.getElementById('periodSelect');
        const dailyField = document.getElementById('dailyField');
        const monthlyField = document.getElementById('monthlyField');
        const customStartField = document.getElementById('customStartField');
        const customEndField = document.getElementById('customEndField');

        function togglePeriodFields() {
            const val = periodSelect.value;
            dailyField.classList.toggle('d-none', val !== 'daily');
            monthlyField.classList.toggle('d-none', val !== 'monthly');
            customStartField.classList.toggle('d-none', val !== 'custom');
            customEndField.classList.toggle('d-none', val !== 'custom');
        }

        if (periodSelect) {
            periodSelect.addEventListener('change', togglePeriodFields);
        }
    });
</script>
@endpush

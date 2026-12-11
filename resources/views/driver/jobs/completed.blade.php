@extends('layouts.driver')

@section('title', 'Pengiriman Selesai - ' . $assignment->order->order_number)

@section('content')
<div class="card driver-card p-4 bg-white text-center mb-3">
    <div class="mx-auto rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center mb-3 shadow-sm" style="width: 84px; height: 84px;">
        <i class="bi bi-check-circle-fill" style="font-size: 3rem;"></i>
    </div>

    <span class="badge bg-success px-3 py-2 rounded-pill mx-auto mb-2 fs-6">
        <i class="bi bi-patch-check-fill me-1"></i> Status: Pengiriman Selesai
    </span>

    <h4 class="fw-bold text-dark-blue mb-1">Pengiriman Berhasil Diselesaikan!</h4>
    <p class="text-muted small mb-4">
        Bukti pengiriman telah berhasil diunggah dan status pesanan <strong>#{{ $assignment->order->order_number }}</strong> telah diperbarui menjadi <strong>Selesai</strong>.
    </p>

    <div class="card bg-light border-0 p-3 text-start small mb-4">
        <div class="d-flex justify-content-between mb-2">
            <span class="text-muted">Pelanggan:</span>
            <strong class="text-dark">{{ $assignment->order->customer->company_name }}</strong>
        </div>
        <div class="d-flex justify-content-between mb-2">
            <span class="text-muted">Volume Air:</span>
            <strong class="text-primary-blue">{{ number_format($assignment->order->volume, 0, ',', '.') }} Liter</strong>
        </div>
        <div class="d-flex justify-content-between mb-2">
            <span class="text-muted">Armada:</span>
            <strong class="text-dark">{{ $assignment->vehicle->plate_number }}</strong>
        </div>
        <div class="d-flex justify-content-between mb-2">
            <span class="text-muted">Diterima Oleh:</span>
            <strong class="text-dark">{{ $assignment->proof->recipient_name ?? $assignment->order->recipient_name }}</strong>
        </div>
        <div class="d-flex justify-content-between">
            <span class="text-muted">Waktu Selesai:</span>
            <strong class="text-success">{{ $assignment->completed_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i') }} WIB</strong>
        </div>
    </div>

    @if($assignment->proof)
        <div class="mb-4 text-start">
            <span class="small fw-bold text-dark-blue d-block mb-2">
                <i class="bi bi-camera-fill text-success me-1"></i> Bukti Pengiriman yang Diunggah:
            </span>
            <div class="text-center p-2 rounded border bg-light">
                <img src="{{ asset('storage/' . $assignment->proof->photo_path) }}" alt="Bukti Pengiriman" class="img-fluid rounded" style="max-height: 220px; object-fit: cover;">
            </div>
            @if($assignment->proof->notes)
                <small class="text-muted d-block mt-2">Catatan: {{ $assignment->proof->notes }}</small>
            @endif
        </div>
    @endif

    <div class="d-grid gap-2">
        <a href="{{ route('driver.dashboard') }}" class="btn btn-primary-blue fw-bold py-3 fs-6 shadow">
            <i class="bi bi-house-door-fill me-2"></i> Kembali ke Dashboard Driver
        </a>
        <a href="{{ route('driver.jobs.show', $assignment->id) }}" class="btn btn-outline-secondary btn-sm py-2">
            Lihat Rincian Tugas
        </a>
    </div>
</div>
@endsection

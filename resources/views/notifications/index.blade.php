@php
    $layout = match(auth()->user()->role) {
        'admin' => 'layouts.admin',
        'driver' => 'layouts.driver',
        default => 'layouts.customer',
    };
@endphp

@extends($layout)

@section('title', 'Riwayat Notifikasi')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark-blue mb-1">Riwayat Notifikasi Sistem &amp; Pengiriman</h3>
        <p class="text-muted small mb-0">Daftar pembaruan status pengiriman, persetujuan order, dan pemberitahuan sistem</p>
    </div>
    @if(auth()->user()->unreadNotifications->count() > 0)
        <form action="{{ route('notifications.markAllRead') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-outline-primary-blue">
                <i class="bi bi-check2-all me-1"></i> Tandai Semua Telah Dibaca
            </button>
        </form>
    @endif
</div>

<div class="card card-fresh">
    <div class="list-group list-group-flush">
        @forelse($notifications as $notif)
            @php
                $isUnread = is_null($notif->read_at);
                $type = $notif->data['type'] ?? 'info';
                $iconClass = match($type) {
                    'success' => 'bi-check-circle-fill text-success',
                    'warning' => 'bi-exclamation-triangle-fill text-warning',
                    'danger' => 'bi-x-circle-fill text-danger',
                    default => 'bi-info-circle-fill text-primary',
                };
            @endphp
            <div class="list-group-item p-3 {{ $isUnread ? 'bg-light-blue' : 'bg-white' }}">
                <div class="d-flex justify-content-between align-items-start gap-3">
                    <div class="d-flex align-items-start gap-3">
                        <i class="bi {{ $iconClass }} fs-4 mt-1"></i>
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <h6 class="fw-bold text-dark mb-0">{{ $notif->data['title'] ?? 'Notifikasi' }}</h6>
                                @if($isUnread)
                                    <span class="badge bg-primary-blue">Baru</span>
                                @endif
                            </div>
                            <p class="text-secondary small mb-1 mt-1">{{ $notif->data['message'] ?? '-' }}</p>
                            <small class="text-muted">
                                <i class="bi bi-clock me-1"></i> {{ $notif->created_at->format('d/m/Y H:i') }} ({{ $notif->created_at->diffForHumans() }})
                            </small>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <form action="{{ route('notifications.read', $notif->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-sm {{ $isUnread ? 'btn-primary-blue' : 'btn-outline-secondary' }}">
                                {{ !empty($notif->data['url']) ? 'Buka Detail' : ($isUnread ? 'Tandai Dibaca' : 'Dibaca') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-5 text-muted">
                <i class="bi bi-bell-slash fs-1 d-block mb-2"></i>
                Belum ada riwayat notifikasi untuk akun Anda.
            </div>
        @endforelse
    </div>

    @if($notifications->hasPages())
        <div class="card-footer bg-white border-top p-3">
            {{ $notifications->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection

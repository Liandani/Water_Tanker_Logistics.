@extends('layouts.public')

@section('title', 'TIRTAMANDIRI WATER TANKER LOGISTICS')

@section('content')
<!-- Hero Section -->
<section id="hero" class="py-5" style="background: linear-gradient(135deg, #0B3D62 0%, #1687D9 100%); color: #ffffff;">
    <div class="container py-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="badge bg-aqua text-dark fw-bold px-3 py-2 rounded-pill mb-3">
                    <i class="bi bi-droplet-fill me-1"></i> TIRTAMANDIRI WATER TANKER LOGISTICS
                </span>
                <h1 class="display-5 fw-bold mb-3">Distribusi Air Bersih Tangki Cepat, Terjadwal, dan Terpantau Live</h1>
                <p class="lead text-light opacity-90 mb-4">
                    Solusi pasokan air bersih berkapasitas 7.000 L hingga 20.000+ L untuk proyek konstruksi, hotel, pabrik industri, dan komersial dengan pelacakan GPS real-time dan Surat Izin Jalan digital.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('login') }}" class="btn btn-warning fw-bold px-4 py-2 shadow-sm">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Sistem
                    </a>
                    <a href="{{ route('register.customer') }}" class="btn btn-light text-dark-blue fw-bold px-4 py-2">
                        <i class="bi bi-building me-1"></i> Daftar Pelanggan
                    </a>
                    <a href="{{ route('register.driver') }}" class="btn btn-outline-light fw-semibold px-4 py-2">
                        <i class="bi bi-truck me-1"></i> Daftar Mitra Driver
                    </a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card card-fresh p-4 text-dark">
                    <h5 class="fw-bold text-dark-blue mb-3">
                        <i class="bi bi-headset text-primary-blue me-2"></i> Kontak Admin &amp; Operasional
                    </h5>
                    <ul class="list-unstyled small mb-3 d-flex flex-column gap-2">
                        <li><i class="bi bi-building text-primary-blue me-2"></i> <strong>{{ $tariff->company_name }}</strong></li>
                        <li><i class="bi bi-geo-alt-fill text-danger me-2"></i> {{ $tariff->company_address ?? 'Jl. Raya Sukodono No.27-3, Dusun Malang Ganting, Ganting, Kec. Gedangan, Kabupaten Sidoarjo, Jawa Timur 61254' }}</li>
                        <li><i class="bi bi-telephone-fill text-success me-2"></i> {{ $tariff->company_phone ?? '+62 811-9876-5432' }}</li>
                        <li><i class="bi bi-envelope-fill text-primary-blue me-2"></i> {{ $tariff->company_email ?? 'operasional@tirtamandiri.co.id' }}</li>
                    </ul>
                    <div class="p-3 rounded-3 bg-light-blue small">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Tarif Air Bersih:</span>
                            <strong class="text-dark-blue">Rp {{ number_format($tariff->water_price_per_liter, 0, ',', '.') }} / Liter</strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Ongkir Armada:</span>
                            <strong class="text-dark-blue">Rp {{ number_format($tariff->delivery_price_per_km, 0, ',', '.') }} / KM</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Services / Fleet Section -->
<section id="services" class="py-5">
    <div class="container">
        <div class="text-center mb-4">
            <h3 class="fw-bold text-dark-blue">Armada Truk Tangki Siap Operasi</h3>
            <p class="text-muted small">Berbagai pilihan kapasitas tangki higienis food-grade untuk kebutuhan Anda</p>
        </div>

        <div class="row g-3">
            @forelse($vehicles as $v)
                <div class="col-md-6 col-lg-3">
                    <div class="card card-fresh p-4 h-100">
                        <div class="stat-icon bg-light-blue text-primary-blue mb-3">
                            <i class="bi bi-truck"></i>
                        </div>
                        <h6 class="fw-bold text-dark-blue mb-1">{{ $v->vehicle_type }}</h6>
                        <small class="text-muted d-block mb-2">{{ $v->brand_model ?? 'Armada Tangki Bersih' }}</small>
                        <div class="mt-auto pt-2 border-top d-flex justify-content-between small">
                            <span class="text-muted">Kapasitas</span>
                            <strong class="text-primary-blue">{{ number_format($v->capacity, 0, ',', '.') }} L</strong>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center text-muted small">Armada siap melayani pemesanan air bersih Anda 24 jam.</div>
            @endforelse
        </div>
    </div>
</section>

<!-- Price Info / Calculator CTA -->
<section id="calculator" class="py-5 bg-white border-top border-bottom">
    <div class="container text-center">
        <h3 class="fw-bold text-dark-blue mb-2">Transparansi Tarif &amp; Pemesanan Mudah</h3>
        <p class="text-muted small mb-4">
            Hitung estimasi biaya otomatis berdasarkan volume air dan jarak dari Depo Utama sebelum mengirim pesanan.
        </p>
        <a href="{{ route('register.customer') }}" class="btn btn-primary-blue fw-bold px-4 py-2">
            <i class="bi bi-calculator me-1"></i> Mulai Pesan &amp; Hitung Tarif
        </a>
    </div>
</section>

<!-- Testimonials Section -->
<section id="testimonials" class="py-5">
    <div class="container">
        <div class="text-center mb-4">
            <h3 class="fw-bold text-dark-blue">Ulasan Mitra &amp; Kinerja Driver</h3>
            <p class="text-muted small">Penilaian nyata dari pelanggan perusahaan yang telah menggunakan layanan kami</p>
        </div>

        <div class="row g-3">
            @forelse($recentReviews as $rev)
                <div class="col-md-6">
                    <div class="card card-fresh p-4 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong class="text-dark-blue">{{ $rev->customer?->company_name ?? 'Mitra Pelanggan' }}</strong>
                            <span class="text-warning small">
                                @for($i = 1; $i <= $rev->driver_rating; $i++)
                                    <i class="bi bi-star-fill"></i>
                                @endfor
                            </span>
                        </div>
                        <p class="text-secondary small fst-italic mb-2">"{{ $rev->review ?: 'Pengiriman cepat, driver profesional, dan air bersih.' }}"</p>
                        <small class="text-muted mt-auto">
                            <i class="bi bi-person-badge me-1 text-primary-blue"></i> Driver Pengantar: <strong>{{ $rev->driver?->user?->name ?? '-' }}</strong>
                        </small>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center text-muted small">Belum ada ulasan mitra yang ditampilkan.</div>
            @endforelse
        </div>
    </div>
</section>
@endsection

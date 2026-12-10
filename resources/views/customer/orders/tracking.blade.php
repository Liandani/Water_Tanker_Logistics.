@extends('layouts.customer')

@section('title', 'Live Maps Driver - ' . $order->order_number)

@push('styles')
<style>
    @keyframes radarPulse {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(32, 180, 134, 0.7); }
        70% { transform: scale(1.05); box-shadow: 0 0 0 14px rgba(32, 180, 134, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(32, 180, 134, 0); }
    }
    .driver-pulse-badge {
        animation: radarPulse 1.8s infinite;
    }
    .live-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background-color: #20B486;
        display: inline-block;
        animation: radarPulse 1.5s infinite;
    }
    .map-overlay-pill {
        position: absolute;
        bottom: 16px;
        left: 16px;
        right: 16px;
        z-index: 600;
        pointer-events: auto;
    }
    .timeline-step-dot {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        margin: 0 auto 6px;
        transition: all 0.3s ease;
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
    <div>
        <a href="{{ route('customer.orders.show', $order->id) }}" class="text-decoration-none text-muted small">
            <i class="bi bi-arrow-left"></i> Kembali ke Detail Pesanan
        </a>
        <div class="d-flex align-items-center gap-2 mt-1">
            <h3 class="fw-bold text-dark-blue mb-0">Live Maps Pemantauan Driver</h3>
            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill" id="liveBadge">
                <span class="live-dot me-1"></span> LIVE GPS
            </span>
        </div>
        <small class="text-muted">Order #{{ $order->order_number }} &bull; Pantau posisi armada truk tangki secara real-time</small>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-primary btn-sm" id="btnCenterDriver">
            <i class="bi bi-crosshair me-1"></i> Fokus Driver
        </button>
        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnFitAll">
            <i class="bi bi-fullscreen me-1"></i> Lihat Rute Penuh
        </button>
        <button type="button" class="btn btn-primary-blue btn-sm" id="btnRefreshTracking">
            <i class="bi bi-arrow-clockwise me-1"></i> Segarkan
        </button>
    </div>
</div>

<!-- Gojek/Grab Style Live Status & ETA Banner -->
<div class="card card-fresh border-0 mb-4 shadow-sm" style="background: linear-gradient(135deg, #0B3D62, #1687D9); color: #fff;">
    <div class="card-body p-4">
        <div class="row g-3 align-items-center">
            <div class="col-lg-6">
                <span class="badge bg-warning text-dark fw-bold mb-2" id="liveStatusChip">
                    {{ strtoupper($order->status) }}
                </span>
                <h5 class="fw-bold mb-1" id="liveStatusTitle">Memuat status pengiriman terbaru...</h5>
                <small class="text-light opacity-75" id="lastUpdateText">Menghubungkan ke GPS armada...</small>
            </div>
            <div class="col-lg-6">
                <div class="row g-2 text-center">
                    <div class="col-4">
                        <div class="p-2 rounded-3 bg-white bg-opacity-10">
                            <small class="d-block text-light opacity-75" style="font-size: 0.72rem;">Estimasi Tiba</small>
                            <strong class="fs-5" id="etaValue">-- mnt</strong>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded-3 bg-white bg-opacity-10">
                            <small class="d-block text-light opacity-75" style="font-size: 0.72rem;">Sisa Jarak</small>
                            <strong class="fs-5" id="distanceValue">-- km</strong>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded-3 bg-white bg-opacity-10">
                            <small class="d-block text-light opacity-75" style="font-size: 0.72rem;">Kecepatan</small>
                            <strong class="fs-5" id="speedValue">-- km/j</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4-Step Live Timeline -->
        <div class="row g-2 text-center mt-3 pt-3 border-top border-white border-opacity-25">
            <div class="col-3">
                <div class="timeline-step-dot bg-success text-white" id="step1Dot"><i class="bi bi-check-lg"></i></div>
                <small class="d-block fw-semibold" style="font-size: 0.74rem;">Siap Jalan</small>
            </div>
            <div class="col-3">
                <div class="timeline-step-dot bg-white bg-opacity-25 text-white" id="step2Dot">2</div>
                <small class="d-block fw-semibold" style="font-size: 0.74rem;">Dalam Perjalanan</small>
            </div>
            <div class="col-3">
                <div class="timeline-step-dot bg-white bg-opacity-25 text-white" id="step3Dot">3</div>
                <small class="d-block fw-semibold" style="font-size: 0.74rem;">Tiba &amp; Isi Air</small>
            </div>
            <div class="col-3">
                <div class="timeline-step-dot bg-white bg-opacity-25 text-white" id="step4Dot">4</div>
                <small class="d-block fw-semibold" style="font-size: 0.74rem;">Selesai</small>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Map Container -->
    <div class="col-lg-8">
        <div class="card card-fresh p-3">
            <div class="position-relative">
                <div id="trackingMap" class="map-fresh" style="height: 500px;"></div>

                <!-- Floating Map Legend / Quick Pill -->
                <div class="map-overlay-pill d-none d-sm-block">
                    <div class="bg-white rounded-3 shadow-sm border px-3 py-2 d-flex justify-content-between align-items-center small">
                        <div class="d-flex flex-wrap gap-2">
                            <span class="badge bg-success"><i class="bi bi-truck me-1"></i> Posisi Driver</span>
                            <span class="badge bg-danger"><i class="bi bi-geo-alt-fill me-1"></i> Lokasi Tujuan</span>
                            <span class="badge bg-dark"><i class="bi bi-building me-1"></i> Depo</span>
                        </div>
                        <span class="text-muted fw-semibold" id="routeModeBadge">Rute Langsung &amp; Jejak GPS</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Driver & Order Details -->
    <div class="col-lg-4">
        <div class="card card-fresh p-4 mb-4">
            <h6 class="fw-bold text-dark-blue mb-3 pb-2 border-bottom">Driver &amp; Armada Pengantar</h6>
            @if($order->activeAssignment && $order->activeAssignment->driver)
                @php
                    $driver = $order->activeAssignment->driver;
                    $driverUser = $driver->user;
                    $vehicle = $order->activeAssignment->vehicle;
                @endphp
                <div class="d-flex align-items-center gap-3 mb-3">
                    @if($driverUser->avatar)
                        <img src="{{ asset('storage/' . $driverUser->avatar) }}" alt="{{ $driverUser->name }}" class="rounded-circle object-fit-cover border shadow-sm" style="width: 60px; height: 60px;">
                    @else
                        <div class="rounded-circle bg-primary-blue text-white d-flex align-items-center justify-content-center fw-bold fs-3 shadow-sm" style="width: 60px; height: 60px;">
                            {{ substr($driverUser->name, 0, 1) }}
                        </div>
                    @endif
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">{{ $driverUser->name }}</h6>
                        <div class="small text-warning fw-bold">
                            <i class="bi bi-star-fill me-1"></i> {{ $driver->averageRating() }}
                            <span class="text-muted fw-normal">&bull; SIM: {{ $driver->license_number ?? '-' }}</span>
                        </div>
                        <span class="badge bg-success-subtle text-success border border-success-subtle mt-1">
                            <i class="bi bi-check-circle me-1"></i> Terverifikasi
                        </span>
                    </div>
                </div>

                <div class="d-grid gap-2 mb-3">
                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $driverUser->phone) }}?text=Halo%20Pak%20{{ urlencode($driverUser->name) }},%20saya%20pemesan%20order%20{{ $order->order_number }}" target="_blank" class="btn btn-success fw-bold py-2 shadow-sm">
                        <i class="bi bi-whatsapp me-1"></i> Chat WhatsApp Driver
                    </a>
                    <a href="tel:{{ $driverUser->phone }}" class="btn btn-outline-secondary btn-sm py-1">
                        <i class="bi bi-telephone-fill me-1"></i> Telepon Driver ({{ $driverUser->phone }})
                    </a>
                </div>

                <div class="card bg-light border-0 p-3 small">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">No. Plat Truk:</span>
                        <strong class="text-dark">{{ $vehicle->plate_number }}</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Armada:</span>
                        <span class="text-dark">{{ $vehicle->brand_model ?? $vehicle->vehicle_type }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Volume Muatan:</span>
                        <strong class="text-primary-blue">{{ number_format($order->volume, 0, ',', '.') }} Liter</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Estimasi Awal:</span>
                        <strong class="text-dark">{{ $order->estimated_distance }} km</strong>
                    </div>
                </div>
            @else
                <div class="text-center py-4 text-muted small">
                    Belum ada armada yang ditugaskan.
                </div>
            @endif
        </div>

        <!-- Destination Card -->
        <div class="card card-fresh p-4">
            <h6 class="fw-bold text-dark-blue mb-3 pb-2 border-bottom">Tujuan Pengiriman</h6>
            <div class="mb-2">
                <span class="text-muted small d-block">Perusahaan Mitra:</span>
                <strong class="text-dark">{{ $order->customer->company_name }}</strong>
            </div>
            <div class="mb-2">
                <span class="text-muted small d-block">Alamat Lokasi:</span>
                <span class="text-secondary small">{{ $order->delivery_address }}</span>
            </div>
            <div class="mb-0">
                <span class="text-muted small d-block">Penerima Lapangan:</span>
                <strong class="text-dark">{{ $order->recipient_name }}</strong> ({{ $order->recipient_phone }})
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const destLat = {{ (float) $order->latitude }};
    const destLng = {{ (float) $order->longitude }};
    const depotLat = {{ (float) $tariff->depot_latitude }};
    const depotLng = {{ (float) $tariff->depot_longitude }};
    const trackingApiUrl = "{{ route('customer.orders.tracking.api', $order->id) }}";

    const map = L.map('trackingMap').setView([destLat, destLng], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    const targetIcon = L.divIcon({
        className: 'custom-dest-pin',
        html: '<div style="background-color:#E85D75;color:#fff;border-radius:50%;width:36px;height:36px;display:flex;align-items:center;justify-content:center;border:3px solid #fff;box-shadow:0 4px 10px rgba(0,0,0,0.3);"><i class="bi bi-geo-alt-fill" style="font-size:17px;"></i></div>',
        iconSize: [36, 36],
        iconAnchor: [18, 36]
    });
    L.marker([destLat, destLng], { icon: targetIcon }).addTo(map).bindPopup('<strong>Lokasi Anda</strong><br>{{ addslashes($order->delivery_address) }}');

    const depotIcon = L.divIcon({
        className: 'custom-depot-pin',
        html: '<div style="background-color:#0B3D62;color:#fff;border-radius:50%;width:30px;height:30px;display:flex;align-items:center;justify-content:center;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,0.3);"><i class="bi bi-building" style="font-size:14px;"></i></div>',
        iconSize: [30, 30],
        iconAnchor: [15, 15]
    });
    L.marker([depotLat, depotLng], { icon: depotIcon }).addTo(map).bindPopup('<strong>Depo Utama Tirta Mandiri</strong>');

    const driverIcon = L.divIcon({
        className: 'custom-driver-pin',
        html: '<div class="driver-pulse-badge" style="background-color:#20B486;color:#fff;border-radius:50%;width:42px;height:42px;display:flex;align-items:center;justify-content:center;border:3px solid #fff;box-shadow:0 4px 14px rgba(32,180,134,0.55);"><i class="bi bi-truck" style="font-size:20px;"></i></div>',
        iconSize: [42, 42],
        iconAnchor: [21, 21]
    });

    let driverMarker = null;
    let traveledLine = null;
    let plannedRouteLine = null;
    let lastDriverPos = null;
    let lastRouteOrigin = null;
    let initialFitDone = false;

    function animateMarkerMove(marker, fromLatLng, toLatLng, durationMs = 1200) {
        const start = performance.now();
        function frame(now) {
            const progress = Math.min(1, (now - start) / durationMs);
            const lat = fromLatLng.lat + (toLatLng[0] - fromLatLng.lat) * progress;
            const lng = fromLatLng.lng + (toLatLng[1] - fromLatLng.lng) * progress;
            marker.setLatLng([lat, lng]);
            if (progress < 1) {
                requestAnimationFrame(frame);
            }
        }
        requestAnimationFrame(frame);
    }

    function drawRoadRoute(dLat, dLng) {
        // Avoid re-querying OSRM if driver moved less than ~100m
        if (lastRouteOrigin) {
            const diff = Math.abs(lastRouteOrigin[0] - dLat) + Math.abs(lastRouteOrigin[1] - dLng);
            if (diff < 0.001 && plannedRouteLine) return;
        }
        lastRouteOrigin = [dLat, dLng];

        const osrmUrl = `https://router.project-osrm.org/route/v1/driving/${dLng},${dLat};${destLng},${destLat}?overview=full&geometries=geojson`;
        fetch(osrmUrl)
            .then(res => res.json())
            .then(routeData => {
                if (plannedRouteLine) map.removeLayer(plannedRouteLine);
                if (routeData.routes && routeData.routes.length > 0) {
                    const coords = routeData.routes[0].geometry.coordinates.map(c => [c[1], c[0]]);
                    plannedRouteLine = L.polyline(coords, { color: '#1687D9', weight: 5, opacity: 0.85 }).addTo(map);
                    document.getElementById('routeModeBadge').innerText = 'Rute Jalan Live (OSRM)';
                } else {
                    plannedRouteLine = L.polyline([[dLat, dLng], [destLat, destLng]], { color: '#1687D9', weight: 4, dashArray: '8, 8' }).addTo(map);
                }
            })
            .catch(() => {
                if (plannedRouteLine) map.removeLayer(plannedRouteLine);
                plannedRouteLine = L.polyline([[dLat, dLng], [destLat, destLng]], { color: '#1687D9', weight: 4, dashArray: '8, 8' }).addTo(map);
            });
    }

    function updateTimelineSteps(orderStatus, assignmentStatus) {
        const activeStyle = 'background-color: #20B486; color: #fff;';
        const currentStyle = 'background-color: #F5B942; color: #0B3D62;';
        const pendingStyle = 'background-color: rgba(255,255,255,0.25); color: #fff;';

        const s1 = document.getElementById('step1Dot');
        const s2 = document.getElementById('step2Dot');
        const s3 = document.getElementById('step3Dot');
        const s4 = document.getElementById('step4Dot');

        s1.style.cssText = activeStyle;
        s2.style.cssText = pendingStyle;
        s3.style.cssText = pendingStyle;
        s4.style.cssText = pendingStyle;

        if (orderStatus === 'Diproses') {
            s1.style.cssText = currentStyle;
        } else if (assignmentStatus === 'In Transit' || (orderStatus === 'Dikirim' && assignmentStatus !== 'Filling Water')) {
            s2.style.cssText = currentStyle;
            s2.innerHTML = '<i class="bi bi-truck"></i>';
        } else if (assignmentStatus === 'Filling Water') {
            s2.style.cssText = activeStyle;
            s2.innerHTML = '<i class="bi bi-check-lg"></i>';
            s3.style.cssText = currentStyle;
            s3.innerHTML = '<i class="bi bi-water"></i>';
        } else if (orderStatus === 'Selesai' || assignmentStatus === 'Completed') {
            s2.style.cssText = activeStyle; s2.innerHTML = '<i class="bi bi-check-lg"></i>';
            s3.style.cssText = activeStyle; s3.innerHTML = '<i class="bi bi-check-lg"></i>';
            s4.style.cssText = activeStyle; s4.innerHTML = '<i class="bi bi-check-lg"></i>';
        }
    }

    function fitAllMarkers() {
        const points = [[destLat, destLng], [depotLat, depotLng]];
        if (lastDriverPos) points.push(lastDriverPos);
        map.fitBounds(L.latLngBounds(points), { padding: [55, 55] });
    }

    function fetchDriverPosition() {
        fetch(trackingApiUrl)
            .then(res => res.json())
            .then(data => {
                document.getElementById('liveStatusChip').innerText = (data.status || '').toUpperCase();
                document.getElementById('liveStatusTitle').innerText = data.status_label || 'Menghubungkan...';
                updateTimelineSteps(data.status, data.assignment_status);

                if (!data.live_tracking_active) {
                    document.getElementById('lastUpdateText').innerText = data.message || 'Menunggu penugasan driver';
                    document.getElementById('etaValue').innerText = '-- mnt';
                    document.getElementById('distanceValue').innerText = '-- km';
                    document.getElementById('speedValue').innerText = '-- km/j';
                    if (!initialFitDone) {
                        fitAllMarkers();
                        initialFitDone = true;
                    }
                    return;
                }

                const dLat = data.driver_latitude;
                const dLng = data.driver_longitude;
                lastDriverPos = [dLat, dLng];

                if (driverMarker) {
                    animateMarkerMove(driverMarker, driverMarker.getLatLng(), lastDriverPos);
                } else {
                    driverMarker = L.marker(lastDriverPos, { icon: driverIcon }).addTo(map);
                }

                driverMarker.bindPopup(`<strong>${data.plate_number}</strong><br>Driver: ${data.driver_name}<br>Sisa Jarak: ${data.remaining_distance_km} km<br>Update: ${data.last_update}`);

                if (data.breadcrumbs && data.breadcrumbs.length > 0) {
                    const trail = data.breadcrumbs.map(b => [b.lat, b.lng]);
                    if (traveledLine) map.removeLayer(traveledLine);
                    traveledLine = L.polyline(trail, { color: '#20B486', weight: 5, opacity: 0.9 }).addTo(map);
                }

                drawRoadRoute(dLat, dLng);

                document.getElementById('etaValue').innerText = data.eta_minutes + ' mnt';
                document.getElementById('distanceValue').innerText = data.remaining_distance_km + ' km';
                document.getElementById('speedValue').innerText = (data.speed !== null ? Math.round(data.speed) : 30) + ' km/j';
                document.getElementById('lastUpdateText').innerText = 'Update GPS terakhir: ' + data.last_update;

                if (!initialFitDone) {
                    map.fitBounds(L.latLngBounds([lastDriverPos, [destLat, destLng]]), { padding: [55, 55] });
                    initialFitDone = true;
                }
            })
            .catch(err => {
                console.error('Error fetching tracking:', err);
                document.getElementById('lastUpdateText').innerText = 'Gagal memuat koordinat GPS';
            });
    }

    fetchDriverPosition();
    setInterval(fetchDriverPosition, 5000);

    document.getElementById('btnRefreshTracking').addEventListener('click', fetchDriverPosition);
    document.getElementById('btnFitAll').addEventListener('click', fitAllMarkers);
    document.getElementById('btnCenterDriver').addEventListener('click', function () {
        if (lastDriverPos) {
            map.setView(lastDriverPos, 15, { animate: true });
            if (driverMarker) driverMarker.openPopup();
        }
    });
</script>
@endpush

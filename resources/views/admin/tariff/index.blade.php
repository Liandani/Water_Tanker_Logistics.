@extends('layouts.admin')

@section('title', 'Pengaturan Tarif & Daftar Skema Tarif')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark-blue mb-1">Pengaturan Tarif &amp; Daftar Skema Tarif</h3>
        <p class="text-muted small mb-0">Atur tarif dasar operasional, koordinat depo, dan daftar skema tarif yang dapat diaktifkan bersamaan atau dinonaktifkan kapan saja</p>
    </div>
    <div>
        <button type="button" class="btn btn-primary-blue shadow-sm" data-bs-toggle="modal" data-bs-target="#addSchemeModal">
            <i class="bi bi-plus-circle-fill me-1"></i> Tambah Skema Tarif
        </button>
    </div>
</div>

<!-- Daftar Skema Tarif (Multi-Active) -->
<div class="card card-fresh mb-4">
    <div class="card-header bg-white border-bottom py-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <div>
            <h5 class="fw-bold text-dark-blue mb-0">
                <i class="bi bi-tags-fill text-primary-blue me-1"></i> Daftar Skema Tarif (Multi-Aktif)
            </h5>
            <small class="text-muted">Beberapa skema tarif dapat diaktifkan <strong>secara bersamaan</strong> atau dinonaktifkan sesuai keinginan.</small>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
                <i class="bi bi-check-circle-fill me-1"></i> {{ $activeCount }} dari {{ $schemes->count() }} Skema Aktif Bersamaan
            </span>
            @if($schemes->isNotEmpty())
                <form action="{{ route('admin.tariff.schemes.bulkStatus') }}" method="POST" class="d-inline">
                    @csrf
                    <input type="hidden" name="bulk_action" value="activate_all">
                    <button type="submit" class="btn btn-sm btn-outline-success fw-semibold">
                        <i class="bi bi-check2-all me-1"></i> Aktifkan Semua
                    </button>
                </form>
                <form action="{{ route('admin.tariff.schemes.bulkStatus') }}" method="POST" class="d-inline">
                    @csrf
                    <input type="hidden" name="bulk_action" value="deactivate_all">
                    <button type="submit" class="btn btn-sm btn-outline-secondary fw-semibold">
                        <i class="bi bi-slash-circle me-1"></i> Nonaktifkan Semua
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-fresh align-middle mb-0">
            <thead>
                <tr>
                    <th style="width: 48px;" class="text-center">Pilih</th>
                    <th>Nama Skema Tarif</th>
                    <th>Kategori &amp; Jenis</th>
                    <th>Besaran Tarif</th>
                    <th>Status</th>
                    <th class="text-end">Kontrol &amp; Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($schemes as $scheme)
                    <tr>
                        <td class="text-center">
                            <input type="checkbox"
                                form="bulkSaveForm"
                                name="active_ids[]"
                                value="{{ $scheme->id }}"
                                class="form-check-input"
                                {{ $scheme->is_active ? 'checked' : '' }}
                                title="Centang untuk mengaktifkan bersamaan">
                        </td>
                        <td>
                            <div class="fw-bold text-dark-blue">{{ $scheme->name }}</div>
                            @if($scheme->description)
                                <small class="text-muted">{{ $scheme->description }}</small>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border text-uppercase" style="font-size: 0.7rem;">
                                {{ str_replace('_', ' ', $scheme->category) }}
                            </span>
                            @if($scheme->type === 'discount')
                                <span class="badge bg-info-subtle text-info border border-info-subtle" style="font-size: 0.7rem;">Potongan / Diskon</span>
                            @else
                                <span class="badge bg-warning-subtle text-dark border border-warning-subtle" style="font-size: 0.7rem;">Tambahan Tarif</span>
                            @endif
                        </td>
                        <td class="fw-bold {{ $scheme->type === 'discount' ? 'text-success' : 'text-primary-blue' }} text-nowrap">
                            {{ $scheme->formattedRate() }}
                        </td>
                        <td>
                            @if($scheme->is_active)
                                <span class="badge bg-success px-3 py-2 rounded-pill">
                                    <i class="bi bi-toggle-on me-1"></i> Aktif
                                </span>
                            @else
                                <span class="badge bg-secondary px-3 py-2 rounded-pill">
                                    <i class="bi bi-toggle-off me-1"></i> Nonaktif
                                </span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <form action="{{ route('admin.tariff.schemes.toggle', $scheme->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm {{ $scheme->is_active ? 'btn-outline-secondary' : 'btn-success' }} fw-semibold">
                                        @if($scheme->is_active)
                                            <i class="bi bi-pause-circle me-1"></i> Nonaktifkan
                                        @else
                                            <i class="bi bi-play-circle me-1"></i> Aktifkan
                                        @endif
                                    </button>
                                </form>
                                <button type="button"
                                    class="btn btn-sm btn-outline-primary edit-scheme-btn"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editSchemeModal"
                                    data-action="{{ route('admin.tariff.schemes.update', $scheme->id) }}"
                                    data-name="{{ $scheme->name }}"
                                    data-category="{{ $scheme->category }}"
                                    data-type="{{ $scheme->type }}"
                                    data-calculation="{{ $scheme->calculation_type }}"
                                    data-amount="{{ (float) $scheme->amount }}"
                                    data-description="{{ $scheme->description }}"
                                    data-active="{{ $scheme->is_active ? '1' : '0' }}">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form action="{{ route('admin.tariff.schemes.destroy', $scheme->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus skema tarif ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Skema">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">Belum ada skema tarif. Klik "Tambah Skema Tarif" untuk membuat skema baru.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($schemes->isNotEmpty())
        <div class="card-footer bg-light d-flex justify-content-between align-items-center py-3 px-4">
            <small class="text-muted">Centang beberapa skema sekaligus di kolom kiri lalu klik tombol simpan untuk mengaktifkan secara bersamaan.</small>
            <form id="bulkSaveForm" action="{{ route('admin.tariff.schemes.bulkStatus') }}" method="POST">
                @csrf
                <input type="hidden" name="bulk_action" value="save_selected">
                <button type="submit" class="btn btn-primary-blue btn-sm fw-bold">
                    <i class="bi bi-check2-square me-1"></i> Simpan Pilihan Aktif Bersamaan
                </button>
            </form>
        </div>
    @endif
</div>

<!-- Pengaturan Tarif Dasar & Informasi Operasional Depo -->
<form action="{{ route('admin.tariff.update') }}" method="POST">
    @csrf
    @method('PUT')

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card card-fresh p-4 h-100">
                <h5 class="fw-bold text-dark-blue mb-3 pb-2 border-bottom">
                    <i class="bi bi-cash-coin text-primary-blue me-1"></i> Tarif Dasar &amp; Identitas Perusahaan
                </h5>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-dark">Harga Air / Liter (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="water_price_per_liter" class="form-control @error('water_price_per_liter') is-invalid @enderror" value="{{ old('water_price_per_liter', (float) $tariff->water_price_per_liter) }}" min="1" step="1" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-dark">Ongkir / KM (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="delivery_price_per_km" class="form-control @error('delivery_price_per_km') is-invalid @enderror" value="{{ old('delivery_price_per_km', (float) $tariff->delivery_price_per_km) }}" min="0" step="100" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-dark">Base Fee / Trip (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="base_fee" class="form-control @error('base_fee') is-invalid @enderror" value="{{ old('base_fee', (float) $tariff->base_fee) }}" min="0" step="1000" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold text-dark">Nama Perusahaan <span class="text-danger">*</span></label>
                    <input type="text" name="company_name" class="form-control" value="{{ old('company_name', $tariff->company_name) }}" required>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-dark">Telepon Operasional</label>
                        <input type="text" name="company_phone" class="form-control" value="{{ old('company_phone', $tariff->company_phone) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-dark">Email Operasional</label>
                        <input type="email" name="company_email" class="form-control" value="{{ old('company_email', $tariff->company_email) }}">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold text-dark">Alamat Depo Pusat</label>
                    <textarea name="company_address" class="form-control" rows="2">{{ old('company_address', $tariff->company_address) }}</textarea>
                </div>

                <div class="mt-auto pt-2 text-end">
                    <button type="submit" class="btn btn-primary-blue fw-bold px-4">
                        <i class="bi bi-save me-1"></i> Simpan Tarif Dasar &amp; Depo
                    </button>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card card-fresh p-4 h-100">
                <h5 class="fw-bold text-dark-blue mb-2 pb-2 border-bottom">
                    <i class="bi bi-geo-alt-fill text-danger me-1"></i> Lokasi Titik Depo Utama
                </h5>
                <p class="small text-muted mb-3">Klik atau geser marker pada peta untuk menyesuaikan titik koordinat Depo sebagai dasar perhitungan jarak pengiriman.</p>

                <div id="depotMap" class="map-fresh mb-3" style="height: 280px;"></div>

                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small fw-bold text-dark">Depot Latitude <span class="text-danger">*</span></label>
                        <input type="text" name="depot_latitude" id="depotLat" class="form-control bg-light" value="{{ old('depot_latitude', $tariff->depot_latitude) }}" required readonly>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold text-dark">Depot Longitude <span class="text-danger">*</span></label>
                        <input type="text" name="depot_longitude" id="depotLng" class="form-control bg-light" value="{{ old('depot_longitude', $tariff->depot_longitude) }}" required readonly>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Modal: Tambah Skema Tarif -->
<div class="modal fade" id="addSchemeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('admin.tariff.schemes.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold text-dark-blue">Tambah Skema Tarif Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Skema Tarif <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required placeholder="Contoh: Biaya Selang Ekstra (>20m)">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Kategori <span class="text-danger">*</span></label>
                            <select name="category" class="form-select" required>
                                <option value="biaya_tambahan">Biaya Tambahan</option>
                                <option value="tarif_dasar">Tarif Khusus</option>
                                <option value="diskon">Diskon / Promo</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Efek ke Total Harga <span class="text-danger">*</span></label>
                            <select name="type" class="form-select" required>
                                <option value="addition">Menambah Biaya (+)</option>
                                <option value="discount">Mengurangi / Diskon (-)</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Metode Perhitungan <span class="text-danger">*</span></label>
                            <select name="calculation_type" class="form-select" required>
                                <option value="fixed">Nominal Tetap (Rp)</option>
                                <option value="per_liter">Per Liter (Rp/L)</option>
                                <option value="per_km">Per Kilometer (Rp/KM)</option>
                                <option value="percentage">Persentase (%)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Besaran Nilai <span class="text-danger">*</span></label>
                            <input type="number" name="amount" class="form-control" min="0" step="0.01" required placeholder="Contoh: 25000">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Deskripsi / Ketentuan</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Penjelasan singkat kapan skema berlaku..."></textarea>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="addSchemeActive" value="1" checked>
                        <label class="form-check-label small fw-bold" for="addSchemeActive">Aktifkan skema ini langsung</label>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-blue fw-bold">Simpan Skema</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Skema Tarif -->
<div class="modal fade" id="editSchemeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="editSchemeForm" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold text-dark-blue">Edit Skema Tarif</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Skema Tarif <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="editSchemeName" class="form-control" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Kategori <span class="text-danger">*</span></label>
                            <select name="category" id="editSchemeCategory" class="form-select" required>
                                <option value="biaya_tambahan">Biaya Tambahan</option>
                                <option value="tarif_dasar">Tarif Khusus</option>
                                <option value="diskon">Diskon / Promo</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Efek ke Total Harga <span class="text-danger">*</span></label>
                            <select name="type" id="editSchemeType" class="form-select" required>
                                <option value="addition">Menambah Biaya (+)</option>
                                <option value="discount">Mengurangi / Diskon (-)</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Metode Perhitungan <span class="text-danger">*</span></label>
                            <select name="calculation_type" id="editSchemeCalculation" class="form-select" required>
                                <option value="fixed">Nominal Tetap (Rp)</option>
                                <option value="per_liter">Per Liter (Rp/L)</option>
                                <option value="per_km">Per Kilometer (Rp/KM)</option>
                                <option value="percentage">Persentase (%)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Besaran Nilai <span class="text-danger">*</span></label>
                            <input type="number" name="amount" id="editSchemeAmount" class="form-control" min="0" step="0.01" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Deskripsi / Ketentuan</label>
                        <textarea name="description" id="editSchemeDescription" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="editSchemeActive" value="1">
                        <label class="form-check-label small fw-bold" for="editSchemeActive">Skema Tarif Aktif</label>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-blue fw-bold">Perbarui Skema</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const latInput = document.getElementById('depotLat');
        const lngInput = document.getElementById('depotLng');
        const initLat = parseFloat(latInput.value) || -7.3964;
        const initLng = parseFloat(lngInput.value) || 112.7050;

        const map = L.map('depotMap').setView([initLat, initLng], 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        const marker = L.marker([initLat, initLng], { draggable: true }).addTo(map)
            .bindPopup('<strong>Lokasi Depo Utama</strong>').openPopup();

        function syncDepot(lat, lng) {
            latInput.value = lat.toFixed(7);
            lngInput.value = lng.toFixed(7);
        }

        marker.on('dragend', function (e) {
            const p = e.target.getLatLng();
            syncDepot(p.lat, p.lng);
        });

        map.on('click', function (e) {
            marker.setLatLng(e.latlng);
            syncDepot(e.latlng.lat, e.latlng.lng);
        });

        document.querySelectorAll('.edit-scheme-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('editSchemeForm').action = this.dataset.action;
                document.getElementById('editSchemeName').value = this.dataset.name;
                document.getElementById('editSchemeCategory').value = this.dataset.category;
                document.getElementById('editSchemeType').value = this.dataset.type;
                document.getElementById('editSchemeCalculation').value = this.dataset.calculation;
                document.getElementById('editSchemeAmount').value = this.dataset.amount;
                document.getElementById('editSchemeDescription').value = this.dataset.description || '';
                document.getElementById('editSchemeActive').checked = this.dataset.active === '1';
            });
        });
    });
</script>
@endpush

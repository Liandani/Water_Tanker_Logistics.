@extends('layouts.admin')

@section('title', 'Profil Admin & Pantau Admin Cabang')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold text-dark-blue mb-1">Profil Admin &amp; Monitoring Admin Cabang</h3>
        <p class="text-muted small mb-0">Pantau status login (Online/Offline), penempatan cabang, dan data diri Admin 1, Admin 2, serta administrator lainnya</p>
    </div>
    <div>
        <button type="button" class="btn btn-primary-blue shadow-sm" data-bs-toggle="modal" data-bs-target="#addAdminModal">
            <i class="bi bi-person-plus-fill me-1"></i> Tambah Admin Cabang
        </button>
    </div>
</div>

<!-- Monitoring Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card card-fresh p-4 border-start border-4 border-primary">
            <span class="text-muted small fw-bold text-uppercase">Total Administrator</span>
            <h3 class="fw-bold text-dark-blue mt-2 mb-0">{{ $totalAdmins }} Akun</h3>
            <small class="text-muted">Mencakup seluruh cabang operasional</small>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-fresh p-4 border-start border-4 border-success">
            <span class="text-muted small fw-bold text-uppercase">Sedang Login (Online)</span>
            <h3 class="fw-bold text-success mt-2 mb-0">{{ $onlineCount }} Admin</h3>
            <small class="text-success">Aktif dalam sesi sistem saat ini</small>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-fresh p-4 border-start border-4 border-secondary">
            <span class="text-muted small fw-bold text-uppercase">Sedang Offline</span>
            <h3 class="fw-bold text-secondary mt-2 mb-0">{{ $offlineCount }} Admin</h3>
            <small class="text-muted">Tidak ada sesi aktif / sudah logout</small>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Left: Current Logged-In Admin Profile Editor -->
    <div class="col-lg-4">
        <div class="card card-fresh p-4 h-100">
            <div class="text-center mb-3 pb-3 border-bottom">
                @if($currentAdmin->avatar)
                    <img src="{{ asset('storage/' . $currentAdmin->avatar) }}" alt="{{ $currentAdmin->name }}" class="rounded-circle object-fit-cover border shadow-sm mb-2" style="width: 84px; height: 84px;">
                @else
                    <div class="rounded-circle bg-primary-blue text-white d-inline-flex align-items-center justify-content-center fw-bold fs-2 shadow-sm mb-2" style="width: 84px; height: 84px;">
                        {{ substr($currentAdmin->name, 0, 1) }}
                    </div>
                @endif
                <h5 class="fw-bold text-dark-blue mb-0">{{ $currentAdmin->name }}</h5>
                <small class="text-muted d-block">{{ $currentAdmin->email }}</small>
                <div class="mt-2 d-flex justify-content-center gap-1 flex-wrap">
                    <span class="badge bg-success"><i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i> Sedang Login</span>
                    @if($currentAdmin->branch_name)
                        <span class="badge bg-light-blue text-primary-blue border">{{ $currentAdmin->branch_name }}</span>
                    @endif
                </div>
            </div>

            <h6 class="fw-bold text-dark-blue mb-3">Edit Profil &amp; Data Diri Saya</h6>

            <form action="{{ route('admin.profile.update') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="mb-3">
                    <label class="form-label small fw-bold">Foto Profil (Opsional)</label>
                    <input type="file" name="avatar" class="form-control form-control-sm @error('avatar') is-invalid @enderror" accept="image/jpeg,image/png,image/jpg,webp">
                    @error('avatar')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm @error('name') is-invalid @enderror" value="{{ old('name', $currentAdmin->name) }}" required>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Jabatan / Role</label>
                        <input type="text" name="position" class="form-control form-control-sm" value="{{ old('position', $currentAdmin->position) }}" placeholder="Admin 1 / Pusat">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Kode Pegawai</label>
                        <input type="text" name="employee_code" class="form-control form-control-sm" value="{{ old('employee_code', $currentAdmin->employee_code) }}" placeholder="ADM-001">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Admin Cabang Mana <span class="text-danger">*</span></label>
                    <input type="text" name="branch_name" class="form-control form-control-sm @error('branch_name') is-invalid @enderror" value="{{ old('branch_name', $currentAdmin->branch_name ?: 'Kantor Pusat - Gedangan, Sidoarjo') }}" required>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Nomor Telepon / WhatsApp</label>
                    <input type="text" name="phone" class="form-control form-control-sm" value="{{ old('phone', $currentAdmin->phone) }}">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Alamat Lengkap</label>
                    <textarea name="address" class="form-control form-control-sm" rows="2">{{ old('address', $currentAdmin->address) }}</textarea>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Password Baru</label>
                        <input type="password" name="password" class="form-control form-control-sm" placeholder="Opsional">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Konfirmasi</label>
                        <input type="password" name="password_confirmation" class="form-control form-control-sm" placeholder="Ulangi">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary-blue w-100 fw-bold">
                    <i class="bi bi-save me-1"></i> Simpan Profil Saya
                </button>
            </form>
        </div>
    </div>

    <!-- Right: Monitoring All Admins Table -->
    <div class="col-lg-8">
        <div class="card card-fresh p-3 mb-3">
            <form method="GET" action="{{ route('admin.profile.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Cari Admin / Kode / Email</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari nama, cabang..." value="{{ request('search') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Filter Cabang</label>
                    <select name="branch" class="form-select form-select-sm">
                        <option value="">Semua Cabang</option>
                        @foreach($branches as $b)
                            <option value="{{ $b }}" {{ request('branch') === $b ? 'selected' : '' }}>{{ $b }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Status Login</label>
                    <select name="login_status" class="form-select form-select-sm">
                        <option value="">Semua Status</option>
                        <option value="online" {{ request('login_status') === 'online' ? 'selected' : '' }}>Sedang Login (Online)</option>
                        <option value="offline" {{ request('login_status') === 'offline' ? 'selected' : '' }}>Offline</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-primary-blue btn-sm flex-grow-1">Filter</button>
                    @if(request()->hasAny(['search', 'branch', 'login_status']))
                        <a href="{{ route('admin.profile.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="card card-fresh">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-dark-blue mb-0">
                    <i class="bi bi-people-fill text-primary-blue me-1"></i> Daftar Monitoring Admin (Admin 1, Admin 2, &amp; Cabang)
                </h6>
                <span class="badge bg-light text-dark border">{{ $admins->count() }} Admin Ditampilkan</span>
            </div>
            <div class="table-responsive">
                <table class="table table-fresh align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Data Diri Admin</th>
                            <th>Admin Cabang</th>
                            <th>Status Login</th>
                            <th>Kontak &amp; Alamat</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($admins as $adm)
                            @php
                                $isOnlineNow = (bool) $adm->getAttribute('is_currently_online');
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @if($adm->avatar)
                                            <img src="{{ asset('storage/' . $adm->avatar) }}" alt="{{ $adm->name }}" class="rounded-circle object-fit-cover border" style="width: 40px; height: 40px;">
                                        @else
                                            <div class="rounded-circle bg-primary-blue text-white d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                                                {{ substr($adm->name, 0, 1) }}
                                            </div>
                                        @endif
                                        <div>
                                            <div class="fw-bold text-dark">
                                                {{ $adm->name }}
                                                @if($adm->id === $currentAdmin->id)
                                                    <span class="badge bg-info-subtle text-info border ms-1" style="font-size: 0.65rem;">Anda</span>
                                                @endif
                                            </div>
                                            <small class="text-muted d-block">{{ $adm->position ?: 'Administrator' }} @if($adm->employee_code) &bull; {{ $adm->employee_code }} @endif</small>
                                            <small class="text-secondary">{{ $adm->email }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light-blue text-primary-blue border px-2 py-1">
                                        <i class="bi bi-building me-1"></i> {{ $adm->branch_name ?: 'Belum Ditentukan' }}
                                    </span>
                                    <div class="mt-1">
                                        <span class="badge {{ $adm->status === 'active' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}" style="font-size: 0.68rem;">
                                            Akun: {{ ucfirst($adm->status) }}
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    @if($isOnlineNow)
                                        <span class="badge bg-success px-3 py-1 rounded-pill">
                                            <i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i> Sedang Login
                                        </span>
                                    @else
                                        <span class="badge bg-secondary px-3 py-1 rounded-pill">
                                            <i class="bi bi-circle me-1" style="font-size: 0.5rem;"></i> Tidak Login (Offline)
                                        </span>
                                    @endif
                                    <div class="small text-muted mt-1" style="font-size: 0.72rem;">
                                        Login terakhir:
                                        {{ $adm->last_login_at ? $adm->last_login_at->format('d/m/Y H:i') : 'Belum tercatat' }}
                                    </div>
                                </td>
                                <td class="small">
                                    <div class="text-dark fw-semibold">
                                        <i class="bi bi-telephone text-success me-1"></i> {{ $adm->phone ?: '-' }}
                                    </div>
                                    <div class="text-muted text-truncate" style="max-width: 190px;" title="{{ $adm->address }}">
                                        {{ $adm->address ?: 'Alamat belum diisi' }}
                                    </div>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button"
                                            class="btn btn-outline-secondary view-admin-btn"
                                            title="Detail Data Diri"
                                            data-bs-toggle="modal"
                                            data-bs-target="#viewAdminModal"
                                            data-name="{{ $adm->name }}"
                                            data-email="{{ $adm->email }}"
                                            data-phone="{{ $adm->phone ?: '-' }}"
                                            data-branch="{{ $adm->branch_name ?: '-' }}"
                                            data-position="{{ $adm->position ?: 'Administrator' }}"
                                            data-code="{{ $adm->employee_code ?: '-' }}"
                                            data-address="{{ $adm->address ?: '-' }}"
                                            data-online="{{ $isOnlineNow ? 'Sedang Login (Online)' : 'Offline' }}"
                                            data-lastlogin="{{ $adm->last_login_at ? $adm->last_login_at->format('d F Y H:i') : 'Belum pernah login' }}"
                                            data-joined="{{ $adm->created_at->format('d F Y') }}">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <button type="button"
                                            class="btn btn-outline-primary edit-admin-btn"
                                            title="Edit Cabang & Data Admin"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editAdminModal"
                                            data-action="{{ route('admin.profile.updateAdmin', $adm->id) }}"
                                            data-name="{{ $adm->name }}"
                                            data-phone="{{ $adm->phone }}"
                                            data-branch="{{ $adm->branch_name }}"
                                            data-position="{{ $adm->position }}"
                                            data-code="{{ $adm->employee_code }}"
                                            data-address="{{ $adm->address }}"
                                            data-status="{{ $adm->status }}">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">Tidak ada data admin yang sesuai filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Detail Data Diri Admin -->
<div class="modal fade" id="viewAdminModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold text-dark-blue"><i class="bi bi-person-badge me-1"></i> Data Diri Lengkap Admin</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="table table-sm table-borderless mb-0 small">
                    <tr><td class="text-muted" style="width: 40%;">Nama Lengkap</td><td class="fw-bold text-dark" id="viewAdmName"></td></tr>
                    <tr><td class="text-muted">Jabatan</td><td class="fw-semibold" id="viewAdmPosition"></td></tr>
                    <tr><td class="text-muted">Kode Pegawai</td><td id="viewAdmCode"></td></tr>
                    <tr><td class="text-muted">Admin Cabang</td><td><span class="badge bg-light-blue text-primary-blue border" id="viewAdmBranch"></span></td></tr>
                    <tr><td class="text-muted">Status Login</td><td class="fw-bold" id="viewAdmOnline"></td></tr>
                    <tr><td class="text-muted">Login Terakhir</td><td id="viewAdmLastLogin"></td></tr>
                    <tr><td class="text-muted">Email</td><td id="viewAdmEmail"></td></tr>
                    <tr><td class="text-muted">No. Telepon / WA</td><td id="viewAdmPhone"></td></tr>
                    <tr><td class="text-muted">Alamat Lengkap</td><td id="viewAdmAddress"></td></tr>
                    <tr><td class="text-muted">Terdaftar Sejak</td><td id="viewAdmJoined"></td></tr>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Tambah Admin Cabang Baru -->
<div class="modal fade" id="addAdminModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('admin.profile.storeAdmin') }}" method="POST">
                @csrf
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold text-dark-blue">Tambah Akun Admin Cabang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Lengkap Admin <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required placeholder="Contoh: Admin 4 - Budi Wijaya">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Email Login <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" required placeholder="admin.cabang@tirtamandiri.co.id">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" minlength="8" required placeholder="Min. 8 karakter">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Cabang Penempatan <span class="text-danger">*</span></label>
                            <input type="text" name="branch_name" class="form-control" required placeholder="Contoh: Cabang Surabaya Timur">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Jabatan</label>
                            <input type="text" name="position" class="form-control" placeholder="Admin Cabang">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Kode Pegawai</label>
                            <input type="text" name="employee_code" class="form-control" placeholder="ADM-004">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">No. HP / WhatsApp</label>
                            <input type="text" name="phone" class="form-control" placeholder="0812xxxxxxxx">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Alamat</label>
                        <textarea name="address" class="form-control" rows="2" placeholder="Alamat kantor cabang atau domisili"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-blue fw-bold">Buat Akun Admin</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Data Admin Lain -->
<div class="modal fade" id="editAdminModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="editAdminForm" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold text-dark-blue">Edit Cabang &amp; Data Diri Admin</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="editAdmName" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Admin Cabang <span class="text-danger">*</span></label>
                            <input type="text" name="branch_name" id="editAdmBranch" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Jabatan</label>
                            <input type="text" name="position" id="editAdmPosition" class="form-control">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <label class="form-label small fw-bold">Kode Pegawai</label>
                            <input type="text" name="employee_code" id="editAdmCode" class="form-control">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-bold">No. Telepon</label>
                            <input type="text" name="phone" id="editAdmPhone" class="form-control">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-bold">Status Akun</label>
                            <select name="status" id="editAdmStatus" class="form-select" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Alamat</label>
                        <textarea name="address" id="editAdmAddress" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-blue fw-bold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.view-admin-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('viewAdmName').textContent = this.dataset.name;
                document.getElementById('viewAdmPosition').textContent = this.dataset.position;
                document.getElementById('viewAdmCode').textContent = this.dataset.code;
                document.getElementById('viewAdmBranch').textContent = this.dataset.branch;
                document.getElementById('viewAdmOnline').textContent = this.dataset.online;
                document.getElementById('viewAdmLastLogin').textContent = this.dataset.lastlogin;
                document.getElementById('viewAdmEmail').textContent = this.dataset.email;
                document.getElementById('viewAdmPhone').textContent = this.dataset.phone;
                document.getElementById('viewAdmAddress').textContent = this.dataset.address;
                document.getElementById('viewAdmJoined').textContent = this.dataset.joined;
            });
        });

        document.querySelectorAll('.edit-admin-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('editAdminForm').action = this.dataset.action;
                document.getElementById('editAdmName').value = this.dataset.name || '';
                document.getElementById('editAdmBranch').value = this.dataset.branch || '';
                document.getElementById('editAdmPosition').value = this.dataset.position || '';
                document.getElementById('editAdmCode').value = this.dataset.code || '';
                document.getElementById('editAdmPhone').value = this.dataset.phone || '';
                document.getElementById('editAdmStatus').value = this.dataset.status || 'active';
                document.getElementById('editAdmAddress').value = this.dataset.address || '';
            });
        });
    });
</script>
@endpush

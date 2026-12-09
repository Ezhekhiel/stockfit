@extends('layouts.main')
@section('iot_preset', 'midnight')
@section('content')
    @php
        $rolesMap = [
            1 => 'MASTER',
            2 => 'Manager',
            3 => 'Assistant',
            4 => 'Chief',
            5 => 'Staff',
            6 => 'Admin Distribution Center',
            7 => 'Admin Stockfit',
            8 => 'Outsiders',
            9 => 'Manager Engineering',
            10 => 'Pengawas Engineering',
            13 => 'Admin Produksi',
            14 => 'Admin Engineering',
            15 => 'Mekanik',
            16 => 'Courier',
        ];
    @endphp

    <div class="app-content-header py-3">
        <div class="container-fluid">
            {{-- Header --}}
            <div class="row align-items-center mb-3">
                <div class="col-sm-6">
                    <h3 class="mb-0 fw-bold">
                        <i class="bi bi-person-plus-fill text-info me-2"></i>Register User Baru
                    </h3>
                    <small class="text-muted">
                        Hanya akun Master (NIK 187225) yang dapat mendaftarkan &amp; mengelola akun user
                    </small>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end mb-0">
                        <li class="breadcrumb-item"><a href="{{ route('index') }}">Home</a></li>
                        <li class="breadcrumb-item active">Register User</li>
                    </ol>
                </div>
            </div>

            {{-- Flash Alerts --}}
            @if (session()->has('success'))
                <div class="alert alert-success alert-dismissible fade show rounded-3 mb-3" role="alert">
                    <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if (session()->has('error'))
                <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-3" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div class="row g-4">
                {{-- Form Register --}}
                <div class="col-lg-5">
                    <div class="card shadow-sm rounded-4 h-100">
                        <div class="card-header py-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="iot-modal-badge-icon" style="width:36px;height:36px;font-size:1rem;">
                                    <i class="bi bi-person-badge"></i>
                                </span>
                                <div>
                                    <h5 class="fw-bold mb-0">Form Registrasi Akun</h5>
                                    <small class="text-muted">Isi data user baru dengan lengkap</small>
                                </div>
                            </div>
                        </div>

                        <div class="card-body p-4">
                            <form method="POST" action="{{ route('register.store') }}">
                                @csrf

                                {{-- Full Name --}}
                                <div class="mb-3">
                                    <label for="name" class="form-label fw-semibold small text-uppercase text-muted">
                                        Full Name
                                    </label>
                                    <input type="text" id="name" name="name" value="{{ old('name') }}"
                                        class="form-control @error('name') is-invalid @enderror"
                                        placeholder="Masukkan nama lengkap" required>
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- NIK --}}
                                <div class="mb-3">
                                    <label for="nik" class="form-label fw-semibold small text-uppercase text-muted">
                                        NIK
                                    </label>
                                    <input type="text" id="nik" name="nik" value="{{ old('nik') }}"
                                        class="form-control font-monospace @error('nik') is-invalid @enderror"
                                        placeholder="Contoh: 187225" required>
                                    @error('nik')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Email --}}
                                <div class="mb-3">
                                    <label for="email" class="form-label fw-semibold small text-uppercase text-muted">
                                        Email Address
                                    </label>
                                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                                        class="form-control @error('email') is-invalid @enderror"
                                        placeholder="example@email.com" required>
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Password & Confirm --}}
                                <div class="row g-2 mb-3">
                                    <div class="col-md-6">
                                        <label for="password" class="form-label fw-semibold small text-uppercase text-muted">
                                            Password
                                        </label>
                                        <input type="password" id="password" name="password"
                                            class="form-control @error('password') is-invalid @enderror"
                                            placeholder="Min. 4 karakter (default: pwi2)" required>
                                        @error('password')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="password_confirmation"
                                            class="form-label fw-semibold small text-uppercase text-muted">
                                            Confirm Password
                                        </label>
                                        <input type="password" id="password_confirmation" name="password_confirmation"
                                            class="form-control" placeholder="Ulangi password" required>
                                    </div>
                                </div>

                                {{-- Jabatan / Role --}}
                                <div class="mb-4">
                                    <label for="role_id" class="form-label fw-semibold small text-uppercase text-muted">
                                        Jabatan
                                    </label>
                                    <select id="role_id" name="role_id"
                                        class="form-select @error('role_id') is-invalid @enderror" required>
                                        <option value="">-- Pilih Jabatan --</option>
                                        @foreach ($rolesMap as $id => $label)
                                            <option value="{{ $id }}" {{ old('role_id') == $id ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('role_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary py-2 rounded-3 fw-semibold">
                                        <i class="bi bi-person-plus-fill me-1"></i> Daftarkan User Baru
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Daftar User Terdaftar --}}
                <div class="col-lg-7">
                    <div class="card shadow-sm rounded-4 h-100">
                        <div class="card-header py-3 d-flex align-items-center justify-content-between">
                            <div>
                                <h5 class="fw-bold mb-0">
                                    <i class="bi bi-people-fill text-info me-2"></i>Daftar User Terdaftar
                                </h5>
                                <small class="text-muted">Total {{ $users->count() }} akun aktif di sistem</small>
                            </div>
                        </div>

                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th class="ps-3">#</th>
                                            <th>Nama</th>
                                            <th>NIK</th>
                                            <th>Email</th>
                                            <th>Jabatan</th>
                                            <th class="text-end pe-3">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($users as $index => $u)
                                            <tr>
                                                <td class="ps-3">{{ $index + 1 }}</td>
                                                <td class="fw-semibold">
                                                    {{ $u->name }}
                                                    @if ($u->isMaster())
                                                        <span class="badge bg-info text-dark ms-1">MASTER</span>
                                                    @endif
                                                </td>
                                                <td class="font-monospace">{{ $u->nik ?? '-' }}</td>
                                                <td>{{ $u->email }}</td>
                                                <td>
                                                    <span class="badge bg-secondary">
                                                        {{ $rolesMap[$u->role_id] ?? ('Role #' . ($u->role_id ?? '-')) }}
                                                    </span>
                                                </td>
                                                <td class="text-end pe-3">
                                                    @if ($u->isMaster())
                                                        <span class="text-muted small">
                                                            <i class="bi bi-shield-lock-fill text-info"></i> Protected
                                                        </span>
                                                    @else
                                                        <form method="POST" action="{{ route('register.destroy', $u->id) }}"
                                                            class="d-inline"
                                                            onsubmit="return confirm('Hapus user {{ $u->name }}?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center text-muted py-4">
                                                    Belum ada user terdaftar.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@extends('layouts.main')
@section('iot_preset', 'midnight')
@section('content')
    <div class="app-content-header py-3">
        <div class="container-fluid">
            {{-- 1. Hero Banner --}}
            <div class="card iot-hero-card text-white mb-4">
                <div class="iot-hero-grid"></div>
                <div class="iot-orb iot-orb-1"></div>
                <div class="iot-orb iot-orb-2"></div>
                <div class="iot-orb iot-orb-3"></div>

                <div class="card-body text-center py-4 py-md-5 px-4 position-relative">
                    <div class="mb-3">
                        <span class="iot-glass-pill">
                            <i class="bi bi-shield-check text-info"></i>
                            PT. Parkland World Indonesia 2
                        </span>
                    </div>

                    <h1 class="display-6 fw-bold iot-hero-title mb-2">
                        STOCKFIT &amp; LAB SYSTEM
                    </h1>

                    <p class="mb-4 fs-6 mx-auto" style="max-width: 660px; color: #cbd5e1;">
                        Pusat monitoring produksi Stockfit, Setting Line, Balance, dan Laboratorium Chemical secara terpadu.
                        Halo, <span class="fw-bold text-info">{{ Auth::user()->name ?? 'Guest' }}</span>!
                    </p>

                    <div class="d-flex flex-wrap justify-content-center align-items-center gap-2">
                        <span class="iot-glass-pill">
                            <span class="iot-status-dot"></span>
                            System Online
                        </span>
                        <span class="iot-glass-pill">
                            <i class="bi bi-calendar-event text-info"></i>
                            {{ date('l, d F Y') }}
                        </span>
                        <span class="iot-glass-pill">
                            <i class="bi bi-clock text-warning"></i>
                            <span id="iotLiveClock">{{ date('H:i:s') }}</span> WIB
                        </span>
                    </div>
                </div>
            </div>

            {{-- 2. Module Shortcuts --}}
            <div class="iot-section-label">
                <i class="bi bi-grid-fill text-info"></i> Modul Utama
            </div>
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6 col-lg-4">
                    <a href="{{ url('/setting_line') }}" class="text-decoration-none">
                        <div class="iot-module-card p-4 h-100">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="iot-module-icon iot-grad-blue text-white">
                                    <i class="bi bi-sliders"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold mb-0">Setting Line</h5>
                                    <small class="text-muted">Pre-paration Stockfit</small>
                                </div>
                            </div>
                            <p class="mb-0 small text-secondary">
                                Pengaturan jadwal line, transfer input, dan monitoring progress persiapan Stockfit.
                            </p>
                        </div>
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <a href="{{ url('/output_stf') }}" class="text-decoration-none">
                        <div class="iot-module-card p-4 h-100">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="iot-module-icon iot-grad-teal text-white">
                                    <i class="bi bi-bar-chart-line-fill"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold mb-0">Stockfit Line</h5>
                                    <small class="text-muted">Output &amp; P-Card System</small>
                                </div>
                            </div>
                            <p class="mb-0 small text-secondary">
                                Input &amp; output harian Stockfit Line, tracking PO, shortage, dan reject produksi.
                            </p>
                        </div>
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <a href="{{ url('/output_stf/balance') }}" class="text-decoration-none">
                        <div class="iot-module-card p-4 h-100">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="iot-module-icon iot-grad-indigo text-white">
                                    <i class="bi bi-clipboard-data-fill"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold mb-0">Balance Stockfit</h5>
                                    <small class="text-muted">Monitoring Saldo PO</small>
                                </div>
                            </div>
                            <p class="mb-0 small text-secondary">
                                Pantau balance produksi per line, pencarian PO, dan export laporan balance.
                            </p>
                        </div>
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <a href="{{ url('/lab/chemical') }}" class="text-decoration-none">
                        <div class="iot-module-card p-4 h-100">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="iot-module-icon iot-grad-emerald text-white">
                                    <i class="bi bi-flask"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold mb-0">Lab Chemical</h5>
                                    <small class="text-muted">Mixing Glue System</small>
                                </div>
                            </div>
                            <p class="mb-0 small text-secondary">
                                Kontrol mixing glue, potlife timer, cetak barcode, dan database chemical.
                            </p>
                        </div>
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <a href="{{ url('/lab/chemical_waste/') }}" class="text-decoration-none">
                        <div class="iot-module-card p-4 h-100">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="iot-module-icon iot-grad-amber text-white">
                                    <i class="bi bi-droplet-half"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold mb-0">Chemical Waste</h5>
                                    <small class="text-muted">Adhesive Waste Data</small>
                                </div>
                            </div>
                            <p class="mb-0 small text-secondary">
                                Pencatatan penggunaan dan limbah adhesive per building serta export data.
                            </p>
                        </div>
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <a href="{{ url('/lab/chemical/database') }}" class="text-decoration-none">
                        <div class="iot-module-card p-4 h-100">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="iot-module-icon iot-grad-rose text-white">
                                    <i class="bi bi-database-fill-gear"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold mb-0">Database Chemical</h5>
                                    <small class="text-muted">Master Data Lab</small>
                                </div>
                            </div>
                            <p class="mb-0 small text-secondary">
                                Pengelolaan master data formula dan spesifikasi chemical laboratorium.
                            </p>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const clockEl = document.getElementById('iotLiveClock');
            if (!clockEl) return;
            setInterval(function () {
                const now = new Date();
                const pad = n => String(n).padStart(2, '0');
                clockEl.textContent = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
            }, 1000);
        })();
    </script>
@endsection

@extends('layouts.main')
@section('iot_preset', 'midnight')
@section('content')
    <style>
        .mix-filter-bar {
            border-radius: 16px;
            padding: 1rem 1.2rem;
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(56, 189, 248, 0.2);
        }
        body[data-bs-theme="light"] .mix-filter-bar {
            background: #ffffff;
            border-color: rgba(15, 23, 42, 0.09);
            box-shadow: 0 6px 20px -10px rgba(15, 23, 42, 0.12);
        }
        .mix-chart-card {
            border-radius: 16px;
            overflow: visible !important;
            height: 100%;
            position: relative;
        }
        .mix-chart-card .card-header {
            border-top-left-radius: 16px;
            border-top-right-radius: 16px;
        }
        .mix-chart-card .card-body {
            overflow: visible !important;
        }
        .apexcharts-tooltip {
            z-index: 99999 !important;
        }
        .mix-mode-btn.active {
            background: linear-gradient(135deg, #2563eb 0%, #0891b2 100%) !important;
            color: #ffffff !important;
            border-color: transparent !important;
        }
    </style>

    <div class="app-content-header py-3">
        <div class="container-fluid">
            {{-- Header --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="iot-modal-badge-icon" style="width:46px;height:46px;font-size:1.35rem;">
                        <i class="bi bi-graph-up-arrow"></i>
                    </span>
                    <div>
                        <h4 class="fw-bold mb-0">MIXING ROOM REPORTING DASHBOARD</h4>
                        <small class="text-muted">
                            Analisa pemakaian chemical, kepatuhan potlife, supplier, deviasi BSOM, waste &amp; LOT traceability
                            <span id="periodBadge" class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 ms-2">-</span>
                        </small>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ url('/lab/chemical') }}" class="btn btn-outline-secondary btn-sm px-3 py-2 rounded-3">
                        <i class="bi bi-flask me-1"></i> Mixing Control
                    </a>
                    <a href="#" id="btnExportExcel" class="btn btn-success btn-sm px-3 py-2 rounded-3 fw-semibold">
                        <i class="bi bi-file-earmark-excel-fill me-1"></i> Export Excel
                    </a>
                </div>
            </div>

            {{-- Filter Bar (Month OR Date Range + Area) --}}
            <div class="mix-filter-bar mb-4">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-auto">
                        <label class="iot-modal-tile-label mb-1">
                            <i class="bi bi-funnel text-info"></i> Mode Filter Waktu
                        </label>
                        <div class="btn-group w-100" role="group">
                            <button type="button" id="btnModeMonth" class="btn btn-outline-secondary btn-sm px-3 mix-mode-btn active">
                                <i class="bi bi-calendar-month me-1"></i> Per Bulan
                            </button>
                            <button type="button" id="btnModeRange" class="btn btn-outline-secondary btn-sm px-3 mix-mode-btn">
                                <i class="bi bi-calendar-range me-1"></i> Rentang Tanggal
                            </button>
                        </div>
                    </div>

                    {{-- Input Month --}}
                    <div class="col-12 col-md-3" id="wrapFilterMonth">
                        <label for="filterMonth" class="iot-modal-tile-label mb-1">
                            <i class="bi bi-calendar3 text-info"></i> Pilih Bulan
                        </label>
                        <input type="month" id="filterMonth" class="form-control form-control-sm" value="{{ $defaultMonth }}">
                    </div>

                    {{-- Input Range Date (Hidden by default) --}}
                    <div class="col-6 col-md-2 d-none" id="wrapFilterStart">
                        <label for="filterStartDate" class="iot-modal-tile-label mb-1">
                            <i class="bi bi-calendar-event text-info"></i> Dari Tanggal
                        </label>
                        <input type="date" id="filterStartDate" class="form-control form-control-sm" value="{{ $defaultStart }}">
                    </div>
                    <div class="col-6 col-md-2 d-none" id="wrapFilterEnd">
                        <label for="filterEndDate" class="iot-modal-tile-label mb-1">
                            <i class="bi bi-calendar-check text-info"></i> Sampai Tanggal
                        </label>
                        <input type="date" id="filterEndDate" class="form-control form-control-sm" value="{{ $defaultEnd }}">
                    </div>

                    {{-- Area --}}
                    <div class="col-12 col-md-2">
                        <label for="filterArea" class="iot-modal-tile-label mb-1">
                            <i class="bi bi-geo-alt-fill text-info"></i> Area
                        </label>
                        <select id="filterArea" class="form-select form-select-sm">
                            <option value="ALL">All Area</option>
                            <option value="STOCKFIT">Stockfit (LINE)</option>
                            <option value="B1">Building 1 (B1)</option>
                            <option value="B2">Building 2 (B2)</option>
                        </select>
                    </div>

                    <div class="col-12 col-md-auto ms-md-auto">
                        <button type="button" id="btnApplyFilter" class="btn btn-primary btn-sm px-4 rounded-3 fw-semibold w-100">
                            <i class="bi bi-arrow-clockwise me-1"></i> Tampilkan
                        </button>
                    </div>
                </div>
            </div>

            {{-- 1. KPI Cards --}}
            <div class="row g-3 mb-4">
                <div class="col-6 col-xl-3">
                    <div class="iot-kpi-card d-flex align-items-center justify-content-between h-100">
                        <div>
                            <div class="iot-kpi-label mb-1">Total Pemakaian</div>
                            <div class="iot-kpi-value" id="kpiTotalKg">- kg</div>
                            <div class="small text-muted mt-1" id="kpiTotalBatches">- batch (- g)</div>
                            <div class="small mt-1" id="kpiGramTrend"></div>
                        </div>
                        <div class="iot-kpi-icon" style="background: rgba(59, 130, 246, 0.16); color: #60a5fa;">
                            <i class="bi bi-droplet-fill"></i>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-xl-3">
                    <div class="iot-kpi-card d-flex align-items-center justify-content-between h-100">
                        <div>
                            <div class="iot-kpi-label mb-1">Potlife Compliance</div>
                            <div class="iot-kpi-value text-success" id="kpiCompliance">-%</div>
                            <div class="small text-muted mt-1" id="kpiComplianceDetail">On-Time: - batch</div>
                        </div>
                        <div class="iot-kpi-icon" style="background: rgba(16, 185, 129, 0.16); color: #34d399;">
                            <i class="bi bi-shield-check"></i>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-xl-3">
                    <div class="iot-kpi-card d-flex align-items-center justify-content-between h-100">
                        <div>
                            <div class="iot-kpi-label mb-1">Live Teko Aktif (Not Yet)</div>
                            <div class="iot-kpi-value text-info" id="kpiLiveActive">-</div>
                            <div class="small mt-1" id="kpiLiveDetail">Warning: -</div>
                        </div>
                        <div class="iot-kpi-icon" style="background: rgba(6, 182, 212, 0.16); color: #22d3ee;">
                            <i class="bi bi-activity"></i>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-xl-3">
                    <div class="iot-kpi-card d-flex align-items-center justify-content-between h-100">
                        <div>
                            <div class="iot-kpi-label mb-1">Total Adhesive Waste</div>
                            <div class="iot-kpi-value text-warning" id="kpiWasteKg">- kg</div>
                            <div class="small text-muted mt-1" id="kpiWasteDetail">Ratio: -% (- record)</div>
                        </div>
                        <div class="iot-kpi-icon" style="background: rgba(245, 158, 11, 0.16); color: #fbbf24;">
                            <i class="bi bi-trash3-fill"></i>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2.1 Tren Pemakaian Harian (Area Chart) --}}
            <div class="row g-3 mb-4">
                <div class="col-12">
                    <div class="card mix-chart-card shadow-sm">
                        <div class="card-header py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div>
                                <h6 class="fw-bold mb-0">
                                    <i class="bi bi-graph-up text-info me-2"></i>Tren Pemakaian Chemical Harian
                                </h6>
                                <small class="text-muted">Total gramasi (gram) dan perbandingan per area / jenis adhesive</small>
                            </div>
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button" class="btn btn-outline-info active trend-tab-btn" data-mode="total">Total &amp; Batch</button>
                                <button type="button" class="btn btn-outline-info trend-tab-btn" data-mode="area">Per Area</button>
                                <button type="button" class="btn btn-outline-info trend-tab-btn" data-mode="kind">Water vs Solvent</button>
                            </div>
                        </div>
                        <div class="card-body p-3">
                            <div id="chartTrend" style="min-height: 310px;"></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2.2 Potlife per Line & 2.5 Supplier + Type --}}
            <div class="row g-3 mb-4">
                <div class="col-12 col-xl-7">
                    <div class="card mix-chart-card shadow-sm">
                        <div class="card-header py-3 px-4">
                            <h6 class="fw-bold mb-0">
                                <i class="bi bi-bar-chart-steps text-info me-2"></i>Potlife Performance per Line (Top 12)
                            </h6>
                            <small class="text-muted">Perbandingan batch On-Time dan Kena WA Warning</small>
                        </div>
                        <div class="card-body p-3">
                            <div id="chartPotlifeLine" style="min-height: 330px;"></div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-xl-5">
                    <div class="card mix-chart-card shadow-sm">
                        <div class="card-header py-3 px-4">
                            <h6 class="fw-bold mb-0">
                                <i class="bi bi-pie-chart-fill text-info me-2"></i>Konsumsi per Type Adhesive
                            </h6>
                            <small class="text-muted">Proporsi gramasi berdasarkan Type (Primer, Cement, dll.)</small>
                        </div>
                        <div class="card-body p-3">
                            <div id="chartTypeDonut" style="min-height: 330px;"></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2.5 Supplier Bar + 3.3 Waste Breakdown --}}
            <div class="row g-3 mb-4">
                <div class="col-12 col-xl-6">
                    <div class="card mix-chart-card shadow-sm">
                        <div class="card-header py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div>
                                <h6 class="fw-bold mb-0">
                                    <i class="bi bi-building text-info me-2"></i>Konsumsi per Supplier (Stacked)
                                </h6>
                                <small class="text-muted">Detail jenis adhesive per supplier berdasarkan total gramasi</small>
                            </div>
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button" class="btn btn-outline-info active supplier-tab-btn" data-mode="type">Per Type Adhesive</button>
                                <button type="button" class="btn btn-outline-info supplier-tab-btn" data-mode="kind">Water / Solvent</button>
                            </div>
                        </div>
                        <div class="card-body p-3">
                            <div id="chartSupplier" style="min-height: 300px;"></div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-xl-6">
                    <div class="card mix-chart-card shadow-sm">
                        <div class="card-header py-3 px-4 d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="fw-bold mb-0">
                                    <i class="bi bi-trash3 text-warning me-2"></i>Waste Breakdown per Chemical
                                </h6>
                                <small class="text-muted">Chemical paling banyak terbuang pada periode terpilih</small>
                            </div>
                            <a href="{{ url('/lab/chemical_waste/') }}" class="btn btn-outline-warning btn-sm rounded-3">
                                Detail Waste
                            </a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive" style="max-height: 320px;">
                                <table class="table table-hover align-middle mb-0 text-center">
                                    <thead class="table-dark sticky-top">
                                        <tr>
                                            <th>Chemical</th>
                                            <th>Supplier</th>
                                            <th>Type</th>
                                            <th>Record</th>
                                            <th>Total (Gram)</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyWasteBreakdown">
                                        <tr><td colspan="5" class="text-muted py-4">Memuat data...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3.1 Deviasi BSOM vs Actual & 3.2 LOT Traceability --}}
            <div class="row g-3 mb-4">
                <div class="col-12 col-xl-6">
                    <div class="card mix-chart-card shadow-sm">
                        <div class="card-header py-3 px-4 d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="fw-bold mb-0">
                                    <i class="bi bi-exclamation-diamond-fill text-warning me-2"></i>Deviasi BSOM vs Actual
                                </h6>
                                <small class="text-muted">Batch dengan chemical pengganti (<code>code_chemical_act != '-'</code>)</small>
                            </div>
                            <span id="bsomDevBadge" class="badge bg-warning text-dark">0</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive" style="max-height: 340px;">
                                <table class="table table-hover align-middle mb-0 text-center small">
                                    <thead class="table-dark sticky-top">
                                        <tr>
                                            <th>Waktu</th>
                                            <th>Line</th>
                                            <th>Model</th>
                                            <th>BSOM</th>
                                            <th>Actual</th>
                                            <th>Gram / LOT</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyBsomDev">
                                        <tr><td colspan="6" class="text-muted py-4">Memuat data...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 3.2 LOT Number Traceability --}}
                <div class="col-12 col-xl-6">
                    <div class="card mix-chart-card shadow-sm">
                        <div class="card-header py-3 px-4">
                            <h6 class="fw-bold mb-0">
                                <i class="bi bi-upc-scan text-info me-2"></i>LOT Number Traceability
                            </h6>
                            <small class="text-muted">Lacak distribusi &amp; waste berdasarkan nomor LOT chemical</small>
                        </div>
                        <div class="card-body p-3">
                            <form id="formTraceLot" class="input-group mb-3">
                                <span class="input-group-text"><i class="bi bi-search text-info"></i></span>
                                <input type="text" id="lotSearchInput" class="form-control"
                                    placeholder="Ketik nomor LOT (contoh: 2608050112) lalu Enter...">
                                <button type="submit" class="btn btn-info fw-semibold px-3">Lacak LOT</button>
                            </form>

                            <div id="lotSummaryBox" class="d-none mb-3">
                                <div class="d-flex flex-wrap gap-2 small" id="lotSummaryBadges"></div>
                            </div>

                            <div class="table-responsive rounded-3 border border-secondary border-opacity-25" style="max-height: 250px;">
                                <table class="table table-hover align-middle mb-0 text-center small">
                                    <thead class="table-dark sticky-top">
                                        <tr>
                                            <th>Waktu</th>
                                            <th>Line</th>
                                            <th>Model</th>
                                            <th>Chemical</th>
                                            <th>Gram</th>
                                            <th>LOT</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyTraceLot">
                                        <tr>
                                            <td colspan="7" class="text-muted py-4">
                                                Masukkan nomor LOT untuk melacak riwayat pemakaian &amp; waste.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            let filterMode = 'month';
            let trendViewMode = 'total';
            let supplierViewMode = 'type';
            let lastPayload = null;
            let charts = { trend: null, potlife: null, type: null, supplier: null };

            const urlData = "{{ route('lab.chemical.dashboard.data') }}";
            const urlTrace = "{{ route('lab.chemical.dashboard.trace_lot') }}";
            const urlExport = "{{ route('lab.chemical.dashboard.export') }}";

            function isDark() {
                return document.body.getAttribute('data-bs-theme') !== 'light';
            }

            function chartPalette() {
                const dark = isDark();
                return {
                    mode: dark ? 'dark' : 'light',
                    text: dark ? '#cbd5e1' : '#334155',
                    grid: dark ? 'rgba(148,163,184,0.14)' : 'rgba(15,23,42,0.08)',
                };
            }

            function getQueryParams() {
                const params = new URLSearchParams();
                params.set('filter_mode', filterMode);
                params.set('area', document.getElementById('filterArea').value);
                if (filterMode === 'range') {
                    params.set('start_date', document.getElementById('filterStartDate').value);
                    params.set('end_date', document.getElementById('filterEndDate').value);
                } else {
                    params.set('month', document.getElementById('filterMonth').value);
                }
                return params;
            }

            function setFilterMode(mode) {
                filterMode = mode;
                const isMonth = mode === 'month';
                document.getElementById('btnModeMonth').classList.toggle('active', isMonth);
                document.getElementById('btnModeRange').classList.toggle('active', !isMonth);
                document.getElementById('wrapFilterMonth').classList.toggle('d-none', !isMonth);
                document.getElementById('wrapFilterStart').classList.toggle('d-none', isMonth);
                document.getElementById('wrapFilterEnd').classList.toggle('d-none', isMonth);
            }

            document.getElementById('btnModeMonth').addEventListener('click', () => setFilterMode('month'));
            document.getElementById('btnModeRange').addEventListener('click', () => setFilterMode('range'));
            document.getElementById('btnApplyFilter').addEventListener('click', loadDashboard);

            document.querySelectorAll('.trend-tab-btn').forEach(btn => {
                btn.addEventListener('click', function () {
                    document.querySelectorAll('.trend-tab-btn').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    trendViewMode = this.dataset.mode;
                    if (lastPayload) renderTrendChart(lastPayload.trend);
                });
            });

            document.querySelectorAll('.supplier-tab-btn').forEach(btn => {
                btn.addEventListener('click', function () {
                    document.querySelectorAll('.supplier-tab-btn').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    supplierViewMode = this.dataset.mode;
                    if (lastPayload) renderSupplierChart(lastPayload.supplier_breakdown);
                });
            });

            function fmtNum(val) {
                return Number(val || 0).toLocaleString('id-ID');
            }

            function fmtGram(val) {
                const num = Number(val || 0);
                return `${fmtNum(Math.round(num * 10) / 10)} g`;
            }

            function renderKpi(kpi, period) {
                document.getElementById('periodBadge').textContent = `${period.label} • Area: ${period.area}`;
                document.getElementById('kpiTotalKg').textContent = `${fmtNum(kpi.total_kg)} kg`;
                document.getElementById('kpiTotalBatches').textContent = `${fmtNum(kpi.total_batches)} batch (${fmtNum(kpi.total_gram)} g)`;

                const trendEl = document.getElementById('kpiGramTrend');
                if (kpi.gram_change_pct === null) {
                    trendEl.innerHTML = '<span class="text-muted">Periode pembanding kosong</span>';
                } else {
                    const up = kpi.gram_change_pct >= 0;
                    const cls = up ? 'text-warning' : 'text-success';
                    const icon = up ? 'bi-arrow-up-right' : 'bi-arrow-down-right';
                    trendEl.innerHTML = `<span class="${cls} fw-semibold"><i class="bi ${icon}"></i> ${up ? '+' : ''}${kpi.gram_change_pct}%</span> <span class="text-muted">vs periode lalu</span>`;
                }

                const compEl = document.getElementById('kpiCompliance');
                compEl.textContent = `${kpi.compliance_rate}%`;
                compEl.className = 'iot-kpi-value ' + (kpi.compliance_rate >= 90 ? 'text-success' : (kpi.compliance_rate >= 75 ? 'text-warning' : 'text-danger'));
                document.getElementById('kpiComplianceDetail').textContent = `On-Time: ${fmtNum(kpi.on_time_count)} batch`;

                document.getElementById('kpiLiveActive').textContent = fmtNum(kpi.live_active_total);
                document.getElementById('kpiLiveDetail').innerHTML =
                    `<span class="text-warning">Warning: ${kpi.live_warning_count}</span>`;

                document.getElementById('kpiWasteKg').textContent = `${fmtNum(kpi.waste_kg)} kg`;
                document.getElementById('kpiWasteDetail').textContent = `Ratio: ${kpi.waste_ratio_pct}% (${fmtNum(kpi.waste_count)} record)`;
            }

            function destroyChart(key) {
                if (charts[key]) {
                    charts[key].destroy();
                    charts[key] = null;
                }
            }

            function renderTrendChart(trend) {
                destroyChart('trend');
                const pal = chartPalette();
                let series = [];
                let colors = ['#38bdf8', '#10b981', '#f59e0b'];

                if (trendViewMode === 'area') {
                    series = [
                        { name: 'Stockfit (g)', data: trend.stockfit_gram },
                        { name: 'Building 1 (g)', data: trend.b1_gram },
                        { name: 'Building 2 (g)', data: trend.b2_gram },
                    ];
                    colors = ['#38bdf8', '#10b981', '#a78bfa'];
                } else if (trendViewMode === 'kind') {
                    series = [
                        { name: 'Water Base (g)', data: trend.water_base_gram },
                        { name: 'Solvent Base (g)', data: trend.solvent_base_gram },
                    ];
                    colors = ['#22d3ee', '#f97316'];
                } else {
                    series = [
                        { name: 'Total Gramasi (g)', type: 'area', data: trend.total_gram },
                        { name: 'Jumlah Batch', type: 'line', data: trend.total_batches },
                    ];
                    colors = ['#38bdf8', '#fbbf24'];
                }

                const options = {
                    chart: {
                        type: 'area',
                        height: 310,
                        background: 'transparent',
                        toolbar: { show: true },
                    },
                    theme: { mode: pal.mode },
                    colors,
                    series,
                    stroke: { curve: 'smooth', width: 2.5 },
                    fill: {
                        type: 'gradient',
                        gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.04 },
                    },
                    dataLabels: { enabled: false },
                    xaxis: {
                        categories: trend.dates,
                        labels: { style: { colors: pal.text } },
                    },
                    yaxis: trendViewMode === 'total'
                        ? [
                            { title: { text: 'Gram', style: { color: pal.text } }, labels: { style: { colors: pal.text } } },
                            { opposite: true, title: { text: 'Batch', style: { color: pal.text } }, labels: { style: { colors: pal.text } } },
                        ]
                        : { title: { text: 'Gram', style: { color: pal.text } }, labels: { style: { colors: pal.text } } },
                    grid: { borderColor: pal.grid },
                    legend: { labels: { colors: pal.text } },
                    tooltip: {
                        y: {
                            formatter: function (val, opts) {
                                const name = opts?.w?.globals?.seriesNames?.[opts.seriesIndex] || '';
                                if (name.toLowerCase().includes('batch')) {
                                    return `${fmtNum(val)} batch`;
                                }
                                return fmtGram(val);
                            }
                        }
                    },
                    noData: { text: 'Tidak ada data pada periode ini', style: { color: pal.text } },
                };

                charts.trend = new window.ApexCharts(document.querySelector('#chartTrend'), options);
                charts.trend.render();
            }

            function renderPotlifeChart(potlife) {
                destroyChart('potlife');
                const pal = chartPalette();
                const options = {
                    chart: {
                        type: 'bar',
                        height: 330,
                        stacked: true,
                        background: 'transparent',
                        toolbar: { show: true },
                    },
                    theme: { mode: pal.mode },
                    colors: ['#10b981', '#f59e0b'],
                    series: [
                        { name: 'On-Time', data: potlife.on_time },
                        { name: 'Kena WA Warning', data: potlife.warned },
                    ],
                    plotOptions: { bar: { borderRadius: 4, columnWidth: '58%' } },
                    dataLabels: { enabled: false },
                    xaxis: {
                        categories: potlife.lines,
                        labels: { style: { colors: pal.text } },
                    },
                    yaxis: { labels: { style: { colors: pal.text } } },
                    grid: { borderColor: pal.grid },
                    legend: { position: 'top', labels: { colors: pal.text } },
                    noData: { text: 'Tidak ada data line pada periode ini', style: { color: pal.text } },
                };

                charts.potlife = new window.ApexCharts(document.querySelector('#chartPotlifeLine'), options);
                charts.potlife.render();
            }

            function renderTypeDonut(typeData) {
                destroyChart('type');
                const pal = chartPalette();
                const options = {
                    chart: {
                        type: 'donut',
                        height: 330,
                        background: 'transparent',
                    },
                    theme: { mode: pal.mode },
                    labels: typeData.labels,
                    series: typeData.grams,
                    colors: ['#38bdf8', '#10b981', '#f59e0b', '#a78bfa', '#f43f5e', '#14b8a6'],
                    legend: { position: 'bottom', labels: { colors: pal.text } },
                    dataLabels: { enabled: true },
                    tooltip: {
                        y: { formatter: val => fmtGram(val) }
                    },
                    noData: { text: 'Tidak ada data type', style: { color: pal.text } },
                };

                charts.type = new window.ApexCharts(document.querySelector('#chartTypeDonut'), options);
                charts.type.render();
            }

            function renderSupplierChart(supData) {
                destroyChart('supplier');
                const pal = chartPalette();

                let series = [];
                let colors = [];

                if (supplierViewMode === 'type') {
                    series = supData.type_series || [];
                    colors = ['#38bdf8', '#10b981', '#f59e0b', '#a78bfa', '#f43f5e', '#14b8a6', '#eab308', '#ec4899', '#6366f1', '#94a3b8'];
                } else {
                    const k = supData.by_kind || {};
                    series = [
                        { name: 'Water Base', data: k.water || [] },
                        { name: 'Solvent Base', data: k.solvent || [] },
                    ];
                    colors = ['#22d3ee', '#f97316'];
                    if ((k.other || []).some(v => v > 0)) {
                        series.push({ name: 'Lainnya', data: k.other });
                        colors.push('#94a3b8');
                    }
                }

                const options = {
                    chart: {
                        type: 'bar',
                        height: 310,
                        stacked: true,
                        background: 'transparent',
                        toolbar: { show: true },
                    },
                    theme: { mode: pal.mode },
                    colors,
                    series,
                    plotOptions: {
                        bar: {
                            horizontal: true,
                            borderRadius: 4,
                            barHeight: '62%',
                            dataLabels: {
                                total: {
                                    enabled: true,
                                    offsetX: 6,
                                    formatter: val => fmtGram(val),
                                    style: {
                                        color: pal.text,
                                        fontSize: '11px',
                                        fontWeight: 700,
                                    },
                                },
                            },
                        },
                    },
                    dataLabels: { enabled: false },
                    tooltip: {
                        shared: true,
                        intersect: false,
                        y: {
                            formatter: val => (val > 0 ? fmtGram(val) : undefined)
                        },
                    },
                    xaxis: {
                        categories: supData.labels,
                        labels: { style: { colors: pal.text } },
                    },
                    yaxis: { labels: { style: { colors: pal.text } } },
                    grid: { borderColor: pal.grid },
                    legend: { position: 'top', labels: { colors: pal.text } },
                    noData: { text: 'Tidak ada data supplier', style: { color: pal.text } },
                };

                charts.supplier = new window.ApexCharts(document.querySelector('#chartSupplier'), options);
                charts.supplier.render();
            }

            function renderTables(payload) {
                // Waste Breakdown
                const tbodyWaste = document.getElementById('tbodyWasteBreakdown');
                const wastes = payload.waste_breakdown.top_chemicals || [];
                if (!wastes.length) {
                    tbodyWaste.innerHTML = '<tr><td colspan="5" class="text-muted py-4">Tidak ada catatan waste pada periode ini.</td></tr>';
                } else {
                    tbodyWaste.innerHTML = wastes.map(w => `
                        <tr>
                            <td class="fw-semibold font-monospace">${w.code_chemical}</td>
                            <td>${w.supplier}</td>
                            <td><span class="badge bg-secondary">${w.type_name}</span></td>
                            <td>${w.waste_count}</td>
                            <td class="fw-bold text-warning">${fmtGram(w.total_gram)}</td>
                        </tr>
                    `).join('');
                }

                // BSOM Deviations
                const devs = payload.bsom_deviations || [];
                document.getElementById('bsomDevBadge').textContent = devs.length;
                const tbodyBsom = document.getElementById('tbodyBsomDev');
                if (!devs.length) {
                    tbodyBsom.innerHTML = '<tr><td colspan="6" class="text-success py-4"><i class="bi bi-check-circle me-1"></i> Tidak ada deviasi BSOM vs Actual pada periode ini.</td></tr>';
                } else {
                    tbodyBsom.innerHTML = devs.map(d => `
                        <tr>
                            <td class="font-monospace">${String(d.created_at || '').substring(0, 16)}</td>
                            <td>${d.line || '-'}</td>
                            <td>${d.model || '-'}</td>
                            <td class="font-monospace">${d.code_chemical || '-'}</td>
                            <td><span class="badge bg-warning text-dark font-monospace">${d.code_chemical_act}</span></td>
                            <td>${fmtGram(d.gram)} / <span class="font-monospace">${d.lot_number || '-'}</span></td>
                        </tr>
                    `).join('');
                }
            }

            async function loadDashboard() {
                const params = getQueryParams();
                document.getElementById('btnExportExcel').href = `${urlExport}?${params.toString()}`;

                const btn = document.getElementById('btnApplyFilter');
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Memuat...';

                try {
                    const res = await fetch(`${urlData}?${params.toString()}`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const payload = await res.json();
                    lastPayload = payload;

                    renderKpi(payload.kpi, payload.period);
                    renderTrendChart(payload.trend);
                    renderPotlifeChart(payload.potlife_by_line);
                    renderTypeDonut(payload.type_breakdown);
                    renderSupplierChart(payload.supplier_breakdown);
                    renderTables(payload);
                } catch (err) {
                    console.error('Gagal memuat dashboard mixing:', err);
                } finally {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="bi bi-arrow-clockwise me-1"></i> Tampilkan';
                }
            }

            // 3.2 LOT Traceability
            document.getElementById('formTraceLot').addEventListener('submit', async function (e) {
                e.preventDefault();
                const lot = document.getElementById('lotSearchInput').value.trim();
                const tbody = document.getElementById('tbodyTraceLot');
                const sumBox = document.getElementById('lotSummaryBox');
                const sumBadges = document.getElementById('lotSummaryBadges');

                if (!lot) return;

                tbody.innerHTML = '<tr><td colspan="7" class="text-muted py-3">Mencari LOT...</td></tr>';

                try {
                    const res = await fetch(`${urlTrace}?lot_number=${encodeURIComponent(lot)}`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();

                    if (!data.success || !data.moves.length) {
                        sumBox.classList.add('d-none');
                        tbody.innerHTML = `<tr><td colspan="7" class="text-muted py-4">Tidak ditemukan riwayat mixing untuk LOT <strong>${lot}</strong>.</td></tr>`;
                        return;
                    }

                    sumBox.classList.remove('d-none');
                    sumBadges.innerHTML = `
                        <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-2 py-1">Batch: ${data.summary.total_batches}</span>
                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-1">Total: ${fmtNum(data.summary.total_kg)} kg</span>
                        <span class="badge bg-secondary px-2 py-1">Lines: ${data.summary.unique_lines.join(', ') || '-'}</span>
                        <span class="badge bg-warning text-dark px-2 py-1">Waste: ${data.summary.waste_count} (${fmtGram(data.summary.waste_gram)})</span>
                    `;

                    tbody.innerHTML = data.moves.map(m => `
                        <tr>
                            <td class="font-monospace">${String(m.created_at || '').substring(0, 16)}</td>
                            <td>${m.line || '-'}</td>
                            <td>${m.model || '-'}</td>
                            <td class="font-monospace">${m.code_chemical || '-'}</td>
                            <td>${fmtGram(m.gram)}</td>
                            <td class="font-monospace fw-semibold text-info">${m.lot_number || '-'}</td>
                            <td><span class="badge ${m.status === 'Done' ? 'bg-success' : 'bg-warning text-dark'}">${m.status || '-'}</span></td>
                        </tr>
                    `).join('');
                } catch (err) {
                    tbody.innerHTML = '<tr><td colspan="7" class="text-danger py-3">Gagal melacak LOT.</td></tr>';
                }
            });

            // Re-render charts saat user ganti Dark / Light Mode
            window.addEventListener('themeChanged', function () {
                if (!lastPayload) return;
                renderTrendChart(lastPayload.trend);
                renderPotlifeChart(lastPayload.potlife_by_line);
                renderTypeDonut(lastPayload.type_breakdown);
                renderSupplierChart(lastPayload.supplier_breakdown);
            });

            loadDashboard();
        });
    </script>
@endsection

@extends('layouts.main')
@section('iot_preset', 'midnight')
@section('content')
    <style>
        .rack {
            height: 300px;
            border: 3px solid black;
        }
        .chem-toolbar-box {
            border-radius: 14px;
            padding: 0.9rem 1.1rem;
            background: rgba(15, 23, 42, 0.55);
            border: 1px solid rgba(56, 189, 248, 0.18);
        }
        body[data-bs-theme="light"] .chem-toolbar-box {
            background: #f8fafc;
            border-color: rgba(15, 23, 42, 0.09);
        }
        .chem-table-wrap {
            border-radius: 14px;
            overflow: auto;
            max-height: 75vh;
            border: 1px solid rgba(148, 163, 184, 0.16);
        }
    </style>

    <div class="app-content-header py-3">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <section class="col-lg-12 connectedSortable">
                    @if ($errors->any())
                        <div class="alert alert-warning alert-dismissible fade show rounded-3 mb-3" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            <strong>{{ $errors->first() }}</strong>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <div class="card shadow-sm rounded-4 overflow-hidden">
                        {{-- Modern Header --}}
                        <div class="card-header py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <span class="iot-modal-badge-icon" style="width:44px;height:44px;font-size:1.3rem;">
                                    <i class="bi bi-flask"></i>
                                </span>
                                <div>
                                    <h4 class="fw-bold mb-0">CHEMICAL — MIXING GLUE SYSTEM</h4>
                                    <small class="text-muted">Monitoring potlife, barcode mixing, &amp; distribusi adhesive</small>
                                </div>
                            </div>

                            {{-- Group Tombol Aksi --}}
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <button type="button" onclick="openDatabaseChemical()"
                                    class="btn btn-info btn-sm px-3 py-2 rounded-3 fw-semibold">
                                    <i class="bi bi-database-fill me-1"></i> Database
                                </button>
                                <button type="button" id="addBarcode"
                                    class="btn btn-primary btn-sm px-3 py-2 rounded-3 fw-semibold">
                                    <i class="bi bi-upc-scan me-1"></i> Print Barcode
                                </button>
                                <button type="button" id="mixingButton"
                                    class="btn btn-warning btn-sm px-3 py-2 rounded-3 fw-semibold">
                                    <i class="bi bi-droplet-half me-1"></i> MIXING
                                </button>
                                <button type="button" id="exportButton"
                                    class="btn btn-outline-secondary btn-sm px-3 py-2 rounded-3 fw-semibold">
                                    <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export
                                </button>
                            </div>
                        </div>

                        <div class="card-body p-3 p-md-4">
                            {{-- Filter & Scan Bar --}}
                            <div class="chem-toolbar-box mb-3">
                                <div class="row g-2 align-items-center">
                                    <div class="col-12 col-md-4">
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="bi bi-qr-code-scan text-info"></i>
                                            </span>
                                            <input type="text" name="search" id="search_data" placeholder="Scan Barcode Here..."
                                                class="form-control style-input-flex">
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="bi bi-search text-info"></i>
                                            </span>
                                            <input type="text" name="search_model" id="search_data_model"
                                                onfocus="this.value=''" placeholder="Search Model..."
                                                class="form-control style-input-flex">
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="bi bi-geo-alt-fill text-info"></i>
                                            </span>
                                            <select name="select_option" id="select_option"
                                                class="form-select style-input-flex">
                                                <option value="">All Area</option>
                                                <option value="C2B">C2B</option>
                                                <option value="Stockfit">Stockfit</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" name="link" id="link_"
                                    value="{{ url('/tooling/pad_press_stockfit/scan/') }}">
                            </div>

                            {{-- Tabel Utama (color logic di tbody tetap 100% utuh) --}}
                            <div class="chem-table-wrap">
                                <table class="table table-hover text-center align-middle mb-0">
                                    <thead class="table-dark sticky-top">
                                        <tr>
                                            <th colspan="2">No</th>
                                            <th>ID Barcode</th>
                                            <th>Line / Cell</th>
                                            <th>Model's</th>
                                            <th>Adhesive Supplier</th>
                                            <th>Type of Adhesive</th>
                                            <th>Adhesive Name</th>
                                            <th>Adhesive Kind</th>
                                            <th>Usage Qty (Gram)</th>
                                            <th>Lot Number</th>
                                            <th>Mixing Time</th>
                                            <th>Expires On</th>
                                            <th>Treatment</th>
                                            @auth
                                                <th>Action</th>
                                            @endauth
                                        </tr>
                                    </thead>
                                    <tbody id="tbody"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <div id="pageMessages"></div>

    <!-- Modal Export -->
    <div class="modal fade iot-modern-modal" id="openModalExport" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content">
                <form method="post" action="{{ url('/lab/chemical/export') }}" id="form-export-main" name="formInput"
                    target="_blank" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header">
                        <div class="d-flex align-items-center gap-2">
                            <span class="iot-modal-badge-icon" style="width:34px;height:34px;font-size:1rem;">
                                <i class="bi bi-file-earmark-spreadsheet"></i>
                            </span>
                            <div>
                                <h6 class="modal-title fw-bold mb-0">Export Data</h6>
                                <small class="text-muted" style="font-size:0.72rem;">Pilih bulan laporan</small>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <label for="month-id-modal" class="form-label small fw-semibold text-uppercase text-muted">Periode Bulan</label>
                        <input type="month" name="month" id="month-id-modal" class="form-control">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success btn-sm px-3">
                            <i class="bi bi-download me-1"></i> Export
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Update Data -->
    <div class="modal fade iot-modern-modal" id="updateData" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form method="post" id="form-update-main" name="formInput" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="iot-modal-badge-icon">
                                <i class="bi bi-flask"></i>
                            </span>
                            <div>
                                <h5 class="modal-title fw-bold mb-0">Update Data Chemical</h5>
                                <small class="text-muted">Detail barcode &amp; kontrol status proses mixing</small>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="nav-item ms-3" id="nav-loading" style="display: none">
                            <div class="lds-dual-ring text-light"></div>
                        </div>

                        <div id="table-scan">
                            {{-- Top Barcode & Code Strip --}}
                            <div class="iot-modal-hero-strip mb-3">
                                <div class="row g-3 align-items-center">
                                    <div class="col-md-6">
                                        <div class="iot-modal-tile-label">
                                            <i class="bi bi-upc-scan text-info"></i> ID Barcode
                                        </div>
                                        <div class="fs-5 fw-bold font-monospace text-info" id="id_barcode_scan">-</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="id_code_update" class="iot-modal-tile-label mb-1">
                                            <i class="bi bi-tag text-info"></i> Code Chemical
                                        </label>
                                        <input type="text" readonly name="code_chemical" id="id_code_update"
                                            class="form-control fw-semibold text-center font-monospace">
                                    </div>
                                </div>
                            </div>

                            {{-- Detail Grid 2x2 --}}
                            <div class="row g-2 mb-3">
                                <div class="col-6 col-md-6">
                                    <div class="iot-modal-tile">
                                        <div class="iot-modal-tile-label">
                                            <i class="bi bi-box-seam text-primary"></i> Model
                                        </div>
                                        <div class="iot-modal-tile-value" id="id_model_update">-</div>
                                    </div>
                                </div>
                                <div class="col-6 col-md-6">
                                    <div class="iot-modal-tile">
                                        <div class="iot-modal-tile-label">
                                            <i class="bi bi-building text-info"></i> Supplier
                                        </div>
                                        <div class="iot-modal-tile-value" id="id_supplier_update">-</div>
                                    </div>
                                </div>
                                <div class="col-6 col-md-6">
                                    <div class="iot-modal-tile">
                                        <div class="iot-modal-tile-label">
                                            <i class="bi bi-layers text-warning"></i> Component
                                        </div>
                                        <div class="iot-modal-tile-value" id="id_component_update">-</div>
                                    </div>
                                </div>
                                <div class="col-6 col-md-6">
                                    <div class="iot-modal-tile">
                                        <div class="iot-modal-tile-label">
                                            <i class="bi bi-droplet-half text-success"></i> Type
                                        </div>
                                        <div class="iot-modal-tile-value" id="id_type_update">-</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Line / Finish Action Box --}}
                            <div class="iot-modal-action-box">
                                <div class="iot-modal-tile-label mb-2">
                                    <i class="bi bi-diagram-3 text-info"></i> Line / Status Proses
                                </div>
                                <select name="line" id="line_option_update"
                                    class="form-select text-center option_update mb-2">
                                </select>
                                <button type="submit" id="btn_finish_update"
                                    class="btn btn-primary w-100 py-2 fw-semibold rounded-3">
                                    <i class="bi bi-check2-circle me-1"></i> Finish
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-outline-secondary px-4 rounded-3" data-bs-dismiss="modal">
                            <i class="bi bi-x-lg me-1"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-success px-4 fw-semibold rounded-3">
                            <i class="bi bi-check-lg me-1"></i> Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Add Barcode -->
    <div class="modal fade iot-modern-modal" id="addBarcode_modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="d-flex align-items-center gap-3">
                        <span class="iot-modal-badge-icon">
                            <i class="bi bi-upc-scan"></i>
                        </span>
                        <div>
                            <h5 class="modal-title fw-bold mb-0">Print Barcode Chemical</h5>
                            <small class="text-muted">Pilih cetak normal berurutan atau nomor custom</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    {{-- Tab Selector --}}
                    <ul class="nav nav-pills nav-fill gap-2 mb-3 p-1 rounded-3 border border-secondary border-opacity-25"
                        id="barcodePrintTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active rounded-3 fw-semibold py-2" id="tab-normal-print"
                                data-bs-toggle="pill" data-bs-target="#pane-normal-print" type="button" role="tab">
                                <i class="bi bi-printer me-1"></i> Normal Print
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link rounded-3 fw-semibold py-2" id="tab-custom-print"
                                data-bs-toggle="pill" data-bs-target="#pane-custom-print" type="button" role="tab">
                                <i class="bi bi-sliders me-1"></i> Custom Print
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        {{-- Normal Print --}}
                        <div class="tab-pane fade show active" id="pane-normal-print" role="tabpanel">
                            <form method="POST" action="{{ url('/lab/chemical/print_barcode') }}" id="form-print-modal"
                                target="_blank" enctype="multipart/form-data">
                                @csrf
                                <div class="iot-modal-tile mb-3">
                                    <div class="mb-3">
                                        <label for="total_id_print_barcode" class="iot-modal-tile-label mb-1">
                                            <i class="bi bi-123 text-info"></i> Jumlah Barcode Baru
                                        </label>
                                        <input type="number" name="total" id="total_id_print_barcode" autocomplete="off"
                                            class="form-control" placeholder="How many barcodes do you want to print?">
                                    </div>
                                    <div>
                                        <label for="qty_print_id_normal" class="iot-modal-tile-label mb-1">
                                            <i class="bi bi-files text-info"></i> QTY Print per Barcode
                                        </label>
                                        <input type="text" name="qty" id="qty_print_id_normal" class="form-control"
                                            placeholder="QTY PRINT">
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between pt-2">
                                    <button type="button" class="btn btn-outline-secondary px-4 rounded-3"
                                        data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary px-4 fw-semibold rounded-3">
                                        <i class="bi bi-printer-fill me-1"></i> Print
                                    </button>
                                </div>
                            </form>
                        </div>

                        {{-- Custom Print --}}
                        <div class="tab-pane fade" id="pane-custom-print" role="tabpanel">
                            <form method="POST" action="{{ url('/lab/chemical/custome_print_barcode') }}"
                                id="form-print-modal-custom" target="_blank" enctype="multipart/form-data">
                                @csrf
                                <div class="iot-modal-tile mb-3">
                                    <div class="mb-3">
                                        <label for="total_id_print_barcode_custom" class="iot-modal-tile-label mb-1">
                                            <i class="bi bi-hash text-info"></i> Nomor Barcode Custom
                                        </label>
                                        <input type="text" name="total_custome" id="total_id_print_barcode_custom"
                                            class="form-control font-monospace" placeholder="Example '251-252-253-254'">
                                        <small class="text-warning d-block mt-1">
                                            <i class="bi bi-info-circle me-1"></i>Numbers are separated by a dash (-)
                                        </small>
                                    </div>
                                    <div>
                                        <label for="qty_print_id" class="iot-modal-tile-label mb-1">
                                            <i class="bi bi-files text-info"></i> QTY Print
                                        </label>
                                        <input type="text" name="qty" id="qty_print_id" class="form-control"
                                            placeholder="QTY PRINT">
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between pt-2">
                                    <button type="button" class="btn btn-outline-secondary px-4 rounded-3"
                                        data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary px-4 fw-semibold rounded-3">
                                        <i class="bi bi-printer-fill me-1"></i> Print Custom
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Mixing -->
    <div class="modal fade iot-modern-modal" id="mixing_modal" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <form method="POST" action="#" id="form-mixing-modal" target="_blank"
                    enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="iot-modal-badge-icon">
                                <i class="bi bi-droplet-half"></i>
                            </span>
                            <div>
                                <h5 class="modal-title fw-bold mb-0">Form Mixing Chemical</h5>
                                <small class="text-muted">Input barcode mixing, pilih area/line, data BSOM, &amp; potlife</small>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        {{-- Strip Parameter Utama --}}
                        <div class="iot-modal-hero-strip mb-3">
                            <div class="row g-3">
                                <div class="col-6 col-md-2">
                                    <label for="id_barcode_modal" class="iot-modal-tile-label mb-1">
                                        <i class="bi bi-upc-scan text-info"></i> ID Barcode
                                    </label>
                                    <input type="text" name="id_barcode" id="id_barcode_modal"
                                        class="form-control form-control-sm font-monospace" autocomplete="off"
                                        placeholder="Scan / Input">
                                </div>
                                <div class="col-6 col-md-2">
                                    <label for="id_area_option" class="iot-modal-tile-label mb-1">
                                        <i class="bi bi-geo-alt text-info"></i> Option Area
                                    </label>
                                    <select name="line_select" id="id_area_option" class="form-select form-select-sm">
                                        <option value="">Select Option</option>
                                        <option value="C2B">C2B</option>
                                        <option value="Stockfit">Stockfit</option>
                                    </select>
                                </div>
                                <div class="col-6 col-md-2">
                                    <label for="id_line_select" class="iot-modal-tile-label mb-1">
                                        <i class="bi bi-list-ul text-info"></i> Line Select
                                    </label>
                                    <select name="line_select" id="id_line_select" class="form-select form-select-sm">
                                    </select>
                                </div>
                                <div class="col-6 col-md-2">
                                    <label for="id_line_modal" class="iot-modal-tile-label mb-1">
                                        <i class="bi bi-diagram-3 text-info"></i> LINE
                                    </label>
                                    <input type="text" name="line" id="id_line_modal"
                                        class="form-control form-control-sm" autocomplete="off" placeholder="LINE">
                                </div>
                                <div class="col-6 col-md-2">
                                    <label for="id_minutes" class="iot-modal-tile-label mb-1">
                                        <i class="bi bi-hourglass-split text-warning"></i> Expired (min)
                                    </label>
                                    <select name="minutes" id="id_minutes" class="form-select form-select-sm">
                                        <option value="-">-</option>
                                        <option value="60">60</option>
                                        <option value="120">120</option>
                                        <option value="240">240</option>
                                    </select>
                                </div>
                                <div class="col-6 col-md-2">
                                    <label for="threatment_select" class="iot-modal-tile-label mb-1">
                                        <i class="bi bi-tools text-info"></i> Treatment
                                    </label>
                                    <select name="option" id="threatment_select" class="form-select form-select-sm">
                                        <option value="Bowl">Bowl</option>
                                        <option value="Pressure Tank">Pressure Tank</option>
                                        <option value="Gravity Feed">Gravity Feed</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        {{-- Section Data BSOM --}}
                        <div class="iot-modal-tile mb-3 p-3">
                            <div class="row align-items-center g-2 mb-3">
                                <div class="col-md-4">
                                    <label for="model_search_mixing" class="iot-modal-tile-label mb-1">
                                        <i class="bi bi-search text-info"></i> Search Model
                                    </label>
                                    <input type="text" name="model" id="model_search_mixing"
                                        class="form-control form-control-sm" placeholder="Ketik nama model...">
                                </div>
                                <div class="col-md-8 text-md-end">
                                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-3 py-2 fs-6">
                                        <i class="bi bi-table me-1"></i> Data BSOM
                                    </span>
                                </div>
                            </div>

                            <!-- TABEL 1 -->
                            <div class="table-responsive rounded-3 border border-secondary border-opacity-25"
                                style="max-height: 240px; overflow-y: auto;">
                                <table class="table table-hover table-bordered text-center align-middle mb-0">
                                    <thead class="table-dark sticky-top">
                                        <tr>
                                            <th width="5%"></th>
                                            <th>Code Chemical</th>
                                            <th>Model</th>
                                            <th>Supplier</th>
                                            <th>Component</th>
                                            <th>Type</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbody_database"></tbody>
                                </table>
                            </div>

                            <!-- TOMBOL TOGGLE JAVASCRIPT -->
                            <div class="mt-3 d-flex align-items-center gap-2">
                                <button type="button" id="btnToggleShowAct" class="btn btn-sm btn-outline-info rounded-3">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <small class="text-muted">Tampilkan / sembunyikan pilihan Chemical Actual tambahan</small>
                            </div>

                            <!-- CONTAINER TABEL 2 (Hidden by Default) -->
                            <div id="showActContainer" style="display: none;" class="mt-3">
                                <div class="iot-modal-action-box">
                                    <div class="row mb-2">
                                        <div class="col-md-4">
                                            <label for="model_search_mixing_act" class="iot-modal-tile-label mb-1">
                                                <i class="bi bi-search text-info"></i> Search Chemical Actual
                                            </label>
                                            <input type="text" name="model" id="model_search_mixing_act"
                                                class="form-control form-control-sm" autocomplete="off"
                                                placeholder="Cari chemical actual...">
                                        </div>
                                    </div>

                                    <!-- TABEL 2 -->
                                    <div class="table-responsive rounded-3 border border-secondary border-opacity-25"
                                        style="max-height: 230px; overflow-y: auto;">
                                        <table class="table table-hover table-bordered text-center align-middle mb-0">
                                            <thead class="table-dark sticky-top">
                                                <tr>
                                                    <th width="5%"></th>
                                                    <th>Code Chemical</th>
                                                    <th>Model</th>
                                                    <th>Supplier</th>
                                                    <th>Component</th>
                                                    <th>Type</th>
                                                </tr>
                                            </thead>
                                            <tbody id="tbody_database_act"></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Strip Gramasi & LOT Number --}}
                        <div class="iot-modal-action-box">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="id_gramasi_modal" class="iot-modal-tile-label mb-1">
                                        <i class="bi bi-speedometer2 text-info"></i> Gramasi (Gram)
                                    </label>
                                    <input type="text" name="gram" id="id_gramasi_modal" class="form-control"
                                        placeholder="Contoh: 150">
                                </div>
                                <div class="col-md-6">
                                    <label for="id_lot_number_modal" class="iot-modal-tile-label mb-1">
                                        <i class="bi bi-hash text-info"></i> LOT Number
                                    </label>
                                    <input type="number" name="lot_number" id="id_lot_number_modal" class="form-control"
                                        placeholder="Masukkan nomor LOT">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-outline-secondary px-4 rounded-3" data-bs-dismiss="modal">
                            <i class="bi bi-x-lg me-1"></i> Close
                        </button>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold rounded-3">
                            <i class="bi bi-save-fill me-1"></i> SAVE MIXING
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @include('lab.script.script_lab')
@endsection

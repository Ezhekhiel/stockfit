@extends('layouts.main')
@section('iot_preset', 'midnight')
@section('content')
    <style>
        .db-toolbar-box {
            border-radius: 14px;
            padding: 0.9rem 1.1rem;
            background: rgba(15, 23, 42, 0.55);
            border: 1px solid rgba(56, 189, 248, 0.18);
        }
        body[data-bs-theme="light"] .db-toolbar-box {
            background: #f8fafc;
            border-color: rgba(15, 23, 42, 0.09);
        }
        .db-table-wrap {
            border-radius: 14px;
            overflow: auto;
            max-height: 74vh;
            border: 1px solid rgba(148, 163, 184, 0.16);
        }
    </style>

    <div class="app-content-header py-3">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <section class="col-lg-12 connectedSortable">
                    <div class="card shadow-sm rounded-4 overflow-hidden">
                        {{-- Modern Header --}}
                        <div class="card-header py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <span class="iot-modal-badge-icon" style="width:44px;height:44px;font-size:1.3rem;">
                                    <i class="bi bi-database-fill-gear"></i>
                                </span>
                                <div>
                                    <h4 class="fw-bold mb-0">DATABASE CHEMICAL</h4>
                                    <small class="text-muted">Master formula adhesive BSOM (Rubber &amp; Midsole EVA/Phylon)</small>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <a href="{{ url('/lab/chemical') }}"
                                    class="btn btn-outline-secondary btn-sm px-3 py-2 rounded-3 fw-semibold">
                                    <i class="bi bi-arrow-left me-1"></i> Mixing Chemical
                                </a>
                                <button type="button" onclick="openModalAddDatabase()"
                                    class="btn btn-primary btn-sm px-3 py-2 rounded-3 fw-semibold">
                                    <i class="bi bi-plus-circle-fill me-1"></i> Add Database
                                </button>
                            </div>
                        </div>

                        <div class="card-body p-3 p-md-4">
                            {{-- Search Bar --}}
                            <div class="db-toolbar-box mb-3">
                                <div class="row g-2 align-items-center">
                                    <div class="col-12 col-md-5 col-lg-4">
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="bi bi-search text-info"></i>
                                            </span>
                                            <input type="text" name="search_model" id="search_data_model"
                                                onfocus="this.value=''" placeholder="Search Model..."
                                                class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-7 col-lg-8 text-md-end">
                                        <small class="text-muted">
                                            <i class="bi bi-info-circle text-info me-1"></i>
                                            Ketik nama model untuk memfilter master data chemical secara langsung
                                        </small>
                                    </div>
                                </div>
                            </div>

                            {{-- Tabel Master Database --}}
                            <div class="db-table-wrap tableFixHead">
                                <table class="table text-center table-striped table-hover align-middle mb-0">
                                    <thead class="table-dark sticky-top">
                                        <tr>
                                            <th class="align-middle" rowspan="2">No</th>
                                            <th class="align-middle" rowspan="2">MODEL</th>
                                            <th class="align-middle" rowspan="2">Adhesive Supplier</th>
                                            <th class="align-middle" colspan="2">RUBBER</th>
                                            <th class="align-middle" colspan="2">MIDSOLE (EVA/PHYLON)</th>
                                            @auth
                                                <th class="align-middle" rowspan="2">Action</th>
                                            @endauth
                                        </tr>
                                        <tr>
                                            <th>PRIMER</th>
                                            <th>CEMENT</th>
                                            <th>PRIMER</th>
                                            <th>CEMENT</th>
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

    {{-- Modal 1: Add Database --}}
    <div class="modal fade iot-modern-modal" id="modal_add_database" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="#" id="form_add_database" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="iot-modal-badge-icon">
                                <i class="bi bi-database-add"></i>
                            </span>
                            <div>
                                <h5 class="modal-title fw-bold mb-0">Add Database Chemical</h5>
                                <small class="text-muted">Tambahkan master formula adhesive baru</small>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="iot-modal-tile">
                                    <div class="mb-3">
                                        <label for="add_code_id" class="iot-modal-tile-label mb-1">
                                            <i class="bi bi-tag text-info"></i> Adhesive Name / Code
                                        </label>
                                        <input type="text" name="code" id="add_code_id"
                                            placeholder="Input Code Chemical" class="form-control font-monospace">
                                    </div>
                                    <div class="mb-3">
                                        <label for="add_model_id" class="iot-modal-tile-label mb-1">
                                            <i class="bi bi-box-seam text-primary"></i> Model
                                        </label>
                                        <input type="text" name="model" list="list_model" id="add_model_id"
                                            placeholder="Input Model" class="form-control">
                                        <datalist id="list_model"></datalist>
                                    </div>
                                    <div>
                                        <label for="add_supplier_id" class="iot-modal-tile-label mb-1">
                                            <i class="bi bi-building text-info"></i> Adhesive Supplier
                                        </label>
                                        <input type="text" name="supplier" list="list_suplier" id="add_supplier_id"
                                            placeholder="Input Supplier" class="form-control">
                                        <datalist id="list_suplier"></datalist>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="iot-modal-tile">
                                    <div class="mb-3">
                                        <label for="adhesive_kind_id" class="iot-modal-tile-label mb-1">
                                            <i class="bi bi-droplet-half text-info"></i> Adhesive Kind
                                        </label>
                                        <select name="adhesive_kind" id="adhesive_kind_id" class="form-select">
                                            <option value="Water Base">Water Base</option>
                                            <option value="Solvent Base">Solvent Base</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="add_component_id" class="iot-modal-tile-label mb-1">
                                            <i class="bi bi-layers text-warning"></i> Component
                                        </label>
                                        <input type="text" name="component" list="list_component" id="add_component_id"
                                            placeholder="Input Component" class="form-control">
                                        <datalist id="list_component"></datalist>
                                    </div>
                                    <div>
                                        <label for="add_type_id" class="iot-modal-tile-label mb-1">
                                            <i class="bi bi-diagram-2 text-success"></i> Type of Adhesive
                                        </label>
                                        <input type="text" name="type" list="list_type" id="add_type_id"
                                            placeholder="Input Type" class="form-control">
                                        <datalist id="list_type"></datalist>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-outline-secondary px-4 rounded-3" data-bs-dismiss="modal">
                            <i class="bi bi-x-lg me-1"></i> Close
                        </button>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold rounded-3">
                            <i class="bi bi-check-lg me-1"></i> Submit
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal 2: Update Database --}}
    <div class="modal fade iot-modern-modal" id="modal_update_database" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="d-flex align-items-center gap-3">
                        <span class="iot-modal-badge-icon">
                            <i class="bi bi-pencil-square"></i>
                        </span>
                        <div>
                            <h5 class="modal-title fw-bold mb-0">Update Database Chemical</h5>
                            <small class="text-muted">Pilih baris yang ingin diperbarui atau hapus item formula</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" name="model_update" id="model_update_id">
                    <div id="modal-body-update"></div>
                </div>

                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-outline-secondary px-4 rounded-3" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg me-1"></i> Close
                    </button>
                    <div class="d-flex gap-2">
                        <button type="button" id="button_delete_modal" class="btn btn-outline-danger px-4 rounded-3 fw-semibold"
                            onclick="deleteDatabaseModal()">
                            <i class="bi bi-trash3 me-1"></i> Delete
                        </button>
                        <button type="button" class="btn btn-primary px-4 rounded-3 fw-semibold"
                            onclick="updateDatabaseModal()">
                            <i class="bi bi-check2-circle me-1"></i> Update
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal 3: Delete Confirm --}}
    <div class="modal fade iot-modern-modal" id="delete_confirm" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="d-flex align-items-center gap-3">
                        <span class="iot-modal-badge-icon" style="color: #fb7185; border-color: rgba(244, 63, 94, 0.35); background: rgba(244, 63, 94, 0.14);">
                            <i class="bi bi-trash3-fill"></i>
                        </span>
                        <div>
                            <h5 class="modal-title fw-bold mb-0">Hapus Data Chemical</h5>
                            <small class="text-muted">Pilih item formula yang akan dihapus dari database</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="table-responsive rounded-3 border border-secondary border-opacity-25">
                        <table class="table table-striped table-hover table-bordered align-middle text-center mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th scope="col">No</th>
                                    <th scope="col">Component</th>
                                    <th scope="col">Type</th>
                                    <th scope="col">Code Chemical</th>
                                    <th scope="col">Status</th>
                                </tr>
                            </thead>
                            <tbody id="tbody_data_delete"></tbody>
                        </table>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary px-4 rounded-3" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg me-1"></i> Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    @include('lab.script.script_database_cemical')
@endsection

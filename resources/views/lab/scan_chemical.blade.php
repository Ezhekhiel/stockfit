@extends('layouts.main')
@section('iot_preset', 'midnight')
@section('content')
    <div class="app-content-header py-4">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-12 col-md-10 col-lg-7 col-xl-6">
                    <div class="card shadow-lg rounded-4 overflow-hidden border">
                        {{-- Header --}}
                        <div class="card-header py-3 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-3">
                                <span class="iot-modal-badge-icon">
                                    <i class="bi bi-qr-code-scan"></i>
                                </span>
                                <div>
                                    <h5 class="fw-bold mb-0">DATA CHEMICAL</h5>
                                    <small class="text-muted">Mixing Glue System — Scan Barcode</small>
                                </div>
                            </div>
                            <a href="{{ url('/lab/chemical') }}" class="btn btn-outline-secondary btn-sm rounded-3">
                                <i class="bi bi-arrow-left me-1"></i> Kembali
                            </a>
                        </div>

                        <div class="card-body p-4" id="table-scan">
                            @if (!$data)
                                {{-- Empty State: TEKO KOSONG --}}
                                <div class="text-center py-4 px-3">
                                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3"
                                        style="width: 82px; height: 82px; background: rgba(56, 189, 248, 0.12); border: 1px dashed rgba(56, 189, 248, 0.45);">
                                        <i class="bi bi-inbox fs-1 text-info"></i>
                                    </div>

                                    <h3 class="fw-bold mb-2">TEKO KOSONG</h3>

                                    <div class="mb-3">
                                        <span class="badge bg-secondary bg-opacity-25 text-info border border-info border-opacity-25 px-3 py-2 font-monospace fs-6">
                                            <i class="bi bi-upc-scan me-1"></i>
                                            {{ request()->route('id_barcode') }}
                                        </span>
                                    </div>

                                    <p class="text-muted mb-4 mx-auto" style="max-width: 420px;">
                                        Tidak ditemukan data mixing aktif untuk barcode ini, atau proses chemical sudah selesai (Done).
                                    </p>

                                    <a href="{{ url('/lab/chemical') }}" class="btn btn-primary px-4 rounded-3 fw-semibold">
                                        <i class="bi bi-flask me-1"></i> Buka Halaman Mixing Chemical
                                    </a>
                                </div>
                            @else
                                @php
                                    $isExpired = !empty($expire_on) && strtotime(date('Y-m-d H:i')) >= strtotime($expire_on);
                                @endphp

                                {{-- Hero Strip: Barcode & Code Chemical --}}
                                <div class="iot-modal-hero-strip mb-3">
                                    <div class="row g-3 align-items-center">
                                        <div class="col-sm-6">
                                            <div class="iot-modal-tile-label">
                                                <i class="bi bi-upc-scan text-info"></i> ID Barcode
                                            </div>
                                            <div class="fs-5 fw-bold font-monospace text-info">
                                                {{ $data->id_barcode }}
                                            </div>
                                        </div>
                                        <div class="col-sm-6 text-sm-end">
                                            <div class="iot-modal-tile-label justify-content-sm-end">
                                                <i class="bi bi-tag text-info"></i> Code Chemical
                                            </div>
                                            <div class="fs-5 fw-bold font-monospace">
                                                {{ $data->code_chemical }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mt-3 pt-2 border-top border-secondary border-opacity-25 d-flex align-items-center justify-content-between flex-wrap gap-2">
                                        <span class="small text-muted">
                                            <i class="bi bi-diagram-3 text-info me-1"></i>
                                            Line / Cell: <strong class="text-body">{{ $data->line ?? '-' }}</strong>
                                        </span>
                                        @if ($isExpired)
                                            <span class="badge bg-danger px-3 py-2 rounded-pill">
                                                <i class="bi bi-exclamation-triangle-fill me-1"></i> EXPIRED
                                            </span>
                                        @else
                                            <span class="badge bg-success px-3 py-2 rounded-pill">
                                                <i class="bi bi-check-circle-fill me-1"></i> AKTIF
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                {{-- Detail Grid --}}
                                <div class="row g-2">
                                    <div class="col-6">
                                        <div class="iot-modal-tile">
                                            <div class="iot-modal-tile-label">
                                                <i class="bi bi-box-seam text-primary"></i> Model
                                            </div>
                                            <div class="iot-modal-tile-value">{{ $data->model ?? '-' }}</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="iot-modal-tile">
                                            <div class="iot-modal-tile-label">
                                                <i class="bi bi-building text-info"></i> Supplier
                                            </div>
                                            <div class="iot-modal-tile-value">{{ $data->supplier ?? '-' }}</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="iot-modal-tile">
                                            <div class="iot-modal-tile-label">
                                                <i class="bi bi-layers text-warning"></i> Component
                                            </div>
                                            <div class="iot-modal-tile-value">{{ $data->component ?? '-' }}</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="iot-modal-tile">
                                            <div class="iot-modal-tile-label">
                                                <i class="bi bi-droplet-half text-success"></i> Type
                                            </div>
                                            <div class="iot-modal-tile-value">{{ $data->type ?? '-' }}</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="iot-modal-tile">
                                            <div class="iot-modal-tile-label">
                                                <i class="bi bi-speedometer2 text-info"></i> Gramasi
                                            </div>
                                            <div class="iot-modal-tile-value">{{ $data->gram ?? 0 }}g</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="iot-modal-tile">
                                            <div class="iot-modal-tile-label">
                                                <i class="bi bi-hash text-secondary"></i> Lot Number
                                            </div>
                                            <div class="iot-modal-tile-value font-monospace">{{ $data->lot_number ?? '-' }}</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="iot-modal-tile">
                                            <div class="iot-modal-tile-label">
                                                <i class="bi bi-clock-history text-info"></i> Time Mixing
                                            </div>
                                            <div class="iot-modal-tile-value font-monospace">{{ $data->time_mixing ?? '-' }}</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="iot-modal-tile">
                                            <div class="iot-modal-tile-label">
                                                <i class="bi bi-hourglass-split {{ $isExpired ? 'text-danger' : 'text-warning' }}"></i> Expires On
                                            </div>
                                            <div class="iot-modal-tile-value font-monospace {{ $isExpired ? 'text-danger' : '' }}">
                                                {{ $expire_on ?: '-' }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div id="pageMessages"></div>
@endsection

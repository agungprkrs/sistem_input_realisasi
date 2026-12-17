@extends('layouts.main')

@section('title', 'Tambah Data Realisasi')
@section('page-title', 'Tambah Data Realisasi')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('realisasi.index') }}" class="text-decoration-none">Data Realisasi</a></li>
    <li class="breadcrumb-item active">Tambah</li>
@endsection

@push('styles')
<style>
    .form-section {
        background: #fff;
        border: 1px solid #F1F5F9;
        border-radius: 12px;
        margin-bottom: 16px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        overflow: hidden;
    }
    .form-section-header {
        padding: 12px 18px;
        border-bottom: 1px solid #F1F5F9;
        display: flex;
        align-items: center;
        gap: 8px;
        background: #FAFBFC;
    }
    .form-section-header .section-icon {
        width: 28px; height: 28px;
        border-radius: 7px;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.85rem;
        flex-shrink: 0;
    }
    .form-section-header h6 {
        font-size: 0.82rem;
        font-weight: 700;
        color: #0F172A;
        margin: 0;
        font-family: 'Plus Jakarta Sans', sans-serif;
    }
    .form-section-body { padding: 16px 18px; }

    .form-label {
        font-size: 0.74rem;
        font-weight: 600;
        color: #64748B;
        margin-bottom: 4px;
        letter-spacing: 0.01em;
    }
    .form-control, .form-select {
        font-size: 0.82rem;
        border-color: #E2E8F0;
        border-radius: 7px;
        color: #0F172A;
        transition: border-color 0.15s, box-shadow 0.15s;
    }
    .form-control:focus, .form-select:focus {
        border-color: #3B82F6;
        box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
    }
    .form-text { font-size: 0.7rem; color: #94A3B8; margin-top: 3px; }
    .required-star { color: #EF4444; font-size: 0.85em; }

    .sidebar-sticky { position: sticky; top: 80px; }

    .submit-btn {
        background: linear-gradient(135deg, #1D4ED8, #3B82F6);
        color: #fff;
        border: none;
        border-radius: 8px;
        padding: 10px 20px;
        font-size: 0.85rem;
        font-weight: 700;
        width: 100%;
        transition: opacity 0.2s;
    }
    .submit-btn:hover { opacity: 0.9; color: #fff; }
    .submit-btn:disabled { opacity: 0.65; }

    .money-input-wrap { position: relative; }
    .money-prefix {
        position: absolute; left: 10px; top: 50%;
        transform: translateY(-50%);
        font-size: 0.78rem; font-weight: 600; color: #94A3B8;
        pointer-events: none;
    }
    .money-input-wrap .form-control { padding-left: 30px; }

    .form-disabled-mode {
        opacity: 0.5;
        transition: all 0.25s ease;
        user-select: none;
        filter: grayscale(0.5);
    }
    .form-disabled-mode .form-section-body {
        background-color: #F8FAFC !important;
        pointer-events: none;
    }
    .form-disabled-mode .form-control,
    .form-disabled-mode .form-select,
    .form-disabled-mode .money-input-wrap input {
        background-color: #E2E8F0 !important;
        border-color: #CBD5E1 !important;
        color: #94A3B8 !important;
        cursor: not-allowed !important;
        pointer-events: none !important;
    }
    .cursor-pointer { cursor: pointer; }
    .transition-all { transition: all 0.3s ease; }

    /* Smooth accordion expand/collapse for Biaya Lainnya */
    .bl-collapse-wrapper {
        display: grid;
        grid-template-rows: 0fr;
        transition: grid-template-rows 0.42s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.32s ease;
        opacity: 0;
        visibility: hidden;
    }
    .bl-collapse-wrapper.is-open {
        grid-template-rows: 1fr;
        opacity: 1;
        visibility: visible;
    }
    .bl-collapse-inner {
        overflow: hidden;
    }

    /* Switch micro-animation & tactile feel */
    .switch-indicator-badge {
        transition: all 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
        display: inline-block;
    }
    .form-check-input[role="switch"] {
        transition: background-position 0.25s cubic-bezier(0.34, 1.56, 0.64, 1),
                    background-color 0.25s ease,
                    border-color 0.25s ease,
                    transform 0.18s cubic-bezier(0.34, 1.56, 0.64, 1) !important;
    }
    .form-check-input[role="switch"]:active {
        transform: scale(0.92);
    }
    .switch-trigger-wrap {
        transition: background-color 0.2s ease, transform 0.15s ease;
        user-select: none;
    }
    .switch-trigger-wrap:hover {
        background: rgba(0, 0, 0, 0.05) !important;
    }
    .switch-trigger-wrap:active {
        transform: scale(0.96);
    }

    /* Subtle soft focus pulse on card when scrolled into view */
    @keyframes smoothGlowPulse {
        0% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.25); border-color: #3B82F6; }
        50% { box-shadow: 0 0 0 5px rgba(37, 99, 235, 0.12); border-color: #2563EB; }
        100% { box-shadow: 0 1px 3px rgba(0,0,0,0.04); border-color: #CBD5E1; }
    }
    .card-pulse-active {
        animation: smoothGlowPulse 0.9s ease-out;
    }
</style>
@endpush

@section('content')

<form action="{{ route('realisasi.store') }}" method="POST" id="formCreate">
    @csrf

    @if($errors->any())
    <div class="alert alert-danger d-flex gap-3 mb-4" style="border-radius:10px; border-left:4px solid #EF4444;">
        <i class="bi bi-exclamation-triangle-fill fs-5 flex-shrink-0 mt-1"></i>
        <div>
            <div class="fw-bold mb-1" style="font-size:0.85rem;">Terdapat kesalahan input:</div>
            <ul class="mb-0 ps-3" style="font-size:0.8rem;">
                @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
            </ul>
        </div>
    </div>
    @endif

    {{-- Mode Selector: Hidden input_mode --}}
    <input type="hidden" name="input_mode" id="input_mode" value="{{ old('input_mode', (old('keperluan_biaya_lainnya') ? 'biaya_lainnya' : 'po')) }}">



    <div class="row g-3">

        {{-- ═══ KOLOM KIRI ═══ --}}
        <div class="col-lg-8">

            {{-- Project Info --}}
            <div class="form-section">
                <div class="form-section-header">
                    <div class="section-icon" style="background:#EFF6FF;">
                        <i class="bi bi-folder2-open" style="color:#2563EB;"></i>
                    </div>
                    <h6>Informasi Project</h6>
                </div>
                <div class="form-section-body">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label mb-0">Project ID <span class="required-star">*</span></label>
                                <a href="{{ route('admin.master-data.index', ['tab' => 'projects']) }}" target="_blank" class="text-decoration-none fw-bold small text-primary" style="font-size: 0.72rem;" title="Kelola / Daftarkan Pagu Proyek di tab baru">
                                    <i class="bi bi-briefcase-fill me-0.5"></i> Master Pagu
                                </a>
                            </div>
                            <select class="form-select @error('project_id') is-invalid @enderror"
                                    id="project_id" name="project_id" required>
                                <option value="">— Pilih Project ID (Semua Proyek) —</option>
                                @foreach($kontrakMap as $pid => $p)
                                    <option value="{{ $pid }}" {{ old('project_id') === $pid ? 'selected' : '' }}>
                                        {{ $pid }} — {{ Str::limit($p['project_name'], 38) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('project_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-7">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label mb-0">Service Manager</label>
                                <button type="button" class="btn btn-xs btn-link p-0 text-decoration-none fw-bold small text-primary" id="btnTambahSM" style="font-size: 0.72rem;">
                                    <i class="bi bi-plus-circle me-0.5"></i> Tambah SM
                                </button>
                            </div>
                            <select class="form-select @error('service_manager') is-invalid @enderror"
                                    id="service_manager" name="service_manager">
                                <option value="">— Pilih Service Manager —</option>
                                <option value="__NEW_SM__" style="color:#2563EB; font-weight:600;">+ Tambah SM Baru...</option>
                                @foreach($smList as $sm)
                                    <option value="{{ $sm }}" {{ old('service_manager') === $sm ? 'selected' : '' }}>{{ $sm }}</option>
                                @endforeach
                            </select>
                            @error('service_manager')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label">Project Name <span class="required-star">*</span></label>
                            <input type="text" class="form-control @error('project_name') is-invalid @enderror"
                                   id="project_name" name="project_name"
                                   value="{{ old('project_name') }}"
                                   placeholder="Nama lengkap project"
                                   list="projectNameList">
                            <datalist id="projectNameList">
                                @foreach($projectNames as $pn)<option value="{{ $pn }}">@endforeach
                            </datalist>
                            @error('project_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    {{-- SMART AUTO-FILL & LIVE BUDGET TELEMETRY CARD --}}
                    <div id="projectTelemetryCard" class="mt-3 p-3 rounded-3 border d-none" style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); transition: all 0.3s ease;">
                        <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-primary px-2.5 py-1 rounded-pill" style="font-size:0.7rem; font-weight:700;">
                                    <i class="bi bi-shield-check me-1"></i> MASTER KONTRAK
                                </span>
                                <span class="small fw-bold text-dark" id="telemetryClientName">—</span>
                            </div>
                            <span class="badge" id="telemetryBurnBadge" style="font-size: 0.72rem; font-weight:700;">
                                Serapan 0%
                            </span>
                        </div>
                        <div class="row g-2 text-center">
                            <div class="col-4">
                                <div class="p-2 rounded bg-white border">
                                    <div class="text-muted text-uppercase" style="font-size:0.65rem; font-weight:600;">Nilai Kontrak</div>
                                    <div class="fw-bold text-dark font-monospace" style="font-size:0.8rem;" id="telemetryProjectVal">Rp 0</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 rounded bg-white border">
                                    <div class="text-muted text-uppercase" style="font-size:0.65rem; font-weight:600;">Realisasi Berjalan</div>
                                    <div class="fw-bold text-primary font-monospace" style="font-size:0.8rem;" id="telemetrySpentVal">Rp 0</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 rounded bg-white border">
                                    <div class="text-muted text-uppercase" style="font-size:0.65rem; font-weight:600;">Sisa Anggaran</div>
                                    <div class="fw-bold font-monospace" style="font-size:0.8rem;" id="telemetryRemainingVal">Rp 0</div>
                                </div>
                            </div>
                        </div>
                        {{-- Progress bar serapan --}}
                        <div class="progress mt-2" style="height: 6px; border-radius: 4px; background: #e2e8f0;">
                            <div class="progress-bar" id="telemetryProgressBar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        {{-- Warning jika over budget --}}
                        <div id="telemetryOverBudgetAlert" class="alert alert-danger py-1.5 px-3 mt-2 mb-0 d-none d-flex align-items-center gap-2" style="font-size: 0.75rem; border-radius: 6px;">
                            <i class="bi bi-exclamation-octagon-fill fs-6 flex-shrink-0"></i>
                            <div>
                                <span class="fw-bold">Peringatan Batas Anggaran:</span> Realisasi input saat ini melebihi sisa pagu kontrak (<span id="overBudgetDiff">Rp 0</span>).
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ═══ SECTION PO (TRANSAKSI & KEUANGAN) ═══ --}}
            <div id="sectionPoWrapper">
                {{-- Informasi Transaksi --}}
                <div class="form-section transition-all" id="sectionInformasiTransaksi">
                    <div class="form-section-header justify-content-between" id="headerPoSection">
                        <div class="d-flex align-items-center gap-2">
                            <div class="section-icon" id="iconPoSection" style="background:#F0FDF4;">
                                <i class="bi bi-file-text" id="iconPoGlyph" style="color:#16A34A;"></i>
                            </div>
                            <h6 class="mb-0" id="titlePoSection">Informasi Transaksi</h6>
                        </div>
                        @if(auth()->user()->hasRole('admin'))
                        <div class="d-flex align-items-center gap-1.5 p-1 px-2 rounded-2 cursor-pointer switch-trigger-wrap" onclick="handlePoWrapperClick(event)" style="pointer-events: auto; background: rgba(0,0,0,0.03);" title="Klik untuk mengaktifkan / menonaktifkan form PO">
                            <span class="text-muted d-none d-sm-inline small" style="font-size:0.72rem;">Switch PO:</span>
                            <span id="labelStatusPo" class="badge bg-success switch-indicator-badge">ON</span>
                            <div class="form-check form-switch m-0 ms-1">
                                <input class="form-check-input" type="checkbox" role="switch" id="togglePoSection" onchange="handleTogglePo(this.checked)" onclick="event.stopPropagation()" checked style="cursor:pointer; width:2.4em; height:1.25em;">
                            </div>
                        </div>
                        @endif
                    </div>
                    <div class="form-section-body">
                        <!-- Satuan Kerja & Sifat Dihapus dari UI Form (Otomatis ditangani sistem) -->
                        <input type="hidden" name="satuan_kerja" id="satuan_kerja" value="{{ old('satuan_kerja', auth()->user()->satuan_kerja ?? 'DMO') }}">
                        <input type="hidden" name="sifat" id="sifat" value="{{ old('sifat', '') }}">

                        <div class="row g-3">
                            <!-- Item Biaya (Tarik dari Pengadaan Proyek) -->
                            <div class="col-md-6">
                                <label class="form-label">Item Biaya <span class="required-star">*</span></label>
                                <select class="form-select @error('item_biaya') is-invalid @enderror"
                                        id="item_biaya" name="item_biaya" required>
                                    <option value="">— Pilih Project ID Terlebih Dahulu —</option>
                                </select>
                                <div class="form-text" id="itemBiayaHelper" style="font-size:0.7rem;">
                                    Ditarik otomatis dari surat pesanan / PO proyek terkait.
                                </div>
                                @error('item_biaya')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <!-- PIC Penginput -->
                            <div class="col-md-6">
                                <label class="form-label">PIC Penginput <span class="required-star">*</span></label>
                                <input type="text" class="form-control @error('pic') is-invalid @enderror bg-light"
                                       id="pic" name="pic"
                                       value="{{ old('pic', auth()->user()->name) }}"
                                       placeholder="Nama PIC"
                                       {{ auth()->user()->hasRole(['dmo', 'admin', 'osm_qc', 'osm_service_manager']) ? 'readonly' : '' }}
                                       style="text-transform:uppercase; font-weight:600;">
                                @error('pic')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <!-- Periode (Bulan) -->
                            <div class="col-md-6">
                                <label class="form-label">Periode Bulan <span class="required-star">*</span></label>
                                <select class="form-select @error('periode') is-invalid @enderror" id="periode" name="periode" required>
                                    <option value="">— Pilih Bulan —</option>
                                    @foreach($periodeList as $bln)
                                        <option value="{{ $bln }}" {{ old('periode') === $bln ? 'selected' : '' }}>{{ $bln }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text" style="font-size:0.7rem;">Bulan pembukuan realisasi.</div>
                                @error('periode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Invoice Realisasi</label>
                                <div class="input-group">
                                    <select class="form-select @error('invoice_realisasi') is-invalid @enderror" id="invoice_realisasi" name="invoice_realisasi">
                                        <option value="">— Pilih Bulan —</option>
                                        @foreach($periodeList as $bln)
                                            <option value="{{ $bln }}" {{ old('invoice_realisasi') === $bln ? 'selected' : '' }}>{{ $bln }}</option>
                                        @endforeach
                                    </select>
                                    <input type="number" class="form-control @error('invoice_tahun') is-invalid @enderror"
                                           id="invoice_tahun" name="invoice_tahun" style="max-width:110px;"
                                           value="{{ old('invoice_tahun', date('Y')) }}" min="2000" max="2099" placeholder="Tahun">
                                </div>
                                @error('invoice_realisasi')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                @error('invoice_tahun')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>

                            <!-- Tahun -->
                            <div class="col-md-6">
                                <label class="form-label">Tahun <span class="required-star">*</span></label>
                                <input type="number" class="form-control @error('tahun') is-invalid @enderror"
                                       id="tahun" name="tahun"
                                       value="{{ old('tahun', date('Y')) }}"
                                       min="2000" max="2099" required>
                                <div class="form-text" style="font-size:0.7rem;">Tahun transaksi pembukuan realisasi.</div>
                                @error('tahun')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            {{-- ALERT PERIOD LOCK (AUDIT TRAIL) --}}
                            <div class="col-12 d-none" id="periodLockWarning">
                                <div class="alert alert-danger py-2.5 px-3 mb-0 d-flex align-items-center gap-2.5 border-2 shadow-sm" style="border-radius:8px; border-color:#EF4444; background:#FEF2F2;">
                                    <i class="bi bi-lock-fill fs-4 text-danger flex-shrink-0"></i>
                                    <div style="font-size:0.8rem;">
                                        <div class="fw-bold text-danger text-uppercase letter-spacing-1">Periode Terkunci (Audit Trail Aktif)</div>
                                        <div class="text-dark" id="periodLockMessage">Periode ini telah dikunci oleh Administrator. Data baru tidak dapat ditambahkan pada periode ini untuk menjaga integritas pembukuan audit.</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Informasi Keuangan --}}
                <div class="form-section">
                    <div class="form-section-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="section-icon" style="background:#FFFBEB;">
                                <i class="bi bi-cash-coin" style="color:#D97706;"></i>
                            </div>
                            <h6 class="mb-0">Informasi Keuangan</h6>
                        </div>
                        <div class="d-flex align-items-center gap-2" id="fxLiveBadgeContainer">
                            <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-3 py-1.5 d-flex align-items-center gap-1.5" style="font-size:0.72rem; font-weight:700;">
                                <i class="bi bi-broadcast"></i> <span id="fxLiveText">Kurs Real-Time Internet (Live)</span>
                            </span>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0.5 px-2 rounded-pill btn-action-animated" id="btnRefreshFx" style="font-size:0.7rem;" title="Update Kurs Terbaru dari Internet">
                                <i class="bi bi-arrow-clockwise me-1"></i>Update Kurs
                            </button>
                        </div>
                    </div>
                    <div class="form-section-body">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Currency</label>
                                <select class="form-select @error('currency') is-invalid @enderror" id="currency" name="currency">
                                    @foreach($currencyList as $cur)
                                        <option value="{{ $cur }}" {{ old('currency','IDR') === $cur ? 'selected' : '' }}>{{ $cur }}</option>
                                    @endforeach
                                </select>
                                @error('currency')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Realisasi Original</label>
                                <div class="money-input-wrap">
                                    <span class="money-prefix" id="origCurrencyPrefix">Rp</span>
                                    <input type="number" step="0.01" class="form-control @error('realisasi_biaya_original') is-invalid @enderror"
                                           id="realisasi_biaya_original" name="realisasi_biaya_original"
                                           value="{{ old('realisasi_biaya_original') }}" placeholder="0">
                                </div>
                                @error('realisasi_biaya_original')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Realisasi IDR</label>
                                <div class="money-input-wrap">
                                    <span class="money-prefix">Rp</span>
                                    <input type="number" step="0.01" class="form-control @error('realisasi_biaya_idr') is-invalid @enderror"
                                           id="realisasi_biaya_idr" name="realisasi_biaya_idr"
                                           value="{{ old('realisasi_biaya_idr') }}" placeholder="0">
                                </div>
                                <div id="conversionHelper"></div>
                                @error('realisasi_biaya_idr')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Realisasi Final <span class="required-star">*</span></label>
                                <div class="money-input-wrap">
                                    <span class="money-prefix">Rp</span>
                                    <input type="number" step="0.01" class="form-control @error('realisasi_biaya_final') is-invalid @enderror"
                                           id="realisasi_biaya_final" name="realisasi_biaya_final"
                                           value="{{ old('realisasi_biaya_final') }}" placeholder="0">
                                </div>
                                <div class="form-text">Nilai final untuk laporan</div>
                                @error('realisasi_biaya_final')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div> {{-- End #sectionPoWrapper --}}

            {{-- ═══ SECTION BIAYA LAINNYA (BELANJA DADAKAN NON-PO) ═══ --}}
            @if(auth()->user()->hasRole('admin'))
            <div id="sectionBiayaLainnyaWrapper">
                <div class="form-section transition-all" id="sectionBiayaLainnya">
                    <div class="form-section-header justify-content-between transition-all" id="headerBiayaLainnya">
                        <div class="d-flex align-items-center gap-2">
                            <div class="section-icon transition-all" id="iconBiayaLainnya" style="background:#F1F5F9;">
                                <i class="bi bi-wallet2" id="glyphBiayaLainnya" style="color:#64748B;"></i>
                            </div>
                            <h6 class="mb-0 fw-bold transition-all" id="titleBiayaLainnya" style="color:#64748B;">Biaya Lainnya (Belanja Dadakan / Non-PO)</h6>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <div class="d-flex align-items-center gap-1.5 p-1 px-2 rounded-2 cursor-pointer switch-trigger-wrap" onclick="handleBlWrapperClick(event)" style="background: rgba(0,0,0,0.03);" title="Klik untuk mengaktifkan / menonaktifkan Biaya Lainnya">
                                <span class="text-muted d-none d-sm-inline small" style="font-size:0.72rem;">Switch:</span>
                                <span class="badge bg-secondary switch-indicator-badge" id="labelBiayaLainnyaSection">OFF</span>
                                <div class="form-check form-switch m-0 ms-1">
                                    <input class="form-check-input" type="checkbox" role="switch" id="toggleBiayaLainnyaSection" onchange="handleToggleBiayaLainnya(this.checked)" onclick="event.stopPropagation()" style="cursor:pointer; width:2.4em; height:1.25em;">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bl-collapse-wrapper" id="blCollapseWrapper">
                        <div class="bl-collapse-inner">
                            <div class="form-section-body" id="blBody">
                                <div class="row g-3">
                                    <!-- 1. Keterangan Transaksi -->
                                    <div class="col-12">
                                        <label class="form-label">Keterangan Transaksi / Peruntukan Belanja <span class="required-star">*</span></label>
                                        <input type="text" class="form-control @error('keperluan_biaya_lainnya') is-invalid @enderror"
                                               id="keperluan_biaya_lainnya" name="keperluan_biaya_lainnya"
                                               value="{{ old('keperluan_biaya_lainnya') }}"
                                               placeholder="Contoh: Konsumsi rapat koordinasi darurat, Pembelian ATK mendesak di lapangan, Transport site, dsb.">
                                        <div class="form-text">Jelaskan kebutuhan transaksi belanja dadakan yang tidak memerlukan surat pesanan / PO pengadaan.</div>
                                        @error('keperluan_biaya_lainnya')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>

                                    <!-- 2. Periode Bulan -->
                                    <div class="col-md-6">
                                        <label class="form-label">Periode Bulan <span class="required-star">*</span></label>
                                        <select class="form-select @error('periode_biaya_lainnya') is-invalid @enderror"
                                                id="periode_biaya_lainnya" name="periode_biaya_lainnya">
                                            <option value="">— Pilih Bulan —</option>
                                            @foreach($periodeList as $bln)
                                                <option value="{{ $bln }}" {{ old('periode_biaya_lainnya') === $bln ? 'selected' : '' }}>{{ $bln }}</option>
                                            @endforeach
                                        </select>
                                        <div class="form-text">Bulan pembukuan realisasi belanja dadakan.</div>
                                        @error('periode_biaya_lainnya')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>

                                    <!-- 3. Tahun -->
                                    <div class="col-md-6">
                                        <label class="form-label">Tahun <span class="required-star">*</span></label>
                                        <input type="number" class="form-control @error('tahun_biaya_lainnya') is-invalid @enderror"
                                               id="tahun_biaya_lainnya" name="tahun_biaya_lainnya"
                                               value="{{ old('tahun_biaya_lainnya', date('Y')) }}"
                                               min="2000" max="2099">
                                        <div class="form-text">Tahun transaksi belanja dadakan.</div>
                                        @error('tahun_biaya_lainnya')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>

                                    <!-- 4. Nilai Biaya -->
                                    <div class="col-md-7">
                                        <label class="form-label">Nilai Biaya Terpakai (Rp) <span class="required-star">*</span></label>
                                        <div class="money-input-wrap">
                                            <span class="money-prefix">Rp</span>
                                            <input type="text" class="form-control @error('nilai_rp_biaya_lainnya') is-invalid @enderror fw-bold font-monospace"
                                                   id="nilai_rp_biaya_lainnya" name="nilai_rp_biaya_lainnya"
                                                   value="{{ old('nilai_rp_biaya_lainnya') }}"
                                                   placeholder="0" style="font-size:0.95rem;">
                                        </div>
                                        <div class="form-text d-flex justify-content-between align-items-center mt-1">
                                            <span>Biaya riil yang terpakai untuk belanja dadakan ini.</span>
                                            <span id="blNilaiFormatted" class="fw-bold text-primary font-monospace" style="font-size:0.75rem;"></span>
                                        </div>
                                        @error('nilai_rp_biaya_lainnya')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>

                                    <!-- 5. Toko / Rekanan / Penyedia -->
                                    <div class="col-md-5">
                                        <label class="form-label">Toko / Rekanan / Penyedia <span class="text-muted small">(Opsional)</span></label>
                                        <input type="text" class="form-control @error('vendor_biaya_lainnya') is-invalid @enderror"
                                               id="vendor_biaya_lainnya" name="vendor_biaya_lainnya"
                                               value="{{ old('vendor_biaya_lainnya') }}"
                                               placeholder="Contoh: Toko Berkah, Gramedia, Warung...">
                                        <div class="form-text">Default: BIAYA LAINNYA (NON-PO).</div>
                                        @error('vendor_biaya_lainnya')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

        </div>

        {{-- ═══ KOLOM KANAN ═══ --}}
        <div class="col-lg-4">
            <div class="sidebar-sticky">

                {{-- Status & Vendor --}}
                <div class="form-section">
                    <div class="form-section-header">
                        <div class="section-icon" style="background:#F0F9FF;">
                            <i class="bi bi-tag" style="color:#0284C7;"></i>
                        </div>
                        <h6>Status &amp; Vendor</h6>
                    </div>
                    <div class="form-section-body">
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select @error('status') is-invalid @enderror" id="status" name="status">
                                <option value="">— Pilih Status —</option>
                                @foreach($statusList as $s)
                                    <option value="{{ $s }}" {{ old('status') === $s ? 'selected' : '' }}>{{ $s }}</option>
                                @endforeach
                            </select>
                            @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div id="vendorPoContainer" class="mb-0">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label mb-0">Vendor Pengadaan <span class="required-star">*</span></label>
                                <span class="badge bg-light text-muted border py-0.5 px-1.5 d-none" style="font-size:0.68rem;" id="vendorCountBadge"></span>
                            </div>
                            
                            <!-- Dropdown Vendor Pengadaan Proyek -->
                            <select class="form-select @error('vendor') is-invalid @enderror" id="vendor_select">
                                <option value="">— Pilih Vendor Pengadaan —</option>
                            </select>

                            <!-- Input Vendor (Disubmit ke server & support custom manual) -->
                            <input type="text" class="form-control @error('vendor') is-invalid @enderror mt-2 d-none"
                                   id="vendor" name="vendor"
                                   value="{{ old('vendor') }}"
                                   placeholder="Ketik Nama Vendor..."
                                   style="text-transform:uppercase;">
                            
                            <!-- PO Info Banner saat Vendor & Pengadaan Terpilih -->
                            <div id="vendorPoInfo" class="mt-2 p-2.5 rounded-3 border bg-light d-none" style="font-size: 0.73rem;">
                                <div class="fw-bold text-primary mb-1" id="vendorPoTitle"><i class="bi bi-cart-check me-1"></i>PO Terkait</div>
                                <div class="text-dark" id="vendorPoDetails">Nilai: Rp 0 • Target: ...</div>
                            </div>
                            @error('vendor')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <!-- Notice jika Biaya Lainnya (Non-PO) aktif -->
                        <div id="vendorPoNotice" class="text-muted small mt-2 p-2 rounded bg-light border d-none" style="font-size: 0.72rem;">
                            <i class="bi bi-info-circle me-1"></i>Vendor PO dinonaktifkan pada mode Biaya Lainnya.
                        </div>
                    </div>
                </div>

                {{-- Evidence --}}
                <div class="form-section">
                    <div class="form-section-header">
                        <div class="section-icon" style="background:#F5F3FF;">
                            <i class="bi bi-paperclip" style="color:#7C3AED;"></i>
                        </div>
                        <h6>Evidence</h6>
                    </div>
                    <div class="form-section-body">
                        <label class="form-label">Link / Nama Evidence</label>
                        <textarea class="form-control @error('link_evidence') is-invalid @enderror"
                                  id="link_evidence" name="link_evidence"
                                  rows="3" placeholder="URL atau nama file (opsional)">{{ old('link_evidence') }}</textarea>
                        @error('link_evidence')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                {{-- Actions --}}
                <div class="form-section">
                    <div class="form-section-body">
                        <input type="hidden" name="source_row" id="source_row" value="{{ old('source_row') }}">
                        <input type="hidden" name="data_flag" id="data_flag" value="{{ old('data_flag') }}">
                        <button type="submit" class="submit-btn" id="btnSubmit">
                            <i class="bi bi-check-circle me-2"></i>Simpan Data Realisasi
                        </button>
                        <a href="{{ route('realisasi.index') }}" class="btn btn-sm w-100 mt-2 fw-semibold"
                           style="background:#F8FAFC; color:#64748B; border:1px solid #E2E8F0; border-radius:8px; padding:8px;">
                            <i class="bi bi-arrow-left me-1"></i>Kembali
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </div>
</form>

@endsection

@push('scripts')
<script>
    // Auto-uppercase
    ['project_name','pic','vendor','data_flag'].forEach(id => {
        const el = document.getElementById(id);
        if(el) el.addEventListener('blur', () => el.value = el.value.toUpperCase().trim());
    });

    const kontrakMasterData = {!! json_encode($kontrakMap) !!};
    let activeProjectContract = null;

    let liveExchangeRates = {!! json_encode($fxData['rates'] ?? ['IDR' => 1, 'USD' => 17765, 'EUR' => 20597, 'SGD' => 13954, 'JPY' => 110.95]) !!};
    let fxMetaInfo = {!! json_encode(['last_updated' => $fxData['last_updated'] ?? '', 'is_live' => $fxData['is_live'] ?? true, 'source' => $fxData['source'] ?? 'Live FX Market']) !!};

    function formatRupiahDisplay(num) {
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(num || 0));
    }

    // Auto-fill Project Name, Service Manager, Telemetry, Pengadaan (Item Biaya & Vendor)
    function handleProjectAutoFill() {
        const pIdSelect = document.getElementById('project_id');
        const pNameInput = document.getElementById('project_name');
        const smSelect = document.getElementById('service_manager');
        const telemetryCard = document.getElementById('projectTelemetryCard');
        if (!pIdSelect) return;

        const val = pIdSelect.value.trim().toUpperCase();

        if (val && kontrakMasterData && kontrakMasterData[val]) {
            const data = kontrakMasterData[val];
            activeProjectContract = data;

            // 1. Auto-fill Project Name
            if (pNameInput && data.project_name) {
                pNameInput.value = data.project_name;
            }

            // 2. Auto-select Service Manager
            if (smSelect && data.service_manager) {
                const targetSM = data.service_manager.toUpperCase();
                let matched = false;
                for (let i = 0; i < smSelect.options.length; i++) {
                    if (smSelect.options[i].value.toUpperCase() === targetSM) {
                        smSelect.selectedIndex = i;
                        matched = true;
                        break;
                    }
                }
                if (!matched) {
                    const newOpt = new Option(data.service_manager, data.service_manager, true, true);
                    smSelect.add(newOpt);
                }
            }

            // 3. Render Telemetry Card
            if (telemetryCard) {
                telemetryCard.classList.remove('d-none');
                document.getElementById('telemetryClientName').textContent = 'Klien: ' + (data.project_client || '—');
                document.getElementById('telemetryProjectVal').textContent = formatRupiahDisplay(data.project_value);
                document.getElementById('telemetrySpentVal').textContent = formatRupiahDisplay(data.total_realisasi);
                
                const remEl = document.getElementById('telemetryRemainingVal');
                remEl.textContent = formatRupiahDisplay(data.remaining_budget);
                remEl.className = data.remaining_budget <= 0 ? 'fw-bold text-danger font-monospace' : 'fw-bold text-success font-monospace';

                const burnBadge = document.getElementById('telemetryBurnBadge');
                const pBar = document.getElementById('telemetryProgressBar');
                const burn = data.burn_rate || 0;

                burnBadge.textContent = `Serapan ${burn}%`;
                pBar.style.width = Math.min(100, burn) + '%';

                if (burn >= 100) {
                    burnBadge.className = 'badge bg-danger text-white';
                    pBar.className = 'progress-bar bg-danger';
                } else if (burn >= 80) {
                    burnBadge.className = 'badge bg-warning text-dark';
                    pBar.className = 'progress-bar bg-warning';
                } else {
                    burnBadge.className = 'badge bg-success text-white';
                    pBar.className = 'progress-bar bg-success';
                }
            }

            // 4. Update Item Biaya options (OTC / MRC dari Pengadaan)
            updateItemBiayaOptions(data);

            // 5. Update Vendor dropdown (Vendor yang dipakai proyek)
            updateVendorDropdown(data);

        } else {
            activeProjectContract = null;
            if (telemetryCard) telemetryCard.classList.add('d-none');
            resetItemBiayaDefault();
            resetVendorDefault();
        }
        checkBudgetGuard();
    }

    function checkBudgetGuard() {
        const alertEl = document.getElementById('telemetryOverBudgetAlert');
        const diffEl = document.getElementById('overBudgetDiff');
        const finalInput = document.getElementById('realisasi_biaya_final');
        if (!alertEl || !activeProjectContract) {
            if (alertEl) alertEl.classList.add('d-none');
            return;
        }
        const rem = activeProjectContract.remaining_budget || 0;
        const currentVal = parseFloat(finalInput?.value || 0);
        if (rem > 0 && currentVal > rem) {
            if (diffEl) diffEl.textContent = formatRupiahDisplay(currentVal - rem);
            alertEl.classList.remove('d-none');
        } else {
            alertEl.classList.add('d-none');
        }
    }

    function updateItemBiayaOptions(data) {
        const select = document.getElementById('item_biaya');
        if (!select) return;

        const currentVal = select.value.toUpperCase();
        select.innerHTML = '';

        const helper = document.getElementById('itemBiayaHelper');
        const badge = document.getElementById('itemBiayaBadge');

        if (data && data.pos && data.pos.length > 0) {
            const counts = {};
            data.pos.forEach(po => {
                const t = (po.termin_type || 'OTC').toUpperCase();
                counts[t] = (counts[t] || 0) + 1;
            });

            const defaultOpt = document.createElement('option');
            defaultOpt.value = '';
            defaultOpt.textContent = '— Pilih Item Biaya Pengadaan —';
            select.appendChild(defaultOpt);

            // HANYA tampilkan termin types yang benar-benar terdaftar di pengadaan proyek ini
            Object.keys(counts).forEach(termin => {
                const opt = document.createElement('option');
                opt.value = termin;
                opt.textContent = `${termin} (${counts[termin]} Pengadaan Terdaftar)`;
                if (currentVal === termin) opt.selected = true;
                select.appendChild(opt);
            });

            if (helper) helper.textContent = `Ditemukan ${data.pos.length} pengadaan pada proyek ini (${Object.entries(counts).map(([k,v]) => `${v} ${k}`).join(', ')}).`;
            if (badge) {
                badge.className = 'badge bg-success-subtle text-success border border-success-subtle py-0.5 px-1.5';
                badge.innerHTML = `<i class="bi bi-box-seam me-1"></i>${data.pos.length} Pengadaan Terhubung`;
            }
        } else {
            // Proyek belum memiliki pengadaan (seperti LAT-001 yang belum diinputkan PO)
            const emptyOpt = document.createElement('option');
            emptyOpt.value = '';
            emptyOpt.textContent = '— Belum Ada Pengadaan Terdaftar —';
            select.appendChild(emptyOpt);

            if (helper) helper.innerHTML = '<span class="text-muted"><i class="bi bi-info-circle me-1"></i>Belum ada data pengadaan (PO/SPK) untuk proyek ini. Silakan terbitkan PO terlebih dahulu di menu <strong>PO / SPK Pengadaan</strong>.</span>';
            if (badge) {
                badge.className = 'badge bg-secondary-subtle text-secondary py-0.5 px-1.5';
                badge.innerHTML = `<i class="bi bi-exclamation-circle me-1"></i>0 Pengadaan`;
            }
        }
    }

    function resetItemBiayaDefault() {
        const select = document.getElementById('item_biaya');
        if (!select) return;
        select.innerHTML = '<option value="">— Pilih Project ID Terlebih Dahulu —</option>';
        const helper = document.getElementById('itemBiayaHelper');
        if (helper) helper.textContent = 'Pilih project ID terlebih dahulu untuk menarik data pengadaan terkait.';
        const badge = document.getElementById('itemBiayaBadge');
        if (badge) {
            badge.className = 'badge bg-secondary-subtle text-secondary py-0.5 px-1.5';
            badge.innerHTML = '<i class="bi bi-box-seam me-1"></i>Pilih Proyek Dulu';
        }
    }

    function updateVendorDropdown(data, filterTermin = null) {
        const vSelect = document.getElementById('vendor_select');
        const vInput = document.getElementById('vendor');
        const vBadge = document.getElementById('vendorCountBadge');
        const vendorPoInfo = document.getElementById('vendorPoInfo');
        if (!vSelect || !vInput) return;

        vInput.classList.add('d-none');

        if (!data || !data.pos || data.pos.length === 0) {
            vSelect.innerHTML = '<option value="">— Belum Ada Vendor Pengadaan —</option>';
            vInput.value = '';
            if (vBadge) {
                vBadge.className = 'badge bg-secondary-subtle text-secondary py-0.5 px-1.5';
                vBadge.textContent = '0 Vendor';
            }
            if (vendorPoInfo) vendorPoInfo.classList.add('d-none');
            return;
        }

        const currentTermin = (filterTermin !== null ? filterTermin : (document.getElementById('item_biaya')?.value || '')).toUpperCase().trim();

        let vendorsToShow = [];
        let labelSuffix = '';

        if (currentTermin && data.vendors_by_termin && data.vendors_by_termin[currentTermin]) {
            vendorsToShow = data.vendors_by_termin[currentTermin];
            labelSuffix = ` (Khusus ${currentTermin})`;
        } else if (!currentTermin && data.vendors && data.vendors.length > 0) {
            vendorsToShow = data.vendors;
        }

        const placeholderLabel = currentTermin 
            ? (vendorsToShow.length > 0 ? `— Pilih Vendor Pengadaan ${currentTermin} (${vendorsToShow.length} Tersedia) —` : `— Tidak Ada Vendor untuk ${currentTermin} —`)
            : `— Pilih Vendor Pengadaan (${vendorsToShow.length} Tersedia) —`;

        vSelect.innerHTML = `<option value="">${placeholderLabel}</option>`;

        if (vendorsToShow.length > 0) {
            vendorsToShow.forEach(vName => {
                const opt = document.createElement('option');
                opt.value = vName;
                opt.textContent = vName;
                if (vInput.value && vInput.value.toUpperCase().trim() === vName.toUpperCase().trim()) {
                    opt.selected = true;
                }
                vSelect.appendChild(opt);
            });

            if (vBadge) {
                vBadge.className = 'badge bg-primary-subtle text-primary border border-primary-subtle py-0.5 px-1.5';
                vBadge.textContent = `${vendorsToShow.length} Vendor${labelSuffix}`;
            }
        } else {
            if (vBadge) {
                vBadge.className = 'badge bg-secondary-subtle text-secondary py-0.5 px-1.5';
                vBadge.textContent = currentTermin ? `0 Vendor (${currentTermin})` : '0 Vendor';
            }
        }

        // Jika vendor yang dipilih sebelumnya tidak ada di daftar vendor pengadaan ini, reset nilai vendor
        if (vInput.value && !vendorsToShow.map(v => v.toUpperCase().trim()).includes(vInput.value.toUpperCase().trim())) {
            vInput.value = '';
            vSelect.value = '';
        }

        syncSelectedVendorWithPO();
    }

    function resetVendorDefault() {
        const vSelect = document.getElementById('vendor_select');
        const vInput = document.getElementById('vendor');
        const vBadge = document.getElementById('vendorCountBadge');
        const vendorPoInfo = document.getElementById('vendorPoInfo');

        if (vSelect) {
            vSelect.innerHTML = '<option value="">— Pilih Project ID Terlebih Dahulu —</option>';
            vInput.classList.add('d-none');
            vInput.value = '';
        }
        if (vBadge) {
            vBadge.className = 'badge bg-light text-muted border py-0.5 px-1.5';
            vBadge.textContent = 'Pilih Proyek Dulu';
        }
        if (vendorPoInfo) vendorPoInfo.classList.add('d-none');
    }

    // Event listener: Saat Item Biaya berubah, filter vendor sesuai termin (OTC / MRC)
    const itemBiayaEl = document.getElementById('item_biaya');
    if (itemBiayaEl) {
        ['change', 'input'].forEach(evt => {
            itemBiayaEl.addEventListener(evt, function() {
                const termin = this.value.toUpperCase();
                if (activeProjectContract) {
                    updateVendorDropdown(activeProjectContract, termin);
                }
            });
        });
    }

    // Saat vendor_select difokuskan/diklik, pastikan dropdown selalu tersinkronisasi dengan termin
    document.getElementById('vendor_select')?.addEventListener('focus', function() {
        if (activeProjectContract) {
            const currentTermin = document.getElementById('item_biaya')?.value?.toUpperCase();
            updateVendorDropdown(activeProjectContract, currentTermin);
        }
    });

    // Event listener: Saat Vendor dipilih dari dropdown
    document.getElementById('vendor_select')?.addEventListener('change', function() {
        const vInput = document.getElementById('vendor');
        if (!vInput) return;

        if (this.value === '__MANUAL__') {
            vInput.classList.remove('d-none');
            vInput.value = '';
            vInput.focus();
        } else {
            vInput.classList.add('d-none');
            vInput.value = this.value;
        }

        syncSelectedVendorWithPO();
    });

    // Sinkronisasi data nominal & target periode dari PO yang cocok
    function syncSelectedVendorWithPO() {
        const vInput = document.getElementById('vendor');
        const itemBiayaSelect = document.getElementById('item_biaya');
        const vendorPoInfo = document.getElementById('vendorPoInfo');
        const vendorPoTitle = document.getElementById('vendorPoTitle');
        const vendorPoDetails = document.getElementById('vendorPoDetails');
        const origInput = document.getElementById('realisasi_biaya_original');
        const periodeSelect = document.getElementById('periode');
        const tahunInput = document.getElementById('tahun');

        if (!activeProjectContract || !vInput || !vInput.value.trim()) {
            if (vendorPoInfo) vendorPoInfo.classList.add('d-none');
            return;
        }

        const selectedVendor = vInput.value.toUpperCase().trim();
        const selectedTermin = itemBiayaSelect ? itemBiayaSelect.value.toUpperCase() : '';

        // Cari PO yang cocok berdasarkan vendor dan termin
        const matchedPo = (activeProjectContract.pos || []).find(po => {
            const matchVendor = (po.vendor_name || '').toUpperCase().trim() === selectedVendor;
            const matchTermin = !selectedTermin || po.termin_type === selectedTermin;
            return matchVendor && matchTermin;
        }) || (activeProjectContract.pos || []).find(po => {
            return (po.vendor_name || '').toUpperCase().trim() === selectedVendor;
        });

        if (matchedPo) {
            // Auto-pilih Item Biaya jika belum terpilih
            if (itemBiayaSelect && !itemBiayaSelect.value && matchedPo.termin_type) {
                itemBiayaSelect.value = matchedPo.termin_type;
            }

            // Auto-fill Nilai Pesanan PO jika nominal saat ini kosong atau 0
            if (origInput && (!origInput.value || parseFloat(origInput.value) === 0)) {
                origInput.value = matchedPo.po_amount;
                syncAndCalculateValues();
                checkBudgetGuard();
            }

            // Auto-pilih Periode Bulan jika belum terpilih
            if (periodeSelect && !periodeSelect.value && matchedPo.prognosa_periode) {
                for (let i = 0; i < periodeSelect.options.length; i++) {
                    if (periodeSelect.options[i].value.toUpperCase() === matchedPo.prognosa_periode) {
                        periodeSelect.selectedIndex = i;
                        checkPeriodLock();
                        break;
                    }
                }
            }

            // Auto-fill Tahun jika cocok
            if (tahunInput && matchedPo.prognosa_tahun) {
                tahunInput.value = matchedPo.prognosa_tahun;
                checkPeriodLock();
            }

            // Tampilkan Banner Informasi PO Terhubung
            if (vendorPoInfo && vendorPoTitle && vendorPoDetails) {
                vendorPoTitle.innerHTML = `<i class="bi bi-cart-check-fill me-1 text-success"></i>PO #${matchedPo.po_number}: ${matchedPo.po_title}`;
                let schedInfo = ` • Target: ${matchedPo.prognosa_periode} ${matchedPo.prognosa_tahun}`;
                if (matchedPo.payment_schedules && matchedPo.payment_schedules.length > 0) {
                    schedInfo = ` • ${matchedPo.payment_schedules.length} Periode Termin Terjadwal`;
                }
                const notesInfo = matchedPo.notes ? ` • Info: ${matchedPo.notes}` : '';
                vendorPoDetails.textContent = `Komitmen PO: ${formatRupiahDisplay(matchedPo.po_amount)} • Termin: ${matchedPo.termin_type}${schedInfo}${notesInfo}`;
                vendorPoInfo.classList.remove('d-none');
            }
        } else {
            if (vendorPoInfo) vendorPoInfo.classList.add('d-none');
        }
    }

    const currencyPrefixes = {
        'IDR': 'Rp',
        'USD': '$',
        'EUR': '€',
        'SGD': 'S$',
        'JPY': '¥'
    };

    function updateFxBadgeText() {
        const textEl = document.getElementById('fxLiveText');
        if (textEl && fxMetaInfo) {
            textEl.textContent = fxMetaInfo.is_live 
                ? `Kurs Real-Time (Live) • Updated ${fxMetaInfo.last_updated}`
                : `Kurs Baseline (Offline) • ${fxMetaInfo.last_updated}`;
        }
    }

    function fetchLatestRates(forceRefresh = false) {
        const btn = document.getElementById('btnRefreshFx');
        if (btn) btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Memuat...';

        fetch(`/api/exchange-rates?refresh=${forceRefresh ? 1 : 0}`)
            .then(res => res.json())
            .then(data => {
                if (data && data.rates) {
                    liveExchangeRates = data.rates;
                    fxMetaInfo = {
                        last_updated: data.last_updated,
                        is_live: data.is_live,
                        source: data.source
                    };
                    updateFxBadgeText();
                    syncAndCalculateValues();
                }
            })
            .catch(err => console.warn('FX rate fetch error:', err))
            .finally(() => {
                if (btn) btn.innerHTML = '<i class="bi bi-arrow-clockwise me-1"></i>Update Kurs';
            });
    }

    document.getElementById('btnRefreshFx')?.addEventListener('click', () => fetchLatestRates(true));

    function syncAndCalculateValues() {
        const curSelect  = document.getElementById('currency');
        const origInput  = document.getElementById('realisasi_biaya_original');
        const idrInput   = document.getElementById('realisasi_biaya_idr');
        const finalInput = document.getElementById('realisasi_biaya_final');
        const prefixSpan = document.getElementById('origCurrencyPrefix');
        const helperSpan = document.getElementById('conversionHelper');

        if (!curSelect || !origInput) return;

        const cur = curSelect.value || 'IDR';
        const rate = liveExchangeRates[cur] || 1;

        if (prefixSpan) {
            prefixSpan.textContent = currencyPrefixes[cur] || cur;
        }

        const val = parseFloat(origInput.value);
        if (!isNaN(val) && val > 0) {
            const idrVal = Math.round(val * rate * 100) / 100;
            if (idrInput)   idrInput.value   = idrVal.toFixed(2);
            if (finalInput) finalInput.value = idrVal.toFixed(2);

            if (helperSpan) {
                if (cur !== 'IDR') {
                    const formattedRp = new Intl.NumberFormat('id-ID').format(Math.round(idrVal));
                    const formattedRate = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(rate);
                    helperSpan.innerHTML = `<span class="badge bg-success-subtle text-success border border-success-subtle mt-1 px-2.5 py-1" style="font-size:0.72rem; font-weight:700;"><i class="bi bi-broadcast me-1"></i>Konversi Live: Rp ${formattedRp} (1 ${cur} = Rp ${formattedRate})</span>`;
                } else {
                    helperSpan.innerHTML = '';
                }
            }
        } else {
            if (helperSpan) helperSpan.innerHTML = '';
        }
    }

    document.getElementById('realisasi_biaya_original')?.addEventListener('input', () => {
        syncAndCalculateValues();
        checkBudgetGuard();
    });
    document.getElementById('currency')?.addEventListener('change', () => {
        syncAndCalculateValues();
        checkBudgetGuard();
    });

    const pIdEl = document.getElementById('project_id');
    if (pIdEl) {
        pIdEl.addEventListener('change', handleProjectAutoFill);
        pIdEl.addEventListener('input', handleProjectAutoFill);
    }

    updateFxBadgeText();
    syncAndCalculateValues();
    handleProjectAutoFill();

    // Loading state on submit
    document.getElementById('formCreate')?.addEventListener('submit', function() {
        const btn = document.getElementById('btnSubmit');
        if(btn) {
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...';
            btn.disabled = true;
        }
    });

    // Real-Time Period Lock Validation (Point 1 Mentor Recommendation)
    function checkPeriodLock() {
        const periodeEl = document.getElementById('periode');
        const tahunEl = document.getElementById('tahun');
        const warningEl = document.getElementById('periodLockWarning');
        const msgEl = document.getElementById('periodLockMessage');
        const btnSubmit = document.getElementById('btnSubmit');

        if (!periodeEl || !tahunEl || !warningEl) return;

        const periode = periodeEl.value;
        const tahun = tahunEl.value;

        if (!periode || !tahun) {
            warningEl.classList.add('d-none');
            if (btnSubmit) {
                btnSubmit.disabled = false;
                btnSubmit.classList.remove('opacity-50');
            }
            return;
        }

        fetch(`{{ route('api.period-locks.check') }}?periode=${encodeURIComponent(periode)}&tahun=${encodeURIComponent(tahun)}`)
            .then(res => res.json())
            .then(data => {
                if (data.is_locked) {
                    if (msgEl) msgEl.textContent = data.message;
                    warningEl.classList.remove('d-none');
                    if (btnSubmit) {
                        btnSubmit.disabled = true;
                        btnSubmit.classList.add('opacity-50');
                    }
                } else {
                    warningEl.classList.add('d-none');
                    if (btnSubmit) {
                        btnSubmit.disabled = false;
                        btnSubmit.classList.remove('opacity-50');
                    }
                }
            })
            .catch(err => console.error("Period lock check error:", err));
    }

    document.getElementById('periode')?.addEventListener('change', checkPeriodLock);
    document.getElementById('tahun')?.addEventListener('input', checkPeriodLock);
    checkPeriodLock();

    // ═════════════════════════════════════════════════════════════════════
    // FITUR KHUSUS ADMIN: MODE SWITCHER (PO FORM VS BIAYA LAINNYA)
    // ═════════════════════════════════════════════════════════════════════
    function setMode(mode, shouldScroll = false) {
        const isPo = (mode === 'po');
        const inputMode = document.getElementById('input_mode');
        if (inputMode) inputMode.value = isPo ? 'po' : 'biaya_lainnya';

        // 1. Sinkronisasi status Switch PO
        const togglePoSection = document.getElementById('togglePoSection');
        const labelPo = document.getElementById('labelStatusPo');
        if (togglePoSection) togglePoSection.checked = isPo;
        if (labelPo) {
            labelPo.textContent = isPo ? 'ON' : 'OFF';
            labelPo.className = isPo ? 'badge bg-success' : 'badge bg-secondary';
        }

        // 2. Sinkronisasi status Switch Biaya Lainnya
        const toggleBlSection = document.getElementById('toggleBiayaLainnyaSection');
        const labelBlSection  = document.getElementById('labelBiayaLainnyaSection');
        if (toggleBlSection) toggleBlSection.checked = !isPo;
        if (labelBlSection) {
            labelBlSection.textContent = !isPo ? 'ON' : 'OFF';
            labelBlSection.className = !isPo ? 'badge bg-success' : 'badge bg-secondary';
        }

        // 3. Kontrol Form PO (Informasi Transaksi & Informasi Keuangan)
        const poWrapper = document.getElementById('sectionPoWrapper');
        const itemBiaya = document.getElementById('item_biaya');
        const periodePo = document.getElementById('periode');
        const tahunPo   = document.getElementById('tahun');
        const finalPo   = document.getElementById('realisasi_biaya_final');

        if (poWrapper) {
            if (isPo) {
                poWrapper.classList.remove('form-disabled-mode');
                poWrapper.querySelectorAll('input:not(#satuan_kerja):not(#sifat), select, textarea').forEach(el => el.disabled = false);
                if (itemBiaya) itemBiaya.required = true;
                if (periodePo) periodePo.required = true;
                if (tahunPo) tahunPo.required = true;
                if (finalPo) finalPo.required = true;
            } else {
                poWrapper.classList.add('form-disabled-mode');
                poWrapper.querySelectorAll('input:not(#satuan_kerja):not(#sifat), select, textarea').forEach(el => el.disabled = true);
                if (itemBiaya) itemBiaya.required = false;
                if (periodePo) periodePo.required = false;
                if (tahunPo) tahunPo.required = false;
                if (finalPo) finalPo.required = false;
            }
        }

        // 4. Kontrol Form Biaya Lainnya (Belanja Dadakan Non-PO)
        const blCard      = document.getElementById('sectionBiayaLainnya');
        const blHeader    = document.getElementById('headerBiayaLainnya');
        const blIcon      = document.getElementById('iconBiayaLainnya');
        const blGlyph     = document.getElementById('glyphBiayaLainnya');
        const blTitle     = document.getElementById('titleBiayaLainnya');
        const blCollapse  = document.getElementById('blCollapseWrapper');
        const blBody      = document.getElementById('blBody');
        const blKeperluan = document.getElementById('keperluan_biaya_lainnya');
        const blPeriode   = document.getElementById('periode_biaya_lainnya');
        const blTahun     = document.getElementById('tahun_biaya_lainnya');
        const blNilai     = document.getElementById('nilai_rp_biaya_lainnya');
        const blVendor    = document.getElementById('vendor_biaya_lainnya');

        if (blCard) {
            if (!isPo) {
                // Biaya Lainnya ON: Animasi buka halus dan sesuaikan gaya aktif
                blCard.style.borderColor = '#CBD5E1';
                blCard.style.boxShadow = '';
                if (blHeader) blHeader.style.background = '#FFFFFF';
                if (blIcon) blIcon.style.background = '#EFF6FF';
                if (blGlyph) blGlyph.style.color = '#2563EB';
                if (blTitle) blTitle.style.color = '#1E293B';

                if (blBody) blBody.classList.remove('d-none');
                if (blCollapse) blCollapse.classList.add('is-open');

                [blKeperluan, blPeriode, blTahun, blNilai, blVendor].forEach(el => {
                    if (el) el.disabled = false;
                });
                if (blKeperluan) blKeperluan.required = true;
                if (blPeriode) blPeriode.required = true;
                if (blTahun) blTahun.required = true;
                if (blNilai) blNilai.required = true;

                // Animasi bergulir halus ke bawah dengan breathing room di bawah topbar
                if (shouldScroll) {
                    setTimeout(() => {
                        const topbarOffset = 85;
                        const cardRect = blCard.getBoundingClientRect();
                        const targetY = cardRect.top + window.pageYOffset - topbarOffset;
                        window.scrollTo({
                            top: targetY,
                            behavior: 'smooth'
                        });

                        // Efek highlight pulse lembut setelah berhenti bergulir
                        blCard.classList.remove('card-pulse-active');
                        void blCard.offsetWidth; // trigger reflow
                        blCard.classList.add('card-pulse-active');

                        setTimeout(() => {
                            if (blKeperluan) blKeperluan.focus({ preventScroll: true });
                        }, 400);
                    }, 100);
                }
            } else {
                // Biaya Lainnya OFF: Animasi tutup halus, abu-abu netral, input tersembunyi
                blCard.style.borderColor = '#E2E8F0';
                blCard.style.boxShadow = 'none';
                blCard.classList.remove('card-pulse-active');
                if (blHeader) blHeader.style.background = '#F8FAFC';
                if (blIcon) blIcon.style.background = '#F1F5F9';
                if (blGlyph) blGlyph.style.color = '#94A3B8';
                if (blTitle) blTitle.style.color = '#64748B';

                if (blCollapse) blCollapse.classList.remove('is-open');
                setTimeout(() => {
                    if (blCollapse && !blCollapse.classList.contains('is-open') && blBody) {
                        blBody.classList.add('d-none');
                    }
                }, 420);

                [blKeperluan, blPeriode, blTahun, blNilai, blVendor].forEach(el => {
                    if (el) {
                        el.disabled = true;
                        el.required = false;
                    }
                });

                // Jika diaktifkan kembali ke PO, gulir halus ke atas ke Informasi Transaksi
                if (shouldScroll) {
                    const poSection = document.getElementById('sectionInformasiTransaksi');
                    if (poSection) {
                        setTimeout(() => {
                            const topbarOffset = 85;
                            const poRect = poSection.getBoundingClientRect();
                            const targetY = poRect.top + window.pageYOffset - topbarOffset;
                            window.scrollTo({
                                top: targetY,
                                behavior: 'smooth'
                            });
                        }, 100);
                    }
                }
            }
        }

        // 5. Kontrol Vendor di Sidebar Kanan
        const vendorContainer = document.getElementById('vendorPoContainer');
        const vendorNotice    = document.getElementById('vendorPoNotice');
        const vendorSelect    = document.getElementById('vendor_select');
        const vendorInput     = document.getElementById('vendor');
        if (vendorContainer && vendorNotice) {
            if (isPo) {
                vendorContainer.classList.remove('d-none');
                vendorNotice.classList.add('d-none');
                if (vendorSelect) vendorSelect.disabled = false;
                if (vendorInput) vendorInput.disabled = false;
            } else {
                vendorContainer.classList.add('d-none');
                vendorNotice.classList.remove('d-none');
                if (vendorSelect) vendorSelect.disabled = true;
                if (vendorInput) vendorInput.disabled = true;
            }
        }

        // 6. Update Tombol Submit (Gaya Standar)
        const btnSubmit = document.getElementById('btnSubmit');
        if (btnSubmit) {
            btnSubmit.innerHTML = '<i class="bi bi-check-circle me-2"></i>Simpan Data Realisasi';
            btnSubmit.style.background = '';
            btnSubmit.disabled = false;
            btnSubmit.classList.remove('opacity-50');
        }
    }

    // Event listeners tombol switch ON/OFF
    window.handleTogglePo = function(isChecked) {
        setMode(isChecked ? 'po' : 'biaya_lainnya', !isChecked);
    };
    window.handleToggleBiayaLainnya = function(isChecked) {
        setMode(isChecked ? 'biaya_lainnya' : 'po', isChecked);
    };

    window.handlePoWrapperClick = function(e) {
        const el = document.getElementById('togglePoSection');
        if (el && e.target !== el) {
            el.checked = !el.checked;
            handleTogglePo(el.checked);
        }
    };
    window.handleBlWrapperClick = function(e) {
        const el = document.getElementById('toggleBiayaLainnyaSection');
        if (el && e.target !== el) {
            el.checked = !el.checked;
            handleToggleBiayaLainnya(el.checked);
        }
    };

    document.getElementById('togglePoSection')?.addEventListener('change', function() {
        handleTogglePo(this.checked);
    });
    document.getElementById('toggleBiayaLainnyaSection')?.addEventListener('change', function() {
        handleToggleBiayaLainnya(this.checked);
    });

    // Format live Rupiah pada input nilai_rp_biaya_lainnya
    const blNilaiEl = document.getElementById('nilai_rp_biaya_lainnya');
    const blNilaiFmt = document.getElementById('blNilaiFormatted');
    if (blNilaiEl) {
        blNilaiEl.addEventListener('input', function() {
            let digits = this.value.replace(/\D/g, '');
            if (digits) {
                let n = parseInt(digits, 10);
                if (blNilaiFmt) blNilaiFmt.textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(n);
            } else {
                if (blNilaiFmt) blNilaiFmt.textContent = '';
            }
        });
        if (blNilaiEl.value) {
            let digits = blNilaiEl.value.replace(/\D/g, '');
            if (digits && blNilaiFmt) blNilaiFmt.textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(parseInt(digits, 10));
        }
    }

    // Inisialisasi Mode saat Halaman Dibuka (tanpa auto-scroll)
    const currentInitMode = "{{ old('input_mode', (old('keperluan_biaya_lainnya') ? 'biaya_lainnya' : 'po')) }}";
    @if(auth()->user()->hasRole('admin'))
        setMode(currentInitMode, false);
    @endif

    // Tooltips
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));
</script>
@endpush

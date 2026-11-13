@extends('layouts.main')

@section('title', 'Detail Prognosa — ' . $projectId)
@section('page-title', 'Detail Monitoring Project')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('prognosa.index') }}" class="text-decoration-none">Monitoring Prognosa</a></li>
    <li class="breadcrumb-item active">{{ $projectId }}</li>
@endsection

@section('content')

{{-- Header Info --}}
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        <div class="row align-items-center g-3">
            <div class="col-md-6">
                <div class="text-muted small mb-1">Project</div>
                <h4 class="fw-bold mb-0">{{ $kontrak ? $kontrak->project_name : $projectId }}</h4>
                @if($kontrak)
                <div class="text-muted small mt-2">
                    <i class="bi bi-person me-1"></i>SM: <strong>{{ $kontrak->service_manager ?? '—' }}</strong>
                    &bull; <i class="bi bi-briefcase me-1"></i>Client: <strong>{{ $kontrak->project_client ?? '—' }}</strong>
                    &bull; <i class="bi bi-calendar me-1"></i>{{ $kontrak->start_date ? date('d/m/Y', strtotime($kontrak->start_date)) : '—' }}
                    — {{ $kontrak->end_date ? date('d/m/Y', strtotime($kontrak->end_date)) : '—' }}
                </div>
                @endif
                <div class="d-flex align-items-center flex-wrap gap-2 mt-2">
                    <form method="GET" action="{{ route('prognosa.show', $projectId) }}" class="d-inline">
                        <select name="tahun" class="form-select form-select-sm rounded-3 shadow-none fw-semibold text-primary border-primary border-opacity-25" onchange="this.form.submit()">
                            @foreach($tahunList as $t)
                                <option value="{{ $t }}" {{ $tahun == $t ? 'selected' : '' }}>Tahun {{ $t }}</option>
                            @endforeach
                        </select>
                    </form>
                    @if(auth()->user()->hasRole(['osm_service_manager', 'admin']))
                    <button class="btn btn-sm btn-primary rounded-3 fw-bold px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#updatePrognosaModalShow">
                        <i class="bi bi-pencil-square me-1"></i> Update Estimasi Prognosa
                    </button>
                    @endif
                </div>
            </div>
            <div class="col-md-6">
                <div class="row g-2 text-center">
                    <div class="col-4">
                        <div class="text-muted small">Budget Kontrak</div>
                        <div class="fw-bold {{ $budget > 0 ? 'text-dark' : 'text-muted' }}">
                            {{ $budget > 0 ? 'Rp ' . number_format($budget, 0, ',', '.') : '—' }}
                        </div>
                        @if(($addendumCount ?? 0) > 0)
                            @php
                                $romanCount = match($addendumCount) {
                                    1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', default => (string)$addendumCount
                                };
                            @endphp
                            <div class="mt-1">
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill px-1.5 py-0.5 fw-bold" 
                                      style="font-size: 0.65rem; cursor: help;"
                                      data-bs-toggle="tooltip" 
                                      data-bs-placement="bottom" 
                                      data-bs-html="true"
                                      title="&lt;div class='text-start p-1' style='font-size:0.72rem;'&gt;&lt;strong class='text-info'&gt;Status Kontrak: Telah Diamandemen&lt;/strong&gt;&lt;br&gt;&bull; Pagu Awal: Rp {{ number_format($paguAwal, 0, ',', '.') }}&lt;br&gt;&bull; Akumulasi: {{ $totalPerubahanPagu >= 0 ? '+' : '' }}Rp {{ number_format($totalPerubahanPagu, 0, ',', '.') }}&lt;br&gt;&bull; Addendum Terakhir: {{ $latestAddendum->addendum_number ?? '-' }}&lt;br&gt;&bull; Tanggal Efektif: {{ $latestAddendum?->effective_date ? date('d/m/Y', strtotime($latestAddendum->effective_date)) : '-' }}&lt;br&gt;&bull; Alasan: {{ Str::limit($latestAddendum->keterangan_alasan ?? '-', 45) }}&lt;/div&gt;">
                                    <i class="bi bi-file-earmark-diff me-0.5"></i>Addendum {{ $romanCount }}
                                </span>
                            </div>
                        @endif
                    </div>
                    <div class="col-4">
                        <div class="text-muted small">Total Realisasi</div>
                        <div class="fw-bold text-success">Rp {{ number_format($totalRealisasi, 0, ',', '.') }}</div>
                    </div>
                    <div class="col-4">
                        <div class="text-muted small">Serapan</div>
                        <div class="fw-bold {{ $serapanPct >= 100 ? 'text-danger' : ($serapanPct >= 85 ? 'text-warning' : 'text-success') }}">
                            {{ $serapanPct }}%
                        </div>
                    </div>
                </div>
                @if($budget > 0)
                <div class="progress mt-2" style="height: 10px; border-radius: 99px;">
                    <div class="progress-bar bg-{{ $serapanPct >= 100 ? 'danger' : ($serapanPct >= 85 ? 'warning' : 'success') }}"
                         style="width: {{ min($serapanPct, 100) }}%; border-radius: 99px;"></div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- PENGINGAT PENYESUAIAN ALOKASI PROGNOSA (RE-BUDGETING PROMPT) --}}
@if(!empty($needsPrognosaAdjustment))
<div class="alert alert-info border-0 rounded-4 shadow-sm mb-4 p-3 d-flex flex-wrap align-items-center justify-content-between gap-3" 
     style="background: linear-gradient(135deg, #EFF6FF 0%, #DBEAFE 100%); border-left: 5px solid #2563EB !important;">
    <div class="d-flex align-items-center gap-3">
        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center flex-shrink-0 shadow-sm" style="width: 42px; height: 42px;">
            <i class="bi bi-lightbulb-fill fs-5"></i>
        </div>
        <div>
            <div class="fw-bold text-dark fs-7">
                <i class="bi bi-info-circle-fill text-primary me-1"></i>Pagu Proyek Mengalami Penambahan Melalui Addendum
            </div>
            <div class="text-secondary small mt-0.5" style="font-size: 0.8rem; line-height: 1.4;">
                Pagu kontrak resmi proyek ini bertambah menjadi <strong>Rp {{ number_format($budget, 0, ',', '.') }}</strong> (+Rp {{ number_format($totalPerubahanPagu, 0, ',', '.') }}). 
                Total estimasi prognosa bulanan saat ini adalah <strong>Rp {{ number_format($totalPrognosa, 0, ',', '.') }}</strong>, sehingga terdapat selisih <strong>Rp {{ number_format($unallocatedPrognosa, 0, ',', '.') }}</strong> yang belum dialokasikan ke jadwal bulan berjalan.
            </div>
        </div>
    </div>
    @if(auth()->user()->hasRole(['osm_service_manager', 'admin']))
    <div class="flex-shrink-0">
        <button class="btn btn-sm btn-primary rounded-pill px-3 py-1.5 fw-bold shadow-sm d-inline-flex align-items-center gap-1.5" 
                data-bs-toggle="modal" data-bs-target="#updatePrognosaModalShow">
            <i class="bi bi-sliders"></i>
            <span>Sesuaikan Alokasi Bulanan</span>
        </button>
    </div>
    @endif
</div>
@endif

{{-- Monthly Comparison Combo Chart --}}
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="fw-bold mb-1 text-dark">
                    <i class="bi bi-graph-up text-primary me-2"></i>Perbandingan: Realisasi (Batang) vs Prognosa (Garis)
                </h5>
                <small class="text-muted">
                    Evaluasi deviasi biaya tahun {{ $tahun }} &bull; Batang hijau adalah realisasi aktual, garis biru adalah target estimasi prognosa.
                </small>
            </div>

            {{-- Mode: Bulanan vs Kumulatif --}}
            <div class="btn-group btn-group-sm rounded-3 border" role="group">
                <button type="button" class="btn btn-outline-primary active fw-semibold px-3" id="btnModeMonthlyShow">
                    Bulanan
                </button>
                <button type="button" class="btn btn-outline-primary fw-semibold px-3" id="btnModeCumulativeShow">
                    Kumulatif YTD
                </button>
            </div>
        </div>

        {{-- Ringkasan KPI Bersih & Lega (Tidak Terpotong) --}}
        @php
            $varProjectRp = $totalRealisasi - $totalPrognosa;
            $varProjectPct = $totalPrognosa > 0 ? round(($varProjectRp / $totalPrognosa) * 100, 1) : 0;
        @endphp
        <div class="d-flex flex-wrap align-items-center gap-2 gap-md-3 mt-3 pt-3 border-top">
            {{-- Realisasi --}}
            <div class="d-flex align-items-center gap-2 bg-success bg-opacity-10 text-success px-3 py-2 rounded-pill">
                <span class="rounded-circle bg-success" style="width: 10px; height: 10px;"></span>
                <span class="small fw-semibold">Realisasi (Batang):</span>
                <strong class="small">Rp {{ number_format($totalRealisasi, 0, ',', '.') }}</strong>
            </div>

            {{-- Prognosa --}}
            <div class="d-flex align-items-center gap-2 bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill">
                <span class="rounded-pill bg-primary" style="width: 14px; height: 4px;"></span>
                <span class="small fw-semibold">Prognosa (Garis):</span>
                <strong class="small">Rp {{ number_format($totalPrognosa, 0, ',', '.') }}</strong>
            </div>

            {{-- Selisih / Gap --}}
            <div class="d-flex align-items-center gap-2 {{ $varProjectRp > 0 ? 'bg-danger bg-opacity-10 text-danger' : 'bg-success bg-opacity-10 text-success' }} px-3 py-2 rounded-pill">
                <i class="bi {{ $varProjectRp > 0 ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill' }}"></i>
                <span class="small fw-semibold">Selisih:</span>
                <strong class="small">
                    {{ $varProjectRp > 0 ? '+' : '' }}Rp {{ number_format($varProjectRp, 0, ',', '.') }}
                    <span class="fw-normal">({{ $varProjectRp > 0 ? 'Over Forecast' : 'Hemat Target' }} {{ abs($varProjectPct) }}%)</span>
                </strong>
            </div>
        </div>
    </div>

    <div class="card-body px-4 pb-4 pt-3">
        <div class="position-relative" style="height: 320px; width: 100%;">
            <canvas id="monthlyChart"></canvas>
        </div>
    </div>
</div>

{{-- ── TABBED NAVIGATION: REALISASI & REKANAN, PROGNOSA, SERTA PENGADAAN & BASTO ── --}}
<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="card-header bg-white border-bottom p-2 px-3">
        <ul class="nav nav-pills gap-1.5" id="projectDetailTabShow" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active rounded-pill fw-semibold py-2 px-3.5 fs-7" id="tab-realisasi-btn" data-bs-toggle="tab" data-bs-target="#pane-realisasi" type="button" role="tab">
                    <i class="bi bi-receipt-cutoff me-1.5 text-success"></i>Detail Realisasi &amp; Rekanan ({{ $allProjectRealisasi->count() }})
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link rounded-pill fw-semibold py-2 px-3.5 fs-7" id="tab-prognosa-btn" data-bs-toggle="tab" data-bs-target="#pane-prognosa" type="button" role="tab">
                    <i class="bi bi-graph-up-arrow me-1.5 text-primary"></i>Rincian Prognosa &amp; Rekonsiliasi ({{ $prognosaRecords->count() }})
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link rounded-pill fw-semibold py-2 px-3.5 fs-7" id="tab-pengadaan-btn" data-bs-toggle="tab" data-bs-target="#pane-pengadaan" type="button" role="tab">
                    <i class="bi bi-cart-check me-1.5 text-info"></i>PO Pengadaan &amp; Dokumen BASTO ({{ $allProjectPOs->count() }} PO &bull; {{ $allProjectBastos->count() }} BASTO)
                </button>
            </li>
        </ul>
    </div>

    <div class="card-body p-4 bg-light bg-opacity-25">
        <div class="tab-content" id="projectDetailTabContent">
            {{-- ───────────────────────────────────────────────────────────── --}}
            {{-- TAB 1: DETAIL REALISASI & REKANAN VENDOR                       --}}
            {{-- ───────────────────────────────────────────────────────────── --}}
            <div class="tab-pane fade show active" id="pane-realisasi" role="tabpanel">
                {{-- A. Ringkasan Belanja per Rekanan Vendor --}}
                <div class="p-3 bg-white rounded-3 border mb-3 shadow-xs">
                    <div class="d-flex align-items-center justify-content-between mb-2.5 flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-circle p-1.5">
                                <i class="bi bi-buildings fs-6"></i>
                            </span>
                            <span class="fw-bold text-dark fs-7">
                                Rekanan Vendor Terlibat &amp; Total Belanja Riil
                            </span>
                            <span class="badge bg-light text-secondary border rounded-pill px-2.5 py-1" style="font-size:0.72rem;">
                                {{ $vendorBreakdown->count() }} Rekanan Terdaftar
                            </span>
                        </div>
                        <small class="text-muted"><i class="bi bi-funnel me-1"></i>Klik nama rekanan untuk menyaring transaksi</small>
                    </div>

                    <div class="d-flex flex-wrap gap-2" id="vendorFilterButtons">
                        <button type="button" class="btn btn-sm btn-dark rounded-pill px-3 py-1 fw-semibold active btn-vendor-filter" data-vendor="all">
                            Semua Rekanan ({{ $allProjectRealisasi->count() }})
                        </button>
                        @foreach($vendorBreakdown as $vb)
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 fw-semibold bg-white btn-vendor-filter shadow-xs" data-vendor="{{ strtolower($vb->vendor) }}">
                            <span class="fw-bold text-dark">{{ $vb->vendor }}</span>:
                            <span class="text-success font-monospace fw-bold ms-1">Rp {{ number_format($vb->total, 0, ',', '.') }}</span>
                            <span class="badge bg-light text-muted border ms-1 rounded-pill">{{ $vb->count }} trx</span>
                        </button>
                        @endforeach
                    </div>
                </div>

                {{-- B. Filter Pencarian & Counter --}}
                <div class="d-flex justify-content-between align-items-center mb-2.5 flex-wrap gap-2">
                    <div class="input-group input-group-sm" style="max-width: 340px;">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" id="realisasiSearchInput" class="form-control border-start-0 ps-0 shadow-none bg-white" placeholder="Ketik item biaya, rekanan vendor, PIC...">
                    </div>
                    <div class="text-secondary small">
                        Menampilkan <strong id="realisasiVisibleCount" class="text-dark">{{ $allProjectRealisasi->count() }}</strong> dari <strong>{{ $allProjectRealisasi->count() }}</strong> transaksi
                    </div>
                </div>

                {{-- C. Tabel Transaksi Realisasi Riil --}}
                <div class="table-responsive bg-white rounded-3 border shadow-xs" style="max-height: 480px;">
                    <table class="table table-hover align-middle mb-0" id="tableRealisasi" style="font-size: 0.8rem;">
                        <thead class="table-light text-uppercase text-secondary fw-bold sticky-top shadow-xs" style="font-size: 0.7rem;">
                            <tr>
                                <th class="ps-3 py-2.5">Item Biaya / Uraian</th>
                                <th>Rekanan / Vendor</th>
                                <th class="text-center">Periode Bulan</th>
                                <th class="text-end">Jumlah Biaya (Rp)</th>
                                <th class="text-center">Status Bayar</th>
                                <th class="pe-3">PIC Penginput</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($allProjectRealisasi as $r)
                            <tr class="realisasi-row" data-vendor="{{ strtolower($r->vendor ?: 'non-vendor') }}" data-search="{{ strtolower($r->item_biaya . ' ' . $r->vendor . ' ' . $r->periode . ' ' . $r->pic) }}">
                                <td class="ps-3">
                                    <div class="fw-bold text-dark">{{ $r->item_biaya ?: 'Biaya Operasional' }}</div>
                                    @if($r->sifat)
                                    <small class="text-muted"><i class="bi bi-tag me-0.5"></i>{{ $r->sifat }}</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $r->vendor ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-light text-muted border' }} px-2.5 py-1 rounded-pill fw-semibold" style="font-size:0.72rem;">
                                        <i class="bi bi-building me-1"></i>{{ $r->vendor ?: 'Non-Vendor / Internal' }}
                                    </span>
                                </td>
                                <td class="text-center font-monospace">
                                    <span class="badge bg-light text-dark border px-2 py-0.5 rounded-pill" style="font-size:0.68rem;">
                                        {{ $r->periode }} {{ $r->tahun }}
                                    </span>
                                </td>
                                <td class="text-end font-monospace fw-bold text-success">
                                    Rp {{ number_format($r->realisasi_biaya_final, 0, ',', '.') }}
                                </td>
                                <td class="text-center">
                                    @if(strtoupper($r->status) === 'PAID')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-0.5 rounded-pill" style="font-size:0.68rem;">
                                            <i class="bi bi-check-circle-fill me-0.5"></i>PAID
                                        </span>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-0.5 rounded-pill" style="font-size:0.68rem;">
                                            {{ $r->status ?: 'UNPAID' }}
                                        </span>
                                    @endif
                                </td>
                                <td class="pe-3">
                                    <span class="badge bg-light text-secondary border px-2 py-0.5 rounded-pill" style="font-size:0.68rem;">
                                        <i class="bi bi-person me-0.5"></i>{{ $r->pic ?: 'SYSTEM' }}
                                    </span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Belum ada data transaksi realisasi untuk tahun {{ $tahun }}.</td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="fw-bold bg-light sticky-bottom shadow-xs">
                            <tr>
                                <td colspan="3" class="ps-3 py-2.5">Total Realisasi Tahun {{ $tahun }}</td>
                                <td class="text-end font-monospace text-success fs-7">Rp {{ number_format($totalRealisasi, 0, ',', '.') }}</td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- ───────────────────────────────────────────────────────────── --}}
            {{-- TAB 2: RINCIAN PROGNOSA & REKONSILIASI PO                      --}}
            {{-- ───────────────────────────────────────────────────────────── --}}
            <div class="tab-pane fade" id="pane-prognosa" role="tabpanel">
                {{-- Tabel Rekonsiliasi & Prognosa Lengkap --}}
                <div class="bg-white rounded-3 border p-3 shadow-xs">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div>
                            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-shield-check text-primary me-2"></i>Sumber Data &amp; Rekonsiliasi Prognosa</h6>
                            <small class="text-muted">Pantau asal proyeksi biaya (input manual Service Manager vs PO Pengadaan Reza) beserta sinkronisasi nilai.</small>
                        </div>
                        @if(isset($availablePOs) && $availablePOs->count() > 0)
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1.5" style="font-size:0.75rem;">
                            <i class="bi bi-cart-check me-1"></i>{{ $availablePOs->count() }} PO Terbit di {{ $tahun }}
                        </span>
                        @endif
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.8rem;">
                            <thead class="table-light text-uppercase text-secondary fw-bold" style="font-size: 0.7rem;">
                                <tr>
                                    <th class="py-2.5 ps-3">Periode</th>
                                    <th>Aktivitas / Rincian</th>
                                    <th class="text-end">Nominal Proyeksi</th>
                                    <th>Sumber Data</th>
                                    <th>Info PO Terkait</th>
                                    <th>Status Rekonsiliasi</th>
                                    <th class="text-center pe-3">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($prognosaRecords as $rec)
                                <tr>
                                    <td class="ps-3 fw-bold text-dark font-monospace">{{ $rec->periode }} {{ $rec->tahun_normalized ?? $rec->tahun_original ?? $tahun }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $rec->activity ?: 'Estimasi Biaya Operasional' }}</div>
                                        @if($rec->keterangan)
                                        <small class="text-muted"><i class="bi bi-info-circle me-1"></i>{{ $rec->keterangan }}</small>
                                        @endif
                                    </td>
                                    <td class="text-end fw-bold text-primary font-monospace">
                                        Rp {{ number_format($rec->prognosa_biaya, 0, ',', '.') }}
                                    </td>
                                    <td>
                                        @if($rec->data_source === 'procurement_po' || $rec->po_id)
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 rounded-pill" style="font-size:0.68rem;">
                                                <i class="bi bi-cart-check me-1"></i>PO Pengadaan (Reza)
                                            </span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1 rounded-pill" style="font-size:0.68rem;">
                                                <i class="bi bi-person-badge me-1"></i>Estimasi SM
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($rec->purchaseOrder)
                                            <div class="fw-semibold text-dark">#{{ $rec->purchaseOrder->po_number }}</div>
                                            <small class="text-muted">
                                                {{ $rec->purchaseOrder->vendor_name ?: 'Vendor' }} &bull; TOP: {{ $rec->purchaseOrder->term_of_payment ? $rec->purchaseOrder->term_of_payment . ' Hari' : '—' }} (Rp {{ number_format($rec->purchaseOrder->po_amount, 0, ',', '.') }})
                                            </small>
                                        @elseif($rec->po_id)
                                            <span class="text-muted">PO #{{ $rec->po_id }}</span>
                                        @else
                                            <span class="text-muted fst-italic">— Tidak ada PO tertaut —</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($rec->is_overridden)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-0.5 rounded-pill" style="font-size:0.68rem;">
                                                <i class="bi bi-check-circle-fill me-1"></i>Telah Direkonsiliasi
                                            </span>
                                        @elseif($rec->data_source === 'procurement_po')
                                            <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-0.5 rounded-pill" style="font-size:0.68rem;">
                                                <i class="bi bi-link-45deg me-1"></i>Sinkron dari PO
                                            </span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary px-2 py-0.5 rounded-pill" style="font-size:0.68rem;">
                                                Estimasi Awal SM
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center pe-3">
                                        @if(auth()->user()->hasRole(['osm_service_manager', 'admin']))
                                            @if($rec->purchaseOrder)
                                                @if(!$rec->is_overridden)
                                                    <form action="{{ route('prognosa.reconcile', $rec->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="action" value="use_po">
                                                        <input type="hidden" name="po_id" value="{{ $rec->purchaseOrder->id }}">
                                                        <button type="submit" class="btn btn-xs btn-outline-primary rounded-pill px-2.5 py-1 fw-semibold shadow-xs" style="font-size:0.72rem;" title="Terapkan nilai aktual PO Reza ke Prognosa">
                                                            <i class="bi bi-arrow-repeat me-1"></i>Pakai Nilai PO
                                                        </button>
                                                    </form>
                                                @else
                                                    <form action="{{ route('prognosa.reconcile', $rec->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="action" value="reset_sm">
                                                        <button type="submit" class="btn btn-xs btn-outline-secondary rounded-pill px-2.5 py-1 fw-semibold" style="font-size:0.72rem;" title="Kembalikan status ke Estimasi SM">
                                                            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset ke SM
                                                        </button>
                                                    </form>
                                                @endif
                                            @elseif(isset($availablePOs) && $availablePOs->where('prognosa_periode', $rec->periode)->count() > 0)
                                                @php
                                                    $matchingPo = $availablePOs->where('prognosa_periode', $rec->periode)->first();
                                                @endphp
                                                <form action="{{ route('prognosa.reconcile', $rec->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="action" value="use_po">
                                                    <input type="hidden" name="po_id" value="{{ $matchingPo->id }}">
                                                    <button type="submit" class="btn btn-xs btn-outline-primary rounded-pill px-2.5 py-1 fw-semibold shadow-xs" style="font-size:0.72rem;" title="Tautkan dan terapkan PO #{{ $matchingPo->po_number }}">
                                                        <i class="bi bi-link me-1"></i>Pakai PO #{{ $matchingPo->po_number }}
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-muted small">—</span>
                                            @endif
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        <i class="bi bi-info-circle me-1"></i>Belum ada data rekaman rincian prognosa untuk tahun {{ $tahun }}.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="fw-bold bg-light">
                                <tr>
                                    <td colspan="2" class="ps-3 py-2">Total Estimasi Prognosa</td>
                                    <td class="text-end text-primary font-monospace fs-7">Rp {{ number_format($totalPrognosa, 0, ',', '.') }}</td>
                                    <td colspan="4"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            {{-- ───────────────────────────────────────────────────────────── --}}
            {{-- TAB 3: PO PENGADAAN & DOKUMEN BASTO                            --}}
            {{-- ───────────────────────────────────────────────────────────── --}}
            <div class="tab-pane fade" id="pane-pengadaan" role="tabpanel">
                {{-- Seksi PO Pengadaan --}}
                <div class="bg-white rounded-3 border p-3 mb-3 shadow-xs">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div>
                            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-cart-check text-primary me-2"></i>Daftar Rekanan Vendor &amp; Surat Pesanan (PO / SPK)</h6>
                            <small class="text-muted">Rincian mitra penyedia barang/jasa resmi yang diterbitkan melalui modul Pengadaan.</small>
                        </div>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1.5" style="font-size:0.75rem;">
                            {{ isset($allProjectPOs) ? $allProjectPOs->count() : 0 }} PO Terdaftar
                        </span>
                    </div>

                    @if(isset($allProjectPOs) && $allProjectPOs->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.8rem;">
                            <thead class="table-light text-uppercase text-secondary fw-bold" style="font-size: 0.7rem;">
                                <tr>
                                    <th class="ps-3 py-2.5">Rekanan Vendor</th>
                                    <th>Nomor PO / SPK</th>
                                    <th>Uraian Pengadaan</th>
                                    <th class="text-end">Nilai (Rp)</th>
                                    <th class="text-center">Termin</th>
                                    <th class="text-center">Periode Target</th>
                                    <th>Order &amp; Due Date</th>
                                    <th class="text-center pe-3">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($allProjectPOs as $po)
                                <tr>
                                    <td class="ps-3 fw-bold text-dark">{{ $po->vendor_name }}</td>
                                    <td class="font-monospace text-primary fw-semibold">{{ $po->po_number }}</td>
                                    <td>{{ $po->po_title }}</td>
                                    <td class="text-end font-monospace fw-bold text-dark">Rp {{ number_format($po->po_amount, 0, ',', '.') }}</td>
                                    <td class="text-center">
                                        <span class="badge {{ strtoupper($po->termin_type) === 'MRC' ? 'bg-info-subtle text-info border' : 'bg-primary-subtle text-primary border' }} px-2 py-0.5 rounded-pill" style="font-size:0.68rem;">
                                            {{ strtoupper($po->termin_type ?? 'OTC') }}
                                        </span>
                                    </td>
                                    <td class="text-center font-monospace">
                                        <span class="badge bg-light text-dark border px-2 py-0.5 rounded-pill" style="font-size:0.68rem;">
                                            {{ $po->prognosa_periode ?: '—' }} {{ $po->prognosa_tahun ?: '' }}
                                        </span>
                                    </td>
                                    <td style="font-size:0.75rem;">
                                        <div><span class="text-muted">Order:</span> {{ $po->order_date ? \Carbon\Carbon::parse($po->order_date)->format('d/m/Y') : '—' }}</div>
                                        <div><span class="text-muted">Due:</span> {{ $po->payment_due_date ? \Carbon\Carbon::parse($po->payment_due_date)->format('d/m/Y') : '—' }}</div>
                                    </td>
                                    <td class="text-center pe-3">
                                        <span class="badge {{ in_array($po->status, ['completed', 'verified']) ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning border border-warning-subtle' }} rounded-pill px-2 py-0.5" style="font-size:0.68rem;">
                                            {{ ucfirst($po->status ?? 'issued') }}
                                        </span>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="alert alert-light border rounded-3 p-3 mb-0 d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-secondary bg-opacity-10 text-secondary p-2 d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:40px; height:40px;">
                            <i class="bi bi-inbox fs-5"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-dark fs-7">Belum Ada Surat Pesanan (PO / SPK) Resmi di Modul Pengadaan</div>
                            <small class="text-muted">Proyek ini belum memiliki dokumen PO yang diterbitkan oleh tim Pengadaan. Transaksi operasional saat ini dicatat langsung pada tab Realisasi.</small>
                        </div>
                    </div>
                    @endif
                </div>

                {{-- Seksi Dokumen BASTO --}}
                <div class="bg-white rounded-3 border p-3 shadow-xs">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div>
                            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-clipboard2-check text-success me-2"></i>Dokumen BASTO &amp; Status Pengawasan QC</h6>
                            <small class="text-muted">Berkas Serah Terima Operasional beserta status verifikasi mutu oleh tim Quality Control (QC).</small>
                        </div>
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1.5" style="font-size:0.75rem;">
                            {{ isset($allProjectBastos) ? $allProjectBastos->count() : 0 }} Dokumen BASTO
                        </span>
                    </div>

                    @if(isset($allProjectBastos) && $allProjectBastos->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.8rem;">
                            <thead class="table-light text-uppercase text-secondary fw-bold" style="font-size: 0.7rem;">
                                <tr>
                                    <th class="ps-3 py-2.5">Nomor BASTO</th>
                                    <th>Supply Chain / Rekanan</th>
                                    <th class="text-end">Nilai BASTO (Rp)</th>
                                    <th class="text-center">Status Mutu (QC)</th>
                                    <th class="text-center">Persetujuan SM</th>
                                    <th class="text-center pe-3">Berkas</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($allProjectBastos as $b)
                                <tr>
                                    <td class="ps-3">
                                        <a href="{{ route('basto.show', $b->id) }}" target="_blank" class="fw-bold text-primary font-monospace text-decoration-none">
                                            {{ $b->basto_number }} <i class="bi bi-box-arrow-up-right small"></i>
                                        </a>
                                        <div class="text-muted" style="font-size:0.7rem;">
                                            Diajukan: {{ $b->submitted_at ? \Carbon\Carbon::parse($b->submitted_at)->format('d/m/Y') : '—' }}
                                        </div>
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-dark">{{ $b->supply_chain ?: '—' }}</span>
                                        @if($b->cost_no)
                                        <div class="text-muted" style="font-size:0.7rem;">SPK: {{ $b->cost_no }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end font-monospace fw-bold text-dark">
                                        {{ $b->cost_value ? 'Rp ' . number_format($b->cost_value, 0, ',', '.') : '—' }}
                                    </td>
                                    <td class="text-center">
                                        @if($b->qc_status === 'verified')
                                            <span class="badge px-2 py-0.5 rounded-pill fw-bold" style="background-color: #dcfce7 !important; color: #166534 !important; border: 1px solid #86efac !important; font-size: 0.68rem;">
                                                <i class="bi bi-patch-check-fill me-0.5"></i>QC PASSED
                                            </span>
                                        @elseif($b->qc_status === 'revision_needed')
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-0.5 rounded-pill fw-bold" style="font-size: 0.68rem;">
                                                Perlu Revisi
                                            </span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary px-2 py-0.5 rounded-pill" style="font-size: 0.68rem;">
                                                Menunggu QC
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge {{ $b->status === 'approved' ? 'bg-success-subtle text-success border border-success-subtle' : ($b->status === 'rejected' ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-primary-subtle text-primary border border-primary-subtle') }} rounded-pill px-2 py-0.5" style="font-size: 0.68rem;">
                                            {{ strtoupper($b->status) }}
                                        </span>
                                    </td>
                                    <td class="text-center pe-3">
                                        @if($b->attachment_file)
                                        <a href="{{ route('basto.attachment', $b->id) }}" target="_blank" class="btn btn-xs btn-outline-danger py-0.5 px-2 rounded-pill fw-semibold" style="font-size: 0.7rem;">
                                            <i class="bi bi-file-earmark-pdf-fill me-0.5"></i>Unduh
                                        </a>
                                        @else
                                        <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="alert alert-light border rounded-3 p-3 mb-0 d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-secondary bg-opacity-10 text-secondary p-2 d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:40px; height:40px;">
                            <i class="bi bi-clipboard2-x fs-5"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-dark fs-7">Belum Ada Dokumen BASTO Terdaftar</div>
                            <small class="text-muted">Belum ada berkas Berita Acara Serah Terima Operasional yang diajukan untuk proyek ini.</small>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<div class="mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <a href="{{ route('prognosa.index') }}?tahun={{ $tahun }}" class="btn btn-outline-secondary rounded-3">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Monitoring
    </a>
    @if(auth()->user()->hasRole(['osm_service_manager', 'admin']))
    <button class="btn btn-primary rounded-3 fw-bold px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#updatePrognosaModalShow">
        <i class="bi bi-pencil-square me-1"></i> Update Estimasi Bulan Berjalan
    </button>
    @endif
</div>

@endsection

@push('modals')
@if(auth()->user()->hasRole(['osm_service_manager', 'admin']))
<div class="modal fade" id="updatePrognosaModalShow" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <form action="{{ route('prognosa.update-monthly') }}" method="POST">
                @csrf
                <input type="hidden" name="project_id" value="{{ $projectId }}">
                <input type="hidden" name="project_name" value="{{ $kontrak ? $kontrak->project_name : $projectId }}">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-graph-up-arrow text-primary me-2"></i>Update Estimasi Prognosa — {{ $projectId }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body py-3">
                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label class="form-label text-secondary small fw-bold">Periode Bulan</label>
                            <select name="periode" class="form-select rounded-3" required>
                                @foreach(['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI','JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER'] as $m)
                                    <option value="{{ $m }}" {{ strtoupper(date('F')) == $m ? 'selected' : '' }}>{{ $m }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-5">
                            <label class="form-label text-secondary small fw-bold">Tahun</label>
                            <input type="number" name="tahun" class="form-control rounded-3" value="{{ $tahun ?? date('Y') }}" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">Nominal Estimasi Prognosa (Rp)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light fw-bold text-secondary">Rp</span>
                            <input type="number" name="prognosa_biaya" class="form-control rounded-end-3" placeholder="Contoh: 150000000" min="0" required>
                        </div>
                        <small class="text-muted">Masukkan nominal rencana biaya yang diproyeksikan untuk bulan tersebut.</small>
                    </div>

                    <div class="mb-2">
                        <label class="form-label text-secondary small fw-bold">Aktivitas / Keterangan (Opsional)</label>
                        <input type="text" name="activity" class="form-control rounded-3" placeholder="Misal: Operasional bulanan & maintenance site">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold rounded-3 px-4 shadow-sm"><i class="bi bi-check2-circle me-1"></i>Simpan Prognosa</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// --- Data Preparation ---
const dataComparison = @json($monthlyComparison);
const labelsMonthlyShow = dataComparison.map(d => d.periode.substring(0, 3) + ' ' + '{{ substr($tahun, -2) }}');
const fullLabelsMonthlyShow = dataComparison.map(d => d.periode);
const prognosaMonthlyShow = dataComparison.map(d => Number(d.prognosa) || 0);
const realisasiMonthlyShow = dataComparison.map(d => Number(d.realisasi) || 0);

// Cumulative series
let cumPShow = 0, cumRShow = 0;
const prognosaCumShow = prognosaMonthlyShow.map(v => (cumPShow += v));
const realisasiCumShow = realisasiMonthlyShow.map(v => (cumRShow += v));

// Helper: Format Rupiah Singkat
function formatShortRupiahShow(val) {
    if (val === 0 || !val) return 'Rp 0';
    const abs = Math.abs(val);
    const sign = val < 0 ? '-' : '';
    if (abs >= 1_000_000_000) {
        const n = (abs / 1_000_000_000).toFixed(1).replace('.0', '').replace('.', ',');
        return sign + 'Rp ' + n + ' M';
    }
    if (abs >= 1_000_000) {
        const n = (abs / 1_000_000).toFixed(1).replace('.0', '').replace('.', ',');
        return sign + 'Rp ' + n + ' Jt';
    }
    if (abs >= 1_000) {
        return sign + 'Rp ' + Math.round(abs / 1_000) + ' Rb';
    }
    return sign + 'Rp ' + abs.toLocaleString('id-ID');
}

let modeShow = 'monthly';

const monthlyCtx = document.getElementById('monthlyChart');
let monthlyChart = null;

if (monthlyCtx) {
    monthlyChart = new Chart(monthlyCtx, {
        type: 'bar',
        data: {
            labels: labelsMonthlyShow,
            datasets: [
                {
                    type: 'line',
                    label: 'Estimasi Prognosa (Garis)',
                    data: [...prognosaMonthlyShow],
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, 0.06)',
                    borderWidth: 2.5,
                    borderDash: [5, 4],
                    pointRadius: 5,
                    pointHoverRadius: 8,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#2563eb',
                    pointBorderWidth: 2.5,
                    fill: true,
                    tension: 0.35,
                    order: 1,
                },
                {
                    type: 'bar',
                    label: 'Realisasi Aktual (Batang)',
                    data: [...realisasiMonthlyShow],
                    backgroundColor: 'rgba(5, 150, 105, 0.85)',
                    borderColor: '#047857',
                    borderWidth: 1.5,
                    borderRadius: 6,
                    borderSkipped: false,
                    maxBarThickness: 38,
                    order: 2,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: {
                    position: 'top',
                    align: 'end',
                    labels: {
                        usePointStyle: true,
                        padding: 16,
                        font: {
                            family: "'Plus Jakarta Sans', sans-serif",
                            size: 12,
                            weight: '600'
                        }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(15, 23, 42, 0.94)',
                    titleColor: '#f8fafc',
                    bodyColor: '#e2e8f0',
                    titleFont: {
                        family: "'Plus Jakarta Sans', sans-serif",
                        size: 13,
                        weight: '700'
                    },
                    bodyFont: {
                        family: "'Plus Jakarta Sans', sans-serif",
                        size: 12
                    },
                    borderColor: 'rgba(148, 163, 184, 0.25)',
                    borderWidth: 1,
                    padding: 12,
                    boxPadding: 6,
                    usePointStyle: true,
                    callbacks: {
                        title: function(items) {
                            if (!items.length) return '';
                            const idx = items[0].dataIndex;
                            const periodName = fullLabelsMonthlyShow[idx] || items[0].label;
                            const prefix = modeShow === 'cumulative' ? 'Akumulasi s.d ' : 'Periode ';
                            return prefix + periodName + ' {{ $tahun }}';
                        },
                        label: function(ctx) {
                            const raw = ctx.raw || 0;
                            return ` ${ctx.dataset.label}: Rp ${raw.toLocaleString('id-ID')}`;
                        },
                        afterBody: function(items) {
                            let pVal = 0, rVal = 0;
                            items.forEach(it => {
                                if (it.datasetIndex === 0) pVal = it.raw || 0;
                                if (it.datasetIndex === 1) rVal = it.raw || 0;
                            });

                            if (pVal === 0 && rVal === 0) {
                                return ['', 'Status: Tidak ada transaksi / rencana'];
                            }

                            const diff = rVal - pVal;
                            const diffStr = (diff >= 0 ? '+' : '-') + 'Rp ' + Math.abs(diff).toLocaleString('id-ID');
                            let evaluation = '';

                            if (pVal === 0) {
                                evaluation = '⚠️ Pengeluaran tanpa estimasi prognosa';
                            } else if (diff > 0) {
                                const pct = Math.round((diff / pVal) * 100);
                                evaluation = `⚠️ Melebihi Prognosa (+${pct}%)`;
                            } else if (diff < 0) {
                                const pct = Math.round((Math.abs(diff) / pVal) * 100);
                                evaluation = `✅ Lebih Hemat (${pct}% di bawah estimasi)`;
                            } else {
                                evaluation = '🎯 Sesuai Estimasi 100%';
                            }

                            return [
                                '───────────────────────',
                                `Selisih (Gap): ${diffStr}`,
                                `Evaluasi: ${evaluation}`
                            ];
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: v => formatShortRupiahShow(v),
                        font: {
                            family: "'Plus Jakarta Sans', sans-serif",
                            size: 11
                        },
                        color: '#64748b'
                    },
                    grid: {
                        color: 'rgba(226, 232, 240, 0.7)',
                        drawBorder: false
                    }
                },
                x: {
                    ticks: {
                        font: {
                            family: "'Plus Jakarta Sans', sans-serif",
                            size: 11,
                            weight: '600'
                        },
                        color: '#475569'
                    },
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
}

const btnModeMonthlyShow = document.getElementById('btnModeMonthlyShow');
const btnModeCumulativeShow = document.getElementById('btnModeCumulativeShow');

if (btnModeMonthlyShow && btnModeCumulativeShow && monthlyChart) {
    btnModeMonthlyShow.addEventListener('click', function() {
        if (modeShow === 'monthly') return;
        modeShow = 'monthly';
        btnModeMonthlyShow.classList.add('active');
        btnModeCumulativeShow.classList.remove('active');
        monthlyChart.data.datasets[0].data = [...prognosaMonthlyShow];
        monthlyChart.data.datasets[1].data = [...realisasiMonthlyShow];
        monthlyChart.update();
    });

    btnModeCumulativeShow.addEventListener('click', function() {
        if (modeShow === 'cumulative') return;
        modeShow = 'cumulative';
        btnModeCumulativeShow.classList.add('active');
        btnModeMonthlyShow.classList.remove('active');
        monthlyChart.data.datasets[0].data = [...prognosaCumShow];
        monthlyChart.data.datasets[1].data = [...realisasiCumShow];
        monthlyChart.update();
    });
}

// Interactive Vendor Filter & Instant Search in Detail Realisasi
const realisasiSearchInput = document.getElementById('realisasiSearchInput');
const vendorFilterBtns = document.querySelectorAll('.btn-vendor-filter');
const realisasiRows = document.querySelectorAll('.realisasi-row');
const realisasiCounter = document.getElementById('realisasiVisibleCount');
let currentVendorFilter = 'all';

function updateRealisasiVisibility() {
    const q = realisasiSearchInput ? realisasiSearchInput.value.toLowerCase().trim() : '';
    let matchCount = 0;

    realisasiRows.forEach(row => {
        const v = row.getAttribute('data-vendor') || '';
        const s = row.getAttribute('data-search') || '';

        const vendorOk = (currentVendorFilter === 'all') || (v === currentVendorFilter);
        const searchOk = !q || s.includes(q);

        if (vendorOk && searchOk) {
            row.style.display = '';
            matchCount++;
        } else {
            row.style.display = 'none';
        }
    });

    if (realisasiCounter) {
        realisasiCounter.textContent = matchCount;
    }
}

if (realisasiSearchInput) {
    realisasiSearchInput.addEventListener('input', updateRealisasiVisibility);
}

vendorFilterBtns.forEach(btn => {
    btn.addEventListener('click', function() {
        vendorFilterBtns.forEach(b => {
            b.classList.remove('btn-dark', 'active');
            b.classList.add('btn-outline-secondary');
        });
        this.classList.remove('btn-outline-secondary');
        this.classList.add('btn-dark', 'active');

        currentVendorFilter = this.getAttribute('data-vendor');
        updateRealisasiVisibility();
    });
});

document.addEventListener('DOMContentLoaded', function () {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>
@endpush

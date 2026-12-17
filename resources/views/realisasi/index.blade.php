@extends('layouts.main')

@section('title', 'Data Realisasi')
@section('page-title', 'Data Realisasi')

@section('breadcrumb')
    <li class="breadcrumb-item active">Data Realisasi</li>
@endsection

@push('styles')
<style>
    .filter-card {
        background: #fff;
        border: 1px solid #F1F5F9;
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 20px;
        box-shadow: 0 1px 4px rgba(0,0,0,0.04);
    }
    .filter-card .filter-title {
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.07em;
        text-transform: uppercase;
        color: #64748B;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .filter-card .form-select,
    .filter-card .form-control {
        font-size: 0.8rem;
        border-color: #E2E8F0;
        border-radius: 6px;
        height: 34px;
        padding-top: 0;
        padding-bottom: 0;
        color: #334155;
    }

    .data-table th {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #64748B;
        background: #F8FAFC;
        border-bottom: 2px solid #E2E8F0 !important;
        padding: 10px 12px;
        white-space: nowrap;
    }
    .data-table td {
        font-size: 0.82rem;
        padding: 9px 12px;
        vertical-align: middle;
        border-bottom: 1px solid #F1F5F9 !important;
        color: #334155;
    }
    .data-table tbody tr:hover { background: #F8FAFC; }

    /* Interactive Project Accordion Cards */
    .project-accordion-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        transition: border-color 0.25s ease, box-shadow 0.25s ease;
        overflow: hidden;
    }
    .project-accordion-card:hover {
        border-color: #CBD5E1;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
    }
    .project-accordion-card.is-open {
        border-color: #93C5FD;
        box-shadow: 0 4px 14px rgba(37, 99, 235, 0.08);
    }
    .project-accordion-header {
        cursor: pointer;
        background: #FFFFFF;
        transition: background-color 0.2s ease;
        user-select: none;
    }
    .project-accordion-header:hover {
        background-color: #F8FAFC;
    }
    .project-accordion-card.is-open .project-accordion-header {
        background-color: #F8FAFC;
        border-bottom: 1px solid #E2E8F0;
    }
    .transition-chevron {
        display: inline-block;
        transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1), color 0.25s ease;
        color: #64748B;
    }
    .project-accordion-card.is-open .transition-chevron {
        transform: rotate(90deg);
        color: #2563EB;
    }

    /* Box Finansial Mandiri (Tidak Pernah Bertabrakan) */
    .project-fin-box {
        background-color: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 8px;
        transition: background-color 0.2s ease, border-color 0.2s ease;
    }
    .project-accordion-card:hover .project-fin-box {
        background-color: #F1F5F9;
        border-color: #CBD5E1;
    }
    .fin-divider {
        height: 24px;
        border-right: 1px solid #CBD5E1;
    }

    /* Smooth Accordion Body Transition (CSS Grid Technique) */
    .project-accordion-collapse {
        display: grid;
        grid-template-rows: 0fr;
        transition: grid-template-rows 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        overflow: hidden;
    }
    .project-accordion-card.is-open .project-accordion-collapse {
        grid-template-rows: 1fr;
    }
    .project-accordion-body {
        min-height: 0;
        overflow: hidden;
        background: #F8FAFC;
        padding: 0 20px;
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.25s ease, padding 0.35s cubic-bezier(0.4, 0, 0.2, 1), visibility 0.35s ease;
    }
    .project-accordion-card.is-open .project-accordion-body {
        padding: 18px 20px;
        opacity: 1;
        visibility: visible;
    }

    .min-w-0 {
        min-width: 0 !important;
    }

    .badge-paid         { background: #D1FAE5; color: #065F46; }
    .badge-unpaid       { background: #FEE2E2; color: #991B1B; }
    .badge-pending      { background: #FEF3C7; color: #92400E; }
    .badge-cancel       { background: #F1F5F9; color: #475569; }
    .badge-proses       { background: #DBEAFE; color: #1E40AF; }
    .badge-popay        { background: #FDF4FF; color: #701A75; }
    .badge-in-progres   { background: #FFF7ED; color: #9A3412; }
    .badge-wait-inv     { background: #ECFEFF; color: #083344; }
    .badge-default      { background: #F1F5F9; color: #475569; }

    .action-btn {
        width: 28px; height: 28px;
        display: inline-flex; align-items: center; justify-content: center;
        border-radius: 6px;
        font-size: 0.8rem;
        border: 1px solid transparent;
        transition: all 0.15s;
        text-decoration: none;
    }
    .action-btn-view  { color: #0284C7; background: #EFF6FF; border-color: #BFDBFE; }
    .action-btn-view:hover  { background: #DBEAFE; color: #1D4ED8; }
    .action-btn-edit  { color: #D97706; background: #FFFBEB; border-color: #FDE68A; }
    .action-btn-edit:hover  { background: #FEF3C7; color: #B45309; }
    .action-btn-delete { color: #DC2626; background: #FEF2F2; border-color: #FECACA; }
    .action-btn-delete:hover { background: #FEE2E2; color: #991B1B; }

    .number-cell { font-variant-numeric: tabular-nums; font-weight: 600; color: #0F172A; text-align: right; white-space: nowrap; }
    .project-id-link { font-family: 'Courier New', monospace; font-size: 0.82rem; font-weight: 700; color: #1D4ED8; }
    .text-truncate-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    /* Quick Filter Pills */
    .quick-filter-pills {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }
    .filter-pill {
        display: inline-flex;
        align-items: center;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 4px 11px;
        border-radius: 20px;
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        color: #475569;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .filter-pill:hover {
        background: #F1F5F9;
        color: #0F172A;
    }
    .filter-pill.active {
        background: #0284C7;
        color: #FFFFFF;
        border-color: #0284C7;
    }
</style>
@endpush

@section('content')

{{-- Top Action Bar: View Mode Switcher, Expand All & Actions --}}
<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    {{-- View Mode Switcher --}}
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <div class="btn-group p-1 bg-light border rounded-3 shadow-xs" role="group">
            <a href="{{ route('realisasi.index', array_merge($filters, ['view_mode' => 'project'])) }}" 
               class="btn btn-sm rounded-2 fw-bold px-3 {{ $viewMode === 'project' ? 'btn-primary shadow-xs' : 'btn-light text-secondary border-0' }}">
                <i class="bi bi-folder2-open me-1.5"></i>Tampilan Per Proyek ({{ $projectRows->count() }} Proyek)
            </a>
            <a href="{{ route('realisasi.index', array_merge($filters, ['view_mode' => 'flat'])) }}" 
               class="btn btn-sm rounded-2 fw-bold px-3 {{ $viewMode === 'flat' ? 'btn-primary shadow-xs' : 'btn-light text-secondary border-0' }}">
                <i class="bi bi-list-ul me-1.5"></i>Semua Transaksi Riil ({{ number_format($totalCount) }} Baris)
            </a>
        </div>
        @if($totalIDR > 0)
            <span style="font-size:0.82rem;" class="ms-1">
                Total: <strong class="text-primary font-monospace">Rp {{ number_format($totalIDR, 0, ',', '.') }}</strong>
            </span>
        @endif
    </div>

    {{-- Actions & Expand All / Density Toggle --}}
    <div class="d-flex gap-2 flex-wrap align-items-center">
        @if($viewMode === 'project')
            <button type="button" class="btn btn-sm btn-outline-primary fw-semibold rounded-3 shadow-xs" id="btnExpandAllProjects" title="Buka seluruh rincian proyek dan rekanan vendor">
                <i class="bi bi-arrows-expand me-1"></i>Buka Semua Proyek
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold rounded-3 shadow-xs" id="btnCollapseAllProjects" title="Tutup seluruh rincian proyek">
                <i class="bi bi-arrows-collapse me-1"></i>Tutup Semua
            </button>
        @else
            <button type="button" class="btn btn-sm btn-light border btn-density-toggle fw-semibold shadow-xs" 
                    style="border-radius:7px; background:#FFFFFF; color:#475569;" 
                    onclick="toggleTableDensity('.data-table')" 
                    title="Beralih antara tampilan baris rapat (compact) atau luas (comfortable)">
                <i class="bi bi-arrows-collapse me-1"></i>Tampilan Rapat
            </button>
        @endif

        @if(auth()->user()->hasAccess('dmo'))
            <a href="{{ route('realisasi.create') }}" class="btn btn-primary btn-sm fw-semibold shadow-xs" style="border-radius:7px;">
                <i class="bi bi-plus-lg me-1"></i>Tambah Data
            </a>
        @endif
        @if(auth()->user()->hasAccess('dmo'))
            <a href="{{ route('realisasi.import.form') }}" class="btn btn-sm fw-semibold shadow-xs" style="border-radius:7px; background:#F0FDF4; color:#15803D; border:1px solid #BBF7D0;">
                <i class="bi bi-upload me-1"></i>Import Excel
            </a>
        @endif
        <a href="{{ route('realisasi.export') }}?{{ http_build_query($filters) }}" class="btn btn-sm fw-semibold shadow-xs" style="border-radius:7px; background:#F8FAFC; color:#475569; border:1px solid #E2E8F0;">
            <i class="bi bi-download me-1"></i>Export
        </a>
    </div>
</div>

{{-- Quick Filter Pills (Ringkas & Paling Sering Digunakan) --}}
<div class="quick-filter-pills mb-2">
    <span class="text-secondary small fw-bold text-uppercase me-1" style="font-size:0.68rem; letter-spacing:0.06em;">
        Pintas:
    </span>
    <a href="{{ route('realisasi.index', ['view_mode' => $viewMode]) }}" 
       class="filter-pill {{ empty(array_filter($filters)) ? 'active' : '' }}">
        Semua Data
    </a>
    <a href="{{ route('realisasi.index', array_merge($filters, ['status' => 'PAID', 'view_mode' => $viewMode])) }}" 
       class="filter-pill {{ ($filters['status'] ?? '') === 'PAID' ? 'active' : '' }}">
        Lunas (PAID)
    </a>
    <a href="{{ route('realisasi.index', array_merge($filters, ['status' => 'POPAY', 'view_mode' => $viewMode])) }}" 
       class="filter-pill {{ ($filters['status'] ?? '') === 'POPAY' ? 'active' : '' }}">
        POPAY
    </a>
    <a href="{{ route('realisasi.index', array_merge($filters, ['basto_status' => 'no_basto', 'view_mode' => $viewMode])) }}" 
       class="filter-pill {{ ($filters['basto_status'] ?? '') === 'no_basto' ? 'active' : '' }}">
        Belum Ada BASTO
    </a>
    <a href="{{ route('realisasi.index', array_merge($filters, ['basto_status' => 'has_basto', 'view_mode' => $viewMode])) }}" 
       class="filter-pill {{ ($filters['basto_status'] ?? '') === 'has_basto' ? 'active' : '' }}">
        Sudah Ada BASTO
    </a>
</div>

{{-- Filter Panel (Desain Simpel 1-Baris & Ramping) --}}
@php
    $hasAdvancedFilters = !empty($filters['project_id']) || !empty($filters['pic']) || !empty($filters['vendor']) || !empty($filters['tahun']) || !empty($filters['item_biaya']);
@endphp
<div class="filter-card py-2.5 px-3 mb-3">
    <form method="GET" action="{{ route('realisasi.index') }}" id="filterForm">
        <input type="hidden" name="view_mode" value="{{ $viewMode }}">
        {{-- Baris Utama (Hanya Filter Penting) --}}
        <div class="row g-2 align-items-center">
            {{-- 1. Pencarian Cepat Semua Kata Kunci --}}
            <div class="col-lg-4 col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0"
                           placeholder="Cari project, vendor, PIC, item biaya..."
                           value="{{ $filters['search'] ?? '' }}">
                </div>
            </div>

            {{-- 2. Periode Bulan --}}
            <div class="col-lg-2 col-md-3 col-sm-6">
                <select name="periode" class="form-select form-select-sm">
                    <option value="">Semua Periode</option>
                    @foreach(['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI','JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER'] as $bln)
                        <option value="{{ $bln }}" {{ ($filters['periode'] ?? '') === $bln ? 'selected' : '' }}>{{ $bln }}</option>
                    @endforeach
                </select>
            </div>

            {{-- 3. Status --}}
            <div class="col-lg-2 col-md-2 col-sm-6">
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    @foreach($statusList as $s)
                        <option value="{{ $s }}" {{ ($filters['status'] ?? '') === $s ? 'selected' : '' }}>{{ $s }}</option>
                    @endforeach
                </select>
            </div>

            {{-- 4. Service Manager --}}
            <div class="col-lg-2 col-md-2 col-sm-6">
                <select name="service_manager" class="form-select form-select-sm">
                    <option value="">Semua SM</option>
                    @foreach($smList as $sm)
                        <option value="{{ $sm }}" {{ ($filters['service_manager'] ?? '') === $sm ? 'selected' : '' }}>{{ $sm }}</option>
                    @endforeach
                </select>
            </div>

            {{-- 5. Tombol Aksi --}}
            <div class="col-lg-2 col-md-12 d-flex align-items-center gap-1.5">
                <button type="submit" class="btn btn-primary btn-sm fw-bold flex-fill rounded-2 d-flex align-items-center justify-content-center gap-1" style="height:34px;">
                    <i class="bi bi-funnel-fill"></i> Filter
                </button>
                <button type="button" class="btn btn-sm rounded-2 px-2.5 border {{ $hasAdvancedFilters ? 'btn-primary-subtle text-primary border-primary' : 'btn-light text-secondary' }}" 
                        data-bs-toggle="collapse" data-bs-target="#advancedFilterCollapse" 
                        aria-expanded="{{ $hasAdvancedFilters ? 'true' : 'false' }}" 
                        style="height:34px;"
                        title="Filter Lanjutan (Project ID, Vendor, PIC, Tahun)">
                    <i class="bi bi-sliders"></i>
                </button>
                @if(array_filter($filters))
                    <a href="{{ route('realisasi.index', ['view_mode' => $viewMode]) }}" class="btn btn-light border btn-sm rounded-2 text-danger px-2.5 d-flex align-items-center justify-content-center" 
                       style="height:34px;" title="Reset Semua Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                @endif
            </div>
        </div>

        {{-- Baris Tambahan (Tersembunyi, Hanya Terbuka Jika Dibutuhkan) --}}
        <div class="collapse {{ $hasAdvancedFilters ? 'show' : '' }} mt-2.5 pt-2.5 border-top" id="advancedFilterCollapse">
            <div class="row g-2 align-items-center">
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <select name="project_id" class="form-select form-select-sm">
                        <option value="">Semua Project ID</option>
                        @foreach($projectIds as $pid)
                            <option value="{{ $pid }}" {{ ($filters['project_id'] ?? '') === $pid ? 'selected' : '' }}>{{ $pid }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <select name="vendor" class="form-select form-select-sm">
                        <option value="">Semua Vendor</option>
                        @foreach($vendorList as $v)
                            <option value="{{ $v }}" {{ ($filters['vendor'] ?? '') === $v ? 'selected' : '' }}>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6">
                    <select name="pic" class="form-select form-select-sm">
                        <option value="">Semua PIC</option>
                        @foreach($picList as $pic)
                            <option value="{{ $pic }}" {{ ($filters['pic'] ?? '') === $pic ? 'selected' : '' }}>{{ $pic }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-3 col-sm-6">
                    <select name="tahun" class="form-select form-select-sm">
                        <option value="">Semua Tahun</option>
                        @foreach($tahunList as $t)
                            <option value="{{ $t }}" {{ ($filters['tahun'] ?? '') == $t ? 'selected' : '' }}>{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-3 col-sm-6">
                    <select name="basto_status" class="form-select form-select-sm">
                        <option value="">Status Dokumen BASTO</option>
                        <option value="has_basto" {{ ($filters['basto_status'] ?? '') === 'has_basto' ? 'selected' : '' }}>Sudah Ada BASTO</option>
                        <option value="no_basto" {{ ($filters['basto_status'] ?? '') === 'no_basto' ? 'selected' : '' }}>Belum Ada BASTO</option>
                    </select>
                </div>
            </div>
        </div>
    </form>
</div>

{{-- ========================================================================= --}}
{{-- VIEW MODE 1: TAMPILAN PER PROYEK (RAPI 85 PROYEK DENGAN ACCORDION)         --}}
{{-- ========================================================================= --}}
@if($viewMode === 'project')
<div class="card border-0 shadow-sm" style="border-radius:12px; overflow:hidden;">
    <div class="card-header bg-white border-bottom py-3 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 rounded-pill fw-bold" style="font-size:0.75rem;">
                <i class="bi bi-folder2-open me-1"></i>{{ $projectRows->count() }} Proyek Terdaftar
            </span>
            <span class="text-muted small">
                • Total Serapan: <strong class="text-primary font-monospace">Rp {{ number_format($totalIDR, 0, ',', '.') }}</strong>
                dari <strong class="text-dark">{{ number_format($totalCount) }}</strong> transaksi riil
            </span>
        </div>
        <div class="text-muted small" style="font-size:0.76rem;">
            <i class="bi bi-info-circle me-1 text-primary"></i>Klik baris proyek untuk membuka rincian transaksi &amp; rekanan vendor.
        </div>
    </div>

    <div class="card-body p-3 bg-light-subtle" style="max-height: 850px; overflow-y: auto;">
        <div class="project-accordion-list" id="projectAccordionList">
            @forelse($projectRows as $pIdx => $pRow)
            @php
                $isOver = $pRow->is_over_budget;
                $isNear = $pRow->is_near_budget;
                $rowId = 'proj-card-' . Str::slug($pRow->project_id);
            @endphp
            {{-- Kartu Dropdown Per Proyek --}}
            <div class="project-accordion-card mb-2.5 {{ $isOver ? 'border-danger-subtle' : '' }}" id="card-{{ $rowId }}">
                {{-- Header Dropdown (Klik untuk Buka/Tutup dengan Animasi Halus) --}}
                <div class="project-accordion-header px-3.5 py-3" title="Klik untuk membuka rincian proyek {{ $pRow->project_id }}">
                    <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap flex-xl-nowrap">
                        {{-- Identitas Proyek: Chevron, No, Project ID, Status, Nama, Klien, SM, Rekanan --}}
                        <div class="d-flex align-items-start gap-2.5 flex-grow-1" style="min-width: 0;">
                            <button type="button" class="btn btn-sm btn-light border p-0 rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mt-0.5 btn-toggle-accordion shadow-none" 
                                    style="width: 28px; height: 28px;" aria-label="Buka Rincian Proyek">
                                <i class="bi bi-chevron-right transition-chevron" style="font-size: 0.75rem;"></i>
                            </button>
                            <div style="min-width: 0;" class="flex-grow-1">
                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                    <span class="text-muted fw-bold" style="font-size: 0.72rem;">#{{ $pIdx + 1 }}</span>
                                    <span class="font-monospace fw-bold text-primary" style="font-size: 0.88rem;">{{ $pRow->project_id }}</span>
                                    @if($pRow->has_basto)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-0.5 rounded-pill" style="font-size: 0.65rem;">
                                            BASTO
                                        </span>
                                    @endif
                                    @if($isOver)
                                        <span class="badge bg-danger text-white rounded-pill px-2 py-0.5" style="font-size: 0.65rem;">
                                            Over Budget
                                        </span>
                                    @elseif($isNear)
                                        <span class="badge bg-warning text-dark rounded-pill px-2 py-0.5" style="font-size: 0.65rem;">
                                            &ge;90% Limit
                                        </span>
                                    @endif
                                </div>
                                {{-- Nama Proyek yang Luwes: line-height pas, text-break, tidak terpotong & tidak menimpa --}}
                                <div class="fw-bold text-dark text-break mb-1" style="font-size: 0.9rem; line-height: 1.35;" title="{{ $pRow->project_name }}">
                                    {{ $pRow->project_name }}
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-wrap text-muted small" style="font-size: 0.75rem;">
                                    @if($pRow->project_client)
                                        <span>Klien: <strong class="text-dark">{{ $pRow->project_client }}</strong></span>
                                        <span>&bull;</span>
                                    @endif
                                    <span>SM: <strong class="text-dark">{{ $pRow->service_manager ?: '—' }}</strong></span>
                                    @if($pRow->rekanan_vendors->count() > 0)
                                        <span>&bull;</span>
                                        <span class="text-truncate" style="max-width: 320px;" title="{{ $pRow->rekanan_vendors->implode(', ') }}">
                                            Rekanan: <strong class="text-secondary">{{ $pRow->rekanan_vendors->implode(', ') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Sisi Kanan: Panel Ringkasan Finansial Mandiri + Aksi --}}
                        <div class="d-flex align-items-center gap-2.5 flex-shrink-0 flex-wrap justify-content-end">
                            {{-- Box Finansial Rapi --}}
                            <div class="project-fin-box px-3 py-1.5 rounded-2 d-flex align-items-center gap-3">
                                <div class="text-start">
                                    <div class="text-muted text-uppercase fw-semibold" style="font-size: 0.62rem; letter-spacing: 0.04em;">Pagu Budget</div>
                                    <div class="font-monospace fw-semibold text-dark" style="font-size: 0.8rem; white-space: nowrap;">
                                        {{ $pRow->budget > 0 ? 'Rp ' . number_format($pRow->budget, 0, ',', '.') : '—' }}
                                    </div>
                                </div>
                                <div class="border-end fin-divider" style="height: 24px;"></div>
                                <div class="text-start">
                                    <div class="text-muted text-uppercase fw-semibold" style="font-size: 0.62rem; letter-spacing: 0.04em;">Realisasi</div>
                                    <div class="font-monospace fw-bold text-success" style="font-size: 0.8rem; white-space: nowrap;">
                                        Rp {{ number_format($pRow->total_realisasi, 0, ',', '.') }}
                                    </div>
                                </div>
                                <div class="border-end fin-divider" style="height: 24px;"></div>
                                <div class="text-start">
                                    <div class="text-muted text-uppercase fw-semibold" style="font-size: 0.62rem; letter-spacing: 0.04em;">Sisa Pagu</div>
                                    <div class="font-monospace fw-bold {{ $pRow->sisa_budget < 0 ? 'text-danger' : 'text-primary' }}" style="font-size: 0.8rem; white-space: nowrap;">
                                        @if($pRow->budget > 0)
                                            {{ $pRow->sisa_budget < 0 ? '-' : '' }}Rp {{ number_format(abs($pRow->sisa_budget), 0, ',', '.') }}
                                        @else
                                            —
                                        @endif
                                    </div>
                                </div>
                                @if($pRow->budget > 0)
                                <div class="border-end fin-divider" style="height: 24px;"></div>
                                <div class="text-start" style="min-width: 80px;">
                                    <div class="d-flex justify-content-between align-items-center mb-0.5" style="font-size: 0.62rem;">
                                        <span class="text-muted">Serapan</span>
                                        <span class="fw-bold {{ $pRow->serapan_pct > 100 ? 'text-danger' : 'text-dark' }}">{{ $pRow->serapan_pct }}%</span>
                                    </div>
                                    <div class="progress" style="height: 4px; background: #E2E8F0; border-radius: 4px; width: 80px;">
                                        <div class="progress-bar {{ $pRow->serapan_pct > 100 ? 'bg-danger' : ($pRow->serapan_pct >= 90 ? 'bg-warning' : 'bg-primary') }}" 
                                             role="progressbar" 
                                             style="width: {{ min($pRow->serapan_pct, 100) }}%;"></div>
                                    </div>
                                </div>
                                @endif
                            </div>

                            {{-- Badges & Tombol Aksi --}}
                            <div class="d-flex align-items-center gap-1.5 flex-shrink-0">
                                <span class="badge {{ $pRow->transaksi_count > 0 ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-light text-muted border' }} px-2.5 py-1 rounded-pill" style="font-size: 0.72rem; white-space: nowrap;">
                                    {{ $pRow->transaksi_count }} Trx
                                </span>
                                @if($pRow->purchase_orders->count() > 0)
                                    <span class="badge bg-light text-secondary border px-2.5 py-1 rounded-pill" style="font-size: 0.72rem; white-space: nowrap;">
                                        {{ $pRow->purchase_orders->count() }} PO
                                    </span>
                                @endif
                                <div class="btn-group btn-group-sm ms-1">
                                    <button type="button" class="btn btn-outline-secondary px-2.5 py-1 btn-quick-detail"
                                            data-project-id="{{ $pRow->project_id }}"
                                            title="Lihat Ringkasan Detail">
                                        <i class="bi bi-eye"></i> Detail
                                    </button>
                                    @if(auth()->user()->hasAccess('dmo'))
                                    <a href="{{ route('realisasi.create', ['project_id' => $pRow->project_id]) }}" 
                                       class="btn btn-outline-primary px-2.5 py-1" title="Input Realisasi Baru untuk Proyek Ini">
                                        <i class="bi bi-plus-lg"></i>
                                    </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Dropdown Body Rincian Proyek (PO, Transaksi, BASTO) dengan Animasi Halus --}}
                <div class="project-accordion-collapse" id="detail-{{ $rowId }}">
                    <div class="project-accordion-body">
                    {{-- Mini Header Proyek --}}
                    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2 p-2.5 bg-white rounded-3 border">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="badge bg-primary px-2.5 py-1 rounded-pill fw-bold" style="font-size:0.75rem;">
                                {{ $pRow->project_id }}
                            </span>
                            <span class="fw-bold text-dark fs-7">{{ $pRow->project_name }}</span>
                            @if($pRow->kontrak && $pRow->kontrak->contract_number)
                                <span class="text-muted small">&bull; No. Kontrak: <strong>{{ $pRow->kontrak->contract_number }}</strong></span>
                            @endif
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            @if(auth()->user()->hasAccess('dmo'))
                                <a href="{{ route('realisasi.create', ['project_id' => $pRow->project_id]) }}" 
                                   class="btn btn-xs btn-primary py-1 px-2.5 rounded-pill fw-semibold shadow-xs" style="font-size:0.75rem;">
                                    <i class="bi bi-plus-circle me-1"></i>Input Realisasi Proyek Ini
                                </a>
                            @endif
                            <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2.5 rounded-pill fw-semibold btn-quick-detail shadow-xs" 
                                    data-project-id="{{ $pRow->project_id }}" style="font-size:0.75rem;">
                                <i class="bi bi-box-arrow-up-right me-1"></i>Detail Lengkap
                            </button>
                        </div>
                    </div>

                    {{-- Seksi A: Rekanan Vendor & Surat Pesanan (PO / SPK) Pengadaan --}}
                    <div class="subtable-wrapper mb-3">
                        <div class="p-2.5 px-3 bg-light border-bottom d-flex justify-content-between align-items-center">
                            <div class="fw-bold text-dark" style="font-size:0.78rem;">
                                Rekanan Vendor &amp; Surat Pesanan (PO / SPK) Pengadaan
                            </div>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill" style="font-size:0.68rem;">
                                {{ $pRow->purchase_orders->count() }} Pengadaan Terdaftar
                            </span>
                        </div>
                        @if($pRow->purchase_orders->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" style="font-size: 0.78rem;">
                                    <thead class="table-light text-uppercase text-secondary" style="font-size: 0.68rem;">
                                        <tr>
                                            <th class="ps-3 py-2">Rekanan Vendor</th>
                                            <th>Nomor PO / SPK</th>
                                            <th>Uraian Pengadaan</th>
                                            <th class="text-end">Nilai Uang (Rp)</th>
                                            <th class="text-center">Termin</th>
                                            <th class="text-center">Periode Target</th>
                                            <th>Tgl Order &amp; Due Date</th>
                                            <th class="text-center pe-3">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($pRow->purchase_orders as $po)
                                        <tr>
                                            <td class="ps-3 fw-bold text-dark">
                                                {{ $po->vendor_name }}
                                            </td>
                                            <td>
                                                <span class="font-monospace fw-semibold text-primary">{{ $po->po_number }}</span>
                                            </td>
                                            <td>
                                                <div class="fw-semibold text-dark text-truncate" style="max-width: 220px;" title="{{ $po->po_title }}">{{ $po->po_title }}</div>
                                                @if($po->description)
                                                    <small class="text-muted d-block text-truncate" style="max-width: 220px;">{{ $po->description }}</small>
                                                @endif
                                            </td>
                                            <td class="text-end font-monospace fw-bold text-dark">
                                                Rp {{ number_format($po->po_amount, 0, ',', '.') }}
                                            </td>
                                            <td class="text-center">
                                                <span class="badge {{ strtoupper($po->termin_type) === 'MRC' ? 'bg-info-subtle text-info border border-info-subtle' : 'bg-primary-subtle text-primary border border-primary-subtle' }} px-2 py-0.5 rounded-pill" style="font-size: 0.66rem;">
                                                    {{ strtoupper($po->termin_type ?? 'OTC') }}
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-light text-dark border px-2 py-0.5 rounded-pill font-monospace" style="font-size: 0.66rem;">
                                                    {{ $po->prognosa_periode ?: '—' }} {{ $po->prognosa_tahun ?: '' }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="small">{{ $po->order_date ? \Carbon\Carbon::parse($po->order_date)->format('d/m/Y') : '—' }}</div>
                                                @if($po->due_date)
                                                    <small class="text-muted">Due: {{ \Carbon\Carbon::parse($po->due_date)->format('d/m/Y') }}</small>
                                                @endif
                                            </td>
                                            <td class="text-center pe-3">
                                                @php
                                                    $poBadge = match(strtolower($po->status ?? '')) {
                                                        'issued'    => 'bg-success-subtle text-success border border-success-subtle',
                                                        'draft'     => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
                                                        'cancelled' => 'bg-danger-subtle text-danger border border-danger-subtle',
                                                        default     => 'bg-light text-dark border',
                                                    };
                                                @endphp
                                                <span class="badge rounded-pill px-2 py-0.5 {{ $poBadge }}" style="font-size: 0.66rem;">
                                                    {{ strtoupper($po->status ?: 'ISSUED') }}
                                                </span>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot class="bg-light fw-bold font-monospace" style="font-size: 0.76rem;">
                                        <tr>
                                            <td colspan="3" class="ps-3 py-2 text-uppercase text-secondary">Total Nilai Pengadaan Terdaftar:</td>
                                            <td class="text-end text-primary">Rp {{ number_format($pRow->purchase_orders->sum('po_amount'), 0, ',', '.') }}</td>
                                            <td colspan="4"></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        @else
                            <div class="p-3 text-center text-muted small">
                                Belum ada Surat Pesanan (PO / SPK) yang terdaftar untuk proyek ini.
                            </div>
                        @endif
                    </div>

                    {{-- Seksi B: Seluruh Transaksi Realisasi Riil Proyek --}}
                    <div class="subtable-wrapper mb-3">
                        <div class="p-2.5 px-3 bg-light border-bottom d-flex justify-content-between align-items-center">
                            <div class="fw-bold text-dark" style="font-size:0.78rem;">
                                Seluruh Transaksi Realisasi Riil Proyek ({{ $pRow->transactions->count() }} Transaksi)
                            </div>
                            <div class="text-end">
                                <span class="small text-muted me-1">Total Realisasi:</span>
                                <strong class="font-monospace text-success">Rp {{ number_format($pRow->total_realisasi, 0, ',', '.') }}</strong>
                            </div>
                        </div>
                        @if($pRow->transactions->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" style="font-size: 0.78rem;">
                                    <thead class="table-light text-uppercase text-secondary" style="font-size: 0.68rem;">
                                        <tr>
                                            <th class="ps-3 py-2" style="width:36px;">#</th>
                                            <th>Item Biaya</th>
                                            <th>Rekanan / Vendor</th>
                                            <th>Satuan Kerja</th>
                                            <th>PIC</th>
                                            <th class="text-center">Periode Bulan</th>
                                            <th class="text-center">Invoice Realisasi</th>
                                            <th class="text-end">Realisasi Final (Rp)</th>
                                            <th class="text-center">Status Bayar</th>
                                            <th>No. SPK / Invoice</th>
                                            <th class="text-center pe-3" style="width:90px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($pRow->transactions as $tIdx => $t)
                                        <tr>
                                            <td class="ps-3 text-muted" style="font-size: 0.72rem;">{{ $tIdx + 1 }}</td>
                                            <td class="fw-semibold text-dark">{{ $t->item_biaya ?: 'Biaya Operasional' }}</td>
                                            <td>
                                                @if($t->vendor)
                                                    <span class="fw-semibold text-dark">{{ $t->vendor }}</span>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td style="font-size:0.72rem;">{{ $t->satuan_kerja ?: '—' }}</td>
                                            <td>
                                                @if($t->pic)
                                                    <span class="badge bg-light text-secondary border px-2 py-0.5 rounded-pill" style="font-size:0.66rem;">
                                                        {{ $t->pic }}
                                                    </span>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td class="text-center font-monospace">
                                                <span class="badge bg-light text-dark border px-2 py-0.5 rounded-pill" style="font-size:0.66rem;">
                                                    {{ $t->periode }} {{ $t->tahun }}
                                                </span>
                                            </td>
                                            <td class="text-center font-monospace">
                                                @if($t->invoice_realisasi)
                                                    <span class="badge bg-light text-dark border px-2 py-0.5 rounded-pill" style="font-size:0.66rem;">
                                                        {{ $t->invoice_realisasi }} {{ $t->invoice_tahun }}
                                                    </span>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td class="text-end font-monospace fw-bold text-success">
                                                Rp {{ number_format($t->realisasi_biaya_final, 0, ',', '.') }}
                                            </td>
                                            <td class="text-center">
                                                @php
                                                    $stBadge = match(strtoupper($t->status ?? '')) {
                                                        'PAID'        => 'badge-paid',
                                                        'UNPAID'      => 'badge-unpaid',
                                                        'PENDING'     => 'badge-pending',
                                                        'CANCEL'      => 'badge-cancel',
                                                        'PROSES'      => 'badge-proses',
                                                        'POPAY'       => 'badge-popay',
                                                        'IN PROGRES'  => 'badge-in-progres',
                                                        'WAIT INV'    => 'badge-wait-inv',
                                                        default       => 'badge-default',
                                                    };
                                                @endphp
                                                <span class="badge rounded-pill px-2 {{ $stBadge }}" style="font-size:0.65rem;font-weight:700;">
                                                    {{ $t->status ?: '—' }}
                                                </span>
                                            </td>
                                            <td style="font-size: 0.72rem;">
                                                @if($t->no_spk) <div><span class="text-muted">SPK:</span> {{ $t->no_spk }}</div> @endif
                                                @if($t->no_invoice) <div><span class="text-muted">INV:</span> {{ $t->no_invoice }}</div> @endif
                                                @if(!$t->no_spk && !$t->no_invoice) <span class="text-muted">—</span> @endif
                                            </td>
                                            <td class="text-center pe-3">
                                                <div class="d-flex justify-content-center gap-1">
                                                    <a href="{{ route('realisasi.show', $t->id) }}" class="action-btn action-btn-view" title="Detail">
                                                        <i class="bi bi-eye-fill"></i>
                                                    </a>
                                                    @if(auth()->user()->hasAccess('dmo'))
                                                        <a href="{{ route('realisasi.edit', $t->id) }}" class="action-btn action-btn-edit" title="Edit">
                                                            <i class="bi bi-pencil-fill"></i>
                                                        </a>
                                                        <form id="del-trx-{{ $t->id }}" action="{{ route('realisasi.destroy', $t->id) }}" method="POST" style="display:inline;">
                                                            @csrf @method('DELETE')
                                                            <button type="button" class="action-btn action-btn-delete" title="Hapus"
                                                                    onclick="confirmDelete('del-trx-{{ $t->id }}', '{{ addslashes($t->project_id) }}')">
                                                                <i class="bi bi-trash-fill"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot class="bg-light fw-bold font-monospace" style="font-size: 0.76rem;">
                                        <tr>
                                            <td colspan="7" class="ps-3 py-2 text-uppercase text-secondary">Total Realisasi Proyek:</td>
                                            <td class="text-end text-success">Rp {{ number_format($pRow->total_realisasi, 0, ',', '.') }}</td>
                                            <td colspan="3"></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        @else
                            <div class="p-3 text-center text-muted small">
                                Belum ada transaksi realisasi yang dicatat untuk proyek ini.
                                @if(auth()->user()->hasAccess('dmo'))
                                    <div class="mt-2">
                                        <a href="{{ route('realisasi.create', ['project_id' => $pRow->project_id]) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                                            <i class="bi bi-plus-circle me-1"></i>Input Transaksi Realisasi Baru
                                        </a>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- Seksi C: Dokumen Fisik BASTO & Status QC --}}
                    <div class="subtable-wrapper">
                        <div class="p-2.5 px-3 bg-light border-bottom d-flex justify-content-between align-items-center">
                            <div class="fw-bold text-dark" style="font-size:0.78rem;">
                                Dokumen BASTO &amp; Status Pengawasan Mutu QC
                            </div>
                            <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill" style="font-size:0.68rem;">
                                {{ $pRow->bastos->count() }} Dokumen BASTO
                            </span>
                        </div>
                        @if($pRow->bastos->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" style="font-size: 0.78rem;">
                                    <thead class="table-light text-uppercase text-secondary" style="font-size: 0.68rem;">
                                        <tr>
                                            <th class="ps-3 py-2">Nomor BASTO</th>
                                            <th>Supply Chain / Rekanan</th>
                                            <th class="text-end">Nilai BASTO (Rp)</th>
                                            <th class="text-center">Status Mutu QC</th>
                                            <th class="text-center">Persetujuan SM</th>
                                            <th class="text-center pe-3">Lampiran Berkas</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($pRow->bastos as $b)
                                        <tr>
                                            <td class="ps-3">
                                                <a href="{{ route('basto.show', $b->id) }}" target="_blank" class="fw-bold text-primary font-monospace text-decoration-none">
                                                    {{ $b->basto_number }} <i class="bi bi-box-arrow-up-right small"></i>
                                                </a>
                                                <div class="text-muted" style="font-size:0.68rem;">
                                                    Diajukan: {{ $b->submitted_at ? \Carbon\Carbon::parse($b->submitted_at)->format('d/m/Y') : '—' }}
                                                </div>
                                            </td>
                                            <td>
                                                <span class="fw-semibold text-dark">{{ $b->supply_chain ?: '—' }}</span>
                                                @if($b->cost_no)
                                                    <div class="text-muted" style="font-size:0.68rem;">SPK: {{ $b->cost_no }}</div>
                                                @endif
                                            </td>
                                            <td class="text-end font-monospace fw-bold text-dark">
                                                {{ $b->cost_value ? 'Rp ' . number_format($b->cost_value, 0, ',', '.') : '—' }}
                                            </td>
                                            <td class="text-center">
                                                @if($b->qc_status === 'verified')
                                                    <span class="badge px-2.5 py-0.5 rounded-pill fw-bold" style="background-color: #dcfce7 !important; color: #166534 !important; border: 1px solid #86efac !important; font-size: 0.66rem;">
                                                        QC PASSED
                                                    </span>
                                                @elseif($b->qc_status === 'revision_needed')
                                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2.5 py-0.5 rounded-pill fw-bold" style="font-size: 0.66rem;">
                                                        Perlu Revisi Mutu
                                                    </span>
                                                @else
                                                    <span class="badge bg-secondary-subtle text-secondary px-2.5 py-0.5 rounded-pill" style="font-size: 0.66rem;">
                                                        Menunggu QC
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <span class="badge {{ $b->status === 'approved' ? 'bg-success-subtle text-success border border-success-subtle' : ($b->status === 'rejected' ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-primary-subtle text-primary border border-primary-subtle') }} rounded-pill px-2 py-0.5" style="font-size: 0.66rem;">
                                                    {{ strtoupper($b->status) }}
                                                </span>
                                            </td>
                                            <td class="text-center pe-3">
                                                @if($b->attachment_file)
                                                    <a href="{{ route('basto.attachment', $b->id) }}" target="_blank" class="btn btn-xs btn-outline-danger py-0.5 px-2 rounded-pill fw-semibold" style="font-size: 0.68rem;">
                                                        <i class="bi bi-file-earmark-pdf-fill me-0.5"></i>Unduh Berkas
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
                            <div class="p-3 text-center text-muted small">
                                Belum ada berkas BASTO fisik yang terdaftar untuk proyek ini.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            </div>
            @empty
            <div class="card border-0 rounded-3 text-center py-5 bg-white shadow-xs">
                <div class="card-body">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-light border p-3 mb-3 shadow-xs" style="width:68px; height:68px;">
                        <i class="bi bi-folder-x text-secondary" style="font-size:2rem; opacity:0.6;"></i>
                    </div>
                    <div class="text-dark fw-bold fs-7 mb-1">Tidak Ada Proyek yang Cocok</div>
                    <div class="text-muted small mb-3" style="max-width:340px; margin:0 auto; font-size:0.8rem;">
                        Tidak ditemukan proyek dengan kriteria filter saat ini. Silakan atur ulang pencarian atau filter Anda.
                    </div>
                    @if(array_filter($filters))
                        <a href="{{ route('realisasi.index', ['view_mode' => 'project']) }}" class="btn btn-outline-primary btn-sm px-3 rounded-pill fw-semibold">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Semua Filter
                        </a>
                    @endif
                </div>
            </div>
            @endforelse
        </div>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- VIEW MODE 2: TAMPILAN SEMUA TRANSAKSI RIIL (FLAT 598 BARIS TRADISIONAL)   --}}
{{-- ========================================================================= --}}
@else
<div class="card border-0 shadow-sm" style="border-radius:12px; overflow:hidden;">
    <div class="card-header bg-white border-bottom py-3 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span style="font-size:0.82rem; color:#64748B;">
            Menampilkan <strong class="text-dark">{{ $realisasi->firstItem() ?? 0 }}–{{ $realisasi->lastItem() ?? 0 }}</strong>
            dari <strong class="text-dark">{{ number_format($totalCount) }}</strong> transaksi
        </span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive" style="max-height: 720px; overflow-y: auto;">
            <table class="table data-table table-sticky-header mb-0">
                <thead>
                    <tr>
                        <th style="width:38px;">#</th>
                        <th class="text-nowrap">
                            <span class="th-content" data-bs-toggle="tooltip" title="Kode unik registrasi proyek (cth: PS-024-00)">
                                Project ID <i class="bi bi-info-circle"></i>
                            </span>
                        </th>
                        <th class="text-nowrap" style="min-width:180px;">Project Name</th>
                        <th class="text-nowrap">
                            <span class="th-content" data-bs-toggle="tooltip" title="Service Manager penanggung jawab portofolio proyek">
                                Service Manager <i class="bi bi-info-circle"></i>
                            </span>
                        </th>
                        <th class="text-nowrap">
                            <span class="th-content" data-bs-toggle="tooltip" title="Rincian pos pengeluaran (Upah, Sewa, Sparepart, dll.)">
                                Item Biaya <i class="bi bi-info-circle"></i>
                            </span>
                        </th>
                        <th class="text-nowrap">
                            <span class="th-content" data-bs-toggle="tooltip" title="Satuan Kerja pemilik anggaran (cth: DMO, OSM)">
                                Satuan Kerja <i class="bi bi-info-circle"></i>
                            </span>
                        </th>
                        <th class="text-nowrap">PIC</th>
                        <th class="text-nowrap">
                            <span class="th-content" data-bs-toggle="tooltip" title="Bulan pencatatan transaksi realisasi biaya">
                                Periode <i class="bi bi-info-circle"></i>
                            </span>
                        </th>
                        <th class="text-nowrap">Tahun</th>
                        <th class="text-nowrap">Invoice Realisasi</th>
                        <th class="text-end text-nowrap">
                            <span class="th-content justify-end" data-bs-toggle="tooltip" title="Nilai pengeluaran aktual yang telah dikonversi ke Rupiah">
                                Realisasi Final (Rp) <i class="bi bi-info-circle"></i>
                            </span>
                        </th>
                        <th class="text-nowrap">
                            <span class="th-content" data-bs-toggle="tooltip" title="Status penagihan: PAID (Lunas), POPAY (PO Payment), PENDING, dll.">
                                Status <i class="bi bi-info-circle"></i>
                            </span>
                        </th>
                        <th class="text-nowrap">Vendor</th>
                        <th class="text-nowrap" style="width:95px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($realisasi as $idx => $r)
                    <tr>
                        <td class="text-muted" style="font-size:0.75rem;">{{ $realisasi->firstItem() + $idx }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                <a href="{{ route('realisasi.show', $r->id) }}" class="project-id-link text-decoration-none fw-bold">
                                    {{ $r->project_id }}
                                </a>

                                {{-- Indikator Status BASTO Proyek --}}
                                @if(in_array($r->project_id, $projectsWithBasto ?? []))
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-1.5 py-0.5 rounded-pill" style="font-size:0.6rem;" title="Dokumen BASTO fisik telah terbit untuk proyek ini">
                                        <i class="bi bi-patch-check-fill me-0.5"></i> BASTO
                                    </span>
                                @elseif(auth()->user()->hasAccess(['dmo', 'osm_qc']))
                                    <a href="{{ route('basto.create', ['project_id' => $r->project_id]) }}" class="badge bg-warning-subtle text-warning border border-warning-subtle px-1.5 py-0.5 rounded-pill text-decoration-none" style="font-size:0.6rem;" title="Belum ada berkas BASTO. Klik untuk buat BASTO!">
                                        <i class="bi bi-plus-circle me-0.5"></i> + BASTO
                                    </a>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-1.5 py-0.5 rounded-pill" style="font-size:0.6rem;" title="Belum ada berkas BASTO terdaftar">
                                        <i class="bi bi-dash-circle me-0.5"></i> Blm BASTO
                                    </span>
                                @endif

                                @php
                                    $pVal = $r->kontrak->project_value ?? 0;
                                    $pReal = $projectTotals[$r->project_id] ?? 0;
                                @endphp
                                @if($pVal > 0)
                                    @if($pReal > $pVal)
                                        <span class="badge bg-danger rounded-pill px-1.5 py-0.5" title="Overbudget: Total realisasi (Rp {{ number_format($pReal, 0, ',', '.') }}) melebihi nilai kontrak (Rp {{ number_format($pVal, 0, ',', '.') }})" style="font-size:0.6rem; cursor:help;">
                                            <i class="bi bi-exclamation-octagon-fill"></i> Over
                                        </span>
                                    @elseif($pReal >= 0.9 * $pVal)
                                        <span class="badge bg-warning text-dark rounded-pill px-1.5 py-0.5" title="Mendekati limit kontrak: {{ round($pReal / $pVal * 100) }}%" style="font-size:0.6rem; cursor:help;">
                                            <i class="bi bi-exclamation-triangle-fill"></i> &ge;90%
                                        </span>
                                    @endif
                                @endif
                            </div>
                        </td>
                        <td style="max-width:200px;">
                            <span class="text-truncate-2" title="{{ $r->project_name }}" style="font-size:0.8rem;">
                                {{ $r->project_name }}
                            </span>
                        </td>
                        <td>
                            @if($r->kontrak && $r->kontrak->service_manager)
                                <span class="badge rounded-pill" style="background:#E0F2FE;color:#0369A1;font-size:0.68rem;font-weight:600;">
                                    {{ $r->kontrak->service_manager }}
                                </span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td style="font-size:0.78rem;">{{ $r->item_biaya ?? '—' }}</td>
                        <td style="font-size:0.78rem;">{{ $r->satuan_kerja ?? '—' }}</td>
                        <td>
                            @if($r->pic)
                                <span class="badge rounded-pill" style="background:#EEF2FF;color:#4338CA;font-size:0.68rem;font-weight:600;">
                                    {{ $r->pic }}
                                </span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge rounded-pill" style="background:#F1F5F9;color:#475569;font-size:0.68rem;font-weight:600;border:1px solid #E2E8F0;">
                                {{ $r->periode ?? '—' }}
                            </span>
                        </td>
                        <td style="font-size:0.78rem; font-weight:600;">{{ $r->tahun ?? '—' }}</td>
                        <td>
                            @if($r->invoice_realisasi)
                                <span class="badge rounded-pill" style="background:#F1F5F9;color:#475569;font-size:0.68rem;font-weight:600;border:1px solid #E2E8F0;">
                                    {{ $r->invoice_realisasi }} {{ $r->invoice_tahun }}
                                </span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="number-cell">
                            @if($r->realisasi_biaya_final)
                                <div class="fw-bold">{{ number_format($r->realisasi_biaya_final, 0, ',', '.') }}</div>
                                @if($r->currency && $r->currency !== 'IDR' && $r->realisasi_biaya_original)
                                    <div class="mt-0.5">
                                        <span class="badge" style="background:#FEF3C7; color:#B45309; font-size:0.65rem; font-weight:700; border:1px solid #FDE68A;">
                                            {{ $r->currency }} {{ number_format($r->realisasi_biaya_original, 2, ',', '.') }}
                                        </span>
                                    </div>
                                @endif
                            @else
                                <span class="text-muted fw-normal">—</span>
                            @endif
                        </td>
                        <td>
                            @php
                                $sc = match(strtoupper($r->status ?? '')) {
                                    'PAID'        => 'badge-paid',
                                    'UNPAID'      => 'badge-unpaid',
                                    'PENDING'     => 'badge-pending',
                                    'CANCEL'      => 'badge-cancel',
                                    'PROSES'      => 'badge-proses',
                                    'POPAY'       => 'badge-popay',
                                    'IN PROGRES'  => 'badge-in-progres',
                                    'WAIT INV'    => 'badge-wait-inv',
                                    default       => 'badge-default',
                                };
                            @endphp
                            <span class="badge rounded-pill px-2 {{ $sc }}" style="font-size:0.65rem;font-weight:700;">
                                {{ $r->status ?? '—' }}
                            </span>
                        </td>
                        <td style="font-size:0.78rem; max-width:120px;">
                            <span class="text-truncate d-block" title="{{ $r->vendor }}">{{ $r->vendor ?? '—' }}</span>
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="{{ route('realisasi.show', $r->id) }}" class="action-btn action-btn-view" title="Detail">
                                    <i class="bi bi-eye-fill"></i>
                                </a>
                                @if(auth()->user()->hasAccess('dmo'))
                                    <a href="{{ route('realisasi.edit', $r->id) }}" class="action-btn action-btn-edit" title="Edit">
                                        <i class="bi bi-pencil-fill"></i>
                                    </a>
                                    <form id="del-{{ $r->id }}" action="{{ route('realisasi.destroy', $r->id) }}" method="POST" style="display:inline;">
                                        @csrf @method('DELETE')
                                        <button type="button" class="action-btn action-btn-delete" title="Hapus"
                                                onclick="confirmDelete('del-{{ $r->id }}', '{{ addslashes($r->project_id) }}')">
                                            <i class="bi bi-trash-fill"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="14" class="text-center py-5">
                            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-light border p-3 mb-3 shadow-xs" style="width:68px; height:68px;">
                                <i class="bi bi-file-earmark-x text-secondary" style="font-size:2rem; opacity:0.6;"></i>
                            </div>
                            <div class="text-dark fw-bold fs-7 mb-1">Tidak Ada Transaksi yang Cocok</div>
                            <div class="text-muted small mb-3" style="max-width:320px; margin:0 auto; font-size:0.8rem;">
                                Tidak ditemukan data realisasi dengan kriteria filter saat ini. Silakan atur ulang filter pencarian Anda.
                            </div>
                            @if(array_filter($filters))
                                <a href="{{ route('realisasi.index') }}" class="btn btn-outline-primary btn-sm px-3 rounded-pill fw-semibold">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Semua Filter
                                </a>
                            @else
                                @if(auth()->user()->hasAccess('dmo'))
                                    <a href="{{ route('realisasi.create') }}" class="btn btn-primary btn-sm px-3 rounded-pill fw-semibold">
                                        <i class="bi bi-plus-lg me-1"></i>Tambah Transaksi Pertama
                                    </a>
                                @endif
                            @endif
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($realisasi->hasPages())
    <div class="card-footer bg-white border-top d-flex align-items-center justify-content-between px-4 py-2" style="border-color:#F1F5F9 !important;">
        <div style="font-size:0.78rem; color:#64748B;">
            Halaman <strong class="text-dark">{{ $realisasi->currentPage() }}</strong> dari <strong class="text-dark">{{ $realisasi->lastPage() }}</strong>
        </div>
        {{ $realisasi->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>
@endif

@endsection

@push('modals')
{{-- Quick Detail Modal for Service Manager, QC, DMO & Admin --}}
<div class="modal fade" id="projectQuickDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden" id="quickDetailModalContent">
            {{-- Loaded via AJAX --}}
        </div>
    </div>
</div>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Accordion Toggle for Individual Project Cards (Animasi Smooth via CSS Grid)
    function toggleProjectAccordion(cardEl) {
        if (!cardEl) return;
        cardEl.classList.toggle('is-open');
    }

    // Attach click to Accordion Headers
    document.querySelectorAll('.project-accordion-header').forEach(header => {
        header.addEventListener('click', function (e) {
            if (e.target.closest('a, button, input, select, form')) return;
            const card = this.closest('.project-accordion-card');
            toggleProjectAccordion(card);
        });
    });

    // Attach click to Toggle Buttons inside cards
    document.querySelectorAll('.btn-toggle-accordion').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            const card = this.closest('.project-accordion-card');
            toggleProjectAccordion(card);
        });
    });

    // 2. Expand All Projects Button
    const btnExpandAll = document.getElementById('btnExpandAllProjects');
    if (btnExpandAll) {
        btnExpandAll.addEventListener('click', function () {
            document.querySelectorAll('.project-accordion-card').forEach(card => card.classList.add('is-open'));
        });
    }

    // 3. Collapse All Projects Button
    const btnCollapseAll = document.getElementById('btnCollapseAllProjects');
    if (btnCollapseAll) {
        btnCollapseAll.addEventListener('click', function () {
            document.querySelectorAll('.project-accordion-card').forEach(card => card.classList.remove('is-open'));
        });
    }

    // 4. Quick Detail Modal AJAX Trigger
    function openQuickDetailModal(projectId) {
        if (!projectId) return;

        const modalEl = document.getElementById('projectQuickDetailModal');
        const contentEl = document.getElementById('quickDetailModalContent');
        if (!modalEl || !contentEl) return;

        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();

        contentEl.innerHTML = `
            <div class="p-5 text-center">
                <div class="spinner-border text-primary" role="status" style="width: 2.5rem; height: 2.5rem;">
                    <span class="visually-hidden">Memuat...</span>
                </div>
                <div class="mt-3 fw-bold text-dark fs-6">Memuat Rincian Proyek ${projectId}...</div>
                <div class="text-muted small">Menghubungkan data rekanan vendor, surat pesanan (PO), transaksi realisasi & BASTO</div>
            </div>
        `;

        fetch(`/prognosa/${encodeURIComponent(projectId)}/quick-detail`)
            .then(res => {
                if (!res.ok) {
                    return res.text().then(text => {
                        throw new Error('Akses ditolak atau gagal memuat detail proyek.');
                    });
                }
                return res.text();
            })
            .then(html => {
                contentEl.innerHTML = html;
            })
            .catch(err => {
                contentEl.innerHTML = `
                    <div class="p-5 text-center">
                        <div class="rounded-circle bg-danger bg-opacity-10 text-danger p-3 d-inline-flex align-items-center justify-content-center mb-3" style="width:60px; height:60px;">
                            <i class="bi bi-exclamation-triangle-fill fs-3"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-1">Gagal Memuat Detail Proyek</h5>
                        <p class="text-muted small mx-auto mb-3" style="max-width: 420px;">${err.message}</p>
                        <button type="button" class="btn btn-secondary rounded-3 px-4 fw-semibold" data-bs-dismiss="modal">Tutup</button>
                    </div>
                `;
            });
    }

    // Direct event listener for all quick detail buttons
    document.querySelectorAll('.btn-quick-detail').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            openQuickDetailModal(this.getAttribute('data-project-id'));
        });
    });

    // Delegated event listener for dynamically added elements
    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('.btn-quick-detail');
        if (!trigger) return;
        e.preventDefault();
        e.stopPropagation();
        openQuickDetailModal(trigger.getAttribute('data-project-id'));
    });
});
</script>
@endpush

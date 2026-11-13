@extends('layouts.main')

@section('title', 'Monitoring Prognosa & Budget Alert')
@section('page-title', 'Monitoring Prognosa & Budget')

@section('breadcrumb')
    <li class="breadcrumb-item active">Monitoring Prognosa</li>
@endsection

@push('styles')
<style>
.chart-scroll-track {
    scrollbar-width: thin;
    scrollbar-color: #cbd5e1 #f8fafc;
    scroll-behavior: smooth;
}
.chart-scroll-track::-webkit-scrollbar {
    height: 8px;
}
.chart-scroll-track::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 9999px;
}
.chart-scroll-track::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 9999px;
    border: 2px solid #f1f5f9;
}
.chart-scroll-track::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
.chart-scroll-track.is-dragging {
    cursor: grabbing !important;
    user-select: none;
    scroll-behavior: auto !important;
}
</style>
@endpush

@section('content')

{{-- Budget Alerts --}}
@if(count($alertProjects) > 0)
<div class="alert alert-warning alert-dismissible fade show no-autodismiss border-0 rounded-4 mb-4 d-flex gap-3" role="alert">
    <div class="flex-shrink-0"><i class="bi bi-exclamation-triangle-fill fs-4 text-warning mt-1"></i></div>
    <div>
        <strong class="d-block mb-1">⚠️ Budget Alert — {{ count($alertProjects) }} project membutuhkan perhatian!</strong>
        <ul class="mb-0 ps-3 small">
            @foreach($alertProjects as $alert)
                <li>{{ $alert }}</li>
            @endforeach
        </ul>
    </div>
    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

{{-- Summary Cards --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body d-flex align-items-center gap-3 py-3">
                <div class="rounded-3 p-3 bg-primary bg-opacity-10">
                    <i class="bi bi-cash-stack fs-4 text-primary"></i>
                </div>
                <div>
                    <div class="fw-bold text-muted small text-uppercase">Total Budget</div>
                    <div class="fs-6 fw-bold lh-1 mt-1">Rp {{ number_format($totalBudget, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body d-flex align-items-center gap-3 py-3">
                <div class="rounded-3 p-3 bg-info bg-opacity-10">
                    <i class="bi bi-graph-up-arrow fs-4 text-info"></i>
                </div>
                <div>
                    <div class="fw-bold text-muted small text-uppercase">Total Prognosa</div>
                    <div class="fs-6 fw-bold lh-1 mt-1">Rp {{ number_format($totalPrognosa, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body d-flex align-items-center gap-3 py-3">
                <div class="rounded-3 p-3 bg-success bg-opacity-10">
                    <i class="bi bi-wallet2 fs-4 text-success"></i>
                </div>
                <div>
                    <div class="fw-bold text-muted small text-uppercase">Total Realisasi</div>
                    <div class="fs-6 fw-bold lh-1 mt-1">Rp {{ number_format($totalRealisasi, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body d-flex align-items-center gap-3 py-3">
                <div class="rounded-3 p-3 {{ $totalVarianceRp > 0 ? 'bg-danger bg-opacity-10' : 'bg-primary bg-opacity-10' }}">
                    <i class="bi {{ $totalVarianceRp > 0 ? 'bi-arrow-up-right text-danger' : 'bi-arrow-down-left text-primary' }} fs-4"></i>
                </div>
                <div>
                    <div class="fw-bold text-muted small text-uppercase">Deviasi Prognosa</div>
                    <div class="fs-6 fw-bold lh-1 mt-1 {{ $totalVarianceRp > 0 ? 'text-danger' : 'text-primary' }}">
                        {{ $totalVarianceRp > 0 ? '+' : '' }}Rp {{ number_format($totalVarianceRp, 0, ',', '.') }}
                        <span class="fs-8 fw-normal">({{ $totalVariancePct }}%)</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body d-flex align-items-center gap-3 py-3">
                <div class="rounded-3 p-3 bg-danger bg-opacity-10">
                    <i class="bi bi-exclamation-octagon fs-4 text-danger"></i>
                </div>
                <div>
                    <div class="fw-bold text-muted small text-uppercase">Over Budget</div>
                    <div class="fs-4 fw-bold lh-1 mt-1 {{ $overBudgetCnt > 0 ? 'text-danger' : 'text-success' }}">{{ $overBudgetCnt }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Filter --}}
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('prognosa.index') }}" class="row g-2 align-items-center">
            <div class="col-sm-2">
                <select name="tahun" class="form-select form-select-sm">
                    @foreach($tahunList as $t)
                        <option value="{{ $t }}" {{ $tahun == $t ? 'selected' : '' }}>Tahun {{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-3">
                <select name="service_manager" class="form-select form-select-sm" {{ $isSM ? 'disabled' : '' }}>
                    <option value="">Semua Service Manager</option>
                    @foreach($smList as $sm)
                        <option value="{{ $sm }}" {{ $service_manager === $sm ? 'selected' : '' }}>{{ $sm }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-3">
                <select name="project_id" class="form-select form-select-sm">
                    <option value="">Semua Project</option>
                    @foreach($projectIds as $pid)
                        <option value="{{ $pid }}" {{ $project_id === $pid ? 'selected' : '' }}>{{ $pid }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-2">
                <button class="btn btn-primary btn-sm w-100" type="submit"><i class="bi bi-funnel me-1"></i>Filter</button>
            </div>
            <div class="col-sm-2">
                <a href="{{ route('prognosa.index') }}" class="btn btn-outline-secondary btn-sm w-100">Reset</a>
            </div>
        </form>
    </div>
</div>

{{-- Multi-Year Timeline Continuous Combo Chart --}}
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="fw-bold mb-1 text-dark">
                    <i class="bi bi-graph-up text-primary me-2"></i>Perbandingan: Realisasi (Batang) vs Prognosa (Garis)
                </h5>
                <small class="text-muted">
                    Timeline multi-tahun kontinu &bull; Tampilan 1 tahun penuh, geser untuk berpindah tahun secara mulus tanpa putus.
                </small>
            </div>

            {{-- Right Controls: Smooth Year Slide Navigation + Mode Toggle --}}
            <div class="d-flex align-items-center flex-wrap gap-2">
                {{-- Smooth Year Slider Control --}}
                <div class="d-flex align-items-center bg-light rounded-3 p-1 border shadow-xs">
                    <button type="button" class="btn btn-sm btn-white text-dark px-2 py-1 border shadow-xs rounded-2" id="btnSlideLeft" title="Geser ke Tahun Sebelumnya">
                        <i class="bi bi-chevron-left fw-bold"></i>
                    </button>
                    <div class="px-3 fw-bold text-dark small" style="min-width: 125px; text-align: center;">
                        <i class="bi bi-calendar3 text-primary me-1"></i>Tahun <span id="chartYearText">{{ $tahun }}</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-white text-dark px-2 py-1 border shadow-xs rounded-2" id="btnSlideRight" title="Geser ke Tahun Berikutnya">
                        <i class="bi bi-chevron-right fw-bold"></i>
                    </button>
                </div>

                {{-- Mode: Bulanan vs Kumulatif Timeline --}}
                <div class="btn-group btn-group-sm rounded-3 border shadow-xs" role="group">
                    <button type="button" class="btn btn-outline-primary active fw-semibold px-3" id="btnModeMonthly">
                        Bulanan
                    </button>
                    <button type="button" class="btn btn-outline-primary fw-semibold px-3" id="btnModeCumulative">
                        Kumulatif Timeline
                    </button>
                </div>
            </div>
        </div>

        {{-- Ringkasan KPI Bersih & Lega (Dinamis Sesuai Tahun yang Sedang Dilihat) --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 gap-md-3 mt-3 pt-3 border-top">
            <div class="d-flex flex-wrap align-items-center gap-2 gap-md-3">
                {{-- Realisasi --}}
                <div class="d-flex align-items-center gap-2 bg-success bg-opacity-10 text-success px-3 py-2 rounded-pill">
                    <span class="rounded-circle bg-success" style="width: 10px; height: 10px;"></span>
                    <span class="small fw-semibold">Realisasi (Tahun <span id="kpiYearRealisasi">{{ $tahun }}</span>):</span>
                    <strong class="small" id="kpiValRealisasi">Rp {{ number_format($totalRealisasi, 0, ',', '.') }}</strong>
                </div>

                {{-- Prognosa --}}
                <div class="d-flex align-items-center gap-2 bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill">
                    <span class="rounded-pill bg-primary" style="width: 14px; height: 4px;"></span>
                    <span class="small fw-semibold">Prognosa (Tahun <span id="kpiYearPrognosa">{{ $tahun }}</span>):</span>
                    <strong class="small" id="kpiValPrognosa">Rp {{ number_format($totalPrognosa, 0, ',', '.') }}</strong>
                </div>

                {{-- Selisih / Gap --}}
                <div class="d-flex align-items-center gap-2 {{ $totalVarianceRp > 0 ? 'bg-danger bg-opacity-10 text-danger' : 'bg-success bg-opacity-10 text-success' }} px-3 py-2 rounded-pill" id="kpiVariancePill">
                    <i class="bi {{ $totalVarianceRp > 0 ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill' }}" id="kpiVarianceIcon"></i>
                    <span class="small fw-semibold">Selisih:</span>
                    <strong class="small" id="kpiValVariance">
                        {{ $totalVarianceRp > 0 ? '+' : '' }}Rp {{ number_format($totalVarianceRp, 0, ',', '.') }}
                        <span class="fw-normal" id="kpiPctVariance">({{ $totalVarianceRp > 0 ? 'Over Forecast' : 'Hemat Target' }} {{ abs($totalVariancePct) }}%)</span>
                    </strong>
                </div>
            </div>

            <div class="d-none d-lg-flex align-items-center gap-2 text-muted small">
                <i class="bi bi-arrows-expand text-primary" style="transform: rotate(45deg);"></i>
                <span class="fst-italic">Tarik / drag grafik untuk berpindah tahun secara mulus</span>
            </div>
        </div>
    </div>

    <div class="card-body px-4 pb-4 pt-3 position-relative">
        {{-- Scroll Track Container with horizontal drag and custom scrollbar --}}
        <div id="chartScrollTrack" class="chart-scroll-track position-relative" style="overflow-x: auto; overflow-y: hidden; cursor: grab; user-select: none; -webkit-overflow-scrolling: touch;">
            <div id="chartInnerCanvasWrapper" style="position: relative; height: 340px; width: calc({{ count($timelineYears) }} * 100%); min-width: calc({{ count($timelineYears) }} * 100%);">
                <canvas id="trendChart"></canvas>
            </div>
        </div>
    </div>
</div>

{{-- Comparison Table & Gap Analysis --}}
<div class="card border-0 shadow-sm rounded-4 overflow-hidden" id="comparisonCardContainer">
    <div class="card-header bg-white border-0 pt-4 px-4 pb-3">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h5 class="fw-bold mb-1"><i class="bi bi-table text-success me-2"></i>Matriks Perbandingan &amp; Analisis Deviasi (Gap Analysis)</h5>
                <small class="text-muted">Perbandingan nilai pagu kontrak, estimasi prognosa, dan deviasi pengeluaran aktual per project</small>
            </div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                {{-- Quick Table Search --}}
                <div class="input-group input-group-sm rounded-3 shadow-none" style="width: 210px;">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="comparisonTableSearch" class="form-control border-start-0" placeholder="Cari project / SM...">
                </div>

                {{-- Rows Per Page Selector --}}
                <select id="comparisonTablePerPage" class="form-select form-select-sm rounded-3" style="width: auto;">
                    <option value="10" selected>10 baris</option>
                    <option value="25">25 baris</option>
                    <option value="50">50 baris</option>
                    <option value="all">Semua</option>
                </select>

                @if(auth()->user()->hasRole(['osm_service_manager', 'admin']))
                <button class="btn btn-sm btn-primary rounded-3 fw-bold px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#updatePrognosaModal">
                    <i class="bi bi-pencil-square me-1"></i> Update Estimasi Prognosa
                </button>
                @endif
                <span class="badge bg-primary bg-opacity-10 text-primary border px-3 py-2"><span id="headerProjectCount">{{ count($comparisonData) }}</span> project</span>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="comparisonTable" style="font-size: 0.82rem;">
            <thead class="table-light text-uppercase text-secondary fw-bold border-bottom" style="font-size: 0.74rem;">
                <tr>
                    <th class="py-3 ps-4">Project</th>
                    <th>PIC / SM</th>
                    <th class="text-end">Budget Kontrak</th>
                    <th class="text-end">Prognosa</th>
                    <th class="text-end">Realisasi</th>
                    <th class="text-end">Deviasi (Gap)</th>
                    <th class="text-end">Sisa Budget</th>
                    <th class="text-center" style="min-width:130px;">Serapan</th>
                    <th class="text-center pe-4">Detail</th>
                </tr>
            </thead>
            <tbody id="comparisonTableBody">
                @forelse($comparisonData as $row)
                @php
                    $barColor = $row['is_over_budget'] ? 'danger' : ($row['is_near_budget'] ? 'warning' : 'success');
                    $pct = min($row['serapan_pct'], 100);
                    $varRp = $row['variance_rp'] ?? 0;
                    $varPct = $row['variance_pct'] ?? 0;
                    $varStatus = $row['variance_status'] ?? 'exact';
                @endphp
                <tr class="comparison-row" data-search="{{ strtolower($row['project_id'] . ' ' . $row['project_name'] . ' ' . $row['service_manager']) }}" style="{{ $row['is_over_budget'] ? 'background-color: rgba(220, 38, 38, 0.05);' : '' }}">
                    <td class="ps-4">
                        <a href="javascript:void(0)" class="fw-semibold text-dark text-decoration-none btn-quick-detail" data-project-id="{{ $row['project_id'] }}" title="Klik untuk melihat rincian proyek & rekanan vendor">
                            {{ $row['project_id'] }} <i class="bi bi-info-circle text-primary small ms-0.5" style="font-size:0.75rem;"></i>
                        </a>
                        <div class="text-muted small text-truncate" style="max-width: 200px;" title="{{ $row['project_name'] }}">{{ $row['project_name'] }}</div>
                    </td>
                    <td>
                        <span class="badge bg-secondary-subtle text-secondary px-2 py-1 rounded-pill" style="font-size: 0.74rem;">
                            <i class="bi bi-person-fill me-1"></i>{{ $row['service_manager'] }}
                        </span>
                    </td>
                    <td class="text-end">
                        @if($row['budget'] > 0)
                            <div class="fw-bold text-dark">Rp {{ number_format($row['budget'], 0, ',', '.') }}</div>
                            @if(($row['addendum_count'] ?? 0) > 0)
                                @php
                                    $romanCount = match($row['addendum_count']) {
                                        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', default => (string)$row['addendum_count']
                                    };
                                    $latest = $row['latest_addendum'];
                                @endphp
                                <div class="mt-0.5">
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill px-1.5 py-0.5 fw-bold" 
                                          style="font-size: 0.65rem; cursor: help;"
                                          data-bs-toggle="tooltip" 
                                          data-bs-placement="top" 
                                          data-bs-html="true"
                                          title="&lt;div class='text-start p-1' style='font-size:0.72rem;'&gt;&lt;strong class='text-info'&gt;Status Kontrak: Telah Diamandemen&lt;/strong&gt;&lt;br&gt;&bull; Pagu Awal: Rp {{ number_format($row['pagu_awal'], 0, ',', '.') }}&lt;br&gt;&bull; Akumulasi: {{ $row['total_perubahan_pagu'] >= 0 ? '+' : '' }}Rp {{ number_format($row['total_perubahan_pagu'], 0, ',', '.') }}&lt;br&gt;&bull; Addendum Terakhir: {{ $latest['number'] ?? '-' }}&lt;br&gt;&bull; Tanggal Efektif: {{ $latest['date'] ?? '-' }}&lt;br&gt;&bull; Alasan: {{ Str::limit($latest['alasan'] ?? '-', 45) }}&lt;/div&gt;">
                                        <i class="bi bi-file-earmark-diff me-0.5"></i>Addendum {{ $romanCount }}
                                    </span>
                                </div>
                            @endif
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="text-end">
                        @if($row['prognosa'] > 0)
                            <a href="javascript:void(0)" class="text-info fw-semibold text-decoration-none btn-quick-detail text-decoration-underline" data-project-id="{{ $row['project_id'] }}" title="Klik untuk rincian estimasi prognosa & rekanan PO">
                                Rp {{ number_format($row['prognosa'], 0, ',', '.') }}
                            </a>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="text-end fw-semibold">
                        <a href="javascript:void(0)" class="text-dark text-decoration-none btn-quick-detail text-decoration-underline" data-project-id="{{ $row['project_id'] }}" title="Klik untuk rincian realisasi & transaksi vendor">
                            Rp {{ number_format($row['realisasi'], 0, ',', '.') }}
                        </a>
                    </td>
                    <td class="text-end">
                        @if($row['prognosa'] > 0)
                            <div class="fw-bold font-monospace {{ $varRp > 0 ? 'text-danger' : ($varRp < 0 ? 'text-success' : 'text-muted') }}" style="font-size:0.8rem;">
                                {{ $varRp > 0 ? '+' : '' }}Rp {{ number_format($varRp, 0, ',', '.') }}
                            </div>
                            <span class="badge {{ $varRp > 0 ? 'bg-danger-subtle text-danger' : ($varRp < 0 ? 'bg-success-subtle text-success' : 'bg-light text-dark') }}" style="font-size: 0.65rem;">
                                {{ $varStatus === 'over' ? '▲ Over Forecast' : ($varStatus === 'under' ? '▼ Under Forecast' : '• Akurat') }} ({{ $varPct }}%)
                            </span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="text-end">
                        @if($row['budget'] > 0)
                            <span class="{{ $row['sisa_budget'] < 0 ? 'text-danger fw-bold' : 'text-success' }}">
                                {{ $row['sisa_budget'] < 0 ? '-' : '' }}Rp {{ number_format(abs($row['sisa_budget']), 0, ',', '.') }}
                            </span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="px-3">
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress flex-grow-1" style="height: 8px; border-radius: 99px;">
                                <div class="progress-bar bg-{{ $barColor }}" style="width: {{ $pct }}%; border-radius: 99px;"></div>
                            </div>
                            <span class="small fw-bold text-{{ $barColor }}" style="min-width: 38px; text-align: right;">{{ $row['serapan_pct'] }}%</span>
                        </div>
                        @if($row['is_over_budget'])
                            <span class="badge border rounded-pill px-2" style="font-size:0.65rem; background-color: rgba(220, 38, 38, 0.1); color: #dc2626; border-color: rgba(220, 38, 38, 0.2) !important;">OVER BUDGET</span>
                        @elseif($row['is_near_budget'])
                            <span class="badge border rounded-pill px-2" style="font-size:0.65rem; background-color: rgba(245, 158, 11, 0.1); color: #d97706; border-color: rgba(245, 158, 11, 0.2) !important;">MENDEKATI LIMIT</span>
                        @endif
                    </td>
                    <td class="text-center pe-4">
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-primary rounded-start-3 px-2 btn-quick-detail"
                                    data-project-id="{{ $row['project_id'] }}"
                                    title="Lihat Detail Proyek & Rekanan Vendor">
                                <i class="bi bi-eye"></i>
                            </button>
                            @if(auth()->user()->hasRole(['osm_service_manager', 'admin']))
                            <button type="button" class="btn btn-outline-info rounded-end-3 px-2 btn-open-prognosa-modal"
                                    data-project-id="{{ $row['project_id'] }}"
                                    data-project-name="{{ $row['project_name'] }}"
                                    title="Update Estimasi Prognosa Bulanan">
                                <i class="bi bi-pencil-fill"></i>
                            </button>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-5 text-muted">
                        <i class="bi bi-bar-chart-line fs-2 d-block mb-2"></i>
                        Belum ada data prognosa untuk filter ini.
                    </td>
                </tr>
                @endforelse
                <tr id="comparisonSearchNoResult" style="display: none;">
                    <td colspan="9" class="text-center py-5 text-muted">
                        <i class="bi bi-search fs-2 d-block mb-2 text-secondary opacity-50"></i>
                        Tidak ada project yang cocok dengan kata kunci pencarian.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Card Footer Pagination --}}
    @if(count($comparisonData) > 0)
    <div class="card-footer bg-white border-top py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="text-muted small">
            Menampilkan <span id="pagStart" class="fw-bold text-dark">1</span> - <span id="pagEnd" class="fw-bold text-dark">10</span> dari <span id="pagTotal" class="fw-bold text-dark">{{ count($comparisonData) }}</span> project
        </div>

        <nav aria-label="Navigasi Halaman Project">
            <ul class="pagination pagination-sm mb-0 gap-1" id="comparisonPagination">
                <li class="page-item" id="btnPagePrev">
                    <button class="page-link rounded-3 px-3 fw-semibold" type="button" aria-label="Previous">
                        <i class="bi bi-chevron-left me-1"></i>Previous
                    </button>
                </li>
                <li id="paginationNumbersContainer" class="d-flex gap-1">
                    {{-- Dynamically injected page numbers: 1, 2, 3... --}}
                </li>
                <li class="page-item" id="btnPageNext">
                    <button class="page-link rounded-3 px-3 fw-semibold" type="button" aria-label="Next">
                        Next<i class="bi bi-chevron-right ms-1"></i>
                    </button>
                </li>
            </ul>
        </nav>
    </div>
    @endif
</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// --- Data Preparation: Multi-Year Continuous Timeline ---
const timelineData = @json($timelineTrend);

const labelsTimeline = timelineData.map(d => d.short_label);
const fullLabelsTimeline = timelineData.map(d => d.full_label);
const prognosaTimeline = timelineData.map(d => Number(d.prognosa) || 0);
const realisasiTimeline = timelineData.map(d => Number(d.realisasi) || 0);

// Cumulative series across multi-year timeline
let cumP = 0, cumR = 0;
const prognosaCum = prognosaTimeline.map(v => (cumP += v));
const realisasiCum = realisasiTimeline.map(v => (cumR += v));

// Helper: Format Rupiah Singkat (Sumbu Y & Tooltip)
function formatShortRupiah(val) {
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

let currentMode = 'monthly';

// --- Combo Chart Initialization: Bar (Realisasi) & Line (Prognosa) Kontinu ---
const trendCtx = document.getElementById('trendChart');
let trendChart = null;

if (trendCtx) {
    trendChart = new Chart(trendCtx, {
        type: 'bar',
        data: {
            labels: labelsTimeline,
            datasets: [
                {
                    type: 'line',
                    label: 'Estimasi Prognosa (Garis)',
                    data: [...prognosaTimeline],
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, 0.08)',
                    borderWidth: 2.5,
                    borderDash: [5, 4],
                    pointRadius: 4.5,
                    pointHoverRadius: 7,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#2563eb',
                    pointBorderWidth: 2,
                    fill: true,
                    tension: 0.3,
                    spanGaps: true,
                    order: 1,
                },
                {
                    type: 'bar',
                    label: 'Realisasi Aktual (Batang)',
                    data: [...realisasiTimeline],
                    backgroundColor: function(context) {
                        const idx = context.dataIndex;
                        const item = timelineData[idx];
                        if (item && item.is_active_year) {
                            return 'rgba(5, 150, 105, 0.88)';
                        }
                        return 'rgba(16, 185, 129, 0.55)';
                    },
                    borderColor: '#047857',
                    borderWidth: 1.5,
                    borderRadius: 6,
                    borderSkipped: false,
                    maxBarThickness: 34,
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
                            const item = timelineData[idx];
                            const prefix = currentMode === 'cumulative' ? 'Akumulasi s.d ' : 'Periode ';
                            return prefix + (item ? item.full_label : items[0].label);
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
                                return ['', 'Status: Tidak ada pengeluaran / estimasi'];
                            }

                            const diff = rVal - pVal;
                            const diffStr = (diff >= 0 ? '+' : '-') + 'Rp ' + Math.abs(diff).toLocaleString('id-ID');
                            let evaluation = '';

                            if (pVal === 0) {
                                evaluation = '⚠️ Pengeluaran tanpa estimasi prognosa';
                            } else if (rVal === 0) {
                                evaluation = 'ℹ️ Estimasi rencana (belum ada realisasi)';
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
                        callback: v => formatShortRupiah(v),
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
                        callback: function(val, index) {
                            return labelsTimeline[index];
                        },
                        font: function(context) {
                            const idx = context.index;
                            const isJan = timelineData[idx] && timelineData[idx].periode === 'JANUARI';
                            return {
                                family: "'Plus Jakarta Sans', sans-serif",
                                size: isJan ? 12 : 11,
                                weight: isJan ? '700' : '600'
                            };
                        },
                        color: function(context) {
                            const idx = context.index;
                            const item = timelineData[idx];
                            if (item && item.periode === 'JANUARI') {
                                return '#1d4ed8';
                            }
                            return '#64748b';
                        }
                    },
                    grid: {
                        display: true,
                        color: function(context) {
                            const idx = context.index;
                            const item = timelineData[idx];
                            if (item && item.periode === 'JANUARI') {
                                return 'rgba(37, 99, 235, 0.28)';
                            }
                            return 'rgba(241, 245, 249, 0.6)';
                        },
                        lineWidth: function(context) {
                            const idx = context.index;
                            const item = timelineData[idx];
                            return (item && item.periode === 'JANUARI') ? 2 : 1;
                        }
                    }
                }
            }
        }
    });
}

// Mode Buttons Event Listeners (Bulanan vs Kumulatif Timeline)
const btnModeMonthly = document.getElementById('btnModeMonthly');
const btnModeCumulative = document.getElementById('btnModeCumulative');

if (btnModeMonthly && btnModeCumulative && trendChart) {
    btnModeMonthly.addEventListener('click', function() {
        if (currentMode === 'monthly') return;
        currentMode = 'monthly';
        btnModeMonthly.classList.add('active');
        btnModeCumulative.classList.remove('active');
        trendChart.data.datasets[0].data = [...prognosaTimeline];
        trendChart.data.datasets[1].data = [...realisasiTimeline];
        trendChart.update();
    });

    btnModeCumulative.addEventListener('click', function() {
        if (currentMode === 'cumulative') return;
        currentMode = 'cumulative';
        btnModeCumulative.classList.add('active');
        btnModeMonthly.classList.remove('active');
        trendChart.data.datasets[0].data = [...prognosaCum];
        trendChart.data.datasets[1].data = [...realisasiCum];
        trendChart.update();
    });
}

// Interactive Horizontal Drag-to-Scroll & Year Slide Controls
(function setupChartInteractivity() {
    const scrollTrack = document.getElementById('chartScrollTrack');
    if (!scrollTrack) return;

    const timelineYears = @json($timelineYears);
    const activeYear = {{ $tahun }};
    const btnSlideLeft = document.getElementById('btnSlideLeft');
    const btnSlideRight = document.getElementById('btnSlideRight');
    const chartYearText = document.getElementById('chartYearText');

    function getTrackWidth() {
        return scrollTrack.clientWidth || 1;
    }

    function updateActiveYearUI(year) {
        if (chartYearText) chartYearText.textContent = year;

        const currentIdx = timelineYears.indexOf(Number(year));
        if (btnSlideLeft) {
            btnSlideLeft.disabled = (currentIdx <= 0);
            btnSlideLeft.style.opacity = (currentIdx <= 0) ? '0.35' : '1';
            btnSlideLeft.style.cursor = (currentIdx <= 0) ? 'not-allowed' : 'pointer';
        }
        if (btnSlideRight) {
            btnSlideRight.disabled = (currentIdx >= timelineYears.length - 1);
            btnSlideRight.style.opacity = (currentIdx >= timelineYears.length - 1) ? '0.35' : '1';
            btnSlideRight.style.cursor = (currentIdx >= timelineYears.length - 1) ? 'not-allowed' : 'pointer';
        }

        // Update KPI badges dynamically to match the viewed year
        const yearItems = timelineData.filter(d => Number(d.year) === Number(year));
        if (yearItems.length) {
            const yR = yearItems.reduce((acc, d) => acc + (Number(d.realisasi) || 0), 0);
            const yP = yearItems.reduce((acc, d) => acc + (Number(d.prognosa) || 0), 0);
            const yDiff = yR - yP;
            const yPct = yP > 0 ? Math.round((yDiff / yP) * 100 * 10) / 10 : 0;

            const kpiYR = document.getElementById('kpiYearRealisasi');
            const kpiYP = document.getElementById('kpiYearPrognosa');
            const kpiVR = document.getElementById('kpiValRealisasi');
            const kpiVP = document.getElementById('kpiValPrognosa');
            const kpiVDiff = document.getElementById('kpiValVariance');
            const kpiPill = document.getElementById('kpiVariancePill');
            const kpiIcon = document.getElementById('kpiVarianceIcon');

            if (kpiYR) kpiYR.textContent = year;
            if (kpiYP) kpiYP.textContent = year;
            if (kpiVR) kpiVR.textContent = 'Rp ' + Math.round(yR).toLocaleString('id-ID');
            if (kpiVP) kpiVP.textContent = 'Rp ' + Math.round(yP).toLocaleString('id-ID');

            if (kpiVDiff) {
                const sign = yDiff > 0 ? '+' : '';
                const statusText = yDiff > 0 ? 'Over Forecast' : 'Hemat Target';
                kpiVDiff.innerHTML = `${sign}Rp ${Math.abs(Math.round(yDiff)).toLocaleString('id-ID')} <span class="fw-normal">(${statusText} ${Math.abs(yPct)}%)</span>`;
            }

            if (kpiPill && kpiIcon) {
                if (yDiff > 0) {
                    kpiPill.className = 'd-flex align-items-center gap-2 bg-danger bg-opacity-10 text-danger px-3 py-2 rounded-pill';
                    kpiIcon.className = 'bi bi-exclamation-circle-fill';
                } else {
                    kpiPill.className = 'd-flex align-items-center gap-2 bg-success bg-opacity-10 text-success px-3 py-2 rounded-pill';
                    kpiIcon.className = 'bi bi-check-circle-fill';
                }
            }
        }
    }

    function scrollToYear(targetYear, smooth = true) {
        const yearIdx = timelineYears.indexOf(Number(targetYear));
        if (yearIdx === -1) return;
        const trackW = getTrackWidth();
        const targetScroll = yearIdx * trackW;

        scrollTrack.scrollTo({
            left: targetScroll,
            behavior: smooth ? 'smooth' : 'auto'
        });
        updateActiveYearUI(targetYear);
    }

    // Slide buttons: slide exactly 1 full year smoothly
    if (btnSlideLeft) {
        btnSlideLeft.addEventListener('click', function() {
            const trackW = getTrackWidth();
            const currentIdx = Math.round(scrollTrack.scrollLeft / trackW);
            const targetIdx = Math.max(0, currentIdx - 1);
            scrollToYear(timelineYears[targetIdx], true);
        });
    }

    if (btnSlideRight) {
        btnSlideRight.addEventListener('click', function() {
            const trackW = getTrackWidth();
            const currentIdx = Math.round(scrollTrack.scrollLeft / trackW);
            const targetIdx = Math.min(timelineYears.length - 1, currentIdx + 1);
            scrollToYear(timelineYears[targetIdx], true);
        });
    }

    // Mouse drag scrolling with automatic 1-year snapping on release
    let isDown = false;
    let startX = 0;
    let scrollLeftStart = 0;
    let hasDragged = false;

    scrollTrack.addEventListener('mousedown', function(e) {
        if (e.button !== 0) return;
        isDown = true;
        hasDragged = false;
        scrollTrack.classList.add('is-dragging');
        startX = e.pageX - scrollTrack.offsetLeft;
        scrollLeftStart = scrollTrack.scrollLeft;
    });

    window.addEventListener('mouseup', function() {
        if (!isDown) return;
        isDown = false;
        scrollTrack.classList.remove('is-dragging');
        if (hasDragged) {
            // Snap cleanly to nearest full year
            const trackW = getTrackWidth();
            const nearestIdx = Math.round(scrollTrack.scrollLeft / trackW);
            const boundedIdx = Math.max(0, Math.min(timelineYears.length - 1, nearestIdx));
            scrollToYear(timelineYears[boundedIdx], true);
        }
    });

    scrollTrack.addEventListener('mousemove', function(e) {
        if (!isDown) return;
        e.preventDefault();
        const x = e.pageX - scrollTrack.offsetLeft;
        const walk = (x - startX) * 1.2;
        if (Math.abs(x - startX) > 6) {
            hasDragged = true;
        }
        scrollTrack.scrollLeft = scrollLeftStart - walk;
    });

    // Touchpad / touch scroll snapping debounce
    let scrollSnapTimer = null;
    scrollTrack.addEventListener('scroll', function() {
        if (isDown) return;
        clearTimeout(scrollSnapTimer);
        scrollSnapTimer = setTimeout(function() {
            const trackW = getTrackWidth();
            const currentIdx = Math.round(scrollTrack.scrollLeft / trackW);
            const boundedIdx = Math.max(0, Math.min(timelineYears.length - 1, currentIdx));
            if (timelineYears[boundedIdx]) {
                updateActiveYearUI(timelineYears[boundedIdx]);
            }
        }, 120);
    });

    // Auto-align on window resize
    window.addEventListener('resize', function() {
        const currentYear = chartYearText ? Number(chartYearText.textContent) : activeYear;
        scrollToYear(currentYear, false);
    });

    // Auto-focus on active year on page load
    setTimeout(function() {
        scrollToYear(activeYear, false);
    }, 150);
})();

// --- Comparison Table Client-Side Pagination & Live Search ---
(function() {
    const tableBody = document.getElementById('comparisonTableBody');
    if (!tableBody) return;

    const rows = Array.from(tableBody.querySelectorAll('.comparison-row'));
    if (!rows.length) return;

    const searchInput = document.getElementById('comparisonTableSearch');
    const perPageSelect = document.getElementById('comparisonTablePerPage');
    const pagStartEl = document.getElementById('pagStart');
    const pagEndEl = document.getElementById('pagEnd');
    const pagTotalEl = document.getElementById('pagTotal');
    const btnPrev = document.getElementById('btnPagePrev');
    const btnNext = document.getElementById('btnPageNext');
    const numbersContainer = document.getElementById('paginationNumbersContainer');
    const noResultRow = document.getElementById('comparisonSearchNoResult');
    const cardContainer = document.getElementById('comparisonCardContainer');

    let currentPage = 1;
    let perPage = 10;
    let filteredRows = [...rows];

    function renderPagination() {
        const totalItems = filteredRows.length;
        const effectivePerPage = perPage === 'all' ? (totalItems || 1) : parseInt(perPage, 10);
        const totalPages = Math.max(1, Math.ceil(totalItems / effectivePerPage));

        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        const startIndex = (currentPage - 1) * effectivePerPage;
        const endIndex = perPage === 'all' ? totalItems : Math.min(startIndex + effectivePerPage, totalItems);

        // Hide all rows initially
        rows.forEach(r => r.style.display = 'none');

        // Show matching rows for current page
        if (totalItems > 0) {
            if (noResultRow) noResultRow.style.display = 'none';
            for (let i = startIndex; i < endIndex; i++) {
                if (filteredRows[i]) filteredRows[i].style.display = '';
            }
        } else {
            if (noResultRow) noResultRow.style.display = '';
        }

        // Update Counter
        if (pagStartEl) pagStartEl.textContent = totalItems === 0 ? 0 : (startIndex + 1);
        if (pagEndEl) pagEndEl.textContent = endIndex;
        if (pagTotalEl) pagTotalEl.textContent = totalItems;

        // Update Prev / Next Buttons
        if (btnPrev) {
            if (currentPage <= 1 || totalItems === 0) {
                btnPrev.classList.add('disabled');
            } else {
                btnPrev.classList.remove('disabled');
            }
        }

        if (btnNext) {
            if (currentPage >= totalPages || totalItems === 0) {
                btnNext.classList.add('disabled');
            } else {
                btnNext.classList.remove('disabled');
            }
        }

        // Render Page Numbers
        if (numbersContainer) {
            numbersContainer.innerHTML = '';
            if (totalPages <= 1) return;

            let startPage = Math.max(1, currentPage - 2);
            let endPage = Math.min(totalPages, currentPage + 2);

            if (currentPage <= 3) {
                endPage = Math.min(totalPages, 5);
            }
            if (currentPage >= totalPages - 2) {
                startPage = Math.max(1, totalPages - 4);
            }

            if (startPage > 1) {
                addPageBtn(1);
                if (startPage > 2) addEllipsis();
            }

            for (let p = startPage; p <= endPage; p++) {
                addPageBtn(p);
            }

            if (endPage < totalPages) {
                if (endPage < totalPages - 1) addEllipsis();
                addPageBtn(totalPages);
            }
        }
    }

    function addPageBtn(pageNum) {
        const li = document.createElement('li');
        li.className = 'page-item' + (pageNum === currentPage ? ' active' : '');
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'page-link rounded-3 px-3 fw-semibold';
        btn.textContent = pageNum;
        btn.addEventListener('click', function() {
            currentPage = pageNum;
            renderPagination();
            scrollToTable();
        });
        li.appendChild(btn);
        numbersContainer.appendChild(li);
    }

    function addEllipsis() {
        const li = document.createElement('li');
        li.className = 'page-item disabled';
        li.innerHTML = '<span class="page-link rounded-3 border-0 px-2 text-muted">…</span>';
        numbersContainer.appendChild(li);
    }

    function scrollToTable() {
        if (cardContainer) {
            const rect = cardContainer.getBoundingClientRect();
            if (rect.top < 0) {
                cardContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }
    }

    function applySearch() {
        const term = (searchInput ? searchInput.value : '').toLowerCase().trim();
        if (!term) {
            filteredRows = [...rows];
        } else {
            filteredRows = rows.filter(r => {
                const searchData = r.dataset.search || '';
                return searchData.includes(term);
            });
        }
        currentPage = 1;
        renderPagination();
    }

    // Event Listeners
    if (btnPrev) {
        btnPrev.querySelector('button').addEventListener('click', function() {
            if (currentPage > 1) {
                currentPage--;
                renderPagination();
                scrollToTable();
            }
        });
    }

    if (btnNext) {
        btnNext.querySelector('button').addEventListener('click', function() {
            const effectivePerPage = perPage === 'all' ? filteredRows.length : parseInt(perPage, 10);
            const totalPages = Math.ceil(filteredRows.length / effectivePerPage);
            if (currentPage < totalPages) {
                currentPage++;
                renderPagination();
                scrollToTable();
            }
        });
    }

    if (perPageSelect) {
        perPageSelect.addEventListener('change', function() {
            perPage = this.value;
            currentPage = 1;
            renderPagination();
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', applySearch);
    }

    // Initial render
    renderPagination();
})();

// Event listener for opening modal with prefilled project
document.querySelectorAll('.btn-open-prognosa-modal').forEach(btn => {
    btn.addEventListener('click', function() {
        const pid = this.dataset.projectId;
        const pname = this.dataset.projectName;
        const select = document.getElementById('modal_project_id');
        if (select) {
            select.value = pid;
        }
        const nameInput = document.getElementById('modal_project_name');
        if (nameInput) {
            nameInput.value = pname;
        }
        const modalEl = document.getElementById('updatePrognosaModal');
        if (modalEl) {
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();
        }
    });
});

// Event listener for opening Quick Detail Modal (SM & QC & others)
document.addEventListener('click', function(e) {
    const trigger = e.target.closest('.btn-quick-detail');
    if (!trigger) return;
    e.preventDefault();

    const projectId = trigger.getAttribute('data-project-id');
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

    fetch(`/prognosa/${encodeURIComponent(projectId)}/quick-detail?tahun={{ $tahun }}`)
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
});

document.addEventListener('DOMContentLoaded', function () {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>
@endpush

@push('modals')
{{-- Quick Detail Modal for Service Manager, QC, & Admins --}}
<div class="modal fade" id="projectQuickDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden" id="quickDetailModalContent">
            {{-- Loaded via AJAX --}}
        </div>
    </div>
</div>

@if(auth()->user()->hasRole(['osm_service_manager', 'admin']))
<div class="modal fade" id="updatePrognosaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <form action="{{ route('prognosa.update-monthly') }}" method="POST">
                @csrf
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-graph-up-arrow text-primary me-2"></i>Update Estimasi Prognosa Bulanan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body py-3">
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">Project</label>
                        <select name="project_id" id="modal_project_id" class="form-select rounded-3" required>
                            @foreach($comparisonData as $row)
                                <option value="{{ $row['project_id'] }}" data-name="{{ $row['project_name'] }}">
                                    {{ $row['project_id'] }} - {{ Str::limit($row['project_name'], 35) }}
                                </option>
                            @endforeach
                        </select>
                        <input type="hidden" name="project_name" id="modal_project_name" value="">
                    </div>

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
                        <small class="text-muted">Masukkan nominal perkiraan biaya yang direncanakan untuk bulan tersebut.</small>
                    </div>

                    <div class="mb-2">
                        <label class="form-label text-secondary small fw-bold">Aktivitas / Keterangan (Opsional)</label>
                        <input type="text" name="activity" class="form-control rounded-3" placeholder="Misal: Biaya bulanan operasional & maintenance">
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

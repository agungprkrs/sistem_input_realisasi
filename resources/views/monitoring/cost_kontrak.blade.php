@extends('layouts.main')

@section('title', 'Monitoring Cost Kontrak (Cost vs Realisasi)')

@push('styles')
<style>
    /* ==========================================================================
       1. CORE STYLING FOR A4 PRINT & SCREEN PREVIEW (IDENTICAL RENDERING)
       ========================================================================== */
    .printable-report-card {
        background: #ffffff;
        color: #0f172a;
        font-family: 'Plus Jakarta Sans', Arial, sans-serif;
        box-sizing: border-box;
    }

    /* Kop Dokumen Resmi PGNCOM */
    .corp-print-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 2px solid #0a2540;
        padding-bottom: 6px;
        margin-bottom: 10px;
    }

    .corp-logo-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .corp-logo-img {
        height: 36px;
        width: auto;
        object-fit: contain;
    }

    .corp-name {
        font-size: 11pt;
        font-weight: 800;
        color: #0a2540;
        letter-spacing: -0.01em;
        line-height: 1.1;
    }

    .corp-sub {
        font-size: 6.8pt;
        color: #475569;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        margin-top: 1px;
    }

    .doc-title-block {
        text-align: right;
    }

    .doc-main-title {
        font-size: 10.5pt;
        font-weight: 800;
        color: #0284c7;
        text-transform: uppercase;
        letter-spacing: 0.02em;
        margin: 0;
        line-height: 1.1;
    }

    .doc-ref-number {
        font-size: 6.8pt;
        color: #64748b;
        font-family: 'JetBrains Mono', monospace;
        margin-top: 2px;
    }

    /* Metadata Parameter Filter Strip */
    .meta-param-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 4px 8px;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 5px;
        padding: 5px 8px;
        margin-bottom: 8px;
        font-size: 6.8pt;
    }

    .meta-param-item strong {
        color: #475569;
        text-transform: uppercase;
        font-size: 6.2pt;
        display: block;
        margin-bottom: 1px;
    }

    .meta-param-item span {
        color: #0f172a;
        font-weight: 700;
    }

    /* Formal 4-Metrics KPI Summary Box */
    .print-summary-box {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        border: 1px solid #0f172a;
        border-radius: 5px;
        margin-bottom: 10px;
        overflow: hidden;
        background: #ffffff;
    }

    .print-summary-cell {
        padding: 4px 6px;
        border-right: 1px solid #cbd5e1;
    }

    .print-summary-cell:last-child {
        border-right: none;
    }

    .print-summary-label {
        font-size: 6.2pt;
        text-transform: uppercase;
        font-weight: 700;
        color: #64748b;
        letter-spacing: 0.02em;
    }

    .print-summary-value {
        font-family: 'JetBrains Mono', monospace;
        font-size: 9.5pt;
        font-weight: 800;
        color: #0f172a;
        margin-top: 1px;
        line-height: 1.1;
    }

    .print-summary-sub {
        font-size: 6.2pt;
        color: #475569;
        font-weight: 600;
        margin-top: 1px;
    }

    /* Formal Table Styling */
    .table-print-formal {
        width: 100% !important;
        border-collapse: collapse !important;
        font-size: 6.8pt !important;
        margin-bottom: 10px;
    }

    .table-print-formal th {
        background-color: #0a2540 !important;
        color: #ffffff !important;
        border: 1px solid #0a2540 !important;
        padding: 4px 4px !important;
        font-weight: 800 !important;
        text-transform: uppercase;
        font-size: 6.3pt !important;
        letter-spacing: 0.02em;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .table-print-formal td {
        border: 1px solid #94a3b8 !important;
        padding: 3px 4px !important;
        vertical-align: middle;
        color: #0f172a !important;
    }

    .table-print-formal tr:nth-child(even) td {
        background-color: #f8fafc !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* Status Tags */
    .status-print-tag {
        font-weight: 800;
        font-size: 5.8pt;
        padding: 1px 4px;
        border-radius: 3px;
        display: inline-block;
        text-align: center;
        letter-spacing: 0.02em;
    }

    .status-print-safe {
        color: #065f46;
        background: #d1fae5 !important;
        border: 1px solid #6ee7b7;
    }

    .status-print-warning {
        color: #92400e;
        background: #fef3c7 !important;
        border: 1px solid #fcd34d;
    }

    .status-print-critical {
        color: #991b1b;
        background: #fee2e2 !important;
        border: 1px solid #fca5a5;
    }

    /* 3-Column Formal Signature Section */
    .print-signature-section {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        margin-top: 12px;
        page-break-inside: avoid;
        break-inside: avoid;
    }

    .sig-block {
        text-align: center;
        border: 1px solid #e2e8f0;
        border-radius: 5px;
        padding: 5px 8px 6px 8px;
        background: #fafafa;
    }

    .sig-title {
        font-size: 6.5pt;
        font-weight: 700;
        text-transform: uppercase;
        color: #475569;
        margin-bottom: 34px;
    }

    .sig-name {
        font-size: 7.5pt;
        font-weight: 800;
        color: #0f172a;
        text-decoration: underline;
        margin-bottom: 1px;
    }

    .sig-role {
        font-size: 6.2pt;
        color: #64748b;
        font-weight: 600;
    }

    /* Formal Footer Notice */
    .print-footer-notice {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-top: 1px solid #cbd5e1;
        padding-top: 4px;
        margin-top: 10px;
        font-size: 6.2pt;
        color: #64748b;
    }

    /* ==========================================================================
       2. BROWSER PRINT (@MEDIA PRINT) SPECIFIC RULES
       ========================================================================== */
    @media print {
        @page {
            size: A4 portrait;
            margin: 8mm 8mm 8mm 8mm;
        }

        html, body {
            background: #ffffff !important;
            color: #0f172a !important;
            font-size: 7.5pt !important;
            line-height: 1.2 !important;
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            overflow: visible !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .d-print-none,
        .screen-only-view,
        .sidebar,
        .topbar,
        .btn,
        .filter-card,
        .card-header,
        .navbar,
        #sidebarToggle,
        .modal,
        .alert,
        .pagination-container {
            display: none !important;
        }

        .main-content,
        .page-entrance,
        .container-fluid {
            padding: 0 !important;
            margin: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
        }

        .printable-report-card {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            border: none !important;
            box-shadow: none !important;
            background: transparent !important;
        }

        .table-print-formal {
            page-break-inside: auto;
        }

        .table-print-formal thead {
            display: table-header-group !important;
        }

        .table-print-formal tr {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }

        .print-signature-section {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }
    }

    /* ==========================================================================
       3. ON-SCREEN PRATINJAU DOKUMEN CETAK A4 (?print=1)
       ========================================================================== */
    @media screen {
        @if(request('print') == '1')
        body {
            background: #334155 !important; /* Neutral dark desk background */
        }

        .sidebar,
        .topbar,
        #sidebarToggle,
        .filter-card,
        .btn-print-hide,
        .pagination-container,
        .nav-tabs,
        .alert,
        .screen-only-view {
            display: none !important;
        }

        .main-content {
            margin-left: 0 !important;
            padding: 55px 15px 40px 15px !important;
            background: #334155 !important;
            min-height: 100vh;
        }

        .printable-report-card {
            display: block !important;
            width: 210mm;
            max-width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            background: #ffffff !important;
            padding: 8mm 10mm;
            border-radius: 4px;
            box-shadow: 0 14px 45px rgba(0, 0, 0, 0.4);
        }
        @else
        .print-only-block {
            display: none !important;
        }
        @endif
    }
</style>
@endpush

@section('content')

{{-- Toolbar Pengendali Cetak & Simpan A4 (Hanya saat mode pratinjau ?print=1) --}}
@if(request('print') == '1')
    @include('partials.print_a4_toolbar', [
        'targetId'    => 'printableReportArea',
        'filename'    => 'Laporan_Monitoring_Cost_Kontrak_A4_' . date('Ymd_His'),
        'orientation' => 'portrait'
    ])
@endif

<div class="container-fluid px-3 py-3 page-entrance">

    {{-- ======================================================================= --}}
    {{-- A. TAMPILAN MONITOR INTERAKTIF SCREEN-ONLY (DIBUANG SAAT CETAK / PDF)   --}}
    {{-- ======================================================================= --}}
    <div class="screen-only-view {{ request('print') == '1' ? 'd-none' : '' }} d-print-none">
        
        <!-- Screen Header Section -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h4 class="fw-bold mb-0 text-dark" style="letter-spacing: -0.02em;">
                        <i class="bi bi-pie-chart-fill text-primary me-2"></i>Monitoring Cost Kontrak
                    </h4>
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25" style="font-size: 0.72rem;">
                        Cost vs Realisasi Biaya
                    </span>
                </div>
                <p class="text-muted small mb-0 mt-1">
                    Pengawasan komprehensif serapan anggaran biaya riil terhadap pagu kontrak proyek.
                </p>
            </div>

            <div class="d-flex align-items-center gap-2">
                <button type="button" onclick="cetakLaporanCostKontrak()" class="btn btn-sm btn-outline-secondary fw-semibold shadow-xs">
                    <i class="bi bi-printer me-1"></i> Cetak Laporan Formal
                </button>
            </div>
        </div>

        <!-- 4 KPI Cards Ringkas Screen View -->
        <div class="row g-3 mb-3">
            <div class="col-md-3 col-sm-6">
                <div class="card border-0 shadow-sm rounded-3 h-100 p-3 bg-white">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="text-uppercase small fw-bold text-muted">Total Pagu Kontrak</span>
                        <i class="bi bi-wallet2 text-primary fs-5"></i>
                    </div>
                    <div class="fs-5 fw-bold text-dark my-1">
                        Rp {{ number_format($totalPaguAll, 0, ',', '.') }}
                    </div>
                    <div class="small text-muted">{{ count($projectRows) }} Proyek Terpantau</div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="card border-0 shadow-sm rounded-3 h-100 p-3 bg-white">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="text-uppercase small fw-bold text-muted">Realisasi Biaya Aktual</span>
                        <i class="bi bi-speedometer2 text-success fs-5"></i>
                    </div>
                    <div class="fs-5 fw-bold text-success my-1">
                        Rp {{ number_format($totalRealAll, 0, ',', '.') }}
                    </div>
                    <div class="small text-muted">Serapan Pagu: <strong>{{ $totalSerapanPct }}%</strong></div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="card border-0 shadow-sm rounded-3 h-100 p-3 bg-white">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="text-uppercase small fw-bold text-muted">Sisa Pagu Tersedia</span>
                        <i class="bi bi-shield-check text-info fs-5"></i>
                    </div>
                    <div class="fs-5 fw-bold text-dark my-1">
                        Rp {{ number_format($totalSisaAll, 0, ',', '.') }}
                    </div>
                    <div class="small text-muted">Sisa Anggaran: <strong>{{ $totalPaguAll > 0 ? round(($totalSisaAll / $totalPaguAll) * 100, 1) : 0 }}%</strong></div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="card border-0 shadow-sm rounded-3 h-100 p-3 bg-white">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="text-uppercase small fw-bold text-muted">Status Kesehatan Proyek</span>
                        <i class="bi bi-heart-pulse text-purple fs-5"></i>
                    </div>
                    <div class="d-flex align-items-center gap-1 my-1">
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" style="font-size: 0.72rem;">{{ $healthCounts['safe'] }} Sehat</span>
                        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25" style="font-size: 0.72rem;">{{ $healthCounts['warning'] }} Waspada</span>
                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25" style="font-size: 0.72rem;">{{ $healthCounts['critical'] }} Kritis</span>
                    </div>
                    <div class="small text-muted">Berdasarkan rasio serapan pagu</div>
                </div>
            </div>
        </div>

        <!-- Screen Filter Bar -->
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-body p-3">
                <form method="GET" action="{{ route('monitoring.cost-kontrak') }}" id="costFilterForm" class="row g-2 align-items-center">
                    <div class="col-md-3 col-sm-6">
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari Project ID / Nama Proyek / Klien..." value="{{ $filters['search'] ?? '' }}">
                    </div>

                    @if(!auth()->user()->hasRole('osm_service_manager'))
                        <div class="col-md-2 col-sm-6">
                            <select name="service_manager" class="form-select form-select-sm">
                                <option value="">-- Semua SM --</option>
                                @foreach($smList as $sm)
                                    <option value="{{ $sm }}" {{ ($filters['service_manager'] ?? '') === $sm ? 'selected' : '' }}>{{ $sm }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="col-md-2 col-sm-6">
                        <select name="client" class="form-select form-select-sm">
                            <option value="">-- Semua Klien --</option>
                            @foreach($clientList as $cl)
                                <option value="{{ $cl }}" {{ ($filters['client'] ?? '') === $cl ? 'selected' : '' }}>{{ $cl }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2 col-sm-6">
                        <select name="health_status" class="form-select form-select-sm">
                            <option value="">-- Status Kesehatan --</option>
                            <option value="safe" {{ ($filters['health_status'] ?? '') === 'safe' ? 'selected' : '' }}>🟢 Sehat (&lt; 75%)</option>
                            <option value="warning" {{ ($filters['health_status'] ?? '') === 'warning' ? 'selected' : '' }}>🟡 Waspada (75 - 90%)</option>
                            <option value="critical" {{ ($filters['health_status'] ?? '') === 'critical' ? 'selected' : '' }}>🔴 Kritis (&gt; 90%)</option>
                        </select>
                    </div>

                    <div class="col-md-1 col-sm-6">
                        <select name="tahun" class="form-select form-select-sm">
                            <option value="">Tahun</option>
                            @foreach($tahunList as $th)
                                <option value="{{ $th }}" {{ ($filters['tahun'] ?? '') == $th ? 'selected' : '' }}>{{ $th }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2 col-sm-12 d-flex gap-1">
                        <button type="submit" class="btn btn-sm btn-primary w-100 fw-semibold">
                            <i class="bi bi-filter me-1"></i> Filter
                        </button>
                        @if(!empty($filters['search']) || !empty($filters['service_manager']) || !empty($filters['client']) || !empty($filters['health_status']) || !empty($filters['tahun']))
                            <a href="{{ route('monitoring.cost-kontrak') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filter">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <!-- Screen Table View -->
        <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
            <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                <span class="fw-bold small text-muted text-uppercase">Daftar Komparasi Pagu Kontrak vs Realisasi Riil</span>
                <span class="small text-muted">{{ count($projectRows) }} Baris Data Ditemukan</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover table-striped align-middle mb-0" style="font-size: 0.82rem;">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 4%; text-align: center;">No</th>
                            <th style="width: 11%; text-align: center;">Project ID</th>
                            <th style="width: 26%;">Nama Proyek &amp; Klien</th>
                            <th style="width: 13%;">Service Manager</th>
                            <th style="width: 13%; text-align: right;">Pagu Kontrak</th>
                            <th style="width: 13%; text-align: right;">Realisasi Biaya</th>
                            <th style="width: 7%; text-align: right;">Serapan</th>
                            <th style="width: 13%; text-align: right;">Sisa Pagu</th>
                            <th style="width: 8%; text-align: center;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($projectRows as $idx => $r)
                            <tr>
                                <td style="text-align: center;" class="text-muted">{{ $idx + 1 }}</td>
                                <td style="text-align: center;">
                                    <span class="badge bg-light text-dark border font-monospace fw-bold">{{ $r['project_id'] }}</span>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $r['project_name'] }}</div>
                                    <div class="small text-muted" style="font-size: 0.72rem;">{{ $r['client'] }}</div>
                                </td>
                                <td>
                                    <span class="fw-semibold text-dark">{{ $r['service_manager'] }}</span>
                                </td>
                                <td style="text-align: right;" class="font-monospace fw-bold text-dark">
                                    Rp {{ number_format($r['pagu'], 0, ',', '.') }}
                                    @if(($r['addendum_count'] ?? 0) > 0)
                                        @php
                                            $romanCount = match($r['addendum_count']) {
                                                1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', default => (string)$r['addendum_count']
                                            };
                                            $latest = $r['latest_addendum'];
                                        @endphp
                                        <div class="mt-1">
                                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill px-2 py-0.5 fw-bold" 
                                                  style="font-size: 0.68rem; cursor: pointer;"
                                                  data-bs-toggle="tooltip" 
                                                  data-bs-placement="top" 
                                                  data-bs-html="true"
                                                  title="&lt;div class='text-start p-1' style='font-size:0.72rem;'&gt;&lt;strong class='text-info'&gt;Status Kontrak: Telah Diamandemen&lt;/strong&gt;&lt;br&gt;&bull; Pagu Awal: Rp {{ number_format($r['pagu_awal'], 0, ',', '.') }}&lt;br&gt;&bull; Nominal Perubahan: {{ $r['total_perubahan_pagu'] >= 0 ? '+' : '' }}Rp {{ number_format($r['total_perubahan_pagu'], 0, ',', '.') }}&lt;br&gt;&bull; Nomor / Catatan: {{ Str::limit($latest['number'] ?? '-', 55) }}&lt;/div&gt;">
                                                <i class="bi bi-file-earmark-diff-fill me-1 text-primary"></i>Addendum {{ $romanCount }}
                                            </span>
                                        </div>
                                    @endif
                                </td>
                                <td style="text-align: right;" class="font-monospace fw-bold text-primary">
                                    Rp {{ number_format($r['realisasi'], 0, ',', '.') }}
                                </td>
                                <td style="text-align: right;" class="font-monospace fw-bold">
                                    {{ $r['serapan_pct'] }}%
                                </td>
                                <td style="text-align: right;" class="font-monospace text-muted">
                                    Rp {{ number_format($r['sisa'], 0, ',', '.') }}
                                </td>
                                <td style="text-align: center;">
                                    @if($r['status'] === 'critical')
                                        <span class="status-print-tag status-print-critical">KRITIS</span>
                                    @elseif($r['status'] === 'warning')
                                        <span class="status-print-tag status-print-warning">WASPADA</span>
                                    @else
                                        <span class="status-print-tag status-print-safe">SEHAT</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox fs-2 d-block mb-1"></i>
                                    Tidak ada proyek yang cocok dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div> {{-- /.screen-only-view --}}

    {{-- ======================================================================= --}}
    {{-- B. DOKUMEN RESMI STANDAR CETAK A4 (TAMPIL SAAT ?print=1 & @media print)  --}}
    {{-- ======================================================================= --}}
    <div id="printableReportArea" class="printable-report-card {{ request('print') != '1' ? 'print-only-block' : '' }}">
        
        <!-- 1. KOP SURAT FORMAL RESMI PGNCOM -->
        <div class="corp-print-header">
            <div class="corp-logo-wrap">
                <img src="{{ asset('assets/images/logo-pgncom.png') }}" alt="PGNCOM Logo" class="corp-logo-img">
                <div>
                    <div class="corp-name">PT PGAS TELEKOMUNIKASI NUSANTARA (PGNCOM)</div>
                    <div class="corp-sub">DIVISI SERVICE MANAGEMENT &amp; OPERATION (SMO) &mdash; DIREKTORAT INFRASTRUKTUR &amp; TEKNOLOGI</div>
                </div>
            </div>
            <div class="doc-title-block">
                <h1 class="doc-main-title">LAPORAN MONITORING COST KONTRAK</h1>
                <div class="doc-ref-number">Ref: PGNCOM/SMO/COST-CTRL/{{ date('Ymd') }}/{{ str_pad(count($projectRows), 3, '0', STR_PAD_LEFT) }} &bull; {{ now()->locale('id')->isoFormat('D MMMM Y') }}</div>
            </div>
        </div>

        <!-- 2. PARAMETER FILTER STRIP -->
        <div class="meta-param-grid">
            <div class="meta-param-item">
                <strong>Tahun Anggaran</strong>
                <span>{{ !empty($filters['tahun']) ? 'Tahun ' . $filters['tahun'] : 'Semua Tahun (Portofolio Berjalan)' }}</span>
            </div>
            <div class="meta-param-item">
                <strong>Service Manager</strong>
                <span>{{ !empty($filters['service_manager']) ? $filters['service_manager'] : 'Semua Service Manager' }}</span>
            </div>
            <div class="meta-param-item">
                <strong>Klien / Partner</strong>
                <span>{{ !empty($filters['client']) ? Str::limit($filters['client'], 28) : 'Semua Mitra Klien' }}</span>
            </div>
            <div class="meta-param-item">
                <strong>Status Kesehatan</strong>
                <span>
                    @if(!empty($filters['health_status']))
                        @if($filters['health_status'] === 'safe') 🟢 SEHAT (&lt;75%)
                        @elseif($filters['health_status'] === 'warning') 🟡 WASPADA (75-90%)
                        @elseif($filters['health_status'] === 'critical') 🔴 KRITIS (&gt;90%)
                        @endif
                    @else
                        Semua Kategori
                    @endif
                </span>
            </div>
            @if(!empty($filters['search']))
            <div class="meta-param-item">
                <strong>Kata Kunci Pencarian</strong>
                <span>"{{ $filters['search'] }}"</span>
            </div>
            @endif
            <div class="meta-param-item">
                <strong>Tanggal &amp; Waktu Cetak</strong>
                <span>{{ now()->locale('id')->isoFormat('D MMMM Y, HH:mm') }} WIB &bull; {{ auth()->user()->name }}</span>
            </div>
        </div>

        <!-- 3. FORMAL 4-METRICS SUMMARY BOX -->
        <div class="print-summary-box">
            <div class="print-summary-cell">
                <div class="print-summary-label">Total Pagu Kontrak</div>
                <div class="print-summary-value">Rp {{ number_format($totalPaguAll, 0, ',', '.') }}</div>
                <div class="print-summary-sub">{{ count($projectRows) }} Proyek Terpantau</div>
            </div>
            <div class="print-summary-cell">
                <div class="print-summary-label">Realisasi Biaya Riil</div>
                <div class="print-summary-value" style="color: #047857;">Rp {{ number_format($totalRealAll, 0, ',', '.') }}</div>
                <div class="print-summary-sub">Serapan Anggaran: <strong>{{ $totalSerapanPct }}%</strong></div>
            </div>
            <div class="print-summary-cell">
                <div class="print-summary-label">Sisa Pagu Tersedia</div>
                <div class="print-summary-value" style="color: #0369a1;">Rp {{ number_format($totalSisaAll, 0, ',', '.') }}</div>
                <div class="print-summary-sub">Kapasitas Belum Terserap: {{ $totalPaguAll > 0 ? round(($totalSisaAll / $totalPaguAll) * 100, 1) : 0 }}%</div>
            </div>
            <div class="print-summary-cell">
                <div class="print-summary-label">Kesehatan Portofolio</div>
                <div class="print-summary-value" style="font-size: 9pt;">
                    <span style="color: #047857;">{{ $healthCounts['safe'] }} Sehat</span> | 
                    <span style="color: #b45309;">{{ $healthCounts['warning'] }} Waspada</span> | 
                    <span style="color: #be123c;">{{ $healthCounts['critical'] }} Kritis</span>
                </div>
                <div class="print-summary-sub">Evaluasi batas serapan pagu</div>
            </div>
        </div>

        <!-- 4. TABEL FORMAL DATA LAPORAN -->
        <table class="table-print-formal">
            <thead>
                <tr>
                    <th style="width: 4%; text-align: center;">No</th>
                    <th style="width: 11%; text-align: center;">Project ID</th>
                    <th style="width: 25%;">Nama Proyek &amp; Klien</th>
                    <th style="width: 14%;">Service Manager</th>
                    <th style="width: 13%; text-align: right;">Pagu Kontrak</th>
                    <th style="width: 13%; text-align: right;">Realisasi Biaya</th>
                    <th style="width: 6%; text-align: center;">Serapan</th>
                    <th style="width: 10%; text-align: right;">Sisa Pagu</th>
                    <th style="width: 4%; text-align: center;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($projectRows as $idx => $r)
                    <tr>
                        <td style="text-align: center; color: #64748b;">{{ $idx + 1 }}</td>
                        <td style="text-align: center; font-family: 'JetBrains Mono', monospace; font-weight: 700;">
                            {{ $r['project_id'] }}
                        </td>
                        <td>
                            <div style="font-weight: 700; color: #0f172a;">{{ $r['project_name'] }}</div>
                            <div style="font-size: 6.8pt; color: #64748b;">{{ $r['client'] }}</div>
                        </td>
                        <td>
                            <span style="font-weight: 600; color: #1e293b;">{{ $r['service_manager'] }}</span>
                        </td>
                        <td style="text-align: right; font-family: 'JetBrains Mono', monospace; font-weight: 700; color: #0f172a;">
                            Rp {{ number_format($r['pagu'], 0, ',', '.') }}
                            @if(($r['addendum_count'] ?? 0) > 0)
                                @php
                                    $romanCount = match($r['addendum_count']) {
                                        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', default => (string)$r['addendum_count']
                                    };
                                @endphp
                                <div style="font-size: 5.6pt; color: #0284c7; font-weight: 800; font-family: 'Plus Jakarta Sans', sans-serif;">
                                    (Addendum {{ $romanCount }})
                                </div>
                            @endif
                        </td>
                        <td style="text-align: right; font-family: 'JetBrains Mono', monospace; font-weight: 700; color: #0284c7;">
                            Rp {{ number_format($r['realisasi'], 0, ',', '.') }}
                        </td>
                        <td style="text-align: center; font-family: 'JetBrains Mono', monospace; font-weight: 800;">
                            {{ $r['serapan_pct'] }}%
                        </td>
                        <td style="text-align: right; font-family: 'JetBrains Mono', monospace; color: #475569;">
                            Rp {{ number_format($r['sisa'], 0, ',', '.') }}
                        </td>
                        <td style="text-align: center;">
                            @if($r['status'] === 'critical')
                                <span class="status-print-tag status-print-critical">KRITIS</span>
                            @elseif($r['status'] === 'warning')
                                <span class="status-print-tag status-print-warning">WASPADA</span>
                            @else
                                <span class="status-print-tag status-print-safe">SEHAT</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align: center; color: #64748b; padding: 20px;">
                            Tidak ada proyek yang sesuai dengan kriteria filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- 5. LEMBAR TANDA TANGAN FORMAL 3 KOLOM -->
        <div class="print-signature-section">
            <div class="sig-block">
                <div class="sig-title">Dipersiapkan Oleh:</div>
                <div class="sig-name">{{ auth()->user()->name }}</div>
                <div class="sig-role">Staf Data Management Officer (DMO)</div>
            </div>
            <div class="sig-block">
                <div class="sig-title">Diverifikasi Oleh:</div>
                <div class="sig-name">
                    {{ !empty($filters['service_manager']) ? $filters['service_manager'] : 'Service Manager Terkait' }}
                </div>
                <div class="sig-role">Service Manager / PM Lead</div>
            </div>
            <div class="sig-block">
                <div class="sig-title">Mengetahui &amp; Menyetujui:</div>
                <div class="sig-name">{{ \App\Models\AppSetting::getValue('signer_vp_name', 'Dedi Suherman, S.T., M.M.') }}</div>
                <div class="sig-role">{{ \App\Models\AppSetting::getValue('signer_vp_title', 'Group Head OSM') }} &bull; PGNCOM</div>
            </div>
        </div>

        <!-- 6. CATATAN KAKI RESMI DOKUMEN -->
        <div class="print-footer-notice">
            <span>Dicetak melalui Sistem Monitoring Realisasi &bull; PT PGAS Telekomunikasi Nusantara (PGNCOM)</span>
            <span>Dokumen Resmi Internal Perusahaan &bull; Halaman Sah</span>
        </div>

    </div> {{-- /#printableReportArea --}}

</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});

function cetakLaporanCostKontrak() {
    const form = document.getElementById('costFilterForm');
    if (form) {
        const formData = new FormData(form);
        const params = new URLSearchParams(formData);
        params.set('print', '1');
        window.open(`${window.location.pathname}?${params.toString()}`, '_blank');
    } else {
        window.print();
    }
}
</script>
@endpush
@endsection

@extends('layouts.main')

@section('title', 'Surat Pesanan & PO / SPK Pengadaan')

@section('content')
<div class="container-fluid px-3 py-3 page-entrance">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h4 class="fw-bold mb-0 text-dark" style="letter-spacing: -0.02em;">
                    <i class="bi bi-file-earmark-ruled-fill text-primary me-2"></i>PO / SPK Pengadaan
                </h4>
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25" style="font-size: 0.72rem;">
                    Purchase Orders Management
                </span>
            </div>
            <p class="text-muted small mb-0 mt-1">
                Penerbitan surat pesanan, komitmen biaya pengadaan barang/jasa, dan pelacakan status pemenuhan kontrak vendor.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('procurement.dashboard') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Dashboard Pengadaan
            </a>
            @if(auth()->check() && auth()->user()->hasAccess(['dmo', 'procurement', 'osm_qc', 'osm_service_manager']))
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalCreatePO">
                <i class="bi bi-plus-circle me-1"></i> Terbitkan PO Baru
            </button>
            @endif
        </div>
    </div>

    <!-- Alert status -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 px-3 small border-0 shadow-sm mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show py-2 px-3 small border-0 shadow-sm mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>Terjadi kesalahan penginputan:
            <ul class="mb-0 mt-1 ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Filter Bar -->
    <div class="card border-0 shadow-sm rounded-3 mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('procurement.orders') }}" class="row g-2 align-items-center">
                <!-- Search -->
                <div class="col-md-3 col-sm-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control bg-light border-0" placeholder="Cari No. PO, judul, vendor..." value="{{ $filters['search'] ?? '' }}">
                    </div>
                </div>

                <!-- Status Filter -->
                <div class="col-md-2 col-sm-6">
                    <select name="status" class="form-select form-select-sm bg-light border-0">
                        <option value="">-- Semua Status --</option>
                        <option value="issued" {{ ($filters['status'] ?? '') == 'issued' ? 'selected' : '' }}>Issued (Diterbitkan)</option>
                        <option value="in_progress" {{ ($filters['status'] ?? '') == 'in_progress' ? 'selected' : '' }}>In Progress</option>
                        <option value="basto_verified" {{ ($filters['status'] ?? '') == 'basto_verified' ? 'selected' : '' }}>BASTO Verified</option>
                        <option value="completed" {{ ($filters['status'] ?? '') == 'completed' ? 'selected' : '' }}>Completed (Selesai)</option>
                        <option value="cancelled" {{ ($filters['status'] ?? '') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </div>

                <!-- Project Filter -->
                <div class="col-md-3 col-sm-6">
                    <select name="project_id" class="form-select form-select-sm bg-light border-0">
                        <option value="">-- Semua Proyek --</option>
                        @foreach($projects as $p)
                            <option value="{{ $p->project_id }}" {{ ($filters['project_id'] ?? '') == $p->project_id ? 'selected' : '' }}>
                                {{ $p->project_id }} - {{ Str::limit($p->project_name, 22) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Vendor Filter -->
                <div class="col-md-3 col-sm-6">
                    <select name="vendor" class="form-select form-select-sm bg-light border-0">
                        <option value="">-- Semua Vendor --</option>
                        @foreach($vendors as $v)
                            <option value="{{ $v }}" {{ ($filters['vendor'] ?? '') == $v ? 'selected' : '' }}>{{ Str::limit($v, 25) }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Action Button -->
                <div class="col-md-1 col-sm-12 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary w-100" title="Terapkan Filter">
                        <i class="bi bi-filter"></i>
                    </button>
                    @if(!empty($filters['search']) || !empty($filters['status']) || !empty($filters['project_id']) || !empty($filters['vendor']))
                        <a href="{{ route('procurement.orders') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Table of Orders -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
            <span class="fw-bold text-dark">
                <i class="bi bi-table text-primary me-1"></i> Data Surat Pesanan Pengadaan
            </span>
            <span class="text-muted small">
                Menampilkan {{ $orders->firstItem() ?? 0 }}-{{ $orders->lastItem() ?? 0 }} dari {{ $orders->total() }} PO
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                <thead class="table-light text-muted text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.05em;">
                    <tr>
                        <th class="ps-3" style="width: 50px;">No</th>
                        <th>No. PO / SPK</th>
                        <th>Proyek</th>
                        <th>Vendor Penerima</th>
                        <th>Pengadaan / Uraian</th>
                        <th class="text-end">Nilai Pesanan (PO)</th>
                        <th class="text-center">Tgl Terbit</th>
                        <th class="text-center">Termin (TOP) &amp; Jatuh Tempo</th>
                        <th class="text-center">Status PO</th>
                        <th class="text-center" style="width: 100px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $index => $po)
                    <tr>
                        <td class="ps-3 text-muted">{{ $orders->firstItem() + $index }}</td>
                        <td>
                            <div class="fw-bold text-primary">{{ $po->po_number }}</div>
                            @if($po->createdBy)
                                @php
                                    $creatorRole = strtoupper($po->createdBy->role ?? 'USER');
                                    $isDmo = strtolower($po->createdBy->role ?? '') === 'dmo';
                                    $isProc = strtolower($po->createdBy->role ?? '') === 'procurement';
                                    $badgeStyle = $isDmo 
                                        ? 'background-color: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;' 
                                        : ($isProc 
                                            ? 'background-color: #ede9fe; color: #6d28d9; border: 1px solid #ddd6fe;'
                                            : 'background-color: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;');
                                @endphp
                                <div class="mt-1 d-inline-flex align-items-center gap-1 rounded-pill px-2 py-0.5" style="{{ $badgeStyle }} font-size: 0.67rem;" title="Diinput oleh: {{ $po->createdBy->name }} ({{ $creatorRole }})">
                                    <i class="bi bi-person-badge-fill"></i>
                                    <strong>{{ $creatorRole }}</strong>
                                    <span class="text-truncate" style="max-width: 95px;">: {{ $po->createdBy->name }}</span>
                                </div>
                            @else
                                <div class="mt-1">
                                    <span class="badge bg-light text-muted border" style="font-size: 0.65rem;" title="Diinput oleh Sistem">
                                        <i class="bi bi-person me-0.5"></i>Sistem
                                    </span>
                                </div>
                            @endif
                            @if($po->contract_file)
                                <div>
                                    <a href="{{ asset('storage/' . $po->contract_file) }}" target="_blank" class="text-decoration-none small text-muted d-inline-block mt-1" style="font-size: 0.7rem;">
                                        <i class="bi bi-paperclip text-danger"></i> Unduh PDF
                                    </a>
                                </div>
                            @endif
                            @if($po->addendums && $po->addendums->isNotEmpty())
                                <div>
                                    <button type="button" class="btn btn-xs btn-outline-info py-0 px-1 mt-1 btn-view-addendum-history shadow-none"
                                        data-po-number="{{ $po->po_number }}"
                                        data-addendums="{{ json_encode($po->addendums) }}"
                                        style="font-size: 0.65rem;" title="Lihat Riwayat {{ $po->addendums->count() }} Amandemen">
                                        <i class="bi bi-file-earmark-diff"></i> {{ $po->addendums->count() }} Addendum
                                    </button>
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $po->project_id }}</span>
                            <div class="text-muted small" style="font-size: 0.7rem;">{{ Str::limit($po->project_name, 20) }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $po->vendor_name }}</div>
                        </td>
                        <td>
                            <div class="text-dark">{{ Str::limit($po->po_title, 35) }}</div>
                            @if($po->delivery_deadline)
                                <span class="text-muted" style="font-size: 0.7rem;"><i class="bi bi-calendar-event me-1"></i>Target: {{ \Carbon\Carbon::parse($po->delivery_deadline)->format('d/m/Y') }}</span>
                            @endif
                        </td>
                        <td class="text-end fw-bold text-dark">
                            Rp {{ number_format($po->po_amount, 0, ',', '.') }}
                        </td>
                        <td class="text-center text-muted small">
                            {{ \Carbon\Carbon::parse($po->order_date)->format('d/m/Y') }}
                        </td>
                        <td class="text-center">
                            @if(!empty($po->termin_type))
                                <span class="badge {{ $po->termin_type === 'MRC' ? 'bg-primary text-white' : 'bg-warning text-dark' }} fw-bold px-2 py-1" style="font-size: 0.72rem;">
                                    {{ $po->termin_type }}
                                </span>
                            @else
                                <span class="badge bg-light text-dark border fw-semibold" style="font-size: 0.72rem;">
                                    TOP {{ $po->term_of_payment ?? 30 }} Hari
                                </span>
                            @endif

                            @if($po->prognosa_periode)
                                <div class="text-primary small fw-semibold mt-1" style="font-size: 0.68rem;">
                                    <i class="bi bi-calendar2-check me-0.5"></i>{{ $po->prognosa_periode }} {{ $po->prognosa_tahun }}
                                </div>
                            @elseif($po->payment_due_date)
                                <div class="text-muted small mt-1" style="font-size: 0.68rem;">
                                    <i class="bi bi-clock-history me-0.5"></i>{{ \Carbon\Carbon::parse($po->payment_due_date)->format('d/m/Y') }}
                                </div>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="badge {{ $po->status_badge }}" style="font-size: 0.72rem;">
                                {{ $po->status_label }}
                            </span>
                        </td>
                        <td class="text-center">
                            <div class="d-flex justify-content-center gap-1">
                                <a href="{{ route('procurement.verification') }}" class="btn btn-xs btn-outline-success py-0 px-2" style="font-size: 0.72rem;" title="3-Way Match Check">
                                    <i class="bi bi-shield-check"></i>
                                </a>
                                @if(auth()->check() && auth()->user()->hasAccess(['dmo', 'procurement', 'osm_qc', 'osm_service_manager']))
                                <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 btn-open-addendum-modal"
                                    style="font-size: 0.72rem;"
                                    data-po-id="{{ $po->id }}"
                                    data-po-number="{{ $po->po_number }}"
                                    data-po-title="{{ $po->po_title }}"
                                    data-po-amount="{{ (float) $po->po_amount }}"
                                    data-po-amount-formatted="Rp {{ number_format($po->po_amount, 0, ',', '.') }}"
                                    data-project-id="{{ $po->project_id }}"
                                    data-project-name="{{ $po->project_name }}"
                                    data-vendor-name="{{ $po->vendor_name }}"
                                    data-termin-type="{{ $po->termin_type ?? 'OTC' }}"
                                    data-schedules="{{ json_encode($po->payment_schedules ?? []) }}"
                                    data-addendums="{{ json_encode($po->addendums ?? []) }}"
                                    title="Amandemen PO / Addendum">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center py-5 text-muted">
                            <i class="bi bi-file-earmark-x fs-2 text-muted mb-2 d-block"></i>
                            Tidak ada data Surat Pesanan (PO) yang ditemukan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($orders->hasPages())
        <div class="card-footer bg-white border-0 py-3 d-flex justify-content-between align-items-center">
            <span class="small text-muted">Halaman {{ $orders->currentPage() }} dari {{ $orders->lastPage() }}</span>
            {{ $orders->links('pagination::bootstrap-5') }}
        </div>
        @endif
    </div>
</div>

<!-- Style khusus agar Modal PO dan Modal Amandemen dapat di-scroll dengan sempurna dan header/footer tetap fixed -->
<style>
#modalCreatePO.modal,
#modalAddendumPO.modal {
    padding-left: 0 !important;
}
#modalCreatePO .modal-dialog,
#modalAddendumPO .modal-dialog {
    max-height: 90vh;
    margin: 1.5rem auto;
}
#modalCreatePO .modal-content,
#modalAddendumPO .modal-content {
    max-height: 90vh;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
#modalCreatePO form#formCreatePO,
#modalAddendumPO form#formAddendumPO {
    display: flex;
    flex-direction: column;
    max-height: 90vh;
    height: 100%;
    overflow: hidden;
    margin-bottom: 0;
}
#modalCreatePO .modal-body,
#modalAddendumPO .modal-body {
    overflow-y: auto !important;
    overflow-x: hidden !important;
    max-height: calc(90vh - 135px) !important;
    flex: 1 1 auto;
    padding-right: 1.25rem;
}
#modalCreatePO .modal-body::-webkit-scrollbar,
#modalAddendumPO .modal-body::-webkit-scrollbar {
    width: 8px;
}
#modalCreatePO .modal-body::-webkit-scrollbar-track,
#modalAddendumPO .modal-body::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 4px;
}
#modalCreatePO .modal-body::-webkit-scrollbar-thumb,
#modalAddendumPO .modal-body::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
}
#modalCreatePO .modal-body::-webkit-scrollbar-thumb:hover,
#modalAddendumPO .modal-body::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
#modalAddendumPO .modal-header,
#modalAddendumPO .modal-footer {
    flex-shrink: 0;
}
.pengadaan-item-card {
    border-left: 4px solid #ffc107 !important;
    transition: all 0.2s ease-in-out;
}
</style>

<!-- Modal Terbitkan PO Baru (Mendukung Single & Multiple Pengadaan Sekaligus) -->
<div class="modal fade" id="modalCreatePO" tabindex="-1" aria-labelledby="modalCreatePOLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form action="{{ route('procurement.orders.store') }}" method="POST" enctype="multipart/form-data" id="formCreatePO">
                @csrf
                <div class="modal-header bg-light py-3 px-4 border-bottom flex-shrink-0">
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-1" id="modalCreatePOLabel">
                            <i class="bi bi-cart-plus-fill text-primary me-2"></i>Penerbitan Surat Pesanan (PO / SPK) Baru
                        </h5>
                        <small class="text-muted">Input pengadaan sekaligus untuk proyek terkait dengan spesifikasi Termin (OTC / MRC) pada tiap pengadaan.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-4">
                    <!-- 1. Header Informasi Proyek Terkait & Penginput -->
                    <div class="card border-0 bg-light rounded-3 p-3 mb-4">
                        <div class="row g-3">
                            <!-- Proyek Terkait -->
                            <div class="col-md-5">
                                <label class="form-label small fw-bold text-dark">
                                    <i class="bi bi-building me-1 text-primary"></i>Proyek Terkait <span class="text-danger">*</span>
                                </label>
                                <select name="project_id" id="modalProjectId" class="form-select form-select-sm rounded-3" required>
                                    <option value="">-- Pilih Proyek Terkait --</option>
                                    @foreach($projects as $p)
                                        <option value="{{ $p->project_id }}" {{ old('project_id') == $p->project_id ? 'selected' : '' }}>
                                            {{ $p->project_id }} - {{ Str::limit($p->project_name, 50) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Diinput Oleh (Locked / Read-Only Sesuai Akun Login Aktif) -->
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-dark d-flex justify-content-between align-items-center">
                                    <span><i class="bi bi-person-badge-fill me-1 text-success"></i>Diinput Oleh</span>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25" style="font-size: 0.65rem;">
                                        <i class="bi bi-lock-fill me-0.5"></i>Terkunci
                                    </span>
                                </label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white border-end-0 text-muted">
                                        <i class="bi bi-person-circle"></i>
                                    </span>
                                    <input type="text" class="form-control form-control-sm bg-white border-start-0 text-dark fw-bold" 
                                           value="{{ auth()->user()->name }} ({{ strtoupper(auth()->user()->role) }})" 
                                           readonly disabled style="cursor: not-allowed; background-color: #f1f5f9 !important;">
                                </div>
                                <small class="text-muted" style="font-size: 0.68rem;"><i class="bi bi-shield-check text-success me-1"></i>Sesuai login (tidak bisa diubah).</small>
                            </div>

                            <!-- Upload Dokumen PDF -->
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-dark">
                                    <i class="bi bi-file-earmark-pdf me-1 text-danger"></i>Upload Dokumen Kontrak / SPK Fisik (PDF)
                                </label>
                                <input type="file" name="contract_file" class="form-control form-control-sm rounded-3" accept=".pdf">
                                <small class="text-muted" style="font-size: 0.68rem;">Maksimal 10 MB (Format PDF opsional).</small>
                            </div>

                            <!-- Spesifikasi Detail / Catatan Umum -->
                            <div class="col-12">
                                <label class="form-label small fw-bold text-dark">Spesifikasi Detail / Catatan Pengadaan (Opsional)</label>
                                <input type="text" name="notes" class="form-control form-control-sm rounded-3" placeholder="Contoh: Pengadaan perangkat jaringan & instalasi server untuk kebutuhan proyek...">
                            </div>
                        </div>
                    </div>

                    <!-- 2. Dynamic Multiple Pengadaan Items Container -->
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h6 class="fw-bold text-dark mb-0">
                                <i class="bi bi-box-seam-fill text-primary me-2"></i>Rincian Pengadaan / Surat Pesanan
                            </h6>
                            <small class="text-muted">Tiap pengadaan memiliki termin (OTC / MRC), vendor, dan perihal masing-masing.</small>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <div id="otcNoticeTop" class="d-none align-items-center gap-1.5 text-warning-emphasis bg-warning bg-opacity-10 border border-warning border-opacity-25 rounded-3 px-2.5 py-1 small fw-semibold" style="font-size: 0.75rem;">
                                <i class="bi bi-info-circle-fill text-warning"></i>
                                <span>Pengadaan OTC bersifat pembayaran tunggal (1 pengadaan).</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-3 fw-bold px-3 shadow-sm" id="btnAddPengadaanTop">
                                <i class="bi bi-plus-circle-fill me-1"></i>Tambah 1 Pengadaan
                            </button>
                        </div>
                    </div>

                    <div id="pengadaanItemsContainer" class="d-flex flex-column gap-3">
                        <!-- Item Pengadaan #1 (Default) -->
                        <div class="card border rounded-3 p-3 shadow-none pengadaan-item-card" data-index="0" style="background-color: #f8fafc;">
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-primary px-3 py-1.5 fw-semibold item-badge">Pengadaan #1</span>
                                    <span class="badge bg-warning text-dark px-2 py-1 item-termin-badge fw-bold" style="font-size: 0.72rem;">OTC</span>
                                </div>
                                <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2 btn-remove-item rounded-2" style="font-size: 0.72rem; display: none;">
                                    <i class="bi bi-trash me-1"></i>Hapus Kolom Ini
                                </button>
                            </div>

                            <div class="row g-2">
                                <!-- Termin Pembayaran (OTC / MRC) -->
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold text-dark">
                                        <i class="bi bi-tags-fill me-1 text-primary"></i>Termin Pembayaran <span class="text-danger">*</span>
                                    </label>
                                    <select name="items[0][termin_type]" class="form-select form-select-sm rounded-3 item-termin-type fw-bold text-dark" required>
                                        <option value="OTC" selected>OTC</option>
                                        <option value="MRC">MRC</option>
                                    </select>
                                </div>

                                <!-- Nomor PO -->
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold text-dark">Nomor PO / SPK Pengadaan <span class="text-danger">*</span></label>
                                    <input type="text" name="items[0][po_number]" class="form-control form-control-sm rounded-3 item-po-number" placeholder="Contoh: PO/2026/10/PROC-001" value="{{ old('po_number') }}" required>
                                </div>

                                <!-- Nama Rekanan / Vendor -->
                                <div class="col-md-5">
                                    <label class="form-label small fw-semibold text-dark">Nama Rekanan / Vendor <span class="text-danger">*</span></label>
                                    <input list="vendorListOptions" name="items[0][vendor_name]" class="form-control form-control-sm rounded-3 item-vendor-name" placeholder="Ketik atau pilih vendor..." required>
                                </div>

                                <!-- Judul / Perihal Pengadaan -->
                                <div class="col-12">
                                    <label class="form-label small fw-semibold text-dark">Judul / Perihal Pengadaan <span class="text-danger">*</span></label>
                                    <input type="text" name="items[0][po_title]" class="form-control form-control-sm rounded-3 item-po-title" placeholder="Contoh: Pengadaan Hardware Switch dan Fiber Optic Ruang Server" required>
                                </div>

                                <!-- Nilai Pesanan PO (Rp) -->
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold text-dark">Nilai Pesanan PO (Rp) <span class="text-danger">*</span></label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light fw-bold text-secondary">Rp</span>
                                        <input type="number" step="any" name="items[0][po_amount]" class="form-control rounded-end-3 item-po-amount" placeholder="Contoh: 100000000" min="0" required>
                                    </div>
                                </div>

                                <!-- Tanggal Terbit Order -->
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold text-dark">Tanggal Terbit Order <span class="text-danger">*</span></label>
                                    <input type="date" name="items[0][order_date]" class="form-control form-control-sm rounded-3 item-order-date" value="{{ date('Y-m-d') }}" required>
                                </div>

                                <!-- Catatan Skema Termin (Sesuai Sketsa User) -->
                                <div class="col-12 mrc-notes-field" style="display: none;">
                                    <label class="form-label small fw-semibold text-dark">
                                        <i class="bi bi-pencil-square me-1 text-primary"></i>Catatan <span class="text-muted fw-normal">(Ini diisi untuk keterangan Termin 1, 2, 3, 4 dst.)</span>
                                    </label>
                                    <input type="text" name="items[0][notes]" class="form-control form-control-sm rounded-3 item-po-notes" 
                                           placeholder="Contoh: Termin 1 (20% DP), Termin 2 (40% UAT), Termin 3 (20%), Termin 4 (20% Pelunasan)">
                                    <small class="text-muted" style="font-size: 0.68rem;">
                                        <i class="bi bi-info-circle me-1"></i>Catatan ini menjadi informasi bahwa proyek ini memiliki PO dengan termin pembayaran bertahap.
                                    </small>
                                </div>

                                <!-- Bagian Khusus OTC (Single Pembayaran 1 Bulan Target) -->
                                <div class="col-12 otc-periode-field">
                                    <label class="form-label small fw-semibold text-dark">
                                        Periode Bulan &amp; Tahun (Masuk Prognosa) <span class="text-danger">*</span>
                                    </label>
                                    <div class="row g-2 align-items-center">
                                        <div class="col-md-4">
                                            <select name="items[0][prognosa_periode]" class="form-select form-select-sm rounded-3 item-prognosa-periode">
                                                @php
                                                    $allMonths = [
                                                        'JANUARI', 'FEBRUARI', 'MARET', 'APRIL', 'MEI', 'JUNI',
                                                        'JULI', 'AGUSTUS', 'SEPTEMBER', 'OKTOBER', 'NOVEMBER', 'DESEMBER'
                                                    ];
                                                    $engMonth = strtoupper(date('F'));
                                                    $curIndoMonth = [
                                                        'JANUARY' => 'JANUARI', 'FEBRUARY' => 'FEBRUARI', 'MARCH' => 'MARET',
                                                        'APRIL' => 'APRIL', 'MAY' => 'MEI', 'JUNE' => 'JUNI',
                                                        'JULY' => 'JULI', 'AUGUST' => 'AGUSTUS', 'SEPTEMBER' => 'SEPTEMBER',
                                                        'OCTOBER' => 'OKTOBER', 'NOVEMBER' => 'NOVEMBER', 'DECEMBER' => 'DESEMBER'
                                                    ][$engMonth] ?? 'JANUARI';
                                                    $cYear = (int) date('Y');
                                                @endphp
                                                @foreach($allMonths as $m)
                                                    <option value="{{ $m }}" {{ $curIndoMonth === $m ? 'selected' : '' }}>{{ $m }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <select name="items[0][prognosa_tahun]" class="form-select form-select-sm rounded-3 item-prognosa-tahun">
                                                @for($y = $cYear - 1; $y <= $cYear + 4; $y++)
                                                    <option value="{{ $y }}" {{ $y == $cYear ? 'selected' : '' }}>{{ $y }}</option>
                                                @endfor
                                            </select>
                                        </div>
                                        <div class="col-md-5">
                                            <span class="text-muted small" style="font-size: 0.72rem;">
                                                <i class="bi bi-info-circle me-1 text-warning"></i>Pengadaan OTC bersifat pembayaran tunggal lunas.
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Bagian Khusus MRC: Rincian Periode Pembayaran (Sesuai Sketsa User) -->
                                <div class="col-12 mrc-schedules-section mt-2" style="display: none;">
                                    <div class="card border rounded-3 p-3 bg-white shadow-xs">
                                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                            <div>
                                                <h6 class="fw-bold text-primary mb-0" style="font-size: 0.85rem;">
                                                    <i class="bi bi-calendar3-range-fill me-1.5"></i>Rincian Periode Pembayaran (Masuk ke Prognosa)
                                                </h6>
                                                <small class="text-muted" style="font-size: 0.7rem;">Pecahan nominal bulanan dan periode (Bulan &amp; Tahun tanpa tanggal) yang dialokasikan ke Prognosa.</small>
                                            </div>
                                            <button type="button" class="btn btn-xs btn-outline-primary fw-bold px-2.5 py-1 rounded-2 btn-add-sched-row">
                                                <i class="bi bi-plus-circle-fill me-1"></i>Periode Pembayaran
                                            </button>
                                        </div>

                                        <!-- Container Baris Periode Pembayaran -->
                                        <div class="schedules-list d-flex flex-column gap-2 mb-2">
                                            <!-- Periode #1 (Default) -->
                                            <div class="schedule-item-row p-2 rounded-2 border bg-light d-flex align-items-center gap-2" data-sched-idx="0">
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle py-1.5 px-2 fw-bold sched-index-badge" style="font-size: 0.72rem; min-width: 80px;">
                                                    Periode #1
                                                </span>
                                                <div class="flex-grow-1" style="min-width: 150px;">
                                                    <div class="input-group input-group-sm">
                                                        <span class="input-group-text bg-white fw-bold text-muted" style="font-size: 0.72rem;">Rp</span>
                                                        <input type="number" step="any" min="0" name="items[0][schedules][0][nominal]" class="form-control form-control-sm sched-nominal-input" placeholder="Nominal Bulanan (Contoh: 20000000)">
                                                    </div>
                                                </div>
                                                <div style="min-width: 125px;">
                                                    <select name="items[0][schedules][0][prognosa_periode]" class="form-select form-select-sm sched-bulan-select">
                                                        @foreach($allMonths as $m)
                                                            <option value="{{ $m }}" {{ $curIndoMonth === $m ? 'selected' : '' }}>{{ $m }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div style="min-width: 95px;">
                                                    <select name="items[0][schedules][0][prognosa_tahun]" class="form-select form-select-sm sched-tahun-select">
                                                        @for($y = $cYear - 1; $y <= $cYear + 4; $y++)
                                                            <option value="{{ $y }}" {{ $y == $cYear ? 'selected' : '' }}>{{ $y }}</option>
                                                        @endfor
                                                    </select>
                                                </div>
                                                <button type="button" class="btn btn-xs btn-outline-danger p-1 rounded-2 btn-remove-sched-row" title="Hapus periode ini" style="display: none;">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Bottom Add Button & Live Counter -->
                                        <div class="d-flex flex-wrap justify-content-between align-items-center pt-2 border-top gap-2">
                                            <button type="button" class="btn btn-xs btn-outline-primary fw-bold px-2.5 py-1 rounded-2 btn-add-sched-row-bottom">
                                                <i class="bi bi-plus-lg me-1"></i>Periode Pembayaran
                                            </button>
                                            <div class="d-flex align-items-center gap-2 small">
                                                <span class="text-muted" style="font-size: 0.72rem;">Total Terjadwal:</span>
                                                <strong class="sched-total-text text-primary" style="font-size: 0.78rem;">Rp 0</strong>
                                                <span class="badge sched-balance-badge bg-secondary-subtle text-secondary" style="font-size: 0.7rem;">Sisa: Rp 0</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Bottom Actions & Live Summary -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 pt-3 border-top gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <div id="otcNoticeBottom" class="d-none align-items-center gap-1.5 text-warning-emphasis bg-warning bg-opacity-10 border border-warning border-opacity-25 rounded-3 px-2.5 py-1 small fw-semibold" style="font-size: 0.75rem;">
                                <i class="bi bi-info-circle-fill text-warning"></i>
                                <span>Pengadaan OTC bersifat sekali bayar (1 pengadaan). Pilih <strong>MRC</strong> untuk pengadaan berkala.</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-3 fw-bold px-3 shadow-none" id="btnAddPengadaanBottom">
                                <i class="bi bi-plus-lg me-1"></i>Tambah 1 Pengadaan
                            </button>
                        </div>

                        <div class="d-flex align-items-center gap-3 bg-light rounded-3 px-3 py-2 border">
                            <div class="text-muted small">
                                Total Pengadaan: <strong class="text-dark" id="summaryCount">1</strong>
                            </div>
                            <div class="vr"></div>
                            <div class="small">
                                Total Akumulasi Nilai: <strong class="text-success fs-6 ms-1" id="summaryAmount">Rp 0</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light py-2 px-4 border-top flex-shrink-0">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary rounded-3 fw-bold px-4 shadow-sm" id="btnSubmitPO">
                        <i class="bi bi-check2-circle me-1"></i> Simpan &amp; Terbitkan Seluruh PO
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Amandemen PO -->
<div class="modal fade" id="modalAddendumPO" tabindex="-1" aria-labelledby="modalAddendumPOLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form action="" method="POST" enctype="multipart/form-data" id="formAddendumPO">
                @csrf
                <div class="modal-header bg-primary bg-opacity-10 py-3 px-4 border-bottom flex-shrink-0 d-flex align-items-center justify-content-between">
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="modalAddendumPOLabel">
                            <i class="bi bi-pencil-square text-primary me-2"></i>Amandemen Surat Pesanan (PO / SPK)
                        </h5>
                        <small class="text-muted">Pencatatan addendum resmi perubahan nilai pesanan atau pergeseran termin bayar.</small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        @php
                            $curUser = auth()->user();
                            $curRole = strtolower($curUser?->role ?? '');
                            $curRoleLabel = match($curRole) {
                                'osm_service_manager' => 'SERVICE MANAGER',
                                'osm_qc'              => 'QC',
                                'dmo'                 => 'DMO',
                                'procurement'         => 'PROCUREMENT',
                                default               => strtoupper($curUser?->role ?? 'USER')
                            };
                        @endphp
                        <span class="badge bg-white text-primary border border-primary-subtle fw-bold px-3 py-1.5 rounded-pill shadow-xs" style="font-size: 0.75rem;">
                            <i class="bi bi-person-badge-fill me-1"></i>Penginput: {{ $curUser?->name }} ({{ $curRoleLabel }})
                        </span>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>

                <div class="modal-body p-4">
                    <!-- Ringkasan Info PO Induk -->
                    <div class="card border-0 bg-light rounded-3 p-3 mb-3">
                        <div class="row g-2 small">
                            <div class="col-md-6">
                                <span class="text-muted d-block" style="font-size:0.75rem;">Nomor PO:</span>
                                <strong class="text-primary fs-6" id="amdPoNumber">-</strong>
                            </div>
                            <div class="col-md-6">
                                <span class="text-muted d-block" style="font-size:0.75rem;">Rekanan / Vendor:</span>
                                <strong class="text-dark" id="amdVendorName">-</strong>
                            </div>
                            <div class="col-md-6">
                                <span class="text-muted d-block" style="font-size:0.75rem;">Proyek Terkait:</span>
                                <span class="badge bg-secondary text-white" id="amdProjectId">-</span>
                                <span class="text-muted ms-1" id="amdProjectName">-</span>
                            </div>
                            <div class="col-md-6">
                                <span class="text-muted d-block" style="font-size:0.75rem;">Nilai PO Saat Ini:</span>
                                <strong class="text-success fs-6" id="amdPoAmountFormatted">Rp 0</strong>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <!-- Nomor Surat Addendum PO -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">Nomor Surat Addendum PO <span class="text-danger">*</span></label>
                            <input type="text" name="addendum_number" class="form-control form-control-sm rounded-3" placeholder="Contoh: AMD/01/PO-2026-001" required>
                        </div>

                        <!-- Jenis Addendum -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">Jenis Amandemen <span class="text-danger">*</span></label>
                            <select name="jenis_addendum" id="amdJenisAddendum" class="form-select form-select-sm rounded-3" required>
                                <option value="nilai_nominal">Perubahan Nilai Nominal Saja</option>
                                <option value="jadwal_termin">Perubahan Jadwal / Termin Pembayaran MRC Saja</option>
                                <option value="keduanya">Perubahan Nilai & Jadwal Termin MRC</option>
                                <option value="lainnya">Lainnya (Spesifikasi / Administrasi)</option>
                            </select>
                        </div>

                        <!-- Tanggal Efektif Addendum -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">Tanggal Efektif Addendum</label>
                            <input type="date" name="effective_date" class="form-control form-control-sm rounded-3" value="{{ date('Y-m-d') }}">
                        </div>

                        <!-- Nominal Baru (Jika bukan MRC multi-schedule) -->
                        <div class="col-md-6" id="amdNominalBaruContainer">
                            <label class="form-label fw-bold small text-dark">Nilai Pesanan PO Baru (Rp)</label>
                            <input type="text" name="nominal_baru" id="amdNominalBaruInput" class="form-control form-control-sm rounded-3" placeholder="Contoh: 120000000">
                            <div class="form-text text-muted" style="font-size:0.7rem;" id="amdSelisihLabel"></div>
                        </div>

                        <!-- Scan Surat Addendum PDF -->
                        <div class="col-md-12">
                            <label class="form-label fw-bold small text-dark">Unggah Scan PDF Surat Addendum Resmi</label>
                            <input type="file" name="file_surat_pdf" class="form-control form-control-sm rounded-3" accept=".pdf">
                            <div class="form-text text-muted" style="font-size:0.7rem;">Maksimal 10 MB (Format PDF resmi yang telah ditandatangani).</div>
                        </div>

                        <!-- Bagian Khusus Revisi Jadwal Termin MRC -->
                        <div class="col-12" id="amdMrcScheduleSection" style="display: none;">
                            <div class="border rounded-3 p-3 bg-white shadow-sm">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div>
                                        <h6 class="fw-bold text-primary mb-0"><i class="bi bi-calendar-range me-1"></i>Revisi Rincian Jadwal Termin MRC</h6>
                                        <small class="text-muted">Pecahan nominal bulanan yang akan otomatis disinkronkan ke Prognosa proyek.</small>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-3" id="amdBtnAddSchedule">
                                        <i class="bi bi-plus-lg me-1"></i>Tambah Periode
                                    </button>
                                </div>
                                <div id="amdSchedulesContainer" class="d-flex flex-column gap-2">
                                    <!-- Dynamic rows inserted by JS -->
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top small">
                                    <span class="text-muted">Total Terjadwal: <strong class="text-primary" id="amdTotalScheduleAmount">Rp 0</strong></span>
                                </div>
                            </div>
                        </div>

                        <!-- Keterangan / Latar Belakang Addendum -->
                        <div class="col-12">
                            <label class="form-label fw-bold small text-dark">Keterangan / Latar Belakang Amandemen <span class="text-danger">*</span></label>
                            <textarea name="keterangan_alasan" class="form-control form-control-sm rounded-3" rows="3" placeholder="Jelaskan alasan amandemen (misal: penambahan volume pekerjaan, pergeseran delivery dari vendor, dll)..." required></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light py-2 px-4 border-top flex-shrink-0">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary rounded-3 fw-bold px-3">
                        <i class="bi bi-check2-circle me-1"></i>Simpan Amandemen PO
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Riwayat Amandemen PO -->
<div class="modal fade" id="modalAddendumHistory" tabindex="-1" aria-labelledby="modalAddendumHistoryLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-info bg-opacity-10 py-3 px-4 border-bottom flex-shrink-0">
                <h5 class="modal-title fw-bold text-dark mb-0" id="modalAddendumHistoryLabel">
                    <i class="bi bi-clock-history text-info me-2"></i>Riwayat Amandemen PO: <span id="histPoNumber" class="text-primary"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0" style="font-size:0.8rem;">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>No. Addendum</th>
                                <th>Jenis</th>
                                <th class="text-end">Nominal Sebelum</th>
                                <th class="text-end">Nominal Baru</th>
                                <th>Tgl Efektif</th>
                                <th>Diinput Oleh</th>
                                <th>Berkas</th>
                                <th>Alasan</th>
                            </tr>
                        </thead>
                        <tbody id="histTableBody">
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light py-2 px-4 flex-shrink-0">
                <button type="button" class="btn btn-sm btn-secondary rounded-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    const container = document.getElementById('pengadaanItemsContainer');
    const btnAddTop = document.getElementById('btnAddPengadaanTop');
    const btnAddBottom = document.getElementById('btnAddPengadaanBottom');
    const summaryCountEl = document.getElementById('summaryCount');
    const summaryAmountEl = document.getElementById('summaryAmount');

    if (!container) return;

    const allMonthsList = [
        'JANUARI', 'FEBRUARI', 'MARET', 'APRIL', 'MEI', 'JUNI',
        'JULI', 'AGUSTUS', 'SEPTEMBER', 'OKTOBER', 'NOVEMBER', 'DESEMBER'
    ];
    const currentYearNum = new Date().getFullYear();
    const yearsList = [];
    for (let y = currentYearNum - 1; y <= currentYearNum + 4; y++) {
        yearsList.push(y);
    }

    // Helper Format Rupiah
    function formatRupiah(val) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0
        }).format(val || 0);
    }

    function getMonthOptionsHtml(selectedMonth) {
        return allMonthsList.map(m => `<option value="${m}" ${m === selectedMonth ? 'selected' : ''}>${m}</option>`).join('');
    }

    function getYearOptionsHtml(selectedYear) {
        return yearsList.map(y => `<option value="${y}" ${parseInt(y, 10) === parseInt(selectedYear, 10) ? 'selected' : ''}>${y}</option>`).join('');
    }

    // Update Live Total Calculation across cards
    function updateSummary() {
        const rows = container.querySelectorAll('.pengadaan-item-card');
        let total = 0;
        rows.forEach(row => {
            const amountInput = row.querySelector('.item-po-amount');
            if (amountInput) {
                total += parseFloat(amountInput.value) || 0;
            }
        });

        if (summaryCountEl) {
            summaryCountEl.textContent = rows.length + ' Pengadaan';
        }
        if (summaryAmountEl) {
            summaryAmountEl.textContent = formatRupiah(total);
        }

        // Show/hide remove buttons: hide if only 1 row
        rows.forEach(row => {
            const removeBtn = row.querySelector('.btn-remove-item');
            if (removeBtn) {
                removeBtn.style.display = rows.length > 1 ? 'inline-block' : 'none';
            }
        });
    }

    // Update Kalkulator Balance Schedule pada sebuah Card MRC
    function updateCardScheduleBalance(card) {
        if (!card) return;
        const poAmountInput = card.querySelector('.item-po-amount');
        const poAmount = parseFloat(poAmountInput ? poAmountInput.value : 0) || 0;

        const schedRows = card.querySelectorAll('.schedule-item-row');
        let totalSched = 0;
        schedRows.forEach(sr => {
            const nomInput = sr.querySelector('.sched-nominal-input');
            if (nomInput) {
                totalSched += parseFloat(nomInput.value) || 0;
            }
        });

        const totalDisplay = card.querySelector('.sched-total-text');
        const balanceBadge = card.querySelector('.sched-balance-badge');

        if (totalDisplay) {
            totalDisplay.textContent = formatRupiah(totalSched);
        }

        if (balanceBadge) {
            const diff = poAmount - totalSched;
            if (poAmount > 0 && Math.abs(diff) < 1) {
                balanceBadge.className = 'badge sched-balance-badge bg-success-subtle text-success border border-success-subtle px-2 py-1 fw-bold';
                balanceBadge.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>Pas 100% (Sesuai PO)';
            } else if (diff > 0) {
                balanceBadge.className = 'badge sched-balance-badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1 fw-bold';
                balanceBadge.innerHTML = `<i class="bi bi-exclamation-circle-fill me-1"></i>Belum dialokasikan: ${formatRupiah(diff)}`;
            } else if (diff < 0) {
                balanceBadge.className = 'badge sched-balance-badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 fw-bold';
                balanceBadge.innerHTML = `<i class="bi bi-x-circle-fill me-1"></i>Melebihi Nilai PO: +${formatRupiah(-diff)}`;
            } else {
                balanceBadge.className = 'badge sched-balance-badge bg-secondary-subtle text-secondary px-2 py-1';
                balanceBadge.textContent = 'Sisa: Rp 0';
            }
        }
    }

    // Refresh penomoran dan name attributes pada schedule rows di dalam card
    function refreshCardScheduleIndexes(card) {
        if (!card) return;
        const cardIdx = card.dataset.index || 0;
        const schedRows = card.querySelectorAll('.schedule-item-row');

        schedRows.forEach((sr, sIdx) => {
            sr.dataset.schedIdx = sIdx;
            const badge = sr.querySelector('.sched-index-badge');
            if (badge) badge.textContent = `Periode #${sIdx + 1}`;

            const nomInput = sr.querySelector('.sched-nominal-input');
            if (nomInput) nomInput.name = `items[${cardIdx}][schedules][${sIdx}][nominal]`;

            const bulSelect = sr.querySelector('.sched-bulan-select');
            if (bulSelect) bulSelect.name = `items[${cardIdx}][schedules][${sIdx}][prognosa_periode]`;

            const thnSelect = sr.querySelector('.sched-tahun-select');
            if (thnSelect) thnSelect.name = `items[${cardIdx}][schedules][${sIdx}][prognosa_tahun]`;

            const delBtn = sr.querySelector('.btn-remove-sched-row');
            if (delBtn) {
                delBtn.style.display = schedRows.length > 1 ? 'inline-block' : 'none';
            }
        });

        updateCardScheduleBalance(card);
    }

    // Tambah 1 baris periode pembayaran baru pada card
    function addScheduleRowToCard(card) {
        if (!card) return;
        const cardIdx = card.dataset.index || 0;
        const listContainer = card.querySelector('.schedules-list');
        if (!listContainer) return;

        const schedRows = listContainer.querySelectorAll('.schedule-item-row');
        const nextIndex = schedRows.length;

        // Tentukan default bulan & tahun berikutnya
        let nextMonth = allMonthsList[new Date().getMonth()];
        let nextYear = currentYearNum;

        if (schedRows.length > 0) {
            const lastRow = schedRows[schedRows.length - 1];
            const lastMonthVal = lastRow.querySelector('.sched-bulan-select')?.value || nextMonth;
            const lastYearVal = parseInt(lastRow.querySelector('.sched-tahun-select')?.value || nextYear, 10);
            const lastMonthIdx = allMonthsList.indexOf(lastMonthVal);
            if (lastMonthIdx !== -1) {
                const advancedMonthIdx = lastMonthIdx + 1;
                if (advancedMonthIdx >= 12) {
                    nextMonth = allMonthsList[advancedMonthIdx % 12];
                    nextYear = lastYearVal + 1;
                } else {
                    nextMonth = allMonthsList[advancedMonthIdx];
                    nextYear = lastYearVal;
                }
            }
        }

        const newRowHtml = `
            <div class="schedule-item-row p-2 rounded-2 border bg-light d-flex align-items-center gap-2 animate__animated animate__fadeIn" data-sched-idx="${nextIndex}">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle py-1.5 px-2 fw-bold sched-index-badge" style="font-size: 0.72rem; min-width: 80px;">
                    Periode #${nextIndex + 1}
                </span>
                <div class="flex-grow-1" style="min-width: 150px;">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white fw-bold text-muted" style="font-size: 0.72rem;">Rp</span>
                        <input type="number" step="any" min="0" name="items[${cardIdx}][schedules][${nextIndex}][nominal]" class="form-control form-control-sm sched-nominal-input" placeholder="Nominal Bulanan">
                    </div>
                </div>
                <div style="min-width: 125px;">
                    <select name="items[${cardIdx}][schedules][${nextIndex}][prognosa_periode]" class="form-select form-select-sm sched-bulan-select">
                        ${getMonthOptionsHtml(nextMonth)}
                    </select>
                </div>
                <div style="min-width: 95px;">
                    <select name="items[${cardIdx}][schedules][${nextIndex}][prognosa_tahun]" class="form-select form-select-sm sched-tahun-select">
                        ${getYearOptionsHtml(nextYear)}
                    </select>
                </div>
                <button type="button" class="btn btn-xs btn-outline-danger p-1 rounded-2 btn-remove-sched-row" title="Hapus periode ini">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        `;

        listContainer.insertAdjacentHTML('beforeend', newRowHtml);
        const addedRow = listContainer.lastElementChild;
        attachScheduleRowEvents(addedRow, card);
        refreshCardScheduleIndexes(card);

        // Autofocus nominal input
        setTimeout(() => {
            const nomInput = addedRow.querySelector('.sched-nominal-input');
            if (nomInput) nomInput.focus();
        }, 50);
    }

    function attachScheduleRowEvents(row, card) {
        if (!row) return;

        const nomInput = row.querySelector('.sched-nominal-input');
        if (nomInput) {
            nomInput.addEventListener('input', () => updateCardScheduleBalance(card));
        }

        const delBtn = row.querySelector('.btn-remove-sched-row');
        if (delBtn) {
            delBtn.addEventListener('click', function(e) {
                if (e) {
                    e.preventDefault();
                    e.stopPropagation();
                }
                const allScheds = card.querySelectorAll('.schedule-item-row');
                if (allScheds.length > 1) {
                    row.remove();
                    refreshCardScheduleIndexes(card);
                }
            });
        }
    }

    // Refresh row numbering for all cards
    function refreshRowNumbers() {
        const rows = container.querySelectorAll('.pengadaan-item-card');
        rows.forEach((row, idx) => {
            row.dataset.index = idx;
            const badge = row.querySelector('.item-badge');
            if (badge) badge.textContent = 'Pengadaan #' + (idx + 1);

            // Update input names for indexed array submission
            row.querySelectorAll('input, select').forEach(field => {
                if (field.name && field.name.includes('items[')) {
                    field.name = field.name.replace(/items\[\d+\]/, `items[${idx}]`);
                }
            });

            refreshCardScheduleIndexes(row);
        });
        updateSummary();
    }

    // Toggle tombol Tambah Pengadaan berdasarkan Termin (OTC = Tunggal/Locked, MRC = Multi/Allowed)
    function syncAddButtonState() {
        const allCards = container.querySelectorAll('.pengadaan-item-card');
        const firstTermin = allCards[0]?.querySelector('.item-termin-type')?.value || 'OTC';
        const isOtc = (firstTermin === 'OTC');

        const noticeTop = document.getElementById('otcNoticeTop');
        const noticeBottom = document.getElementById('otcNoticeBottom');

        if (isOtc) {
            if (btnAddTop) btnAddTop.style.setProperty('display', 'none', 'important');
            if (btnAddBottom) btnAddBottom.style.setProperty('display', 'none', 'important');
            if (noticeTop) {
                noticeTop.classList.remove('d-none');
                noticeTop.classList.add('d-inline-flex');
            }
            if (noticeBottom) {
                noticeBottom.classList.remove('d-none');
                noticeBottom.classList.add('d-inline-flex');
            }
        } else {
            if (btnAddTop) btnAddTop.style.setProperty('display', 'inline-flex', 'important');
            if (btnAddBottom) btnAddBottom.style.setProperty('display', 'inline-flex', 'important');
            if (noticeTop) {
                noticeTop.classList.add('d-none');
                noticeTop.classList.remove('d-inline-flex');
            }
            if (noticeBottom) {
                noticeBottom.classList.add('d-none');
                noticeBottom.classList.remove('d-inline-flex');
            }
        }
    }

    // Add exactly ONE new pengadaan item per click
    let isAdding = false;
    function addNewPengadaanItem(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }

        const allCards = container.querySelectorAll('.pengadaan-item-card');
        const firstTermin = allCards[0]?.querySelector('.item-termin-type')?.value || 'OTC';
        if (firstTermin === 'OTC') {
            syncAddButtonState();
            return;
        }

        if (isAdding) return;
        isAdding = true;
        setTimeout(() => { isAdding = false; }, 350);

        const newIndex = allCards.length;
        const currentDate = new Date().toISOString().split('T')[0];

        // Suggest next PO number based on first row if filled
        let suggestedPoNumber = '';
        const firstPo = container.querySelector('.item-po-number');
        if (firstPo && firstPo.value.trim()) {
            const base = firstPo.value.trim();
            const match = base.match(/^(.*?)(\d+)$/);
            if (match) {
                const prefix = match[1];
                const num = parseInt(match[2], 10) + newIndex;
                suggestedPoNumber = prefix + String(num).padStart(match[2].length, '0');
            }
        }

        const curMonthIdx = new Date().getMonth();
        const defMonth = allMonthsList[curMonthIdx];
        const defYear = currentYearNum;

        const cardHtml = `
            <div class="card border rounded-3 p-3 shadow-none pengadaan-item-card animate__animated animate__fadeIn" data-index="${newIndex}" style="background-color: #f8fafc; border-left: 4px solid #0d6efd !important;">
                <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary px-3 py-1.5 fw-semibold item-badge">Pengadaan #${newIndex + 1}</span>
                        <span class="badge bg-primary text-white px-2 py-1 item-termin-badge fw-bold" style="font-size: 0.72rem;">MRC</span>
                    </div>
                    <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2 btn-remove-item rounded-2" style="font-size: 0.72rem;">
                        <i class="bi bi-trash me-1"></i>Hapus Kolom Ini
                    </button>
                </div>

                <div class="row g-2">
                    <!-- Termin Pembayaran (OTC / MRC) -->
                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-dark">
                            <i class="bi bi-tags-fill me-1 text-primary"></i>Termin Pembayaran <span class="text-danger">*</span>
                        </label>
                        <select name="items[${newIndex}][termin_type]" class="form-select form-select-sm rounded-3 item-termin-type fw-bold text-dark" required>
                            <option value="MRC" selected>MRC</option>
                            <option value="OTC">OTC</option>
                        </select>
                    </div>

                    <!-- Nomor PO -->
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-dark">Nomor PO / SPK Pengadaan <span class="text-danger">*</span></label>
                        <input type="text" name="items[${newIndex}][po_number]" class="form-control form-control-sm rounded-3 item-po-number" placeholder="Contoh: PO/2026/10/PROC-00${newIndex + 1}" value="${suggestedPoNumber}" required>
                    </div>

                    <!-- Nama Rekanan / Vendor -->
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold text-dark">Nama Rekanan / Vendor <span class="text-danger">*</span></label>
                        <input list="vendorListOptions" name="items[${newIndex}][vendor_name]" class="form-control form-control-sm rounded-3 item-vendor-name" placeholder="Ketik atau pilih vendor..." required>
                    </div>

                    <!-- Judul / Perihal Pengadaan -->
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-dark">Judul / Perihal Pengadaan <span class="text-danger">*</span></label>
                        <input type="text" name="items[${newIndex}][po_title]" class="form-control form-control-sm rounded-3 item-po-title" placeholder="Contoh: Pengadaan Hardware Switch dan Fiber Optic Ruang Server" required>
                    </div>

                    <!-- Nilai Pesanan PO (Rp) -->
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-dark">Nilai Pesanan PO (Rp) <span class="text-danger">*</span></label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light fw-bold text-secondary">Rp</span>
                            <input type="number" step="any" name="items[${newIndex}][po_amount]" class="form-control rounded-end-3 item-po-amount" placeholder="Contoh: 100000000" min="0" required>
                        </div>
                    </div>

                    <!-- Tanggal Terbit Order -->
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-dark">Tanggal Terbit Order <span class="text-danger">*</span></label>
                        <input type="date" name="items[${newIndex}][order_date]" class="form-control form-control-sm rounded-3 item-order-date" value="${currentDate}" required>
                    </div>

                    <!-- Catatan Skema Termin (Sesuai Sketsa User) -->
                    <div class="col-12 mrc-notes-field">
                        <label class="form-label small fw-semibold text-dark">
                            <i class="bi bi-pencil-square me-1 text-primary"></i>Catatan <span class="text-muted fw-normal">(Ini diisi untuk keterangan Termin 1, 2, 3, 4 dst.)</span>
                        </label>
                        <input type="text" name="items[${newIndex}][notes]" class="form-control form-control-sm rounded-3 item-po-notes" 
                               placeholder="Contoh: Termin 1 (20% DP), Termin 2 (40% UAT), Termin 3 (20%), Termin 4 (20% Pelunasan)">
                        <small class="text-muted" style="font-size: 0.68rem;">
                            <i class="bi bi-info-circle me-1"></i>Catatan ini menjadi informasi bahwa proyek ini memiliki PO dengan termin pembayaran bertahap.
                        </small>
                    </div>

                    <!-- Bagian Khusus OTC (Single Pembayaran 1 Bulan Target) -->
                    <div class="col-12 otc-periode-field" style="display: none;">
                        <label class="form-label small fw-semibold text-dark">
                            Periode Bulan &amp; Tahun (Masuk Prognosa) <span class="text-danger">*</span>
                        </label>
                        <div class="row g-2 align-items-center">
                            <div class="col-md-4">
                                <select name="items[${newIndex}][prognosa_periode]" class="form-select form-select-sm rounded-3 item-prognosa-periode" disabled>
                                    ${getMonthOptionsHtml(defMonth)}
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select name="items[${newIndex}][prognosa_tahun]" class="form-select form-select-sm rounded-3 item-prognosa-tahun" disabled>
                                    ${getYearOptionsHtml(defYear)}
                                </select>
                            </div>
                            <div class="col-md-5">
                                <span class="text-muted small" style="font-size: 0.72rem;">
                                    <i class="bi bi-info-circle me-1 text-warning"></i>Pengadaan OTC bersifat pembayaran tunggal lunas.
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Bagian Khusus MRC: Rincian Periode Pembayaran (Sesuai Sketsa User) -->
                    <div class="col-12 mrc-schedules-section mt-2">
                        <div class="card border rounded-3 p-3 bg-white shadow-xs">
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                <div>
                                    <h6 class="fw-bold text-primary mb-0" style="font-size: 0.85rem;">
                                        <i class="bi bi-calendar3-range-fill me-1.5"></i>Rincian Periode Pembayaran (Masuk ke Prognosa)
                                    </h6>
                                    <small class="text-muted" style="font-size: 0.7rem;">Pecahan nominal bulanan dan periode (Bulan &amp; Tahun tanpa tanggal) yang dialokasikan ke Prognosa.</small>
                                </div>
                                <button type="button" class="btn btn-xs btn-outline-primary fw-bold px-2.5 py-1 rounded-2 btn-add-sched-row">
                                    <i class="bi bi-plus-circle-fill me-1"></i>Periode Pembayaran
                                </button>
                            </div>

                            <!-- Container Baris Periode Pembayaran -->
                            <div class="schedules-list d-flex flex-column gap-2 mb-2">
                                <div class="schedule-item-row p-2 rounded-2 border bg-light d-flex align-items-center gap-2" data-sched-idx="0">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle py-1.5 px-2 fw-bold sched-index-badge" style="font-size: 0.72rem; min-width: 80px;">
                                        Periode #1
                                    </span>
                                    <div class="flex-grow-1" style="min-width: 150px;">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text bg-white fw-bold text-muted" style="font-size: 0.72rem;">Rp</span>
                                            <input type="number" step="any" min="0" name="items[${newIndex}][schedules][0][nominal]" class="form-control form-control-sm sched-nominal-input" placeholder="Nominal Bulanan">
                                        </div>
                                    </div>
                                    <div style="min-width: 125px;">
                                        <select name="items[${newIndex}][schedules][0][prognosa_periode]" class="form-select form-select-sm sched-bulan-select">
                                            ${getMonthOptionsHtml(defMonth)}
                                        </select>
                                    </div>
                                    <div style="min-width: 95px;">
                                        <select name="items[${newIndex}][schedules][0][prognosa_tahun]" class="form-select form-select-sm sched-tahun-select">
                                            ${getYearOptionsHtml(defYear)}
                                        </select>
                                    </div>
                                    <button type="button" class="btn btn-xs btn-outline-danger p-1 rounded-2 btn-remove-sched-row" title="Hapus periode ini" style="display: none;">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Bottom Add Button & Live Counter -->
                            <div class="d-flex flex-wrap justify-content-between align-items-center pt-2 border-top gap-2">
                                <button type="button" class="btn btn-xs btn-outline-primary fw-bold px-2.5 py-1 rounded-2 btn-add-sched-row-bottom">
                                    <i class="bi bi-plus-lg me-1"></i>Periode Pembayaran
                                </button>
                                <div class="d-flex align-items-center gap-2 small">
                                    <span class="text-muted" style="font-size: 0.72rem;">Total Terjadwal:</span>
                                    <strong class="sched-total-text text-primary" style="font-size: 0.78rem;">Rp 0</strong>
                                    <span class="badge sched-balance-badge bg-secondary-subtle text-secondary" style="font-size: 0.7rem;">Sisa: Rp 0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;

        container.insertAdjacentHTML('beforeend', cardHtml);
        const newCard = container.lastElementChild;
        attachRowEvents(newCard);
        refreshRowNumbers();
        syncAddButtonState();

        setTimeout(() => {
            newCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            const inputTarget = newCard.querySelector('.item-po-number');
            if (inputTarget) inputTarget.focus();
        }, 60);
    }

    // Attach listeners to a row card
    function attachRowEvents(row) {
        if (!row) return;

        // Remove card button
        const removeBtn = row.querySelector('.btn-remove-item');
        if (removeBtn) {
            removeBtn.addEventListener('click', function(e) {
                if (e) {
                    e.preventDefault();
                    e.stopPropagation();
                }
                const allRows = container.querySelectorAll('.pengadaan-item-card');
                if (allRows.length > 1) {
                    row.remove();
                    refreshRowNumbers();
                    syncAddButtonState();
                }
            });
        }

        // Amount input
        const amountInput = row.querySelector('.item-po-amount');
        if (amountInput) {
            amountInput.addEventListener('input', function() {
                updateSummary();
                // Jika baru ada 1 schedule row dan nilainya belum diisi, auto-isi dengan nilai PO
                const schedRows = row.querySelectorAll('.schedule-item-row');
                if (schedRows.length === 1) {
                    const firstNomInput = schedRows[0].querySelector('.sched-nominal-input');
                    if (firstNomInput && (!firstNomInput.value || parseFloat(firstNomInput.value) === 0)) {
                        firstNomInput.value = amountInput.value;
                    }
                }
                updateCardScheduleBalance(row);
            });
        }

        // Schedule Add Buttons inside Card
        const btnAddSched = row.querySelector('.btn-add-sched-row');
        const btnAddSchedBottom = row.querySelector('.btn-add-sched-row-bottom');

        if (btnAddSched) {
            btnAddSched.addEventListener('click', function(e) {
                if (e) e.preventDefault();
                addScheduleRowToCard(row);
            });
        }
        if (btnAddSchedBottom) {
            btnAddSchedBottom.addEventListener('click', function(e) {
                if (e) e.preventDefault();
                addScheduleRowToCard(row);
            });
        }

        // Existing schedule rows in card
        row.querySelectorAll('.schedule-item-row').forEach(sr => attachScheduleRowEvents(sr, row));

        // Termin change listener (OTC / MRC)
        const terminSelect = row.querySelector('.item-termin-type');
        const terminBadge = row.querySelector('.item-termin-badge');
        const otcField = row.querySelector('.otc-periode-field');
        const mrcNotesField = row.querySelector('.mrc-notes-field');
        const mrcSchedSection = row.querySelector('.mrc-schedules-section');

        if (terminSelect && terminBadge) {
            function syncTerminStyle() {
                const val = terminSelect.value;
                terminBadge.textContent = val;

                if (val === 'MRC') {
                    terminBadge.className = 'badge bg-primary text-white px-2 py-1 item-termin-badge fw-bold';
                    row.style.borderLeft = '4px solid #0d6efd';

                    if (otcField) {
                        otcField.style.display = 'none';
                        otcField.querySelectorAll('select').forEach(s => s.disabled = true);
                    }
                    if (mrcNotesField) mrcNotesField.style.display = 'block';
                    if (mrcSchedSection) {
                        mrcSchedSection.style.display = 'block';
                        mrcSchedSection.querySelectorAll('input, select').forEach(el => el.disabled = false);

                        // Pastikan ada minimal 1 schedule row
                        const schedRows = mrcSchedSection.querySelectorAll('.schedule-item-row');
                        if (schedRows.length === 0) {
                            addScheduleRowToCard(row);
                        } else if (schedRows.length === 1 && amountInput && amountInput.value) {
                            const firstNomInput = schedRows[0].querySelector('.sched-nominal-input');
                            if (firstNomInput && !firstNomInput.value) {
                                firstNomInput.value = amountInput.value;
                            }
                        }
                    }
                    updateCardScheduleBalance(row);
                } else {
                    terminBadge.className = 'badge bg-warning text-dark px-2 py-1 item-termin-badge fw-bold';
                    row.style.borderLeft = '4px solid #ffc107';

                    const allCards = container.querySelectorAll('.pengadaan-item-card');
                    if (allCards.length > 1) {
                        alert('Termin OTC (One-Time Charge) bersifat pembayaran tunggal. Hapus pengadaan lainnya terlebih dahulu jika ingin beralih ke termin OTC.');
                        terminSelect.value = 'MRC';
                        syncTerminStyle();
                        return;
                    }

                    if (otcField) {
                        otcField.style.display = 'block';
                        otcField.querySelectorAll('select').forEach(s => s.disabled = false);
                    }
                    if (mrcNotesField) mrcNotesField.style.display = 'none';
                    if (mrcSchedSection) {
                        mrcSchedSection.style.display = 'none';
                        mrcSchedSection.querySelectorAll('input, select').forEach(el => el.disabled = true);
                    }
                }

                syncAddButtonState();
            }

            terminSelect.addEventListener('change', syncTerminStyle);
            syncTerminStyle();
        }
    }

    // Initialize existing rows
    container.querySelectorAll('.pengadaan-item-card').forEach(attachRowEvents);

    // Add buttons
    if (btnAddTop) btnAddTop.addEventListener('click', addNewPengadaanItem);
    if (btnAddBottom) btnAddBottom.addEventListener('click', addNewPengadaanItem);

    // Initial state check for OTC / MRC
    syncAddButtonState();

    // Initial calculation
    updateSummary();

    // =========================================================================
    // MODAL AMANDEMEN PO HANDLERS
    // =========================================================================
    const modalAmdEl = document.getElementById('modalAddendumPO');
    const formAmd = document.getElementById('formAddendumPO');
    const amdPoNumberEl = document.getElementById('amdPoNumber');
    const amdVendorNameEl = document.getElementById('amdVendorName');
    const amdProjectIdEl = document.getElementById('amdProjectId');
    const amdProjectNameEl = document.getElementById('amdProjectName');
    const amdPoAmountFormattedEl = document.getElementById('amdPoAmountFormatted');
    const amdJenisSelect = document.getElementById('amdJenisAddendum');
    const amdNominalBaruInput = document.getElementById('amdNominalBaruInput');
    const amdSelisihLabel = document.getElementById('amdSelisihLabel');
    const amdMrcSection = document.getElementById('amdMrcScheduleSection');
    const amdSchedulesContainer = document.getElementById('amdSchedulesContainer');
    const amdBtnAddSchedule = document.getElementById('amdBtnAddSchedule');
    const amdTotalScheduleAmountEl = document.getElementById('amdTotalScheduleAmount');

    let currentPoAmount = 0;
    let currentTerminType = 'OTC';

    const indoMonths = [
        'JANUARI', 'FEBRUARI', 'MARET', 'APRIL', 'MEI', 'JUNI',
        'JULI', 'AGUSTUS', 'SEPTEMBER', 'OKTOBER', 'NOVEMBER', 'DESEMBER'
    ];

    function formatRupiah(num) {
        return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
    }

    function calculateAmdDiff() {
        let newNominal = 0;
        if (currentTerminType === 'MRC' && (amdJenisSelect.value === 'jadwal_termin' || amdJenisSelect.value === 'keduanya')) {
            let totalSched = 0;
            amdSchedulesContainer.querySelectorAll('.amd-sched-nom').forEach(inp => {
                const clean = parseFloat((inp.value || '').replace(/[^\d]/g, '')) || 0;
                totalSched += clean;
            });
            newNominal = totalSched;
            amdTotalScheduleAmountEl.textContent = formatRupiah(totalSched);
            amdNominalBaruInput.value = totalSched > 0 ? totalSched : '';
        } else {
            const clean = parseFloat((amdNominalBaruInput.value || '').replace(/[^\d]/g, '')) || 0;
            newNominal = clean;
        }

        const diff = newNominal - currentPoAmount;
        if (diff > 0) {
            amdSelisihLabel.innerHTML = `<span class="text-success"><i class="bi bi-arrow-up"></i> Bertambah ${formatRupiah(diff)}</span>`;
        } else if (diff < 0) {
            amdSelisihLabel.innerHTML = `<span class="text-danger"><i class="bi bi-arrow-down"></i> Berkurang ${formatRupiah(Math.abs(diff))}</span>`;
        } else {
            amdSelisihLabel.innerHTML = `<span class="text-muted">Tidak ada perubahan nominal</span>`;
        }
    }

    function renderAmdScheduleRow(nominal = '', bulan = '', tahun = '') {
        const rowId = Date.now() + Math.random().toString(36).substr(2, 4);
        const currentYear = new Date().getFullYear();
        let monthOptions = '';
        indoMonths.forEach(m => {
            const sel = (bulan && bulan.toUpperCase() === m) ? 'selected' : '';
            monthOptions += `<option value="${m}" ${sel}>${m}</option>`;
        });

        let yearOptions = '';
        for (let y = currentYear - 1; y <= currentYear + 4; y++) {
            const sel = (parseInt(tahun) === y || (!tahun && y === currentYear)) ? 'selected' : '';
            yearOptions += `<option value="${y}" ${sel}>${y}</option>`;
        }

        const div = document.createElement('div');
        div.className = 'd-flex align-items-center gap-2 p-2 border rounded-3 bg-light amd-sched-row';
        div.innerHTML = `
            <div class="input-group input-group-sm" style="flex: 2;">
                <span class="input-group-text bg-white">Rp</span>
                <input type="text" name="schedules[${rowId}][nominal]" class="form-control form-control-sm amd-sched-nom" placeholder="Nominal" value="${nominal}" required>
            </div>
            <div style="flex: 1.5;">
                <select name="schedules[${rowId}][prognosa_periode]" class="form-select form-select-sm">
                    ${monthOptions}
                </select>
            </div>
            <div style="flex: 1;">
                <select name="schedules[${rowId}][prognosa_tahun]" class="form-select form-select-sm">
                    ${yearOptions}
                </select>
            </div>
            <button type="button" class="btn btn-sm btn-outline-danger btn-remove-amd-sched px-2" title="Hapus Periode">
                <i class="bi bi-trash"></i>
            </button>
        `;

        div.querySelector('.amd-sched-nom').addEventListener('input', calculateAmdDiff);
        div.querySelector('.btn-remove-amd-sched').addEventListener('click', function() {
            if (amdSchedulesContainer.querySelectorAll('.amd-sched-row').length > 1) {
                div.remove();
                calculateAmdDiff();
            } else {
                alert('Minimal harus ada 1 periode termin untuk PO MRC.');
            }
        });

        amdSchedulesContainer.appendChild(div);
    }

    if (amdBtnAddSchedule) {
        amdBtnAddSchedule.addEventListener('click', function() {
            renderAmdScheduleRow();
        });
    }

    if (amdJenisSelect) {
        amdJenisSelect.addEventListener('change', function() {
            if (currentTerminType === 'MRC' && (this.value === 'jadwal_termin' || this.value === 'keduanya')) {
                amdMrcSection.style.display = 'block';
                amdMrcSection.querySelectorAll('input, select').forEach(el => el.disabled = false);
            } else {
                amdMrcSection.style.display = 'none';
                amdMrcSection.querySelectorAll('input, select').forEach(el => el.disabled = true);
            }
            calculateAmdDiff();
        });
    }

    if (amdNominalBaruInput) {
        amdNominalBaruInput.addEventListener('input', calculateAmdDiff);
    }

    document.querySelectorAll('.btn-open-addendum-modal').forEach(btn => {
        btn.addEventListener('click', function() {
            const poId = this.dataset.poId;
            const poNum = this.dataset.poNumber;
            const poTitle = this.dataset.poTitle;
            currentPoAmount = parseFloat(this.dataset.poAmount) || 0;
            currentTerminType = (this.dataset.terminType || 'OTC').toUpperCase();

            formAmd.action = `/procurement/orders/${poId}/addendums`;
            amdPoNumberEl.textContent = poNum + ' - ' + poTitle;
            amdVendorNameEl.textContent = this.dataset.vendorName || '-';
            amdProjectIdEl.textContent = this.dataset.projectId || '-';
            amdProjectNameEl.textContent = this.dataset.projectName || '';
            amdPoAmountFormattedEl.textContent = this.dataset.poAmountFormatted || formatRupiah(currentPoAmount);
            amdNominalBaruInput.value = currentPoAmount;

            formAmd.querySelector('[name="addendum_number"]').value = '';
            formAmd.querySelector('[name="keterangan_alasan"]').value = '';
            amdJenisSelect.value = (currentTerminType === 'MRC') ? 'keduanya' : 'nilai_nominal';

            amdSchedulesContainer.innerHTML = '';
            let schedules = [];
            try {
                schedules = JSON.parse(this.dataset.schedules || '[]');
            } catch(e) { schedules = []; }

            if (currentTerminType === 'MRC') {
                amdMrcSection.style.display = 'block';
                amdMrcSection.querySelectorAll('input, select').forEach(el => el.disabled = false);
                if (Array.isArray(schedules) && schedules.length > 0) {
                    schedules.forEach(s => {
                        renderAmdScheduleRow(s.nominal, s.prognosa_periode, s.prognosa_tahun);
                    });
                } else {
                    renderAmdScheduleRow(currentPoAmount, '', '');
                }
            } else {
                amdMrcSection.style.display = 'none';
                amdMrcSection.querySelectorAll('input, select').forEach(el => el.disabled = true);
            }

            calculateAmdDiff();

            const modal = new bootstrap.Modal(modalAmdEl);
            modal.show();
        });
    });

    // Riwayat Addendum Modal
    const modalHistEl = document.getElementById('modalAddendumHistory');
    const histPoNumberEl = document.getElementById('histPoNumber');
    const histTableBodyEl = document.getElementById('histTableBody');

    document.querySelectorAll('.btn-view-addendum-history').forEach(btn => {
        btn.addEventListener('click', function() {
            const poNum = this.dataset.poNumber;
            let addendums = [];
            try {
                addendums = JSON.parse(this.dataset.addendums || '[]');
            } catch(e) { addendums = []; }

            histPoNumberEl.textContent = poNum;
            histTableBodyEl.innerHTML = '';

            if (Array.isArray(addendums) && addendums.length > 0) {
                addendums.forEach((amd, idx) => {
                    const row = document.createElement('tr');
                    const fileLink = amd.file_surat_pdf 
                        ? `<a href="/procurement/addendums/${amd.id}/file" class="btn btn-xs btn-outline-danger py-0 px-2" style="font-size:0.7rem;"><i class="bi bi-file-pdf"></i> Unduh</a>` 
                        : `<span class="text-muted">-</span>`;
                    
                    const jenisBadge = amd.jenis_addendum === 'nilai_nominal' 
                        ? '<span class="badge bg-primary">Nilai</span>' 
                        : (amd.jenis_addendum === 'jadwal_termin' 
                            ? '<span class="badge bg-warning text-dark">Termin</span>' 
                            : '<span class="badge bg-info text-dark">Nilai & Termin</span>');

                    const creator = amd.created_by || {};
                    const creatorName = creator.name || 'Staf';
                    const cRole = (creator.role || '').toLowerCase();
                    let badgeStyle = 'background-color:#f1f5f9; color:#475569; border:1px solid #cbd5e1;';
                    let roleName = (creator.role || 'STAF').toUpperCase();
                    if (cRole === 'osm_service_manager') {
                        badgeStyle = 'background-color:#e0f2fe; color:#0369a1; border:1px solid #bae6fd;';
                        roleName = 'SERVICE MANAGER';
                    } else if (cRole === 'osm_qc') {
                        badgeStyle = 'background-color:#ecfeff; color:#0e7490; border:1px solid #a5f3fc;';
                        roleName = 'QC';
                    } else if (cRole === 'dmo') {
                        badgeStyle = 'background-color:#fef3c7; color:#92400e; border:1px solid #fde68a;';
                        roleName = 'DMO';
                    } else if (cRole === 'procurement') {
                        badgeStyle = 'background-color:#ede9fe; color:#6d28d9; border:1px solid #ddd6fe;';
                        roleName = 'PROCUREMENT';
                    }
                    const creatorHtml = `<div><strong class="text-dark">${creatorName}</strong><br><span class="badge rounded-pill mt-0.5" style="${badgeStyle} font-size: 0.65rem;">${roleName}</span></div>`;

                    row.innerHTML = `
                        <td>${idx + 1}</td>
                        <td class="fw-bold text-primary">${amd.addendum_number}</td>
                        <td>${jenisBadge}</td>
                        <td class="text-end">${formatRupiah(amd.nominal_sebelumnya)}</td>
                        <td class="text-end fw-bold text-success">${formatRupiah(amd.nominal_baru)}</td>
                        <td>${amd.effective_date ? amd.effective_date.substring(0, 10) : '-'}</td>
                        <td>${creatorHtml}</td>
                        <td class="text-center">${fileLink}</td>
                        <td><small class="text-muted">${amd.keterangan_alasan || '-'}</small></td>
                    `;
                    histTableBodyEl.appendChild(row);
                });
            } else {
                histTableBodyEl.innerHTML = `<tr><td colspan="9" class="text-center text-muted py-3">Belum ada catatan riwayat addendum untuk PO ini.</td></tr>`;
            }

            const modal = new bootstrap.Modal(modalHistEl);
            modal.show();
        });
    });
})();
</script>
@endpush

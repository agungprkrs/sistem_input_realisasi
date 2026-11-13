{{-- Modal Partial: Quick Project Detail for Service Manager & QC --}}
<div class="modal-header border-0 pb-0 pt-4 px-4 bg-light">
    <div class="d-flex align-items-start justify-content-between w-100 flex-wrap gap-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                <span class="badge bg-primary px-2.5 py-1 rounded-pill fw-bold" style="font-size:0.75rem;">
                    <i class="bi bi-folder2-open me-1"></i>{{ $kontrak ? $kontrak->project_id : $projectId }}
                </span>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 rounded-pill fw-semibold" style="font-size:0.75rem;">
                    <i class="bi bi-person-badge me-1"></i>SM: {{ $kontrak && $kontrak->service_manager ? $kontrak->service_manager : '—' }}
                </span>
                @if($kontrak && $kontrak->project_client)
                <span class="badge bg-secondary-subtle text-secondary px-2.5 py-1 rounded-pill fw-semibold" style="font-size:0.75rem;">
                    <i class="bi bi-building me-1"></i>Klien: {{ $kontrak->project_client }}
                </span>
                @endif
                @if(auth()->user()->hasRole('osm_qc'))
                <span class="badge bg-info-subtle text-info border border-info-subtle px-2.5 py-1 rounded-pill fw-semibold" style="font-size:0.75rem;">
                    <i class="bi bi-shield-check me-1"></i>QC Supervised
                </span>
                @endif
            </div>
            <h5 class="fw-bold text-dark mb-1">{{ $kontrak ? $kontrak->project_name : $projectId }}</h5>
            <div class="text-muted small">
                <i class="bi bi-file-earmark-text me-1"></i>No. Kontrak: <strong>{{ $kontrak->contract_number ?? '—' }}</strong>
                &bull; <i class="bi bi-calendar-range me-1"></i>Periode: 
                @if($kontrak && $kontrak->start_date && $kontrak->end_date)
                    <strong>{{ \Carbon\Carbon::parse($kontrak->start_date)->format('d/m/Y') }}</strong> s/d <strong>{{ \Carbon\Carbon::parse($kontrak->end_date)->format('d/m/Y') }}</strong>
                @else
                    <strong>Th. {{ $tahun }}</strong>
                @endif
            </div>
        </div>
        <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
    </div>
</div>

<div class="modal-body p-4 bg-light">
    {{-- ── 1. RINGKASAN METRIK KEUANGAN & PAGU KONTRAK ────────────────── --}}
    <div class="row g-2 mb-3">
        <div class="col-sm-6 col-lg-3">
            <div class="p-3 bg-white rounded-3 border shadow-xs h-100">
                <div class="text-muted text-uppercase" style="font-size:0.68rem; font-weight:700; letter-spacing:0.04em;">Pagu Budget Kontrak</div>
                <div class="fs-6 fw-bold text-dark font-monospace mt-1">
                    Rp {{ number_format($budget, 0, ',', '.') }}
                </div>
                @if($kontrak && $kontrak->original_project_value && $kontrak->original_project_value != $budget)
                    <small class="text-muted" style="font-size:0.7rem;">
                        Awal: Rp {{ number_format($kontrak->original_project_value, 0, ',', '.') }}
                        @if($kontrak->approvedAddendums->count() > 0)
                            <span class="text-success fw-bold">(+{{ $kontrak->approvedAddendums->count() }} Addendum)</span>
                        @endif
                    </small>
                @else
                    <small class="text-muted" style="font-size:0.7rem;">Nilai Total Proyek</small>
                @endif
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="p-3 bg-white rounded-3 border shadow-xs h-100">
                <div class="text-muted text-uppercase" style="font-size:0.68rem; font-weight:700; letter-spacing:0.04em;">Realisasi Berjalan</div>
                <div class="fs-6 fw-bold text-success font-monospace mt-1">
                    Rp {{ number_format($totalRealisasi, 0, ',', '.') }}
                </div>
                <small class="text-muted" style="font-size:0.7rem;">Pengeluaran Riil Tercatat</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="p-3 bg-white rounded-3 border shadow-xs h-100">
                <div class="text-muted text-uppercase" style="font-size:0.68rem; font-weight:700; letter-spacing:0.04em;">Sisa Anggaran</div>
                <div class="fs-6 fw-bold font-monospace mt-1 {{ $sisaBudget < 0 ? 'text-danger' : 'text-primary' }}">
                    Rp {{ number_format($sisaBudget, 0, ',', '.') }}
                </div>
                <small class="text-muted" style="font-size:0.7rem;">{{ $sisaBudget < 0 ? 'Defisit / Over Budget' : 'Sisa Pagu Tersedia' }}</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="p-3 bg-white rounded-3 border shadow-xs h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted text-uppercase" style="font-size:0.68rem; font-weight:700; letter-spacing:0.04em;">Serapan Anggaran</span>
                    <span class="badge {{ $serapanPct >= 100 ? 'bg-danger' : ($serapanPct >= 80 ? 'bg-warning text-dark' : 'bg-success') }} rounded-pill" style="font-size:0.68rem;">
                        {{ $serapanPct }}%
                    </span>
                </div>
                <div class="progress mt-2" style="height: 6px; border-radius: 99px;">
                    <div class="progress-bar {{ $serapanPct >= 100 ? 'bg-danger' : ($serapanPct >= 80 ? 'bg-warning' : 'bg-success') }}" 
                         role="progressbar" style="width: {{ min(100, $serapanPct) }}%;"></div>
                </div>
                <small class="text-muted d-block mt-1" style="font-size:0.7rem;">Target Tahun {{ $tahun }}</small>
            </div>
        </div>
    </div>

    {{-- ── 2. TABS NAVIGASI DETAIL PROYEK ─────────────────────────────── --}}
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
        @php
            $defaultTab = ($orders->count() > 0) ? 'orders' : (($realisasi->count() > 0) ? 'realisasi' : (($bastos->count() > 0) ? 'basto' : 'prognosa'));
        @endphp
        <div class="card-header bg-white border-bottom p-2 px-3">
            <ul class="nav nav-pills card-header-pills gap-1" id="projectDetailTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $defaultTab === 'orders' ? 'active' : '' }} rounded-pill fw-semibold py-1.5 px-3" style="font-size:0.78rem;" id="tab-orders" data-bs-toggle="tab" data-bs-target="#content-orders" type="button" role="tab">
                        <i class="bi bi-cart-check me-1"></i>Rekanan Vendor &amp; PO ({{ $orders->count() }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $defaultTab === 'realisasi' ? 'active' : '' }} rounded-pill fw-semibold py-1.5 px-3" style="font-size:0.78rem;" id="tab-realisasi" data-bs-toggle="tab" data-bs-target="#content-realisasi" type="button" role="tab">
                        <i class="bi bi-receipt-cutoff me-1"></i>Transaksi Realisasi ({{ $realisasi->count() }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $defaultTab === 'basto' ? 'active' : '' }} rounded-pill fw-semibold py-1.5 px-3" style="font-size:0.78rem;" id="tab-basto" data-bs-toggle="tab" data-bs-target="#content-basto" type="button" role="tab">
                        <i class="bi bi-clipboard2-check me-1"></i>Dokumen BASTO &amp; QC ({{ $bastos->count() }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $defaultTab === 'prognosa' ? 'active' : '' }} rounded-pill fw-semibold py-1.5 px-3" style="font-size:0.78rem;" id="tab-prognosa" data-bs-toggle="tab" data-bs-target="#content-prognosa" type="button" role="tab">
                        <i class="bi bi-graph-up-arrow me-1"></i>Estimasi Prognosa ({{ $prognosas->count() }})
                    </button>
                </li>
            </ul>
        </div>

        <div class="card-body p-0">
            <div class="tab-content">
                {{-- ── TAB 1: REKANAN VENDOR & SURAT PESANAN (PO) ────────────── --}}
                <div class="tab-pane fade {{ $defaultTab === 'orders' ? 'show active' : '' }}" id="content-orders" role="tabpanel">
                    @if($orders->count() > 0)
                    <div class="table-responsive" style="max-height: 380px;">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.8rem;">
                            <thead class="table-light text-uppercase text-secondary sticky-top shadow-xs" style="font-size: 0.7rem;">
                                <tr>
                                    <th class="ps-3 py-2.5">Rekanan Vendor</th>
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
                                @foreach($orders as $po)
                                <tr>
                                    <td class="ps-3 fw-bold text-dark">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="rounded-circle bg-primary bg-opacity-10 text-primary p-1.5 d-flex align-items-center justify-content-center" style="width:28px; height:28px;">
                                                <i class="bi bi-building"></i>
                                            </div>
                                            <span class="text-truncate" style="max-width: 170px;" title="{{ $po->vendor_name }}">{{ $po->vendor_name }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="font-monospace fw-semibold text-primary">{{ $po->po_number }}</span>
                                        @if($po->created_by_user_id)
                                        <div class="text-muted" style="font-size:0.68rem;">By: {{ $po->createdBy->name ?? 'Pengadaan' }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark text-truncate" style="max-width: 200px;" title="{{ $po->po_title }}">{{ $po->po_title }}</div>
                                        @if($po->notes)
                                        <small class="text-primary text-truncate d-block" style="font-size:0.68rem;" title="{{ $po->notes }}"><i class="bi bi-info-circle me-0.5"></i>{{ $po->notes }}</small>
                                        @elseif($po->description)
                                        <small class="text-muted text-truncate d-block" style="max-width: 200px;">{{ $po->description }}</small>
                                        @endif
                                        @if(!empty($po->payment_schedules) && is_array($po->payment_schedules))
                                        <div class="mt-1 d-flex flex-wrap gap-1">
                                            @foreach($po->payment_schedules as $sIdx => $sch)
                                                <span class="badge bg-light text-secondary border py-0.5 px-1.5" style="font-size: 0.65rem;" title="Termin {{ $sIdx + 1 }}: Rp {{ number_format($sch['nominal'] ?? 0, 0, ',', '.') }}">
                                                    T{{ $sIdx + 1 }}: {{ substr($sch['prognosa_periode'] ?? '', 0, 3) }} '{{ substr((string)($sch['prognosa_tahun'] ?? ''), -2) }} (Rp {{ number_format(($sch['nominal'] ?? 0) / 1000000, 0) }}Jt)
                                                </span>
                                            @endforeach
                                        </div>
                                        @endif
                                    </td>
                                    <td class="text-end font-monospace fw-bold text-dark">
                                        Rp {{ number_format($po->po_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="text-center">
                                        <span class="badge {{ strtoupper($po->termin_type) === 'MRC' ? 'bg-info-subtle text-info border border-info-subtle' : 'bg-primary-subtle text-primary border border-primary-subtle' }} px-2 py-0.5 rounded-pill" style="font-size: 0.68rem;">
                                            {{ strtoupper($po->termin_type ?? 'OTC') }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border px-2 py-0.5 rounded-pill font-monospace" style="font-size: 0.68rem;">
                                            {{ $po->prognosa_periode ?: '—' }} {{ $po->prognosa_tahun ?: '' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div style="font-size:0.72rem;">
                                            <span class="text-muted">Order:</span> {{ $po->order_date ? \Carbon\Carbon::parse($po->order_date)->format('d/m/Y') : '—' }}
                                        </div>
                                        <div style="font-size:0.72rem;">
                                            <span class="text-muted">Due:</span> {{ $po->payment_due_date ? \Carbon\Carbon::parse($po->payment_due_date)->format('d/m/Y') : '—' }}
                                        </div>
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
                    {{-- EMPTY STATE: TIDAK DIPAKSAKAN SESUAI ARAHAN USER --}}
                    <div class="text-center py-5 px-4">
                        <div class="rounded-circle bg-secondary bg-opacity-10 text-secondary p-3 d-inline-flex align-items-center justify-content-center mb-2" style="width:54px; height:54px;">
                            <i class="bi bi-inbox fs-3"></i>
                        </div>
                        <h6 class="fw-bold text-dark mb-1">Belum Ada Rekanan Vendor / PO Pengadaan Terdaftar</h6>
                        <p class="text-muted small mb-0 mx-auto" style="max-width: 460px;">
                            Proyek ini belum memiliki data pengadaan (surat pesanan / PO) yang diterbitkan di sistem.
                            Data rekanan akan otomatis tampil di sini saat diterbitkan melalui modul PO / SPK Pengadaan.
                        </p>
                    </div>
                    @endif
                </div>

                {{-- ── TAB 2: TRANSAKSI REALISASI RIIL ───────────────────────── --}}
                <div class="tab-pane fade {{ $defaultTab === 'realisasi' ? 'show active' : '' }}" id="content-realisasi" role="tabpanel">
                    @if($realisasi->count() > 0)
                    <div class="table-responsive" style="max-height: 380px;">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.8rem;">
                            <thead class="table-light text-uppercase text-secondary sticky-top shadow-xs" style="font-size: 0.7rem;">
                                <tr>
                                    <th class="ps-3 py-2.5">Item Biaya / Uraian</th>
                                    <th>Rekanan / Vendor</th>
                                    <th class="text-center">Periode Bulan</th>
                                    <th class="text-end">Nilai Biaya (Rp)</th>
                                    <th>PIC Penginput</th>
                                    <th class="text-center">Status Bayar</th>
                                    <th class="pe-3">No. SPK / Invoice</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($realisasi as $r)
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-bold text-dark">{{ $r->item_biaya ?: 'Biaya Operasional' }}</div>
                                        <small class="text-muted">ID: {{ $r->project_id }}</small>
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-dark">{{ $r->vendor ?: '—' }}</span>
                                    </td>
                                    <td class="text-center font-monospace">
                                        <span class="badge bg-light text-dark border px-2 py-0.5 rounded-pill" style="font-size:0.68rem;">
                                            {{ $r->periode }} {{ $r->tahun }}
                                        </span>
                                    </td>
                                    <td class="text-end font-monospace fw-bold text-success">
                                        Rp {{ number_format($r->realisasi_biaya_final, 0, ',', '.') }}
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-muted border px-2 py-0.5 rounded-pill" style="font-size:0.68rem;">
                                            <i class="bi bi-person me-0.5"></i>{{ $r->pic ?: 'SYSTEM' }}
                                        </span>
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
                                    <td class="pe-3" style="font-size: 0.72rem;">
                                        @if($r->no_spk) <div><span class="text-muted">SPK:</span> {{ $r->no_spk }}</div> @endif
                                        @if($r->no_invoice) <div><span class="text-muted">INV:</span> {{ $r->no_invoice }}</div> @endif
                                        @if(!$r->no_spk && !$r->no_invoice) <span class="text-muted">—</span> @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="text-center py-5 px-4">
                        <div class="rounded-circle bg-secondary bg-opacity-10 text-secondary p-3 d-inline-flex align-items-center justify-content-center mb-2" style="width:54px; height:54px;">
                            <i class="bi bi-receipt fs-3"></i>
                        </div>
                        <h6 class="fw-bold text-dark mb-1">Belum Ada Transaksi Realisasi Tercatat</h6>
                        <p class="text-muted small mb-0">Belum ada pengeluaran riil yang dibukukan untuk proyek ini.</p>
                    </div>
                    @endif
                </div>

                {{-- ── TAB 3: DOKUMEN FISIK BASTO & QC ───────────────────────── --}}
                <div class="tab-pane fade {{ $defaultTab === 'basto' ? 'show active' : '' }}" id="content-basto" role="tabpanel">
                    @if($bastos->count() > 0)
                    <div class="table-responsive" style="max-height: 380px;">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.8rem;">
                            <thead class="table-light text-uppercase text-secondary sticky-top shadow-xs" style="font-size: 0.7rem;">
                                <tr>
                                    <th class="ps-3 py-2.5">Nomor BASTO</th>
                                    <th>Supply Chain / Rekanan</th>
                                    <th class="text-end">Nilai BASTO (Rp)</th>
                                    <th class="text-center">Status QC (Pengawasan Mutu)</th>
                                    <th class="text-center">Status Persetujuan SM</th>
                                    <th class="text-center pe-3">Lampiran Berkas</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($bastos as $b)
                                <tr>
                                    <td class="ps-3">
                                        <a href="{{ route('basto.show', $b->id) }}" target="_blank" class="fw-bold text-primary font-monospace text-decoration-none" title="Buka Detail BASTO">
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
                                            <span class="badge px-2.5 py-1 rounded-pill fw-bold" style="background-color: #dcfce7 !important; color: #166534 !important; border: 1px solid #86efac !important; font-size: 0.68rem;">
                                                <i class="bi bi-patch-check-fill me-0.5"></i>QC PASSED
                                            </span>
                                            @if($b->qc_verification_code)
                                            <div class="text-muted font-monospace" style="font-size:0.62rem;">{{ $b->qc_verification_code }}</div>
                                            @endif
                                        @elseif($b->qc_status === 'revision_needed')
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2.5 py-1 rounded-pill fw-bold" style="font-size: 0.68rem;">
                                                <i class="bi bi-exclamation-triangle-fill me-0.5"></i>Perlu Revisi Mutu
                                            </span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary px-2.5 py-1 rounded-pill" style="font-size: 0.68rem;">
                                                Menunggu QC
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge {{ $b->status === 'approved' ? 'bg-success-subtle text-success border border-success-subtle' : ($b->status === 'rejected' ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-primary-subtle text-primary border border-primary-subtle') }} rounded-pill px-2.5 py-1" style="font-size: 0.68rem;">
                                            {{ strtoupper($b->status) }}
                                        </span>
                                    </td>
                                    <td class="text-center pe-3">
                                        @if($b->attachment_file)
                                        <a href="{{ route('basto.attachment', $b->id) }}" target="_blank" class="btn btn-xs btn-outline-danger py-0.5 px-2 rounded-pill fw-semibold" style="font-size: 0.7rem;">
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
                    <div class="text-center py-5 px-4">
                        <div class="rounded-circle bg-secondary bg-opacity-10 text-secondary p-3 d-inline-flex align-items-center justify-content-center mb-2" style="width:54px; height:54px;">
                            <i class="bi bi-clipboard2-x fs-3"></i>
                        </div>
                        <h6 class="fw-bold text-dark mb-1">Belum Ada Dokumen BASTO Fisik Terdaftar</h6>
                        <p class="text-muted small mb-0">Belum ada berkas serah terima operasional (BASTO) yang diajukan untuk proyek ini.</p>
                    </div>
                    @endif
                </div>

                {{-- ── TAB 4: ESTIMASI PROGNOSA ──────────────────────────────── --}}
                <div class="tab-pane fade {{ $defaultTab === 'prognosa' ? 'show active' : '' }}" id="content-prognosa" role="tabpanel">
                    @if($prognosas->count() > 0)
                    <div class="table-responsive" style="max-height: 380px;">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.8rem;">
                            <thead class="table-light text-uppercase text-secondary sticky-top shadow-xs" style="font-size: 0.7rem;">
                                <tr>
                                    <th class="ps-3 py-2.5">Aktivitas Prognosa</th>
                                    <th>Periode Bulan &amp; Tahun</th>
                                    <th class="text-end">Nominal Proyeksi (Rp)</th>
                                    <th>Sumber Data</th>
                                    <th class="pe-3">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($prognosas as $prg)
                                <tr>
                                    <td class="ps-3 fw-bold text-dark">{{ $prg->activity ?: 'Estimasi Biaya Operasional' }}</td>
                                    <td>
                                        <span class="badge bg-light text-dark border px-2 py-0.5 rounded-pill font-monospace" style="font-size:0.68rem;">
                                            {{ $prg->periode }} {{ $prg->tahun_normalized ?? $prg->tahun_original ?? $tahun }}
                                        </span>
                                    </td>
                                    <td class="text-end font-monospace fw-bold text-primary">
                                        Rp {{ number_format($prg->prognosa_biaya, 0, ',', '.') }}
                                    </td>
                                    <td>
                                        @if($prg->data_source === 'procurement_po' || $prg->po_id)
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-0.5 rounded-pill" style="font-size:0.68rem;">
                                                <i class="bi bi-cart-check me-0.5"></i>PO Pengadaan
                                            </span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-0.5 rounded-pill" style="font-size:0.68rem;">
                                                <i class="bi bi-person me-0.5"></i>Estimasi SM
                                            </span>
                                        @endif
                                    </td>
                                    <td class="pe-3 text-muted" style="font-size: 0.72rem;">{{ $prg->keterangan ?: '—' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="text-center py-5 px-4">
                        <div class="rounded-circle bg-secondary bg-opacity-10 text-secondary p-3 d-inline-flex align-items-center justify-content-center mb-2" style="width:54px; height:54px;">
                            <i class="bi bi-graph-up fs-3"></i>
                        </div>
                        <h6 class="fw-bold text-dark mb-1">Belum Ada Estimasi Prognosa Terdaftar</h6>
                        <p class="text-muted small mb-0">Belum ada entri proyeksi biaya untuk proyek ini.</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal-footer border-0 pt-0 pb-4 px-4 bg-light d-flex justify-content-between align-items-center">
    <div class="text-muted small">
        <i class="bi bi-shield-lock me-1"></i>Aksesibilitas: Terbuka untuk Service Manager penanggung jawab, Tim QC, dan Administrator.
    </div>
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-outline-secondary rounded-3 px-3 fw-semibold shadow-xs" data-bs-dismiss="modal">Tutup</button>
        <a href="{{ route('prognosa.show', $kontrak ? $kontrak->project_id : $projectId) }}?tahun={{ $tahun }}" 
           class="btn btn-primary rounded-3 px-4 fw-bold shadow-sm" target="_blank">
            <i class="bi bi-bar-chart-steps me-1"></i> Buka Halaman Analisis &amp; Tren Lengkap
        </a>
    </div>
</div>

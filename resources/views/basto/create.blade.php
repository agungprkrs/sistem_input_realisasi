@extends('layouts.main')

@section('title', 'Buat BASTO Baru')
@section('page-title', 'Pengajuan BASTO Baru')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('basto.index') }}" class="text-decoration-none">BASTO</a></li>
    <li class="breadcrumb-item active">Buat Baru</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-xl-9">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-header bg-white border-0 pt-4 px-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-clipboard2-plus text-primary me-2"></i>Form Pengajuan BASTO</h5>
                        <p class="text-muted small mb-0 mt-1">Lengkapi data BASTO operasional berikut. Data kontrak &amp; finansial akan terisi otomatis saat Anda memilih Project ID.</p>
                    </div>
                    <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill fw-semibold fs-8">
                        <i class="bi bi-shield-check me-1"></i>{{ auth()->user()->hasRole('osm_qc') ? 'QC Submission' : 'DMO Submission' }}
                    </span>
                </div>
            </div>

            <div class="card-body p-4">
                @if($errors->any())
                <div class="alert alert-danger rounded-3 mb-4">
                    <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i>Terdapat kesalahan pengisian form:</div>
                    <ul class="mb-0 ps-3 small">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <form action="{{ route('basto.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    {{-- ── SECTION 1: IDENTITAS PROYEK ──────────────────────── --}}
                    <div class="bg-light rounded-4 p-3.5 p-md-4 mb-4 border">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <span class="badge bg-primary rounded-circle p-1.5"><i class="bi bi-folder2-open text-white"></i></span>
                            <h6 class="fw-bold text-dark mb-0 fs-7 text-uppercase letter-spacing-05">1. Identitas Proyek &amp; Penanggung Jawab</h6>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label fw-semibold text-dark small">Project ID <span class="text-danger">*</span></label>
                                <select name="project_id" id="projectIdSelect" class="form-select rounded-3 shadow-none" required>
                                    <option value="">-- Pilih Project --</option>
                                    @foreach($kontrakList as $k)
                                        @php
                                            $autoCostValue = (isset($k->total_realisasi) && $k->total_realisasi > 0) ? $k->total_realisasi : ($k->project_value ?? '');
                                            $autoCostBased = (!empty($k->costbased) && (float)$k->costbased > 0) ? $k->costbased : ($k->project_value ?? '');
                                        @endphp
                                        <option value="{{ $k->project_id }}"
                                                data-name="{{ $k->project_name }}"
                                                data-sm="{{ $k->service_manager }}"
                                                data-cost-no="{{ $k->contract_number ?? '' }}"
                                                data-cost-value="{{ $autoCostValue }}"
                                                data-cost-based="{{ $autoCostBased }}"
                                                data-cost-start="{{ $k->start_date ? \Carbon\Carbon::parse($k->start_date)->format('Y-m-d') : '' }}"
                                                data-cost-end="{{ $k->end_date ? \Carbon\Carbon::parse($k->end_date)->format('Y-m-d') : '' }}"
                                                data-supply-chain="{{ $k->resource_management ?? '' }}"
                                                {{ old('project_id', request('project_id')) === $k->project_id ? 'selected' : '' }}>
                                            {{ $k->project_id }} — {{ $k->project_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-7">
                                <label class="form-label fw-semibold text-dark small">Nama Project <span class="text-danger">*</span></label>
                                <input type="text" name="project_name" id="projectNameInput" class="form-control rounded-3 shadow-none"
                                       value="{{ old('project_name') }}" placeholder="Akan terisi otomatis saat memilih Project ID" required>
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold text-dark small">Service Manager Penerima (Approver) <span class="text-danger">*</span></label>
                                <select name="sm_user_id" id="smSelect" class="form-select rounded-3 shadow-none" required>
                                    <option value="">-- Pilih Service Manager --</option>
                                    @foreach($smList as $sm)
                                        <option value="{{ $sm->id }}" data-sm-name="{{ $sm->name }}" {{ old('sm_user_id') == $sm->id ? 'selected' : '' }}>
                                            {{ $sm->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Terpilih otomatis berdasarkan Service Manager pada Project ID yang Anda pilih.</small>
                            </div>
                        </div>
                    </div>

                    {{-- ── SECTION 2: INFORMASI FINANSIAL & KONTRAK (COST & SUPPLY CHAIN) ─ --}}
                    <div class="bg-light rounded-4 p-3.5 p-md-4 mb-4 border">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-success rounded-circle p-1.5"><i class="bi bi-cash-stack text-white"></i></span>
                                <h6 class="fw-bold text-dark mb-0 fs-7 text-uppercase letter-spacing-05">2. Informasi Finansial &amp; Kontrak Proyek</h6>
                            </div>
                            <span class="text-muted small"><i class="bi bi-magic me-1"></i>Otomatis sinkron dari master kontrak &amp; pengadaan</span>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark small">Cost. No (Nomor Kontrak / SPK / PO)</label>
                                <input type="text" name="cost_no" id="costNoInput" class="form-control rounded-3 shadow-none"
                                       value="{{ old('cost_no') }}" placeholder="Contoh: 012400.PK/04/PGN/2026 atau PO-2026-001">
                            </div>

                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-semibold text-dark small mb-0">Supply Chain (Vendor / Rekanan Pengadaan)</label>
                                    <span class="badge bg-light text-muted border py-0.5 px-1.5" style="font-size:0.68rem;" id="supplyChainBadge">
                                        Pilih Project Dulu
                                    </span>
                                </div>
                                <select class="form-select rounded-3 shadow-none fw-semibold text-dark" id="supplyChainSelect">
                                    <option value="">— Pilih Project ID Terlebih Dahulu —</option>
                                </select>
                                <input type="text" name="supply_chain" id="supplyChainInput" class="form-control rounded-3 shadow-none mt-2 d-none"
                                       value="{{ old('supply_chain') }}" placeholder="Ketik nama vendor / rekanan pengadaan..." style="text-transform:uppercase;">
                                
                                <div id="supplyChainPoInfo" class="mt-2 p-2 rounded-3 border bg-white d-none" style="font-size: 0.75rem;">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <span class="fw-bold text-primary" id="supplyChainPoTitle"><i class="bi bi-cart-check-fill me-1"></i>Rekanan Pengadaan Terpilih</span>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" id="supplyChainTerminBadge">OTC</span>
                                    </div>
                                    <div class="text-muted mt-0.5" id="supplyChainPoDetails">No. PO: -</div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark small">Cost. Value (Nilai Kontrak / Realisasi Rp)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white text-muted border-end-0">Rp</span>
                                    <input type="number" step="0.01" name="cost_value" id="costValueInput" class="form-control border-start-0 rounded-end-3 shadow-none"
                                           value="{{ old('cost_value') }}" placeholder="0.00">
                                </div>
                                <small class="text-muted" style="font-size:0.7rem;">Nilai dibiarkan kosong untuk diisi secara manual sesuai kebutuhan BASTO.</small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark small">Cost Based (Pagu Anggaran Angka Dasar Rp)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white text-muted border-end-0">Rp</span>
                                    <input type="number" step="0.01" name="cost_based" id="costBasedInput" class="form-control border-start-0 rounded-end-3 shadow-none"
                                           value="{{ old('cost_based') }}" placeholder="0.00">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark small">Cost. Date (Start) / Mulai Kontrak</label>
                                <input type="date" name="cost_date_start" id="costDateStartInput" class="form-control rounded-3 shadow-none"
                                       value="{{ old('cost_date_start') }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark small">Cost. Date (End) / Selesai Kontrak</label>
                                <input type="date" name="cost_date_end" id="costDateEndInput" class="form-control rounded-3 shadow-none"
                                       value="{{ old('cost_date_end') }}">
                            </div>
                        </div>
                    </div>

                    {{-- ── SECTION 3: DOKUMEN FISIK & CATATAN ────────────────── --}}
                    <div class="bg-light rounded-4 p-3.5 p-md-4 mb-4 border">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-secondary rounded-circle p-1.5"><i class="bi bi-paperclip text-white"></i></span>
                                <h6 class="fw-bold text-dark mb-0 fs-7 text-uppercase letter-spacing-05">3. Lampiran Berkas Fisik &amp; Catatan</h6>
                            </div>
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill" style="font-size:0.72rem; font-weight:600;">
                                <i class="bi bi-files me-1"></i>Mendukung Multi-File &amp; Semua Format
                            </span>
                        </div>

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fw-semibold text-dark small d-flex justify-content-between align-items-center">
                                    <span>Upload Berkas Lampiran BASTO (Bisa Lebih Dari 1 File)</span>
                                    <span class="text-muted small fw-normal" id="selectedFilesCount">0 berkas dipilih</span>
                                </label>
                                <input type="file" name="attachments[]" id="attachmentFilesInput" class="form-control rounded-3 shadow-none"
                                       multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.png,.jpg,.jpeg,.webp,.zip,.rar">
                                <div class="d-flex align-items-center gap-1.5 mt-1.5 text-muted small" style="font-size:0.73rem;">
                                    <i class="bi bi-info-circle text-primary flex-shrink-0"></i>
                                    <span>Mendukung berbagai format: <strong>PDF, Word (.doc/.docx), Excel (.xls/.xlsx), Gambar (.png/.jpg/.jpeg), ZIP, RAR</strong> (Maks. 25MB per berkas).</span>
                                </div>

                                {{-- Interactive Selected Files Preview List --}}
                                <div id="filePreviewList" class="mt-2.5 d-none">
                                    <div class="p-2.5 bg-white rounded-3 border">
                                        <div class="fw-semibold text-dark mb-2 small d-flex align-items-center gap-1.5">
                                            <i class="bi bi-check-circle-fill text-success"></i> Berkas Lampiran Terpilih:
                                        </div>
                                        <div id="fileItemsContainer" class="d-flex flex-column gap-1.5"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold text-dark small">Catatan / Keterangan Tambahan</label>
                                <textarea name="notes" class="form-control rounded-3 shadow-none" rows="3"
                                          placeholder="Tambahkan keterangan lingkup pekerjaan, rincian serah terima, atau catatan untuk Service Manager &amp; QC...">{{ old('notes') }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-2">
                        <a href="{{ route('basto.index') }}" class="btn btn-outline-secondary rounded-3 px-4">Batal</a>
                        <button type="submit" class="btn btn-primary rounded-3 fw-bold px-4 shadow-sm">
                            <i class="bi bi-send me-1"></i> Buat &amp; Kirim BASTO
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const projectPosMap = {!! json_encode($projectPosMap ?? []) !!};

    function updateSupplyChainOptions(projectId) {
        const pId = (projectId || '').toUpperCase().trim();
        const select = document.getElementById('supplyChainSelect');
        const input = document.getElementById('supplyChainInput');
        const badge = document.getElementById('supplyChainBadge');
        const poInfo = document.getElementById('supplyChainPoInfo');
        if (!select || !input) return;

        select.innerHTML = '';
        const pos = projectPosMap[pId] || [];

        if (pos.length > 0) {
            const defaultOpt = document.createElement('option');
            defaultOpt.value = '';
            defaultOpt.textContent = `— Pilih Rekanan Pengadaan (${pos.length} Tersedia) —`;
            select.appendChild(defaultOpt);

            pos.forEach(po => {
                const opt = document.createElement('option');
                opt.value = po.vendor_name;
                opt.dataset.po = po.po_number || '';
                opt.dataset.termin = po.termin_type || 'OTC';
                opt.dataset.amount = po.po_amount || 0;
                opt.textContent = `[${po.termin_type}] ${po.vendor_name} — No. PO: ${po.po_number}`;
                if (input.value && input.value.toUpperCase().trim() === po.vendor_name.toUpperCase().trim()) {
                    opt.selected = true;
                }
                select.appendChild(opt);
            });

            const manualOpt = document.createElement('option');
            manualOpt.value = '__MANUAL__';
            manualOpt.textContent = '➕ + Ketik Rekanan Lainnya...';
            select.appendChild(manualOpt);

            if (badge) {
                badge.className = 'badge bg-success-subtle text-success border border-success-subtle py-0.5 px-1.5';
                badge.textContent = `${pos.length} Rekanan Terdaftar`;
            }

            const inPos = pos.some(po => po.vendor_name.toUpperCase().trim() === input.value.toUpperCase().trim());
            if (input.value && !inPos) {
                manualOpt.selected = true;
                input.classList.remove('d-none');
            } else {
                input.classList.add('d-none');
            }

            if (select.value && select.value !== '__MANUAL__') {
                updateSupplyChainInfo(select);
            } else if (poInfo) {
                poInfo.classList.add('d-none');
            }
        } else {
            const noPoOpt = document.createElement('option');
            noPoOpt.value = '';
            noPoOpt.textContent = '— Belum Ada Rekanan Pengadaan (Ketik Manual) —';
            select.appendChild(noPoOpt);

            const manualOpt = document.createElement('option');
            manualOpt.value = '__MANUAL__';
            manualOpt.selected = true;
            manualOpt.textContent = '➕ Ketik Nama Rekanan Manual...';
            select.appendChild(manualOpt);

            input.classList.remove('d-none');
            if (badge) {
                badge.className = 'badge bg-secondary-subtle text-secondary py-0.5 px-1.5';
                badge.textContent = '0 Rekanan (Manual)';
            }
            if (poInfo) poInfo.classList.add('d-none');
        }
    }

    function updateSupplyChainInfo(select) {
        const selected = select.options[select.selectedIndex];
        const poInfo = document.getElementById('supplyChainPoInfo');
        const input = document.getElementById('supplyChainInput');
        const costNoInput = document.getElementById('costNoInput');

        if (!selected || !selected.value || selected.value === '__MANUAL__') {
            if (selected && selected.value === '__MANUAL__') {
                input.classList.remove('d-none');
                input.focus();
            } else {
                input.classList.add('d-none');
                input.value = '';
            }
            if (poInfo) poInfo.classList.add('d-none');
            return;
        }

        input.classList.add('d-none');
        input.value = selected.value;

        const poNo = selected.dataset.po || '';
        const termin = selected.dataset.termin || 'OTC';

        // Auto-fill cost_no (Nomor PO/SPK) jika masih kosong
        if (poNo && costNoInput && (!costNoInput.value || costNoInput.value.trim() === '')) {
            costNoInput.value = poNo;
        }

        if (poInfo) {
            poInfo.classList.remove('d-none');
            document.getElementById('supplyChainPoTitle').innerHTML = `<i class="bi bi-cart-check-fill me-1"></i>${selected.value}`;
            document.getElementById('supplyChainTerminBadge').textContent = termin;
            document.getElementById('supplyChainTerminBadge').className = termin === 'MRC' 
                ? 'badge bg-info-subtle text-info border border-info-subtle' 
                : 'badge bg-primary-subtle text-primary border border-primary-subtle';
            document.getElementById('supplyChainPoDetails').textContent = poNo ? `Nomor PO / SPK: ${poNo}` : 'Pengadaan Non-PO';
        }
    }

    document.getElementById('supplyChainSelect').addEventListener('change', function() {
        updateSupplyChainInfo(this);
    });

    // Auto-fill project attributes when selecting project ID
    document.getElementById('projectIdSelect').addEventListener('change', function() {
        const selected = this.options[this.selectedIndex];
        if (!selected || !selected.value) {
            updateSupplyChainOptions('');
            return;
        }

        document.getElementById('projectNameInput').value = selected.dataset.name || '';
        document.getElementById('costNoInput').value = selected.dataset.costNo || '';
        document.getElementById('costBasedInput').value = selected.dataset.costBased || '';
        document.getElementById('costDateStartInput').value = selected.dataset.costStart || '';
        document.getElementById('costDateEndInput').value = selected.dataset.costEnd || '';
        
        // PENTING: Cost Value DIBIARKAN KOSONG sesuai permintaan user (tidak otomatis diisi)
        // document.getElementById('costValueInput').value = '';

        // Update Supply Chain dropdown dengan rekanan & PO proyek ini
        updateSupplyChainOptions(selected.value);
        
        const smName = (selected.dataset.sm || '').toUpperCase();
        const smSelect = document.getElementById('smSelect');
        
        if (smName) {
            let matchedId = '';
            for (let i = 0; i < smSelect.options.length; i++) {
                const opt = smSelect.options[i];
                const optName = (opt.dataset.smName || '').toUpperCase();
                if (!optName) continue;
                
                if (smName.includes('AHMAD') && optName.includes('AHMAD')) {
                    matchedId = opt.value;
                    break;
                }
                if (smName.includes('RIZKY') && optName.includes('RIZKY')) {
                    matchedId = opt.value;
                    break;
                }
                if (smName.includes('YIYIP') && optName.includes('YIYIP')) {
                    matchedId = opt.value;
                    break;
                }
                if (smName === optName || optName.includes(smName) || smName.includes(optName)) {
                    matchedId = opt.value;
                    break;
                }
            }
            if (matchedId) {
                smSelect.value = matchedId;
            }
        }
    });

    // File list preview script
    const fileInput = document.getElementById('attachmentFilesInput');
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            const files = this.files;
            const countLabel = document.getElementById('selectedFilesCount');
            const previewBox = document.getElementById('filePreviewList');
            const container = document.getElementById('fileItemsContainer');

            if (!files || files.length === 0) {
                countLabel.textContent = '0 berkas dipilih';
                previewBox.classList.add('d-none');
                container.innerHTML = '';
                return;
            }

            countLabel.textContent = `${files.length} berkas dipilih`;
            previewBox.classList.remove('d-none');
            container.innerHTML = '';

            Array.from(files).forEach((file) => {
                const ext = file.name.split('.').pop().toLowerCase();
                let icon = 'bi-file-earmark-text text-secondary';
                let badgeBg = 'bg-secondary text-white';

                if (ext === 'pdf') {
                    icon = 'bi-file-earmark-pdf-fill text-danger';
                    badgeBg = 'bg-danger text-white';
                } else if (['doc', 'docx'].includes(ext)) {
                    icon = 'bi-file-earmark-word-fill text-primary';
                    badgeBg = 'bg-primary text-white';
                } else if (['xls', 'xlsx', 'csv'].includes(ext)) {
                    icon = 'bi-file-earmark-excel-fill text-success';
                    badgeBg = 'bg-success text-white';
                } else if (['png', 'jpg', 'jpeg', 'webp'].includes(ext)) {
                    icon = 'bi-file-earmark-image-fill text-info';
                    badgeBg = 'bg-info text-dark';
                } else if (['zip', 'rar'].includes(ext)) {
                    icon = 'bi-file-earmark-zip-fill text-warning';
                    badgeBg = 'bg-warning text-dark';
                }

                const sizeKb = (file.size / 1024).toFixed(1);
                const sizeStr = sizeKb > 1024 ? (sizeKb / 1024).toFixed(2) + ' MB' : sizeKb + ' KB';

                const item = document.createElement('div');
                item.className = 'd-flex align-items-center justify-content-between p-1.5 px-2.5 rounded-2 bg-light border text-truncate';
                item.style.fontSize = '0.78rem';
                item.innerHTML = `
                    <div class="d-flex align-items-center gap-2 text-truncate">
                        <i class="bi ${icon} fs-5"></i>
                        <span class="fw-semibold text-dark text-truncate" style="max-width:320px;">${file.name}</span>
                        <span class="badge ${badgeBg} rounded-pill uppercase" style="font-size:0.62rem;">${ext.toUpperCase()}</span>
                    </div>
                    <span class="text-muted font-monospace small ms-2">${sizeStr}</span>
                `;
                container.appendChild(item);
            });
        });
    }

    // Auto-trigger change jika project_id sudah terpilih melalui parameter URL / old input
    if (document.getElementById('projectIdSelect').value) {
        document.getElementById('projectIdSelect').dispatchEvent(new Event('change'));
    }
</script>
@endpush

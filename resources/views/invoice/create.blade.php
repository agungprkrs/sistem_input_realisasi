@extends('layouts.main')

@section('title', 'Input Invoice Vendor Baru')
@section('page-title', 'Input Invoice Vendor')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('invoice.index') }}" class="text-decoration-none">Invoice Vendor</a></li>
    <li class="breadcrumb-item active">Input Baru</li>
@endsection

@section('content')
<div class="container-fluid px-0">
    <!-- Header Section -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h4 class="fw-bold text-dark mb-1" style="letter-spacing: -0.02em;">
                <i class="bi bi-receipt text-primary me-2"></i>Input Invoice Vendor Baru
            </h4>
            <p class="text-muted small mb-0">
                Pencatatan faktur tagihan riil dari rekanan/penyedia jasa barang &amp; rekonsiliasi PO serta termin pembayaran.
            </p>
        </div>
        <a href="{{ route('invoice.index') }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3 fw-semibold">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
        </a>
    </div>

    @if(isset($selectedBasto) && $selectedBasto)
        <div class="alert alert-primary bg-primary bg-opacity-10 border-primary border-opacity-25 rounded-3 d-flex align-items-center mb-4 py-2.5 px-3">
            <i class="bi bi-info-circle-fill text-primary fs-5 me-2.5"></i>
            <div class="small">
                Terhubung dengan <strong>BASTO #{{ $selectedBasto->basto_number ?? '-' }}</strong> untuk Project <strong>{{ $selectedBasto->project_id }}</strong>. Data proyek telah disinkronkan.
            </div>
        </div>
    @endif

    <form action="{{ route('invoice.store') }}" method="POST" id="formInvoiceVendor" enctype="multipart/form-data">
        @csrf

        <div class="row g-4">
            <!-- Left Column: Form Detail Tagihan -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4">
                    <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between">
                        <span class="fw-bold text-dark fs-6">
                            <i class="bi bi-card-text text-primary me-2"></i>Informasi Utama Tagihan
                        </span>
                        <span class="badge bg-light text-muted border font-monospace" style="font-size: 0.72rem;">
                            NILAI RIIL (TANPA PPN / PPH)
                        </span>
                    </div>

                    <div class="card-body p-4">
                        <div class="row g-3">
                            <!-- Nomor Invoice Vendor -->
                            <div class="col-md-6">
                                <label for="invoice_number" class="form-label fw-semibold text-secondary small mb-1">
                                    Nomor Invoice Vendor <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-hash"></i></span>
                                    <input type="text" name="invoice_number" id="invoice_number" value="{{ old('invoice_number') }}" 
                                           class="form-control border-start-0 @error('invoice_number') is-invalid @enderror" 
                                           placeholder="Contoh: INV/VND/2026/001" required>
                                </div>
                                @error('invoice_number')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>

                            <!-- Project ID -->
                            <div class="col-md-6">
                                <label for="project_id" class="form-label fw-semibold text-secondary small mb-1">
                                    Proyek Terkait (Project ID) <span class="text-danger">*</span>
                                </label>
                                <select name="project_id" id="project_id" class="form-select @error('project_id') is-invalid @enderror" required>
                                    <option value="" disabled {{ !old('project_id', request('project_id', $selectedBasto->project_id ?? '')) ? 'selected' : '' }}>-- Pilih Kode Proyek --</option>
                                    @foreach($projects as $pid => $pname)
                                        @php
                                            $cData = isset($kontraksMap[$pid]) ? $kontraksMap[$pid] : null;
                                            $clientName = $cData ? $cData->project_client : '';
                                            $val = $cData ? $cData->project_value : 0;
                                            $isSelected = old('project_id', request('project_id', $selectedBasto->project_id ?? '')) === $pid;
                                        @endphp
                                        <option value="{{ $pid }}" 
                                            data-customer="{{ $clientName }}"
                                            data-value="{{ $val }}"
                                            {{ $isSelected ? 'selected' : '' }}>
                                            {{ $pid }} &bull; {{ Str::limit($pname, 45) }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('project_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>

                            <!-- Pilih PO Rekanan (Multi-PO per Proyek - Poin 4 Mentor) -->
                            <div class="col-md-6">
                                <label for="purchase_order_id" class="form-label fw-semibold text-secondary small mb-1 d-flex justify-content-between align-items-center">
                                    <span>Pilih PO / SPK Pengadaan <span class="badge bg-primary-subtle text-primary border border-primary-subtle py-0.5 px-1.5" style="font-size:0.68rem;">Multi-PO</span></span>
                                    <span id="poCountBadge" class="badge bg-secondary-subtle text-secondary py-0.5 px-1.5" style="font-size:0.68rem;">0 PO</span>
                                </label>
                                <select name="purchase_order_id" id="purchase_order_id" class="form-select @error('purchase_order_id') is-invalid @enderror">
                                    <option value="">-- Pilih PO Terkait (Opsional) --</option>
                                    @if(isset($initialPOs))
                                        @foreach($initialPOs as $po)
                                            <option value="{{ $po->id }}" 
                                                data-vendor="{{ $po->vendor_name }}" 
                                                data-ponumber="{{ $po->po_number }}"
                                                data-amount="{{ $po->po_amount }}"
                                                data-top="{{ $po->term_of_payment ?? 30 }}"
                                                {{ old('purchase_order_id') == $po->id ? 'selected' : '' }}>
                                                {{ $po->po_number }} &bull; {{ $po->vendor_name }} (Rp {{ number_format($po->po_amount, 0, ',', '.') }})
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                                <input type="hidden" name="po_number" id="po_number" value="{{ old('po_number') }}">
                                @error('purchase_order_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror

                                <!-- Telemetri PO terpilih -->
                                <div id="poTelemetryBox" class="mt-2 p-2 rounded bg-light border d-none small">
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted">Pagu PO:</span>
                                        <strong id="poTelemetryAmount" class="font-monospace text-dark">Rp 0</strong>
                                    </div>
                                    <div class="d-flex justify-content-between mt-1">
                                        <span class="text-muted">Sisa Plafon PO:</span>
                                        <strong id="poTelemetryRemaining" class="font-monospace text-success">Rp 0</strong>
                                    </div>
                                </div>
                            </div>

                            <!-- Termin Pembayaran (Poin 3 Mentor) -->
                            <div class="col-md-6">
                                <label for="termin_label" class="form-label fw-semibold text-secondary small mb-1">
                                    Termin Pembayaran <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle py-0.5 px-1.5" style="font-size:0.68rem;">Milestone</span>
                                </label>
                                <select name="termin_label" id="termin_label" class="form-select @error('termin_label') is-invalid @enderror">
                                    <option value="Pelunasan Sekaligus (100%)">Pelunasan Sekaligus (100%)</option>
                                    <option value="Termin 1 (DP / Uang Muka 20%)">Termin 1 (DP / Uang Muka 20%)</option>
                                    <option value="Termin 2 (Milestone Progres 50%)">Termin 2 (Milestone Progres 50%)</option>
                                    <option value="Termin 3 (Milestone Progres 75%)">Termin 3 (Milestone Progres 75%)</option>
                                    <option value="Termin 4 (Pelunasan 100% / BASTO)">Termin 4 (Pelunasan 100% / BASTO)</option>
                                    <option value="Tagihan Rutin / Bulanan">Tagihan Rutin / Bulanan</option>
                                    <option value="Tagihan Retensi 5%">Tagihan Retensi 5%</option>
                                </select>
                                <input type="hidden" name="termin_ke" id="termin_ke" value="1">
                                @error('termin_label')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>

                            <!-- Nama Penyedia / Vendor -->
                            <div class="col-md-7">
                                <label for="customer" class="form-label fw-semibold text-secondary small mb-1">
                                    Penyedia / Nama Vendor <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-building"></i></span>
                                    <input type="text" name="customer" id="customer" list="vendorDatalist" value="{{ old('customer') }}" 
                                           class="form-control border-start-0 @error('customer') is-invalid @enderror" 
                                           placeholder="Ketik atau pilih nama vendor rekanan..." required>
                                </div>
                                <datalist id="vendorDatalist">
                                    @if(isset($vendorList))
                                        @foreach($vendorList as $vnd)
                                            <option value="{{ $vnd }}">
                                        @endforeach
                                    @endif
                                </datalist>
                                @error('customer')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>

                            <!-- Petugas Pencatat -->
                            <div class="col-md-5">
                                <label class="form-label fw-semibold text-secondary small mb-1">Petugas Pencatat</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-person-check"></i></span>
                                    <input type="text" class="form-control border-start-0 bg-light text-muted" value="{{ auth()->user()->name }}" readonly>
                                </div>
                            </div>

                            <!-- Tanggal Invoice, TOP & Jatuh Tempo (Poin 6 Mentor) -->
                            <div class="col-md-4">
                                <label for="invoice_date" class="form-label fw-semibold text-secondary small mb-1">
                                    Tanggal Invoice <span class="text-danger">*</span>
                                </label>
                                <input type="date" name="invoice_date" id="invoice_date" value="{{ old('invoice_date', date('Y-m-d')) }}" 
                                       class="form-control @error('invoice_date') is-invalid @enderror" required>
                                @error('invoice_date')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4">
                                <label for="term_of_payment" class="form-label fw-semibold text-secondary small mb-1">
                                    TOP (Term of Payment)
                                </label>
                                <div class="input-group">
                                    <input type="number" name="term_of_payment" id="term_of_payment" 
                                           value="{{ old('term_of_payment', 30) }}" min="0" max="365" 
                                           class="form-control text-center font-monospace">
                                    <span class="input-group-text bg-light text-muted small">Hari</span>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label for="due_date" class="form-label fw-semibold text-secondary small mb-1">
                                    Jatuh Tempo <span class="text-danger">*</span>
                                </label>
                                <input type="date" name="due_date" id="due_date" value="{{ old('due_date', date('Y-m-d', strtotime('+30 days'))) }}" 
                                       class="form-control @error('due_date') is-invalid @enderror" required>
                                @error('due_date')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>

                            <!-- Nilai Riil Tagihan Invoice (Murni Tanpa PPN/PPh sesuai arahan User) -->
                            <div class="col-12">
                                <label for="invoice_amount" class="form-label fw-semibold text-secondary small mb-1">
                                    Nilai Riil Tagihan Invoice (Rp) <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-lg">
                                    <span class="input-group-text bg-primary bg-opacity-10 border-primary border-opacity-25 fw-bold text-primary">Rp</span>
                                    <input type="number" step="0.01" name="invoice_amount" id="invoice_amount" value="{{ old('invoice_amount') }}" 
                                           class="form-control font-monospace fw-bold fs-5 @error('invoice_amount') is-invalid @enderror" 
                                           placeholder="Contoh : 50000000" required>
                                </div>
                                <div class="form-text text-muted" style="font-size:0.75rem;">
                                    <i class="bi bi-info-circle me-1"></i>Angka yang dimasukkan adalah nilai riil tagihan murni (tanpa kalkulasi potongan PPN dan PPh).
                                </div>
                                @error('invoice_amount')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>

                            <!-- Catatan Pekerjaan -->
                            <div class="col-12">
                                <label for="notes" class="form-label fw-semibold text-secondary small mb-1">Rincian Pengadaan / Catatan Tagihan</label>
                                <textarea name="notes" id="notes" rows="3" class="form-control @error('notes') is-invalid @enderror" 
                                          placeholder="Uraian barang/jasa yang ditagihkan oleh vendor...">{{ old('notes', isset($selectedBasto) && $selectedBasto ? ('Penagihan termin BASTO #' . ($selectedBasto->basto_number ?? '-') . ' - Proyek ' . ($selectedBasto->project_id)) : '') }}</textarea>
                                @error('notes')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Upload Box, Ringkasan & Action -->
            <div class="col-lg-4">
                <!-- Dropzone Box (Simpel & Rapi) -->
                <div class="card border-0 shadow-sm rounded-3 p-3 mb-3 text-center" style="background: #F8FAFC; border: 1.5px dashed #CBD5E1 !important;" id="dropzoneContainer">
                    <input type="file" id="invoiceFile" name="invoice_file" class="d-none" accept=".pdf,.xls,.xlsx,.doc,.docx,.png,.jpg,.jpeg">
                    <div class="d-flex align-items-center justify-content-center mx-auto mb-2 rounded-circle bg-primary bg-opacity-10 text-primary" style="width: 44px; height: 44px;">
                        <i class="bi bi-cloud-arrow-up-fill fs-5"></i>
                    </div>
                    <h6 class="fw-bold text-dark mb-0 fs-7">Upload Dokumen Invoice</h6>
                    <p class="text-muted mb-2" style="font-size: 0.75rem;">Klik atau tarik file PDF / Foto invoice vendor ke sini</p>
                    <button type="button" class="btn btn-xs btn-outline-primary rounded-2 px-3 py-1 fw-semibold mx-auto" onclick="document.getElementById('invoiceFile').click()">
                        Pilih Berkas
                    </button>
                    <div id="uploadedFileName" class="text-success small fw-semibold mt-2 d-none">
                        <i class="bi bi-check-circle-fill me-1"></i><span id="fileNameLabel"></span>
                    </div>
                </div>

                <!-- Ringkasan Finansial Tagihan Riil -->
                <div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-3">
                    <div class="card-header bg-white py-2.5 px-3 border-bottom d-flex align-items-center justify-content-between">
                        <span class="fw-bold text-dark small">
                            <i class="bi bi-wallet2 text-primary me-1"></i>Ringkasan Tagihan Riil
                        </span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:0.68rem;">Riil 100%</span>
                    </div>
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-2 small">
                            <span class="text-muted">PO Terpilih:</span>
                            <span class="fw-semibold text-dark" id="summaryPoNumber">-</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2 small">
                            <span class="text-muted">Rekanan:</span>
                            <span class="fw-semibold text-dark text-truncate" style="max-width:180px;" id="summaryVendor">-</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2 small">
                            <span class="text-muted">Termin:</span>
                            <span class="badge bg-info-subtle text-info border border-info-subtle" id="summaryTermin">Pelunasan Sekaligus</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-3 small">
                            <span class="text-muted">Jatuh Tempo:</span>
                            <span class="font-monospace text-primary fw-semibold" id="summaryDueDate">-</span>
                        </div>

                        <div class="border-top pt-2.5">
                            <div class="text-muted text-uppercase fw-bold" style="font-size: 0.68rem; letter-spacing: 0.05em;">
                                Total Tagihan Riil (Payable)
                            </div>
                            <div class="h4 fw-bold text-primary font-monospace mb-0 mt-1" id="summaryTotal">
                                Rp 0
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Button Card -->
                <div class="card border-0 shadow-sm rounded-3 p-3">
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-xs d-flex align-items-center justify-content-center gap-2 mb-2" id="btnSubmitInvoice">
                        <i class="bi bi-check2-circle fs-5"></i> Simpan Invoice Vendor
                    </button>
                    <a href="{{ route('invoice.index') }}" class="btn btn-light border w-100 py-1.5 fw-semibold text-secondary small">
                        Batal
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const fileInput = document.getElementById('invoiceFile');
        const dropzone = document.getElementById('dropzoneContainer');
        const scannerOverlay = document.getElementById('scannerOverlay');
        const scanProgressBar = document.getElementById('scanProgressBar');
        const scanStepText = document.getElementById('scanStepText');
        const uploadedFileName = document.getElementById('uploadedFileName');
        const fileNameLabel = document.getElementById('fileNameLabel');

        const projectSelect = document.getElementById('project_id');
        const poSelect = document.getElementById('purchase_order_id');
        const poCountBadge = document.getElementById('poCountBadge');
        const poTelemetryBox = document.getElementById('poTelemetryBox');
        const poTelemetryAmount = document.getElementById('poTelemetryAmount');
        const poTelemetryRemaining = document.getElementById('poTelemetryRemaining');
        const poNumberHidden = document.getElementById('po_number');
        const customerInput = document.getElementById('customer');
        const terminSelect = document.getElementById('termin_label');
        const terminKeInput = document.getElementById('termin_ke');

        const invoiceDateInput = document.getElementById('invoice_date');
        const topInput = document.getElementById('term_of_payment');
        const dueDateInput = document.getElementById('due_date');
        const amountInput = document.getElementById('invoice_amount');

        // Summary labels
        const summaryPoNumber = document.getElementById('summaryPoNumber');
        const summaryVendor = document.getElementById('summaryVendor');
        const summaryTermin = document.getElementById('summaryTermin');
        const summaryDueDate = document.getElementById('summaryDueDate');
        const summaryTotal = document.getElementById('summaryTotal');

        function updateSummary() {
            const amount = parseFloat(amountInput.value) || 0;
            summaryTotal.textContent = 'Rp ' + amount.toLocaleString('id-ID');

            if (customerInput.value) {
                summaryVendor.textContent = customerInput.value;
            }
            if (poSelect.value) {
                const opt = poSelect.options[poSelect.selectedIndex];
                summaryPoNumber.textContent = opt ? opt.getAttribute('data-ponumber') : '-';
            } else {
                summaryPoNumber.textContent = '-';
            }
            if (terminSelect.value) {
                summaryTermin.textContent = terminSelect.value;
            }
            if (dueDateInput.value) {
                summaryDueDate.textContent = dueDateInput.value;
            }
        }

        // Live Due Date Calculation based on TOP
        function calculateDueDate() {
            if (!invoiceDateInput.value) return;
            const topDays = parseInt(topInput.value) || 0;
            const date = new Date(invoiceDateInput.value);
            if (!isNaN(date.getTime())) {
                date.setDate(date.getDate() + topDays);
                const yyyy = date.getFullYear();
                const mm = String(date.getMonth() + 1).padStart(2, '0');
                const dd = String(date.getDate()).padStart(2, '0');
                dueDateInput.value = `${yyyy}-${mm}-${dd}`;
            }
            updateSummary();
        }

        invoiceDateInput.addEventListener('change', calculateDueDate);
        topInput.addEventListener('input', calculateDueDate);
        dueDateInput.addEventListener('change', updateSummary);
        amountInput.addEventListener('input', updateSummary);
        customerInput.addEventListener('input', updateSummary);

        // Termin Selection handler
        terminSelect.addEventListener('change', function() {
            const val = this.value;
            if (val.includes('Termin 1')) terminKeInput.value = 1;
            else if (val.includes('Termin 2')) terminKeInput.value = 2;
            else if (val.includes('Termin 3')) terminKeInput.value = 3;
            else if (val.includes('Termin 4')) terminKeInput.value = 4;
            else terminKeInput.value = 1;
            updateSummary();
        });

        // PO selection change
        poSelect.addEventListener('change', function() {
            const opt = this.options[this.selectedIndex];
            if (opt && opt.value) {
                const vendor = opt.getAttribute('data-vendor') || '';
                const poNum = opt.getAttribute('data-ponumber') || '';
                const amount = parseFloat(opt.getAttribute('data-amount')) || 0;
                const top = parseInt(opt.getAttribute('data-top')) || 30;

                poNumberHidden.value = poNum;
                if (!customerInput.value || customerInput.value.trim() === '') {
                    customerInput.value = vendor;
                }
                topInput.value = top;
                calculateDueDate();

                poTelemetryAmount.textContent = 'Rp ' + amount.toLocaleString('id-ID');
                poTelemetryBox.classList.remove('d-none');
            } else {
                poNumberHidden.value = '';
                poTelemetryBox.classList.add('d-none');
            }
            updateSummary();
        });

        // Project selection change -> Fetch POs dynamically
        projectSelect.addEventListener('change', function() {
            const pid = this.value;
            if (!pid) return;

            poSelect.innerHTML = '<option value="">-- Memuat PO... --</option>';
            fetch(`/api/projects/${encodeURIComponent(pid)}/pos`)
                .then(res => res.json())
                .then(pos => {
                    poSelect.innerHTML = '<option value="">-- Pilih PO Terkait (Opsional) --</option>';
                    poCountBadge.textContent = `${pos.length} PO`;

                    if (pos.length > 0) {
                        pos.forEach(p => {
                            const opt = document.createElement('option');
                            opt.value = p.id;
                            opt.setAttribute('data-vendor', p.vendor_name);
                            opt.setAttribute('data-ponumber', p.po_number);
                            opt.setAttribute('data-amount', p.po_amount);
                            opt.setAttribute('data-top', p.term_of_payment);
                            opt.textContent = `${p.po_number} • ${p.vendor_name} (${p.po_amount_fmt})`;
                            poSelect.appendChild(opt);
                        });

                        // Auto-pilih jika hanya ada 1 PO
                        if (pos.length === 1) {
                            poSelect.selectedIndex = 1;
                            poSelect.dispatchEvent(new Event('change'));
                        }
                    } else {
                        poCountBadge.textContent = '0 PO';
                        poTelemetryBox.classList.add('d-none');
                    }
                    updateSummary();
                })
                .catch(err => {
                    console.error('Error fetching POs:', err);
                    poSelect.innerHTML = '<option value="">-- Pilih PO Terkait (Opsional) --</option>';
                });
        });

        calculateDueDate();
        updateSummary();

        // Drag and Drop & File Upload handling (Murni Upload Berkas - Tanpa Auto-Scan)
        if (dropzone && fileInput) {
            dropzone.addEventListener('dragover', (e) => {
                e.preventDefault();
                dropzone.style.borderColor = '#3B82F6';
                dropzone.style.background = '#EFF6FF';
            });

            dropzone.addEventListener('dragleave', () => {
                dropzone.style.borderColor = '#CBD5E1';
                dropzone.style.background = '#F8FAFC';
            });

            dropzone.addEventListener('drop', (e) => {
                e.preventDefault();
                dropzone.style.borderColor = '#CBD5E1';
                dropzone.style.background = '#F8FAFC';
                if (e.dataTransfer.files.length > 0) {
                    fileInput.files = e.dataTransfer.files;
                    handleFileSelect(fileInput.files[0]);
                }
            });

            fileInput.addEventListener('change', () => {
                if (fileInput.files.length > 0) {
                    handleFileSelect(fileInput.files[0]);
                }
            });
        }

        function handleFileSelect(file) {
            if (!file) return;
            const sizeKB = (file.size / 1024).toFixed(1);
            fileNameLabel.textContent = file.name + ' (' + sizeKB + ' KB)';
            uploadedFileName.classList.remove('d-none');
        }
    });
</script>
@endpush

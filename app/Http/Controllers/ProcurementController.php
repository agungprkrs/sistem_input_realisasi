<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PurchaseOrder;
use App\Models\MasterVendor;
use App\Models\Kontrak;
use App\Models\Realisasi;
use App\Models\Basto;
use App\Models\Prognosa;
use Illuminate\Support\Facades\DB;

class ProcurementController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:procurement,admin,dmo,osm_qc,osm_service_manager')->only(['dashboard', 'vendors', 'orders', 'downloadAddendumFile']);
        $this->middleware('role:dmo,procurement,osm_qc,osm_service_manager')->only(['storeOrder', 'storeAddendum']);
        $this->middleware('role:procurement')->only(['verification', 'completeVerification']);
    }

    /**
     * Dashboard Pengadaan (Procurement Command Hub).
     */
    public function dashboard()
    {
        // 1. Metrik Komitmen PO Pengadaan
        $totalPoCommitment = (float) PurchaseOrder::sum('po_amount');
        $totalPoIssued     = PurchaseOrder::count();
        $totalPoActive     = PurchaseOrder::whereIn('status', ['issued', 'in_progress'])->count();
        $totalPoCompleted  = PurchaseOrder::where('status', 'completed')->count();

        // 2. Realisasi Belanja Pengadaan dari Seluruh Vendor
        $totalActualSpend  = (float) Realisasi::sum('realisasi_biaya_final');
        $totalVendorsCount = Realisasi::distinct()->whereNotNull('vendor')->where('vendor', '!=', '')->count('vendor');

        // 3. Status BASTO Rekanan (Kesiapan Syarat Pembayaran)
        $approvedBastoCount = Basto::where('status', 'approved')->count();
        $pendingBastoCount  = Basto::whereIn('status', ['submitted', 'draft'])->count();

        // 4. Tagihan Vendor Menunggu Verifikasi
        $pendingInvoicesCount = Realisasi::whereIn('status', ['WAIT INV', 'PROSES', 'UNPAID'])->count();
        $pendingInvoicesAmount = (float) Realisasi::whereIn('status', ['WAIT INV', 'PROSES', 'UNPAID'])->sum('realisasi_biaya_final');

        // 5. Top 5 Vendor Berdasarkan Akumulasi Nilai Kontrak / Realisasi
        $topVendors = Realisasi::whereNotNull('vendor')
            ->where('vendor', '!=', '')
            ->select('vendor', DB::raw('SUM(realisasi_biaya_final) as total_spend'), DB::raw('COUNT(*) as total_transaksi'))
            ->groupBy('vendor')
            ->orderBy('total_spend', 'desc')
            ->limit(5)
            ->get();

        // 6. Daftar PO Terkini
        $recentOrders = PurchaseOrder::with('createdBy')->orderBy('id', 'desc')->limit(6)->get();

        return view('procurement.dashboard', compact(
            'totalPoCommitment', 'totalPoIssued', 'totalPoActive', 'totalPoCompleted',
            'totalActualSpend', 'totalVendorsCount', 'approvedBastoCount', 'pendingBastoCount',
            'pendingInvoicesCount', 'pendingInvoicesAmount', 'topVendors', 'recentOrders'
        ));
    }

    /**
     * Direktori & Manajemen Rekanan / Vendor.
     */
    public function vendors(Request $request)
    {
        $search = $request->input('search');

        $query = Realisasi::whereNotNull('vendor')
            ->where('vendor', '!=', '')
            ->select(
                'vendor',
                DB::raw('COUNT(DISTINCT project_id) as total_projects'),
                DB::raw('SUM(realisasi_biaya_final) as total_spend'),
                DB::raw('COUNT(*) as total_transactions'),
                DB::raw('MAX(tahun) as last_active_year')
            )
            ->groupBy('vendor');

        if ($search) {
            $query->where('vendor', 'like', "%{$search}%");
        }

        $vendors = $query->orderBy('total_spend', 'desc')->paginate(15)->withQueryString();

        return view('procurement.vendors', compact('vendors', 'search'));
    }

    /**
     * Daftar & Manajemen Surat Pesanan (PO / SPK Pengadaan).
     */
    public function orders(Request $request)
    {
        $filters = $request->only(['search', 'status', 'project_id', 'vendor']);

        $query = PurchaseOrder::with(['createdBy', 'addendums.createdBy']);

        if (!empty($filters['search'])) {
            $s = $filters['search'];
            $query->where(function($q) use ($s) {
                $q->where('po_number', 'like', "%{$s}%")
                  ->orWhere('po_title', 'like', "%{$s}%")
                  ->orWhere('vendor_name', 'like', "%{$s}%")
                  ->orWhere('project_id', 'like', "%{$s}%")
                  ->orWhereHas('createdBy', function($userQ) use ($s) {
                      $userQ->where('name', 'like', "%{$s}%")
                            ->orWhere('role', 'like', "%{$s}%");
                  });
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }

        if (!empty($filters['vendor'])) {
            $query->where('vendor_name', $filters['vendor']);
        }

        $orders = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        // Data pendukung untuk modal pembuatan PO baru
        $projects = Kontrak::orderBy('project_id')->get(['project_id', 'project_name']);
        $vendors = Realisasi::distinct()->whereNotNull('vendor')->where('vendor', '!=', '')->orderBy('vendor')->pluck('vendor');

        return view('procurement.orders', compact('orders', 'filters', 'projects', 'vendors'));
    }

    /**
     * Simpan Penerbitan PO / SPK Pengadaan Baru & Otomatis Sinkronisasi ke Prognosa Bulanan.
     */
    public function storeOrder(Request $request)
    {
        $indoMonths = [
            1 => 'JANUARI', 2 => 'FEBRUARI', 3 => 'MARET', 4 => 'APRIL',
            5 => 'MEI', 6 => 'JUNI', 7 => 'JULI', 8 => 'AGUSTUS',
            9 => 'SEPTEMBER', 10 => 'OKTOBER', 11 => 'NOVEMBER', 12 => 'DESEMBER'
        ];

        // 1. Cek apakah input berbentuk multiple items
        if ($request->has('items') && is_array($request->input('items'))) {
            $request->validate([
                'project_id'                 => 'required|string',
                'contract_file'              => 'nullable|file|mimes:pdf|max:10240',
                'notes'                      => 'nullable|string',
                'items'                      => 'required|array|min:1',
                'items.*.po_number'          => 'required|string|distinct|unique:purchase_orders,po_number|max:100',
                'items.*.vendor_name'        => 'required|string|max:255',
                'items.*.po_title'           => 'required|string|max:255',
                'items.*.po_amount'          => 'required|numeric|min:0',
                'items.*.order_date'         => 'required|date',
                'items.*.termin_type'        => 'nullable|string|in:OTC,MRC',
                'items.*.prognosa_periode'   => 'nullable|string',
                'items.*.prognosa_tahun'     => 'nullable|integer',
            ], [
                'project_id.required'        => 'Proyek terkait wajib dipilih.',
                'items.required'             => 'Minimal satu pengadaan harus diinput.',
                'items.*.po_number.required' => 'Nomor PO / SPK Pengadaan wajib diisi.',
                'items.*.po_number.unique'   => 'Nomor PO :input sudah terdaftar sebelumnya.',
                'items.*.po_number.distinct' => 'Terdapat nomor PO yang duplikat dalam pengisian ini.',
                'items.*.vendor_name.required'=> 'Nama rekanan / vendor wajib diisi.',
                'items.*.po_title.required'  => 'Judul / perihal pengadaan wajib diisi.',
                'items.*.po_amount.required' => 'Nilai pesanan PO wajib diisi.',
                'items.*.po_amount.min'      => 'Nilai pesanan PO tidak boleh bernilai negatif.',
                'items.*.order_date.required'=> 'Tanggal terbit order wajib diisi.',
            ]);

            $project = Kontrak::where('project_id', $request->project_id)->first();
            $projectName = $project ? $project->project_name : $request->project_id;

            $contractFilePath = null;
            if ($request->hasFile('contract_file')) {
                $file = $request->file('contract_file');
                $filename = 'PO_' . time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $file->getClientOriginalName());
                $contractFilePath = $file->storeAs('purchase_orders', $filename, 'public');
            }

            $createdCount = 0;
            $totalAmount = 0;
            $lastPoNumber = '';

            foreach ($request->input('items') as $item) {
                $orderDate = \Carbon\Carbon::parse($item['order_date'] ?? date('Y-m-d'));
                $amount = (float) $item['po_amount'];
                $terminType = !empty($item['termin_type']) ? strtoupper($item['termin_type']) : ($request->input('termin_type', 'OTC') ?: 'OTC');
                
                // Periode bulan target (prognosa)
                $periode = !empty($item['prognosa_periode']) 
                    ? strtoupper(trim($item['prognosa_periode'])) 
                    : ($indoMonths[$orderDate->month] ?? 'JANUARI');

                // Tahun target prognosa
                $tahun = !empty($item['prognosa_tahun']) 
                    ? (int) $item['prognosa_tahun'] 
                    : (int) $orderDate->year;

                // Hitung estimasi due date (default TOP 30 hari atau bulan periode)
                $topDays = isset($item['term_of_payment']) ? (int) $item['term_of_payment'] : 30;
                $dueDate = $orderDate->copy()->addDays($topDays);

                // Catatan Termin / Notes
                $itemNotes = !empty($item['notes']) ? trim($item['notes']) : (!empty($item['termin_notes']) ? trim($item['termin_notes']) : $request->input('notes'));

                // Parsing array payment_schedules (khusus MRC dengan multi-periode)
                $schedules = [];
                if (!empty($item['schedules']) && is_array($item['schedules'])) {
                    foreach ($item['schedules'] as $sch) {
                        $rawNom = isset($sch['nominal']) ? (string) $sch['nominal'] : '0';
                        $cleanNom = (float) preg_replace('/[^\d\.]/', '', $rawNom);
                        if ($cleanNom > 0) {
                            $schPeriode = !empty($sch['prognosa_periode']) ? strtoupper(trim($sch['prognosa_periode'])) : $periode;
                            $schTahun = !empty($sch['prognosa_tahun']) ? (int) $sch['prognosa_tahun'] : $tahun;
                            $schedules[] = [
                                'nominal'          => $cleanNom,
                                'prognosa_periode' => $schPeriode,
                                'prognosa_tahun'   => $schTahun,
                                'keterangan'       => !empty($sch['keterangan']) ? trim($sch['keterangan']) : null,
                            ];
                        }
                    }
                }

                $po = PurchaseOrder::create([
                    'po_number'          => trim($item['po_number']),
                    'project_id'         => $request->project_id,
                    'project_name'       => $projectName,
                    'vendor_name'        => trim($item['vendor_name']),
                    'po_title'           => trim($item['po_title']),
                    'description'        => $item['description'] ?? $request->input('description'),
                    'po_amount'          => $amount,
                    'termin_type'        => $terminType,
                    'term_of_payment'    => $topDays,
                    'payment_due_date'   => $dueDate->format('Y-m-d'),
                    'prognosa_periode'   => !empty($schedules) ? $schedules[0]['prognosa_periode'] : $periode,
                    'prognosa_tahun'     => !empty($schedules) ? $schedules[0]['prognosa_tahun'] : $tahun,
                    'payment_schedules'  => !empty($schedules) ? $schedules : null,
                    'order_date'         => $orderDate->format('Y-m-d'),
                    'delivery_deadline'  => !empty($item['delivery_deadline']) ? $item['delivery_deadline'] : null,
                    'contract_file'      => $contractFilePath,
                    'notes'              => $itemNotes,
                    'created_by_user_id' => auth()->id(),
                    'status'             => 'issued',
                ]);

                // Sinkronisasi otomatis ke Prognosa:
                // Jika memiliki rincian multi-periode schedules, buat baris prognosa untuk masing-masing bulan & tahun
                $satuanKerja = auth()->user()->hasRole('dmo') ? 'DMO' : 'PENGADAAN';

                if (!empty($schedules)) {
                    foreach ($schedules as $idx => $sch) {
                        $schNote = !empty($sch['keterangan']) ? " - " . $sch['keterangan'] : "";
                        Prognosa::create([
                            'project_id'       => $po->project_id,
                            'project_name'     => $po->project_name,
                            'activity'         => $po->po_title,
                            'satuan_kerja'     => $satuanKerja,
                            'pic'              => auth()->user()->name,
                            'prognosa_biaya'   => $sch['nominal'],
                            'periode'          => $sch['prognosa_periode'],
                            'partner'          => $po->vendor_name,
                            'keterangan'       => "PO #{$po->po_number} (Termin " . ($idx + 1) . " - {$sch['prognosa_periode']} {$sch['prognosa_tahun']}{$schNote})",
                            'tahun_original'   => $sch['prognosa_tahun'],
                            'tahun_normalized' => $sch['prognosa_tahun'],
                            'data_source'      => 'procurement_po',
                            'po_id'            => $po->id,
                            'is_overridden'    => false,
                        ]);
                    }
                } else {
                    Prognosa::create([
                        'project_id'       => $po->project_id,
                        'project_name'     => $po->project_name,
                        'activity'         => $po->po_title,
                        'satuan_kerja'     => $satuanKerja,
                        'pic'              => auth()->user()->name,
                        'prognosa_biaya'   => $po->po_amount,
                        'periode'          => $periode,
                        'partner'          => $po->vendor_name,
                        'keterangan'       => "PO #{$po->po_number} ({$terminType} - Target {$periode} {$tahun})",
                        'tahun_original'   => $tahun,
                        'tahun_normalized' => $tahun,
                        'data_source'      => 'procurement_po',
                        'po_id'            => $po->id,
                        'is_overridden'    => false,
                    ]);
                }

                // Auto-sinkronisasi nomor PO & vendor ke Master Kontrak jika masih kosong
                Kontrak::where('project_id', $po->project_id)
                    ->where(function ($q) {
                        $q->whereNull('contract_number')->orWhere('contract_number', '');
                    })
                    ->update(['contract_number' => $po->po_number]);

                Kontrak::where('project_id', $po->project_id)
                    ->where(function ($q) {
                        $q->whereNull('resource_management')->orWhere('resource_management', '');
                    })
                    ->update(['resource_management' => $po->vendor_name]);

                $createdCount++;
                $totalAmount += $amount;
                $lastPoNumber = $po->po_number;
            }

            if (class_exists(\App\Models\ActivityLog::class)) {
                $actor = auth()->user()->hasRole('dmo') ? 'DMO' : 'Pengadaan';
                \App\Models\ActivityLog::create([
                    'user_id'     => auth()->id(),
                    'action'      => 'CREATE_MULTIPLE_PO',
                    'module'      => 'procurement',
                    'record_id'   => $lastPoNumber,
                    'description' => "{$actor} menerbitkan {$createdCount} Surat Pesanan (PO) untuk proyek {$request->project_id} senilai total Rp " . number_format($totalAmount, 0, ',', '.'),
                    'ip_address'  => $request->ip(),
                    'user_agent'  => $request->userAgent(),
                ]);
            }

            return redirect()->route('procurement.orders')
                ->with('success', "Berhasil menerbitkan {$createdCount} Surat Pesanan (PO) senilai total Rp " . number_format($totalAmount, 0, ',', '.') . " dan otomatis tersinkronisasi ke Prognosa.");
        }

        // 2. Fallback untuk input tunggal (single PO submission)
        $validated = $request->validate([
            'po_number'         => 'required|string|unique:purchase_orders,po_number|max:100',
            'project_id'        => 'required|string',
            'vendor_name'       => 'required|string|max:255',
            'po_title'          => 'required|string|max:255',
            'description'       => 'nullable|string',
            'po_amount'         => 'required|numeric|min:0',
            'termin_type'       => 'nullable|string|in:OTC,MRC',
            'term_of_payment'   => 'nullable|integer|min:1|max:365',
            'order_date'        => 'required|date',
            'delivery_deadline' => 'nullable|date|after_or_equal:order_date',
            'contract_file'     => 'nullable|file|mimes:pdf|max:10240',
            'notes'             => 'nullable|string',
            'prognosa_periode'  => 'nullable|string',
            'prognosa_tahun'    => 'nullable|integer',
        ], [
            'po_number.unique'       => 'Nomor PO / SPK Pengadaan sudah terdaftar.',
            'po_amount.min'          => 'Nilai PO tidak boleh negatif.',
            'contract_file.max'      => 'File kontrak PDF maksimal 10 MB.',
        ]);

        $project = Kontrak::where('project_id', $validated['project_id'])->first();
        $validated['project_name'] = $project ? $project->project_name : $validated['project_id'];
        $validated['created_by_user_id'] = auth()->id();
        $validated['status'] = 'issued';
        $validated['termin_type'] = $request->input('termin_type', 'OTC') ?: 'OTC';

        $orderDate = \Carbon\Carbon::parse($validated['order_date']);
        $topDays = (int) ($validated['term_of_payment'] ?? 30);
        $dueDate = $orderDate->copy()->addDays($topDays);

        $prognosaBulan = !empty($validated['prognosa_periode']) 
            ? strtoupper($validated['prognosa_periode']) 
            : ($indoMonths[$dueDate->month] ?? 'JANUARI');
            
        $prognosaTahun = !empty($validated['prognosa_tahun'])
            ? (int) $validated['prognosa_tahun']
            : (int) $dueDate->year;

        $validated['term_of_payment'] = $topDays;
        $validated['payment_due_date'] = $dueDate->format('Y-m-d');
        $validated['prognosa_periode'] = $prognosaBulan;
        $validated['prognosa_tahun']   = $prognosaTahun;

        if ($request->hasFile('contract_file')) {
            $file = $request->file('contract_file');
            $filename = 'PO_' . time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $file->getClientOriginalName());
            $path = $file->storeAs('purchase_orders', $filename, 'public');
            $validated['contract_file'] = $path;
        }

        $schedules = [];
        if ($request->has('schedules') && is_array($request->input('schedules'))) {
            foreach ($request->input('schedules') as $sch) {
                $rawNom = isset($sch['nominal']) ? (string) $sch['nominal'] : '0';
                $cleanNom = (float) preg_replace('/[^\d\.]/', '', $rawNom);
                if ($cleanNom > 0) {
                    $schPeriode = !empty($sch['prognosa_periode']) ? strtoupper(trim($sch['prognosa_periode'])) : $prognosaBulan;
                    $schTahun = !empty($sch['prognosa_tahun']) ? (int) $sch['prognosa_tahun'] : $prognosaTahun;
                    $schedules[] = [
                        'nominal'          => $cleanNom,
                        'prognosa_periode' => $schPeriode,
                        'prognosa_tahun'   => $schTahun,
                        'keterangan'       => !empty($sch['keterangan']) ? trim($sch['keterangan']) : null,
                    ];
                }
            }
        }
        if (!empty($schedules)) {
            $validated['payment_schedules'] = $schedules;
        }

        $po = PurchaseOrder::create($validated);

        // Otomatis sinkronisasi proyeksi penagihan ke tabel Prognosa dengan data_source = 'procurement_po'
        $satuanKerja = auth()->user()->hasRole('dmo') ? 'DMO' : 'PENGADAAN';

        if (!empty($schedules)) {
            foreach ($schedules as $idx => $sch) {
                $schNote = !empty($sch['keterangan']) ? " - " . $sch['keterangan'] : "";
                Prognosa::create([
                    'project_id'       => $po->project_id,
                    'project_name'     => $po->project_name,
                    'activity'         => $po->po_title,
                    'satuan_kerja'     => $satuanKerja,
                    'pic'              => auth()->user()->name,
                    'prognosa_biaya'   => $sch['nominal'],
                    'periode'          => $sch['prognosa_periode'],
                    'partner'          => $po->vendor_name,
                    'keterangan'       => "PO #{$po->po_number} (Termin " . ($idx + 1) . " - {$sch['prognosa_periode']} {$sch['prognosa_tahun']}{$schNote})",
                    'tahun_original'   => $sch['prognosa_tahun'],
                    'tahun_normalized' => $sch['prognosa_tahun'],
                    'data_source'      => 'procurement_po',
                    'po_id'            => $po->id,
                    'is_overridden'    => false,
                ]);
            }
        } else {
            Prognosa::create([
                'project_id'       => $po->project_id,
                'project_name'     => $po->project_name,
                'activity'         => $po->po_title,
                'satuan_kerja'     => $satuanKerja,
                'pic'              => auth()->user()->name,
                'prognosa_biaya'   => $po->po_amount,
                'periode'          => $prognosaBulan,
                'partner'          => $po->vendor_name,
                'keterangan'       => "Prognosa Berbasis PO #{$po->po_number} ({$po->termin_type} - {$prognosaBulan} {$prognosaTahun})",
                'tahun_original'   => $prognosaTahun,
                'tahun_normalized' => $prognosaTahun,
                'data_source'      => 'procurement_po',
                'po_id'            => $po->id,
                'is_overridden'    => false,
            ]);
        }

        // Auto-sinkronisasi nomor PO & vendor ke Master Kontrak jika masih kosong
        Kontrak::where('project_id', $po->project_id)
            ->where(function ($q) {
                $q->whereNull('contract_number')->orWhere('contract_number', '');
            })
            ->update(['contract_number' => $po->po_number]);

        Kontrak::where('project_id', $po->project_id)
            ->where(function ($q) {
                $q->whereNull('resource_management')->orWhere('resource_management', '');
            })
            ->update(['resource_management' => $po->vendor_name]);

        if (class_exists(\App\Models\ActivityLog::class)) {
            \App\Models\ActivityLog::create([
                'user_id'     => auth()->id(),
                'action'      => 'CREATE',
                'module'      => 'procurement',
                'record_id'   => (string) $po->id,
                'description' => "Pengadaan menerbitkan PO #{$po->po_number} senilai Rp " . number_format($po->po_amount, 0, ',', '.') . " ({$po->termin_type} Periode {$prognosaBulan} {$prognosaTahun})",
                'ip_address'  => $request->ip(),
                'user_agent'  => $request->userAgent(),
            ]);
        }

        return redirect()->route('procurement.orders')
            ->with('success', "PO [{$po->po_number}] berhasil diterbitkan ({$po->termin_type}). Estimasi tagihan otomatis masuk ke Prognosa {$prognosaBulan} {$prognosaTahun}.");
    }

    /**
     * Verifikasi 3-Way Match (PO Pengadaan + BASTO Lolos QC + Tagihan Vendor).
     */
    public function verification(Request $request)
    {
        // Ambil data BASTO yang telah disetujui (Approved) sebagai acuan verifikasi sah pengadaan
        $approvedBastos = Basto::with(['sm', 'qcUser'])
            ->where('status', 'approved')
            ->orderBy('reviewed_at', 'desc')
            ->get();

        // Ambil PO yang aktif
        $activeOrders = PurchaseOrder::whereIn('status', ['issued', 'in_progress', 'basto_verified'])
            ->orderBy('id', 'desc')
            ->get();

        // Tagihan vendor yang sedang berstatus menunggu verifikasi
        $pendingInvoices = Realisasi::whereIn('status', ['WAIT INV', 'PROSES', 'UNPAID'])
            ->orderBy('id', 'desc')
            ->limit(20)
            ->get();

        return view('procurement.verification', compact('approvedBastos', 'activeOrders', 'pendingInvoices'));
    }

    /**
     * Aksi Konfirmasi Verifikasi PO (3-Way Match Complete).
     */
    public function completeVerification($id)
    {
        $po = PurchaseOrder::findOrFail($id);

        // PROTEKSI VALIDASI 3-WAY MATCH:
        // 1. Validasi Pilar 2: Dokumen BASTO harus sudah Approved oleh Service Manager & QC
        if (!$po->hasApprovedBasto()) {
            return back()->with('error', "Gagal Verifikasi 3-Way Match: Belum ada dokumen BASTO yang disetujui (Approved) oleh Service Manager & QC untuk proyek [{$po->project_id}]. Pengadaan tidak dapat mengesahkan pembayaran sebelum pekerjaan selesai diverifikasi.");
        }

        // 2. Validasi Pilar 3: Dokumen Tagihan / Invoice harus sudah diinput oleh Admin
        if (!$po->hasVendorInvoice()) {
            return back()->with('error', "Gagal Verifikasi 3-Way Match: Admin belum menginput dokumen tagihan/invoice vendor untuk proyek [{$po->project_id}]. Penyelarasan matching tidak dapat disahkan tanpa data tagihan.");
        }

        $po->update(['status' => 'completed']);

        // Sesuai Diagram Alur Bisnis Step 11:
        // "Sahkan Match: PO COMPLETED -> Status tagihan vendor: PAID. Pengadaan tuntas & siap pencairan kas"
        $realisasis = \App\Models\Realisasi::where('project_id', $po->project_id)->get();
        foreach ($realisasis as $r) {
            $r->update(['status' => 'PAID']);
            if (class_exists(\App\Services\InvoiceRealisasiSyncService::class)) {
                app(\App\Services\InvoiceRealisasiSyncService::class)->syncRealisasiToInvoice($r, 'PAID');
            }
        }
        \App\Models\Invoice::where('project_id', $po->project_id)->update(['payment_status' => 'paid']);

        // Pastikan record invoice tersedia untuk proyek ini
        if (class_exists(\App\Services\InvoiceRealisasiSyncService::class)) {
            app(\App\Services\InvoiceRealisasiSyncService::class)->reconcileAll(true);
        }

        if (class_exists(\App\Models\ActivityLog::class)) {
            \App\Models\ActivityLog::create([
                'user_id'     => auth()->id(),
                'action'      => 'VERIFY',
                'module'      => 'procurement',
                'record_id'   => (string) $po->id,
                'description' => "Pengadaan mengesahkan 3-Way Match PO #{$po->po_number} (BASTO Valid & Tagihan Admin Lunas)",
                'ip_address'  => request()->ip(),
                'user_agent'  => request()->userAgent(),
            ]);
        }

        return back()->with('success', "PO [{$po->po_number}] telah terverifikasi 3-Way Match secara sah! Seluruh pilar (PO, BASTO, Invoice) telah terpenuhi dan status tagihan vendor telah menjadi PAID (Selesai).");
    }

    /**
     * Catat Amandemen / Addendum PO dan sinkronkan ke PO induk serta Prognosa.
     */
    public function storeAddendum(Request $request, $id)
    {
        $po = PurchaseOrder::with('prognosas')->findOrFail($id);

        $request->validate([
            'addendum_number'   => 'required|string|max:150',
            'jenis_addendum'    => 'required|string|in:nilai_nominal,jadwal_termin,keduanya,lainnya',
            'nominal_baru'      => 'nullable',
            'effective_date'    => 'nullable|date',
            'file_surat_pdf'    => 'nullable|file|mimes:pdf|max:10240',
            'keterangan_alasan' => 'required|string|max:1000',
            'schedules'         => 'nullable|array',
        ], [
            'addendum_number.required'   => 'Nomor Surat Addendum PO wajib diisi.',
            'keterangan_alasan.required' => 'Keterangan dan alasan addendum PO wajib diisi.',
            'file_surat_pdf.mimes'       => 'Berkas addendum harus berformat PDF.',
            'file_surat_pdf.max'         => 'Ukuran file PDF maksimal 10 MB.',
        ]);

        $filePath = null;
        if ($request->hasFile('file_surat_pdf')) {
            $file = $request->file('file_surat_pdf');
            $filename = 'PO_AMD_' . time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $file->getClientOriginalName());
            $filePath = $file->storeAs('po_addendums', $filename, 'public');
        }

        $cleanNominal = function($v) {
            if (is_null($v) || $v === '') return null;
            $v = trim((string) $v);
            $v = preg_replace('/[Rp\s]/i', '', $v);
            $hasComma = strpos($v, ',') !== false;
            $hasDot   = strpos($v, '.') !== false;
            if ($hasComma && $hasDot) {
                if (strrpos($v, ',') > strrpos($v, '.')) {
                    $v = str_replace('.', '', $v); $v = str_replace(',', '.', $v);
                } else { $v = str_replace(',', '', $v); }
            } elseif ($hasComma) {
                $v = str_replace(',', '.', $v);
            } elseif ($hasDot && substr_count($v, '.') > 1) {
                $v = str_replace('.', '', $v);
            }
            return is_numeric($v) ? (float) $v : null;
        };

        // Rincian jadwal termin jika ada
        $processedSchedules = [];
        $totalScheduleAmount = 0;
        if ($request->has('schedules') && is_array($request->input('schedules'))) {
            foreach ($request->input('schedules') as $sch) {
                $nom = $cleanNominal($sch['nominal'] ?? 0);
                if ($nom > 0) {
                    $schPeriode = !empty($sch['prognosa_periode']) ? strtoupper(trim($sch['prognosa_periode'])) : 'JANUARI';
                    $schTahun = !empty($sch['prognosa_tahun']) ? (int) $sch['prognosa_tahun'] : (int) date('Y');
                    $processedSchedules[] = [
                        'nominal'          => $nom,
                        'prognosa_periode' => $schPeriode,
                        'prognosa_tahun'   => $schTahun,
                        'keterangan'       => !empty($sch['keterangan']) ? trim($sch['keterangan']) : null,
                    ];
                    $totalScheduleAmount += $nom;
                }
            }
        }

        // Tentukan nominal baru
        $nominalBaru = $cleanNominal($request->input('nominal_baru'));
        if (!empty($processedSchedules)) {
            $nominalBaru = $totalScheduleAmount;
        } elseif (is_null($nominalBaru)) {
            $nominalBaru = (float) $po->po_amount;
        }

        // Simpan record Addendum PO
        $addendum = \App\Models\PurchaseOrderAddendum::create([
            'purchase_order_id'   => $po->id,
            'addendum_number'     => trim($request->addendum_number),
            'jenis_addendum'      => $request->jenis_addendum,
            'nominal_sebelumnya'  => $po->po_amount,
            'nominal_baru'        => $nominalBaru,
            'effective_date'      => $request->effective_date ? $request->effective_date : now()->format('Y-m-d'),
            'file_surat_pdf'      => $filePath,
            'payment_schedules'   => !empty($processedSchedules) ? $processedSchedules : $po->payment_schedules,
            'keterangan_alasan'   => trim($request->keterangan_alasan),
            'created_by_user_id'  => auth()->id(),
        ]);

        // Update nilai PO induk
        $updateData = ['po_amount' => $nominalBaru];
        if (!empty($processedSchedules)) {
            $updateData['payment_schedules'] = $processedSchedules;
        }
        $po->update($updateData);

        // Sinkronisasi ke Prognosa
        $satuanKerja = auth()->user()->hasRole('dmo') ? 'DMO' : (auth()->user()->hasRole('osm_service_manager') ? 'SERVICE_MANAGER' : (auth()->user()->hasRole('osm_qc') ? 'QC' : 'PENGADAAN'));

        if (!empty($processedSchedules)) {
            // Hapus prognosa lama yang terikat ke PO ini
            Prognosa::where('po_id', $po->id)->delete();

            // Buat ulang prognosa per schedule baru
            foreach ($processedSchedules as $idx => $sch) {
                $schNote = !empty($sch['keterangan']) ? " - " . $sch['keterangan'] : "";
                Prognosa::create([
                    'project_id'       => $po->project_id,
                    'project_name'     => $po->project_name,
                    'activity'         => $po->po_title,
                    'satuan_kerja'     => $satuanKerja,
                    'pic'              => auth()->user()->name,
                    'prognosa_biaya'   => $sch['nominal'],
                    'periode'          => $sch['prognosa_periode'],
                    'partner'          => $po->vendor_name,
                    'keterangan'       => "PO #{$po->po_number} (Addendum: {$addendum->addendum_number} Termin " . ($idx + 1) . " - {$sch['prognosa_periode']} {$sch['prognosa_tahun']}{$schNote})",
                    'tahun_original'   => $sch['prognosa_tahun'],
                    'tahun_normalized' => $sch['prognosa_tahun'],
                    'data_source'      => 'procurement_po',
                    'po_id'            => $po->id,
                    'is_overridden'    => false,
                ]);
            }
        } elseif ($nominalBaru != $addendum->nominal_sebelumnya) {
            // Jika OTC atau tidak ada jadwal baru, update nominal prognosa yang ada
            $existingPrognosa = Prognosa::where('po_id', $po->id)->first();
            if ($existingPrognosa) {
                $existingPrognosa->update([
                    'prognosa_biaya' => $nominalBaru,
                    'keterangan'     => $existingPrognosa->keterangan . " [Addendum: {$addendum->addendum_number}]",
                ]);
            }
        }

        if (class_exists(\App\Models\ActivityLog::class)) {
            \App\Models\ActivityLog::create([
                'user_id'     => auth()->id(),
                'action'      => 'ADDENDUM_PO',
                'module'      => 'procurement',
                'record_id'   => (string) $addendum->id,
                'description' => auth()->user()->name . " (" . strtoupper(auth()->user()->role ?? 'USER') . ") mencatatkan Addendum PO #{$addendum->addendum_number} untuk PO {$po->po_number} (Nominal Baru: Rp " . number_format($nominalBaru, 0, ',', '.') . ")",
                'ip_address'  => $request->ip(),
                'user_agent'  => $request->userAgent(),
            ]);
        }

        return redirect()->route('procurement.orders')
            ->with('success', "Amandemen PO [{$addendum->addendum_number}] berhasil disimpan. Nilai PO dan Prognosa otomatis diperbarui.");
    }

    /**
     * Unduh berkas PDF Addendum PO.
     */
    public function downloadAddendumFile($id)
    {
        $addendum = \App\Models\PurchaseOrderAddendum::findOrFail($id);

        if (!$addendum->file_surat_pdf || !\Illuminate\Support\Facades\Storage::disk('public')->exists($addendum->file_surat_pdf)) {
            return back()->with('error', 'Berkas PDF Addendum PO tidak ditemukan pada penyimpanan server.');
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->download($addendum->file_surat_pdf, 'Addendum_' . str_replace('/', '_', $addendum->addendum_number) . '.pdf');
    }
}

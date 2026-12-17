<?php

namespace App\Http\Controllers;

use App\Models\Realisasi;
use App\Models\RealisasiLog;
use App\Models\Kontrak;
use App\Services\RealisasiImportService;
use App\Services\InvoiceRealisasiSyncService;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;

class RealisasiController extends Controller
{
    use LogsActivity;

    protected RealisasiImportService $importService;

    protected array $periodeList = [
        'JANUARI', 'FEBRUARI', 'MARET', 'APRIL', 'MEI', 'JUNI',
        'JULI', 'AGUSTUS', 'SEPTEMBER', 'OKTOBER', 'NOVEMBER', 'DESEMBER',
    ];

    protected array $currencyList = ['IDR', 'USD', 'EUR', 'SGD', 'JPY'];

    protected array $statusList = ['PAID', 'CANCEL', 'PROSES'];

    protected array $sifatList = ['MONTHLY', 'YEARLY', 'ONE-TIME', 'WEEKLY'];

    public function __construct(RealisasiImportService $importService)
    {
        $this->importService = $importService;
        $this->middleware('role:dmo,admin,osm_qc,osm_service_manager')->only(['create', 'store', 'edit', 'update', 'destroy']);
    }

    // =========================================================================
    // INDEX — Halaman daftar realisasi (Tampilan Per Proyek & Per Transaksi)
    // =========================================================================
    public function index(Request $request)
    {
        $viewMode = $request->get('view_mode', 'project');
        $filters = $request->only([
            'search', 'project_id', 'project_name', 'pic',
            'periode', 'status', 'vendor', 'tahun',
            'satuan_kerja', 'item_biaya', 'service_manager', 'basto_status',
        ]);

        $isSM = auth()->check() && auth()->user()->limitedToSupervisedProjects();
        $smNames = [];
        $smProjects = null;
        if ($isSM) {
            $smNames = auth()->user()->getSupervisedServiceManagers();
            $smProjects = \App\Models\Kontrak::whereIn('service_manager', $smNames)->pluck('project_id')->toArray();
        }

        // Data ID Proyek yang sudah memiliki berkas BASTO
        $projectsWithBasto = \App\Models\Basto::distinct()->pluck('project_id')->toArray();

        // ---------------------------------------------------------------------
        // 1. DATA GROUPING PER PROYEK (TAMPILAN RAPI 85 PROYEK)
        // ---------------------------------------------------------------------
        $kontrakQuery = \App\Models\Kontrak::query();
        if ($isSM && $smProjects !== null) {
            $kontrakQuery->whereIn('service_manager', $smNames);
        }
        if (!empty($filters['service_manager'])) {
            $kontrakQuery->where('service_manager', $filters['service_manager']);
        }
        if (!empty($filters['project_id'])) {
            $kontrakQuery->where('project_id', $filters['project_id']);
        }
        $kontrakList = $kontrakQuery->orderBy('project_id')->get()->keyBy('project_id');

        // Ambil data realisasi grouped
        $groupedRealisasiQuery = Realisasi::query();
        if ($isSM && $smProjects !== null) {
            $groupedRealisasiQuery->whereIn('project_id', $smProjects);
        }
        if (!empty($filters['basto_status'])) {
            if ($filters['basto_status'] === 'has_basto') {
                $groupedRealisasiQuery->whereIn('project_id', $projectsWithBasto);
            } elseif ($filters['basto_status'] === 'no_basto') {
                $groupedRealisasiQuery->whereNotIn('project_id', $projectsWithBasto);
            }
        }
        if (!empty($filters['periode'])) {
            $groupedRealisasiQuery->where('periode', $filters['periode']);
        }
        if (!empty($filters['status'])) {
            $groupedRealisasiQuery->where('status', $filters['status']);
        }
        if (!empty($filters['tahun'])) {
            $groupedRealisasiQuery->where('tahun', $filters['tahun']);
        }
        if (!empty($filters['vendor'])) {
            $groupedRealisasiQuery->where('vendor', $filters['vendor']);
        }
        if (!empty($filters['pic'])) {
            $groupedRealisasiQuery->where('pic', $filters['pic']);
        }
        if (!empty($filters['satuan_kerja'])) {
            $groupedRealisasiQuery->where('satuan_kerja', $filters['satuan_kerja']);
        }
        if (!empty($filters['item_biaya'])) {
            $groupedRealisasiQuery->where('item_biaya', $filters['item_biaya']);
        }

        $allRealisasi = $groupedRealisasiQuery
            ->orderBy('tahun', 'desc')
            ->orderByRaw("FIELD(periode, 'JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI','JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER') DESC")
            ->orderBy('id', 'desc')
            ->get();
        $realisasiGrouped = $allRealisasi->groupBy('project_id');

        // Ambil data Purchase Orders (Pengadaan & Rekanan Vendor)
        $allPOs = \App\Models\PurchaseOrder::with('createdBy')
            ->orderBy('order_date', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->groupBy('project_id');

        // Ambil data BASTO
        $allBastos = \App\Models\Basto::orderBy('submitted_at', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->groupBy('project_id');

        // Gabungkan seluruh Project ID unik (dari Kontrak & Realisasi)
        $projectIdsSet = collect($kontrakList->keys())
            ->merge($realisasiGrouped->keys())
            ->unique()
            ->filter();

        // Total PAID per proyek (tidak ikut filter status, agar Sisa Pagu tetap benar)
        $paidByProject = Realisasi::paid()
            ->when($filters['tahun'] ?? null, fn($q, $v) => $q->where('tahun', $v))
            ->when($filters['periode'] ?? null, fn($q, $v) => $q->where('periode', $v))
            ->groupBy('project_id')
            ->selectRaw('project_id, SUM(realisasi_biaya_final) as t')
            ->pluck('t', 'project_id');

        // Bentuk struktur data per proyek yang rapi
        $projectRows = $projectIdsSet->map(function ($pid) use ($kontrakList, $realisasiGrouped, $allPOs, $allBastos, $projectsWithBasto, $paidByProject) {
            $kontrak = $kontrakList->get($pid);
            $txs = $realisasiGrouped->get($pid, collect());
            $pos = $allPOs->get($pid, collect());
            $bastos = $allBastos->get($pid, collect());

            $pName = $kontrak ? $kontrak->project_name : ($txs->first()->project_name ?? $pid);
            $sm = $kontrak ? $kontrak->service_manager : ($txs->first()->service_manager ?? null);
            $client = $kontrak ? $kontrak->project_client : null;
            $budget = (float) ($kontrak->project_value ?? 0);
            $totalReal = (float) $txs->sum('realisasi_biaya_final');
            $sisaBudget = $budget - (float) ($paidByProject[$pid] ?? 0);
            $serapanPct = $budget > 0 ? round(($totalReal / $budget) * 100, 1) : 0;

            // Kumpulkan seluruh rekanan vendor dari PO, BASTO, dan transaksi realisasi
            $vendorsFromPO = $pos->pluck('vendor_name')->filter();
            $vendorsFromBasto = $bastos->pluck('supply_chain')->filter();
            $vendorsFromReal = $txs->pluck('vendor')->filter();
            $uniqueVendors = $vendorsFromPO->merge($vendorsFromBasto)->merge($vendorsFromReal)->unique()->values();

            return (object) [
                'project_id'       => $pid,
                'project_name'     => $pName,
                'kontrak'          => $kontrak,
                'service_manager'  => $sm,
                'project_client'   => $client,
                'budget'           => $budget,
                'total_realisasi'  => $totalReal,
                'sisa_budget'      => $sisaBudget,
                'serapan_pct'      => $serapanPct,
                'is_over_budget'   => ($budget > 0 && $totalReal > $budget),
                'is_near_budget'   => ($budget > 0 && $totalReal >= 0.9 * $budget && $totalReal <= $budget),
                'transaksi_count'  => $txs->count(),
                'rekanan_vendors'  => $uniqueVendors,
                'transactions'     => $txs,
                'purchase_orders'  => $pos,
                'bastos'           => $bastos,
                'has_basto'        => in_array($pid, $projectsWithBasto),
            ];
        });

        // Filter search keyword pada project rows jika ada
        if (!empty($filters['search'])) {
            $searchKeyword = strtolower(trim($filters['search']));
            $projectRows = $projectRows->filter(function ($row) use ($searchKeyword) {
                return str_contains(strtolower($row->project_id), $searchKeyword)
                    || str_contains(strtolower($row->project_name), $searchKeyword)
                    || str_contains(strtolower($row->service_manager ?? ''), $searchKeyword)
                    || str_contains(strtolower($row->project_client ?? ''), $searchKeyword)
                    || $row->rekanan_vendors->contains(fn($v) => str_contains(strtolower($v), $searchKeyword));
            });
        }

        // Urutkan project rows: proyek over-budget, kemudian jumlah transaksi terbanyak, lalu urut kode
        $projectRows = $projectRows->sortBy([
            ['is_over_budget', 'desc'],
            ['transaksi_count', 'desc'],
            ['project_id', 'asc'],
        ])->values();

        // ---------------------------------------------------------------------
        // 2. QUERY TRANSAKSI FLAT (UNTUK MODE TAMPILAN SEMUA TRANSAKSI)
        // ---------------------------------------------------------------------
        $query = Realisasi::with('kontrak');

        if ($isSM && $smProjects !== null) {
            $query->whereIn('project_id', $smProjects);
        }

        // Filter Pelacak BASTO
        if (!empty($filters['basto_status'])) {
            if ($filters['basto_status'] === 'has_basto') {
                $query->whereIn('project_id', $projectsWithBasto);
            } elseif ($filters['basto_status'] === 'no_basto') {
                $query->whereNotIn('project_id', $projectsWithBasto);
            }
        }

        $query->filter($filters)
            ->orderBy('tahun', 'desc')
            ->orderByRaw("FIELD(periode,
                'JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI',
                'JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER'
            ) DESC")
            ->orderBy('project_id');

        $realisasi  = $query->paginate(25)->withQueryString();

        // Calculate totals with the same filters
        $totalsQuery = Realisasi::query();
        if ($isSM && $smProjects !== null) {
            $totalsQuery->whereIn('project_id', $smProjects);
        }
        if (!empty($filters['basto_status'])) {
            if ($filters['basto_status'] === 'has_basto') {
                $totalsQuery->whereIn('project_id', $projectsWithBasto);
            } elseif ($filters['basto_status'] === 'no_basto') {
                $totalsQuery->whereNotIn('project_id', $projectsWithBasto);
            }
        }
        $totalCount = $totalsQuery->filter($filters)->count();
        $totalIDR   = $totalsQuery->filter($filters)->sum('realisasi_biaya_final');

        // Dropdown options
        if ($isSM && $smProjects !== null) {
            $projectIds = Realisasi::whereIn('project_id', $smProjects)->distinct()->orderBy('project_id')->whereNotNull('project_id')->where('project_id', '!=', '')->pluck('project_id');
            $picList    = Realisasi::whereIn('project_id', $smProjects)->distinct()->orderBy('pic')->whereNotNull('pic')->where('pic', '!=', '')->pluck('pic');
            $vendorList = Realisasi::whereIn('project_id', $smProjects)->distinct()->orderBy('vendor')->whereNotNull('vendor')->where('vendor', '!=', '')->pluck('vendor');
            $tahunList  = Realisasi::whereIn('project_id', $smProjects)->distinct()->orderBy('tahun', 'desc')->whereNotNull('tahun')->pluck('tahun');
            $smList     = \App\Models\Kontrak::whereIn('service_manager', $smNames)->distinct()->orderBy('service_manager')->whereNotNull('service_manager')->where('service_manager', '!=', '')->pluck('service_manager');
        } else {
            $projectIds  = Realisasi::distinct()->orderBy('project_id')->whereNotNull('project_id')->where('project_id', '!=', '')->pluck('project_id');
            $picList     = Realisasi::distinct()->orderBy('pic')->whereNotNull('pic')->where('pic', '!=', '')->pluck('pic');
            $vendorList  = Realisasi::distinct()->orderBy('vendor')->whereNotNull('vendor')->where('vendor', '!=', '')->pluck('vendor');
            $tahunList   = Realisasi::distinct()->orderBy('tahun', 'desc')->whereNotNull('tahun')->pluck('tahun');
            $smList      = \App\Models\Kontrak::whereNotNull('service_manager')->where('service_manager', '!=', '')->distinct()->orderBy('service_manager')->pluck('service_manager');
        }

        $dbStatuses = Realisasi::distinct()->orderBy('status')->whereNotNull('status')->where('status', '!=', '')->pluck('status')->toArray();
        $defaultStatuses = ['PAID', 'UNPAID', 'PENDING', 'CANCEL', 'PROSES', 'POPAY', 'WAIT INV', 'IN PROGRES'];
        $statusList = collect(array_unique(array_merge($defaultStatuses, $dbStatuses)))->values();

        $projectTotals = Realisasi::groupBy('project_id')
            ->select('project_id', DB::raw('SUM(realisasi_biaya_final) as total_realisasi'))
            ->pluck('total_realisasi', 'project_id');

        return view('realisasi.index', compact(
            'realisasi', 'filters', 'totalCount', 'totalIDR',
            'projectIds', 'picList', 'vendorList', 'tahunList', 'smList', 'statusList',
            'projectTotals', 'projectsWithBasto', 'projectRows', 'viewMode'
        ));
    }
    // =========================================================================
    // CREATE — Form tambah data baru
    // =========================================================================
    public function create()
    {
        $periodeList  = $this->periodeList;
        $currencyList = $this->currencyList;
        $dbStatuses   = Realisasi::distinct()->whereNotNull('status')->where('status', '!=', '')->pluck('status')->toArray();
        $statusList   = array_values(array_unique(array_merge($this->statusList, $dbStatuses)));
        sort($statusList);
        $sifatList    = $this->sifatList;

        $fxService    = new \App\Services\ExchangeRateService();
        $fxData       = $fxService->getLiveRates();

        // Suggestion lists untuk autocomplete
        $allProjects = \App\Models\Kontrak::orderBy('project_id')->get(['project_id', 'project_name', 'service_manager', 'project_client', 'project_value']);
        $projectIds    = $allProjects->pluck('project_id', 'project_id');
        $projectNames  = $allProjects->pluck('project_name', 'project_name');
        $picList       = Realisasi::distinct()->orderBy('pic')->whereNotNull('pic')->pluck('pic', 'pic');
        $vendorList    = Realisasi::distinct()->orderBy('vendor')->whereNotNull('vendor')->pluck('vendor', 'vendor');
        $satuanList    = Realisasi::distinct()->orderBy('satuan_kerja')->whereNotNull('satuan_kerja')->pluck('satuan_kerja', 'satuan_kerja');
        $itemBiayaList = Realisasi::distinct()->orderBy('item_biaya')->whereNotNull('item_biaya')->pluck('item_biaya', 'item_biaya');
        $smList        = \App\Models\Kontrak::whereNotNull('service_manager')->where('service_manager', '!=', '')->distinct()->orderBy('service_manager')->pluck('service_manager', 'service_manager');
        
        // Agregasi realisasi dan master data kontrak untuk Smart Auto-fill & Budget Guard
        $projectRealisasiSums = Realisasi::groupBy('project_id')
            ->select('project_id', DB::raw('SUM(realisasi_biaya_final) as total_spent'))
            ->pluck('total_spent', 'project_id');

        $projectPaidSums = Realisasi::paid()->groupBy('project_id')->selectRaw('project_id, SUM(realisasi_biaya_final) as t')->pluck('t', 'project_id');

        $kontrakRaw = \App\Models\Kontrak::select('project_id', 'project_name', 'service_manager', 'project_client', 'project_value', 'costbased')->orderBy('project_id')->get();

        // Data pengadaan (PO) yang dikelompokkan per project_id
        $posByProject = \App\Models\PurchaseOrder::whereNotNull('project_id')
            ->orderBy('id', 'desc')
            ->get(['id', 'po_number', 'project_id', 'vendor_name', 'po_title', 'po_amount', 'termin_type', 'prognosa_periode', 'prognosa_tahun', 'payment_schedules', 'notes'])
            ->groupBy(function ($po) {
                return strtoupper(trim($po->project_id));
            });

        $kontrakMap = $kontrakRaw->mapWithKeys(function ($k) use ($projectRealisasiSums, $projectPaidSums, $posByProject) {
            $pidKey = strtoupper(trim($k->project_id));
            $spent = (float) ($projectRealisasiSums[$k->project_id] ?? 0);
            $val = (float) ($k->project_value ?? 0);
            $remaining = max(0, $val - (float) ($projectPaidSums[$k->project_id] ?? 0));
            $burnPct = $val > 0 ? round(($spent / $val) * 100, 1) : 0;

            $projectPos = $posByProject->get($pidKey, collect());
            
            $poList = $projectPos->map(function ($po) {
                return [
                    'id'                => $po->id,
                    'po_number'         => $po->po_number,
                    'vendor_name'       => $po->vendor_name,
                    'po_title'          => $po->po_title,
                    'po_amount'         => (float) $po->po_amount,
                    'termin_type'       => strtoupper($po->termin_type ?? 'OTC'),
                    'prognosa_periode'  => strtoupper($po->prognosa_periode ?? ''),
                    'prognosa_tahun'    => (int) ($po->prognosa_tahun ?: date('Y')),
                    'payment_schedules' => $po->payment_schedules,
                    'notes'             => $po->notes,
                ];
            })->values()->all();

            $terminTypes = $projectPos->pluck('termin_type')->filter()->map(fn($t) => strtoupper($t))->unique()->values()->all();
            $vendors = $projectPos->pluck('vendor_name')->filter()->unique()->values()->all();

            $vendorsByTermin = [];
            foreach ($poList as $po) {
                $t = $po['termin_type'];
                if (!isset($vendorsByTermin[$t])) {
                    $vendorsByTermin[$t] = [];
                }
                if (!in_array($po['vendor_name'], $vendorsByTermin[$t])) {
                    $vendorsByTermin[$t][] = $po['vendor_name'];
                }
            }

            return [
                $k->project_id => [
                    'project_id'        => $k->project_id,
                    'project_name'      => $k->project_name,
                    'service_manager'   => $k->service_manager,
                    'project_client'    => $k->project_client ?? '—',
                    'project_value'     => $val,
                    'total_realisasi'   => $spent,
                    'remaining_budget'  => $remaining,
                    'burn_rate'         => $burnPct,
                    'pos'               => $poList,
                    'termin_types'      => $terminTypes,
                    'vendors'           => $vendors,
                    'vendors_by_termin' => $vendorsByTermin,
                ]
            ];
        });

        // Pastikan project_id dari realisasi yang belum ada di kontrak tetap terakomodasi
        $existingProjectIdsInMap = $kontrakMap->keys()->toArray();
        $orphanProjects = Realisasi::distinct()
            ->whereNotNull('project_id')
            ->where('project_id', '!=', '')
            ->whereNotIn('project_id', $existingProjectIdsInMap)
            ->get(['project_id', 'project_name']);

        foreach ($orphanProjects as $op) {
            $spent = (float) ($projectRealisasiSums[$op->project_id] ?? 0);
            $projectPos = $posByProject->get($op->project_id, collect());
            $poList = $projectPos->map(function ($po) {
                return [
                    'id'                => $po->id,
                    'po_number'         => $po->po_number,
                    'vendor_name'       => $po->vendor_name,
                    'po_title'          => $po->po_title,
                    'po_amount'         => (float) $po->po_amount,
                    'termin_type'       => strtoupper($po->termin_type ?? 'OTC'),
                    'prognosa_periode'  => strtoupper($po->prognosa_periode ?? ''),
                    'prognosa_tahun'    => (int) ($po->prognosa_tahun ?: date('Y')),
                    'payment_schedules' => $po->payment_schedules,
                    'notes'             => $po->notes,
                ];
            })->values()->all();

            $terminTypes = $projectPos->pluck('termin_type')->filter()->map(fn($t) => strtoupper($t))->unique()->values()->all();
            $vendors = $projectPos->pluck('vendor_name')->filter()->unique()->values()->all();
            $vendorsByTermin = [];
            foreach ($poList as $po) {
                $t = $po['termin_type'];
                if (!isset($vendorsByTermin[$t])) $vendorsByTermin[$t] = [];
                if (!in_array($po['vendor_name'], $vendorsByTermin[$t])) $vendorsByTermin[$t][] = $po['vendor_name'];
            }

            $kontrakMap[$op->project_id] = [
                'project_id'        => $op->project_id,
                'project_name'      => $op->project_name ?: $op->project_id,
                'service_manager'   => '',
                'project_client'    => '—',
                'project_value'     => 0,
                'total_realisasi'   => $spent,
                'remaining_budget'  => 0,
                'burn_rate'         => 0,
                'pos'               => $poList,
                'termin_types'      => $terminTypes,
                'vendors'           => $vendors,
                'vendors_by_termin' => $vendorsByTermin,
            ];
        }

        return view('realisasi.create', compact(
            'periodeList', 'currencyList', 'statusList', 'sifatList',
            'projectIds', 'projectNames', 'picList', 'vendorList',
            'satuanList', 'itemBiayaList', 'smList', 'kontrakMap', 'fxData'
        ));
    }

    public function getExchangeRates(Request $request, \App\Services\ExchangeRateService $fxService)
    {
        $forceRefresh = $request->boolean('refresh');
        return response()->json($fxService->getLiveRates($forceRefresh));
    }

    // =========================================================================
    // STORE — Simpan data baru
    // =========================================================================
    public function store(Request $request)
    {
        // ---------------------------------------------------------------------
        // FITUR KHUSUS ADMIN: Pencatatan Biaya Lainnya (Belanja Dadakan / Non-PO)
        // Tanpa memerlukan PO pengadaan dan TIDAK memiliki prognosa.
        // ---------------------------------------------------------------------
        if (($request->input('input_mode') === 'biaya_lainnya' || $request->filled('keperluan_biaya_lainnya')) && auth()->user()->hasRole('admin')) {
            // Bersihkan format Rupiah dari input nominal (hapus 'Rp', spasi, titik ribuan)
            $rawAmount = $request->input('nilai_rp_biaya_lainnya') ?: $request->input('nilai_rp');
            if ($rawAmount !== null && is_string($rawAmount)) {
                $cleaned = preg_replace('/[^\d,.]/', '', $rawAmount);
                if (str_contains($cleaned, '.') && !str_contains($cleaned, ',')) {
                    if (preg_match('/\.\d{3}$/', $cleaned) || preg_match('/\.\d{3}\./', $cleaned)) {
                        $cleaned = str_replace('.', '', $cleaned);
                    }
                } elseif (str_contains($cleaned, '.') && str_contains($cleaned, ',')) {
                    $cleaned = str_replace('.', '', $cleaned);
                    $cleaned = str_replace(',', '.', $cleaned);
                }
                $request->merge([
                    'nilai_rp_biaya_lainnya' => $cleaned,
                    'nilai_rp'               => $cleaned,
                ]);
            }

            $validated = $request->validate([
                'project_id'              => 'required|string|max:100',
                'keperluan_biaya_lainnya' => 'required|string|max:255',
                'periode_biaya_lainnya'   => ['nullable', Rule::in($this->periodeList)],
                'periode'                 => ['nullable', Rule::in($this->periodeList)],
                'tahun_biaya_lainnya'     => 'nullable|integer|min:2000|max:2099',
                'tahun'                   => 'nullable|integer|min:2000|max:2099',
                'nilai_rp_biaya_lainnya'  => 'nullable|numeric|min:0.01',
                'nilai_rp'                => 'nullable|numeric|min:0.01',
                'vendor_biaya_lainnya'    => 'nullable|string|max:255',
                'link_evidence'           => 'nullable|string|max:2000',
                'status'                  => 'nullable|string|max:50',
            ], [
                'project_id.required'              => 'Project ID wajib dipilih.',
                'keperluan_biaya_lainnya.required' => 'Keterangan transaksi / peruntukan belanja dadakan wajib diisi.',
            ]);

            $periode = $request->input('periode_biaya_lainnya') ?: $request->input('periode');
            if (empty($periode) || !in_array(strtoupper($periode), $this->periodeList)) {
                return back()->withInput()->withErrors(['periode_biaya_lainnya' => 'Periode bulan wajib dipilih.']);
            }

            $tahun = (int) ($request->input('tahun_biaya_lainnya') ?: $request->input('tahun', date('Y')));
            $amount = (float) ($request->input('nilai_rp_biaya_lainnya') ?: $request->input('nilai_rp', 0));
            if ($amount <= 0) {
                return back()->withInput()->withErrors(['nilai_rp_biaya_lainnya' => 'Nilai biaya terpakai (Rp) wajib diisi lebih dari 0.']);
            }

            $kontrak = \App\Models\Kontrak::where('project_id', $validated['project_id'])->first();
            $pName = $kontrak ? $kontrak->project_name : $request->input('project_name', $validated['project_id']);
            $cleanKeperluan = strtoupper(trim($validated['keperluan_biaya_lainnya']));
            $cleanVendor = !empty($request->input('vendor_biaya_lainnya'))
                ? strtoupper(trim($request->input('vendor_biaya_lainnya')))
                : 'BIAYA LAINNYA (NON-PO)';

            $realisasiData = [
                'project_id'               => strtoupper(trim($validated['project_id'])),
                'project_name'             => $pName,
                'item_biaya'               => 'BIAYA LAINNYA: ' . $cleanKeperluan,
                'vendor'                   => $cleanVendor,
                'periode'                  => strtoupper(trim($periode)),
                'tahun'                    => $tahun,
                'currency'                 => 'IDR',
                'realisasi_biaya_original' => $amount,
                'realisasi_biaya_idr'      => $amount,
                'realisasi_biaya_final'    => $amount,
                'status'                   => $request->input('status', 'PAID'),
                'sifat'                    => 'NON-PO',
                'data_flag'                => 'BIAYA_LAINNYA_NON_PO',
                'pic'                      => auth()->user()->name ?? 'ADMIN',
                'satuan_kerja'             => auth()->user()->satuan_kerja ?? 'DMO',
                'link_evidence'            => $request->input('link_evidence'),
            ];

            $realisasiData = $this->normalizeInput($realisasiData);
            $recordKey = Realisasi::generateRecordKey($realisasiData);
            $realisasiData['record_key'] = $recordKey;

            // Cek duplikasi spesifik kombinasi
            $duplicateCheck = Realisasi::where('project_id', $realisasiData['project_id'])
                ->where('item_biaya', $realisasiData['item_biaya'])
                ->where('periode', $realisasiData['periode'])
                ->where('tahun', $realisasiData['tahun'])
                ->first();
            if ($duplicateCheck) {
                return back()
                    ->withInput()
                    ->withErrors(['keperluan_biaya_lainnya' => "Duplikasi: Transaksi '{$realisasiData['item_biaya']}' pada periode {$realisasiData['periode']} {$realisasiData['tahun']} sudah pernah dicatat di sistem (ID: #{$duplicateCheck->id})."]);
            }

            $realisasi = Realisasi::create($realisasiData);

            try {
                RealisasiLog::record(
                    $realisasi->id, 'CREATE',
                    null, $realisasi->toArray(),
                    "Admin mencatat Biaya Lainnya (Belanja Dadakan Non-PO) '{$cleanKeperluan}' senilai Rp " . number_format($amount, 0, ',', '.') . " pada proyek {$realisasi->project_id}",
                    $request->ip()
                );
                $this->logActivity('CREATE', 'realisasi', (string) $realisasi->id, null, $realisasi->toArray(), "Admin mencatat Biaya Lainnya (Belanja Dadakan Non-PO) '{$cleanKeperluan}'");
            } catch (\Throwable $e) {}

            return redirect()
                ->route('realisasi.index')
                ->with('success', "Biaya Lainnya (Belanja Dadakan) '{$cleanKeperluan}' sebesar Rp " . number_format($amount, 0, ',', '.') . " berhasil dicatat ke Realisasi Proyek {$realisasi->project_id} (Tanpa Prognosa).");
        }

        $validated = $this->validateRealisasi($request);

        // Normalisasi
        $validated = $this->normalizeInput($validated);

        // Cek Period Lock
        if (!auth()->user()->hasRole('admin') && \App\Models\PeriodLock::isPeriodLocked($validated['tahun'], $validated['periode'])) {
            return back()
                ->withInput()
                ->withErrors(['periode' => "Periode {$validated['periode']} {$validated['tahun']} telah DIKUNCI oleh Administrator. Data baru tidak dapat ditambahkan pada periode ini."]);
        }

        // Generate record_key
        $recordKey = Realisasi::generateRecordKey($validated);

        // Cek duplikasi spesifik kombinasi (project_id, item_biaya, vendor, periode, tahun)
        $duplicateCheck = Realisasi::where('project_id', $validated['project_id'])
            ->where('item_biaya', $validated['item_biaya'])
            ->where('vendor', $validated['vendor'])
            ->where('periode', $validated['periode'])
            ->where('tahun', $validated['tahun'])
            ->first();
        if ($duplicateCheck) {
            return back()
                ->withInput()
                ->withErrors(['project_id' => "Duplikasi terdeteksi: Realisasi untuk Proyek {$validated['project_id']}, item '{$validated['item_biaya']}', vendor '{$validated['vendor']}' pada periode {$validated['periode']} {$validated['tahun']} sudah ada di sistem (ID: #{$duplicateCheck->id}). Gunakan fitur edit untuk memperbarui data."]);
        }

        // Cek duplicate record_key
        $existing = Realisasi::where('record_key', $recordKey)->first();
        if ($existing) {
            return back()
                ->withInput()
                ->withErrors(['record_key' => 'Data dengan kombinasi yang sama (Project ID, Item Biaya, PIC, Periode, Vendor, Sifat, Tahun) sudah ada. ID: #' . $existing->id . '. Gunakan fitur Edit jika ingin memperbarui.']);
        }

        $validated['record_key'] = $recordKey;

        // Cek potensi over-budget terhadap kontrak
        $kontrak = \App\Models\Kontrak::where('project_id', $validated['project_id'])->first();
        $warningMessage = null;
        if ($kontrak && $kontrak->project_value > 0) {
            $existingTotal = Realisasi::where('project_id', $validated['project_id'])->sum('realisasi_biaya_final');
            $newTotal = $existingTotal + ($validated['realisasi_biaya_final'] ?? 0);
            if ($newTotal > $kontrak->project_value) {
                $selisih = $newTotal - $kontrak->project_value;
                $warningMessage = "Perhatian: Akumulasi realisasi proyek {$validated['project_id']} kini mencapai Rp " . number_format($newTotal, 0, ',', '.') . ", melebihi nilai kontrak sebesar Rp " . number_format($selisih, 0, ',', '.') . " (Overbudget).";
            }
        }

        // Auto-sinkronisasi status pembayaran jika invoice sudah lunas
        $matchedInvoice = \App\Models\Invoice::where('project_id', $validated['project_id'])->latest()->first();
        if ($matchedInvoice && $matchedInvoice->payment_status === 'paid') {
            $validated['status'] = 'PAID';
        }

        // Pastikan item_biaya memiliki fallback informatif agar tidak kosong/strip
        if (empty($validated['item_biaya'])) {
            $validated['item_biaya'] = 'Pengadaan ' . ($validated['project_name'] ?? $validated['project_id']);
        }

        $realisasi = Realisasi::create($validated);

        if ($request->has('service_manager') && !empty($request->service_manager) && !empty($validated['project_id'])) {
            \App\Models\Kontrak::updateOrCreate(
                ['project_id' => strtoupper(trim($validated['project_id']))],
                ['service_manager' => strtoupper(trim($request->service_manager))]
            );
        }

        RealisasiLog::record(
            $realisasi->id, 'CREATE',
            null, $realisasi->toArray(),
            null, $request->ip()
        );

        $this->logActivity('CREATE', 'realisasi', (string) $realisasi->id, null, $realisasi->toArray(), 'Tambah data realisasi baru');

        $redirect = redirect()->route('realisasi.index')
            ->with('success', "Data realisasi #{$realisasi->id} berhasil ditambahkan.");

        if ($warningMessage) {
            $redirect->with('warning', $warningMessage);
        }

        return $redirect;
    }

    // =========================================================================
    // SHOW — Detail data
    // =========================================================================
    public function show(string $id)
    {
        $realisasi = Realisasi::findOrFail($id);
        $logs         = RealisasiLog::where('realisasi_id', $id)->orderBy('created_at', 'desc')->take(10)->get();
        $activityLogs = \App\Models\ActivityLog::where('module', 'realisasi')
            ->where('record_id', (string)$id)
            ->orderBy('created_at', 'desc')
            ->take(15)
            ->get();

        // Project contract & workflow components
        $kontrak = \App\Models\Kontrak::where('project_id', $realisasi->project_id)->first();
        $basto = \App\Models\Basto::where('project_id', $realisasi->project_id)->latest()->first();
        $invoice = \App\Models\Invoice::where('project_id', $realisasi->project_id)->latest()->first();

        // Total akumulasi realisasi proyek
        $projectTotalRealisasi = Realisasi::where('project_id', $realisasi->project_id)->sum('realisasi_biaya_final');

        return view('realisasi.show', compact(
            'realisasi', 'logs', 'activityLogs', 'kontrak', 'basto', 'invoice', 'projectTotalRealisasi'
        ));
    }

    // =========================================================================
    // EDIT — Form edit data lama
    // =========================================================================
    public function edit(string $id)
    {
        $realisasi    = Realisasi::findOrFail($id);

        // Cek Period Lock
        if (!auth()->user()->hasRole('admin') && \App\Models\PeriodLock::isPeriodLocked($realisasi->tahun, $realisasi->periode)) {
            return redirect()->route('realisasi.show', $id)
                ->with('error', "Periode {$realisasi->periode} {$realisasi->tahun} telah DIKUNCI oleh Administrator. Data transaksi ini tidak dapat diedit.");
        }

        $periodeList  = $this->periodeList;
        $currencyList = $this->currencyList;
        $dbStatuses   = Realisasi::distinct()->whereNotNull('status')->where('status', '!=', '')->pluck('status')->toArray();
        $statusList   = array_values(array_unique(array_merge($this->statusList, $dbStatuses)));
        sort($statusList);
        $sifatList    = $this->sifatList;

        $fxService    = new \App\Services\ExchangeRateService();
        $fxData       = $fxService->getLiveRates();

        $projectIds    = Realisasi::distinct()->orderBy('project_id')->pluck('project_id', 'project_id');
        $projectNames  = Realisasi::distinct()->orderBy('project_name')->pluck('project_name', 'project_name');
        $picList       = Realisasi::distinct()->orderBy('pic')->whereNotNull('pic')->pluck('pic', 'pic');
        $vendorList    = Realisasi::distinct()->orderBy('vendor')->whereNotNull('vendor')->pluck('vendor', 'vendor');
        $satuanList    = Realisasi::distinct()->orderBy('satuan_kerja')->whereNotNull('satuan_kerja')->pluck('satuan_kerja', 'satuan_kerja');
        $itemBiayaList = Realisasi::distinct()->orderBy('item_biaya')->whereNotNull('item_biaya')->pluck('item_biaya', 'item_biaya');
        $smList        = \App\Models\Kontrak::whereNotNull('service_manager')->where('service_manager', '!=', '')->distinct()->orderBy('service_manager')->pluck('service_manager', 'service_manager');
        
        // Agregasi realisasi dan master data kontrak untuk Smart Auto-fill & Budget Guard
        $projectRealisasiSums = Realisasi::groupBy('project_id')
            ->select('project_id', DB::raw('SUM(realisasi_biaya_final) as total_spent'))
            ->pluck('total_spent', 'project_id');

        $projectPaidSums = Realisasi::paid()->groupBy('project_id')->selectRaw('project_id, SUM(realisasi_biaya_final) as t')->pluck('t', 'project_id');

        $kontrakRaw = \App\Models\Kontrak::select('project_id', 'project_name', 'service_manager', 'project_client', 'project_value', 'costbased')->get();

        $kontrakMap = $kontrakRaw->mapWithKeys(function ($k) use ($projectRealisasiSums, $projectPaidSums) {
            $spent = (float) ($projectRealisasiSums[$k->project_id] ?? 0);
            $val = (float) ($k->project_value ?? 0);
            $remaining = max(0, $val - (float) ($projectPaidSums[$k->project_id] ?? 0));
            $burnPct = $val > 0 ? round(($spent / $val) * 100, 1) : 0;
            return [
                $k->project_id => [
                    'project_id'       => $k->project_id,
                    'project_name'     => $k->project_name,
                    'service_manager'  => $k->service_manager,
                    'project_client'   => $k->project_client ?? '—',
                    'project_value'    => $val,
                    'total_realisasi'  => $spent,
                    'remaining_budget' => $remaining,
                    'burn_rate'        => $burnPct,
                ]
            ];
        });

        return view('realisasi.edit', compact(
            'realisasi', 'periodeList', 'currencyList', 'statusList', 'sifatList',
            'projectIds', 'projectNames', 'picList', 'vendorList', 'satuanList', 'itemBiayaList',
            'smList', 'kontrakMap', 'fxData'
        ));
    }

    // =========================================================================
    // UPDATE — Update data LAMA (BUKAN insert baru!)
    // =========================================================================
    public function update(Request $request, string $id)
    {
        $realisasi = Realisasi::findOrFail($id);

        // Cek Period Lock data lama
        if (!auth()->user()->hasRole('admin') && \App\Models\PeriodLock::isPeriodLocked($realisasi->tahun, $realisasi->periode)) {
            return redirect()->route('realisasi.show', $id)
                ->with('error', "Periode {$realisasi->periode} {$realisasi->tahun} telah DIKUNCI oleh Administrator. Data ini tidak dapat diubah.");
        }

        $oldData   = $realisasi->toArray();

        $validated = $this->validateRealisasi($request, $id);

        // Normalisasi
        $validated = $this->normalizeInput($validated);

        // Cek Period Lock data baru (jika periode/tahun dipindah)
        if (!auth()->user()->hasRole('admin') && \App\Models\PeriodLock::isPeriodLocked($validated['tahun'], $validated['periode'])) {
            return back()
                ->withInput()
                ->withErrors(['periode' => "Periode target {$validated['periode']} {$validated['tahun']} telah DIKUNCI oleh Administrator."]);
        }

        // Hitung record_key baru
        $newRecordKey = Realisasi::generateRecordKey($validated);

        // Cek jika record_key berubah dan sudah ada di record lain
        if ($newRecordKey !== $realisasi->record_key) {
            $conflicting = Realisasi::where('record_key', $newRecordKey)
                ->where('id', '!=', $id)
                ->first();

            if ($conflicting) {
                return back()
                    ->withInput()
                    ->withErrors(['record_key' => 'Kombinasi data yang diubah sudah dimiliki record lain (ID: #' . $conflicting->id . '). Periksa kembali data Anda.']);
            }
        }

        $validated['record_key'] = $newRecordKey;

        // Cek potensi over-budget terhadap kontrak
        $kontrak = \App\Models\Kontrak::where('project_id', $validated['project_id'])->first();
        $warningMessage = null;
        if ($kontrak && $kontrak->project_value > 0) {
            $existingTotal = Realisasi::where('project_id', $validated['project_id'])->where('id', '!=', $id)->sum('realisasi_biaya_final');
            $newTotal = $existingTotal + ($validated['realisasi_biaya_final'] ?? 0);
            if ($newTotal > $kontrak->project_value) {
                $selisih = $newTotal - $kontrak->project_value;
                $warningMessage = "Perhatian: Akumulasi realisasi proyek {$validated['project_id']} kini mencapai Rp " . number_format($newTotal, 0, ',', '.') . ", melebihi nilai kontrak sebesar Rp " . number_format($selisih, 0, ',', '.') . " (Overbudget).";
            }
        }

        // UPDATE — ID tetap sama, BUKAN insert baru
        $realisasi->update($validated);

        // Dua Arah: Sinkronkan status ke modul Invoice
        app(InvoiceRealisasiSyncService::class)->syncRealisasiToInvoice($realisasi, $validated['status'] ?? null);

        if ($request->has('service_manager') && !empty($request->service_manager) && !empty($validated['project_id'])) {
            \App\Models\Kontrak::updateOrCreate(
                ['project_id' => strtoupper(trim($validated['project_id']))],
                ['service_manager' => strtoupper(trim($request->service_manager))]
            );
        }

        RealisasiLog::record(
            $realisasi->id, 'UPDATE',
            $oldData, $realisasi->toArray(),
            null, $request->ip()
        );

        $this->logActivity('UPDATE', 'realisasi', (string) $realisasi->id, $oldData, $realisasi->toArray(), 'Edit data realisasi');

        $redirect = redirect()->route('realisasi.index')
            ->with('success', "Data realisasi #{$realisasi->id} berhasil diperbarui.");

        if ($warningMessage) {
            $redirect->with('warning', $warningMessage);
        }

        return $redirect;
    }

    // =========================================================================
    // DESTROY — Hapus data
    // =========================================================================
    public function destroy(Request $request, string $id)
    {
        $realisasi = Realisasi::findOrFail($id);

        // Cek Period Lock
        if (!auth()->user()->hasRole('admin') && \App\Models\PeriodLock::isPeriodLocked($realisasi->tahun, $realisasi->periode)) {
            return redirect()->route('realisasi.show', $id)
                ->with('error', "Periode {$realisasi->periode} {$realisasi->tahun} telah DIKUNCI oleh Administrator. Data ini tidak dapat dihapus.");
        }

        $oldData   = $realisasi->toArray();
        $projectId = $realisasi->project_id;

        RealisasiLog::record(
            $realisasi->id, 'DELETE',
            $oldData, null,
            null, $request->ip()
        );

        $this->logActivity('DELETE', 'realisasi', (string) $id, $oldData, null, 'Hapus data realisasi');

        $realisasi->delete();

        // Auto-cleanup master kontrak jika sudah tidak ada sisa transaksi untuk proyek ini
        if ($projectId) {
            $hasRemainingRealisasi = Realisasi::where('project_id', $projectId)->exists();
            $hasBasto             = \App\Models\Basto::where('project_id', $projectId)->exists();
            $hasInvoice           = \App\Models\Invoice::where('project_id', $projectId)->exists();

            if (!$hasRemainingRealisasi && !$hasBasto && !$hasInvoice) {
                \App\Models\Kontrak::where('project_id', $projectId)->delete();
            }
        }

        return redirect()->route('realisasi.index')
            ->with('success', "Data realisasi #{$id} berhasil dihapus.");
    }

    // =========================================================================
    // IMPORT FORM — Halaman upload Excel
    // =========================================================================
    public function importForm()
    {
        return view('realisasi.import');
    }

    // =========================================================================
    // IMPORT — Proses upload dan UPSERT Excel
    // =========================================================================
    public function import(Request $request)
    {
        $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:xlsx,xls,csv',
                'max:10240', // 10MB max
            ],
        ], [
            'file.required' => 'File wajib dipilih.',
            'file.mimes'    => 'Format file harus .xlsx, .xls, atau .csv.',
            'file.max'      => 'Ukuran file maksimal 10MB.',
        ]);

        $file     = $request->file('file');
        $filePath = $file->store('imports', 'local');
        $fullPath = storage_path('app/' . $filePath);

        $summary = $this->importService->import(
            $fullPath,
            null,
            $request->ip()
        );

        // Hapus file temporary
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }

        return redirect()->route('realisasi.import.form')
            ->with('import_summary', $summary);
    }

    // =========================================================================
    // EXPORT — Export ke Excel sesuai filter aktif
    // =========================================================================
    public function export(Request $request)
    {
        $filters = $request->only([
            'search', 'project_id', 'project_name', 'pic',
            'periode', 'status', 'vendor', 'tahun',
            'satuan_kerja', 'item_biaya',
        ]);

        $data = Realisasi::filter($filters)
            ->orderBy('tahun', 'desc')
            ->orderByRaw("FIELD(periode,
                'JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI',
                'JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER'
            ) DESC")
            ->orderBy('project_id')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Realisasi');

        // Header styling
        $headers = [
            'No', 'Source Row', 'Project ID', 'Project Name', 'Item Biaya',
            'Satuan Kerja', 'PIC', 'Periode', 'Invoice Realisasi', 'Invoice Tahun', 'Realisasi Biaya Original',
            'Currency', 'Realisasi Biaya IDR', 'Status', 'Vendor', 'Sifat',
            'Link Evidence', 'Tahun', 'Data Flag', 'Realisasi Biaya Final',
        ];

        foreach ($headers as $colIndex => $header) {
            $col = chr(65 + $colIndex);
            $cell = $col . '1';
            $sheet->setCellValue($cell, $header);
        }

        // Header style
        $headerStyle = [
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ];
        $lastCol = chr(65 + count($headers) - 1);
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray($headerStyle);

        // Data rows
        foreach ($data as $rowIndex => $row) {
            $excelRow = $rowIndex + 2;
            $values = [
                $rowIndex + 1,
                $row->source_row,
                $row->project_id,
                $row->project_name,
                $row->item_biaya,
                $row->satuan_kerja,
                $row->pic,
                $row->periode,
                $row->invoice_realisasi,
                $row->invoice_tahun,
                $row->realisasi_biaya_original,
                $row->currency,
                $row->realisasi_biaya_idr,
                $row->status,
                $row->vendor,
                $row->sifat,
                $row->link_evidence,
                $row->tahun,
                $row->data_flag,
                $row->realisasi_biaya_final,
            ];

            foreach ($values as $colIndex => $value) {
                $col = chr(65 + $colIndex);
                $sheet->setCellValue("{$col}{$excelRow}", $value);
            }

            // Zebra striping
            if ($rowIndex % 2 === 1) {
                $sheet->getStyle("A{$excelRow}:{$lastCol}{$excelRow}")
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('F5F8FC');
            }
        }

        // Auto column width
        foreach (range('A', $lastCol) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Freeze header
        $sheet->freezePane('A2');

        $filename = 'Realisasi_Export_' . date('Ymd_His') . '.xlsx';

        $writer = new Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    // =========================================================================
    // DOWNLOAD TEMPLATE — Template Excel kosong untuk import
    // =========================================================================
    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Realisasi');

        $headers = [
            'Source_Row', 'Project_ID', 'Project_Name', 'Item_Biaya',
            'Satuan_Kerja', 'PIC', 'Periode', 'Invoice_Realisasi', 'Invoice_Tahun', 'Realisasi_Biaya_Original',
            'Currency', 'Realisasi_Biaya_IDR', 'Status', 'Vendor', 'Sifat',
            'Link_Evidence', 'Tahun', 'Data_Flag', 'Realisasi_Biaya_Final',
        ];

        foreach ($headers as $colIndex => $header) {
            $col = chr(65 + $colIndex);
            $sheet->setCellValue("{$col}1", $header);
        }

        $lastCol = chr(65 + count($headers) - 1);

        // Header style
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Contoh data baris pertama
        $example = [
            '1', 'PS-024-00',
            'Pekerjaan Jasa Operasi dan Pemeliharaan Terintegrasi Gas Management System',
            'UPAH', 'DMO', 'ULFA', 'JANUARI', 'FEBRUARI', '2026',
            '863767114', 'IDR', '863767114', 'PAID', 'PERSADA', 'MONTHLY',
            '', '2026', '', '863767114',
        ];

        foreach ($example as $colIndex => $val) {
            $col = chr(65 + $colIndex);
            $sheet->setCellValue("{$col}2", $val);
        }

        // Style baris contoh
        $sheet->getStyle("A2:{$lastCol}2")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'E8F4FD']],
        ]);

        foreach (range('A', $lastCol) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer   = new Xlsx($spreadsheet);
        $filename = 'Template_Import_Realisasi.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    // =========================================================================
    // DASHBOARD — Ringkasan statistik
    // =========================================================================
    public function dashboard(Request $request)
    {
        if (auth()->check() && auth()->user()->hasRole('procurement')) {
            return redirect()->route('procurement.dashboard');
        }

        // === DATA PENGUSAHAAN & PENGAWASAN MUTU (QC) ===
        $totalBastos = \App\Models\Basto::count();
        $qcPendingCount = \App\Models\Basto::where('status', 'submitted')
            ->where(function($q) {
                $q->whereNull('qc_status')->orWhere('qc_status', 'pending');
            })->count();
        $qcRevisionCount = \App\Models\Basto::where('qc_status', 'revision_needed')->count();
        $qcVerifiedCount = \App\Models\Basto::where('qc_status', 'verified')->count();

        $inspectedTotal = $qcVerifiedCount + $qcRevisionCount;
        $passRate = $inspectedTotal > 0 ? round(($qcVerifiedCount / $inspectedTotal) * 100, 1) : 0;

        // Antrean BASTO untuk QC
        $qcQueue = \App\Models\Basto::with(['dmo', 'sm', 'qcUser'])
            ->orderByRaw("CASE 
                WHEN status = 'submitted' AND (qc_status IS NULL OR qc_status = 'pending') THEN 1 
                WHEN qc_status = 'revision_needed' THEN 2 
                ELSE 3 END")
            ->orderBy('updated_at', 'desc')
            ->take(12)
            ->get();

        // Statistik Kepatuhan 4 Kriteria
        $criteriaCompliance = [
            'admin_doc'         => 0,
            'spk_compliance'    => 0,
            'baut_teknis'       => 0,
            'physical_evidence' => 0,
        ];

        $allInspected = \App\Models\Basto::whereNotNull('qc_checklist')->get();
        $totalWithChecklist = $allInspected->count();

        if ($totalWithChecklist > 0) {
            foreach ($allInspected as $ib) {
                $ch = is_array($ib->qc_checklist) ? $ib->qc_checklist : [];
                if (!empty($ch['admin_doc'])) $criteriaCompliance['admin_doc']++;
                if (!empty($ch['spk_compliance'])) $criteriaCompliance['spk_compliance']++;
                if (!empty($ch['baut_teknis'])) $criteriaCompliance['baut_teknis']++;
                if (!empty($ch['physical_evidence'])) $criteriaCompliance['physical_evidence']++;
            }
        }

        // Temuan / Aktivitas Terkini
        $recentInspections = \App\Models\Basto::with(['qcUser', 'dmo'])
            ->whereNotNull('qc_status')
            ->whereNotNull('qc_verified_at')
            ->orderBy('qc_verified_at', 'desc')
            ->take(5)
            ->get();

        $currentYear  = date('Y');
        $currentMonth = strtoupper(now()->locale('id')->translatedFormat('F'));

        $monthMap = [
            'JANUARY' => 'JANUARI', 'FEBRUARY' => 'FEBRUARI', 'MARCH' => 'MARET',
            'APRIL'   => 'APRIL',   'MAY'      => 'MEI',       'JUNE'  => 'JUNI',
            'JULY'    => 'JULI',    'AUGUST'   => 'AGUSTUS',   'SEPTEMBER' => 'SEPTEMBER',
            'OCTOBER' => 'OKTOBER', 'NOVEMBER' => 'NOVEMBER',  'DECEMBER' => 'DESEMBER',
        ];
        $currentMonth = $monthMap[$currentMonth] ?? $currentMonth;

        // === FILTER PARAMS ===
        $filterProject  = $request->input('project_name');
        $filterSM       = $request->input('service_manager');
        $filterClient   = $request->input('client');
        $filterPeriode  = $request->input('periode');
        $filterTahun    = $request->input('tahun');

        $tahunList = Realisasi::distinct()->whereNotNull('tahun')->where('tahun', '!=', '')->orderBy('tahun', 'desc')->pluck('tahun');
        if ($tahunList->isEmpty()) {
            $tahunList = collect(['2026']);
        }

        $isSMUser = auth()->check() && auth()->user()->limitedToSupervisedProjects();

        // === KONTRAK QUERY ===
        $kontrakQuery = \App\Models\Kontrak::query();
        if ($filterProject) {
            $kontrakQuery->where('project_name', 'like', "%{$filterProject}%");
        }
        if ($filterClient) {
            $kontrakQuery->where('project_client', $filterClient);
        }

        // Mapping Kuartal & Semester
        $quarterMap = [
            'Q1' => ['JANUARI', 'FEBRUARI', 'MARET'],
            'Q2' => ['APRIL', 'MEI', 'JUNI'],
            'Q3' => ['JULI', 'AGUSTUS', 'SEPTEMBER'],
            'Q4' => ['OKTOBER', 'NOVEMBER', 'DESEMBER'],
            'SEMESTER 1' => ['JANUARI', 'FEBRUARI', 'MARET', 'APRIL', 'MEI', 'JUNI'],
            'SEMESTER 2' => ['JULI', 'AGUSTUS', 'SEPTEMBER', 'OKTOBER', 'NOVEMBER', 'DESEMBER'],
        ];

        // === REALISASI QUERY ===
        $realisasiQuery = Realisasi::query();
        if ($filterProject) {
            $realisasiQuery->where('realisasi.project_name', 'like', "%{$filterProject}%");
        }
        if ($filterClient) {
            $realisasiQuery->where('realisasi.vendor', $filterClient);
        }
        if ($filterPeriode) {
            $upperP = strtoupper(trim($filterPeriode));
            if (isset($quarterMap[$upperP])) {
                $realisasiQuery->whereIn('realisasi.periode', $quarterMap[$upperP]);
            } else {
                $realisasiQuery->where('realisasi.periode', $filterPeriode);
            }
        }
        if ($filterTahun) {
            $realisasiQuery->where('realisasi.tahun', $filterTahun);
        }

        // === PROGNOSA QUERY ===
        $prognosaQuery = \App\Models\Prognosa::query();
        if ($filterProject) {
            $prognosaQuery->where('project_name', 'like', "%{$filterProject}%");
        }
        if ($filterPeriode) {
            $upperP = strtoupper(trim($filterPeriode));
            if (isset($quarterMap[$upperP])) {
                $prognosaQuery->whereIn('periode', $quarterMap[$upperP]);
            } else {
                $prognosaQuery->where('periode', $filterPeriode);
            }
        }
        if ($filterTahun) {
            $prognosaQuery->where('tahun_normalized', $filterTahun);
        }

        // === RESOLVE SERVICE MANAGER / PIC FILTER ===
        if ($isSMUser) {
            $smNames = auth()->user()->getSupervisedServiceManagers();
            $kontrakQuery->whereIn('service_manager', $smNames);
            $smProjects = \App\Models\Kontrak::whereIn('service_manager', $smNames)->pluck('project_id');
            $realisasiQuery->whereIn('realisasi.project_id', $smProjects);
            $prognosaQuery->whereIn('project_id', $smProjects);
            $filterSM = auth()->user()->name;
        } else {
            if ($filterSM) {
                $isSM = \App\Models\Kontrak::where('service_manager', $filterSM)->exists();
                $isPIC = Realisasi::where('pic', $filterSM)->exists();

                if ($isSM) {
                    $kontrakQuery->where('service_manager', $filterSM);
                    $smProjects = \App\Models\Kontrak::where('service_manager', $filterSM)->pluck('project_id');
                    $realisasiQuery->whereIn('realisasi.project_id', $smProjects);
                    $prognosaQuery->whereIn('project_id', $smProjects);
                } elseif ($isPIC) {
                    $realisasiQuery->where('realisasi.pic', $filterSM);
                    $prognosaQuery->where('pic', $filterSM);
                    $picProjects = Realisasi::where('pic', $filterSM)->pluck('project_id');
                    $kontrakQuery->whereIn('project_id', $picProjects);
                } else {
                    $kontrakQuery->where('service_manager', $filterSM);
                    $realisasiQuery->where('realisasi.pic', $filterSM);
                }
            }
        }

        // === STATS CARDS ===
        $totalKontrak        = (clone $kontrakQuery)->count();
        $totalNilaiKontrak   = (clone $kontrakQuery)->sum('project_value');
        $totalRealisasi      = (clone $realisasiQuery)->sum('realisasi_biaya_final');
        $totalPrognosa       = (clone $prognosaQuery)->sum('prognosa_biaya');
        $persentaseRealisasi = $totalNilaiKontrak > 0 ? ($totalRealisasi / $totalNilaiKontrak * 100) : 0;

        $stats = [
            'total_transaksi'      => Realisasi::count(),
            'total_realisasi'      => $totalRealisasi,
            'total_paid'           => (clone $realisasiQuery)->paid()->sum('realisasi_biaya_final'),
            'total_project'        => Realisasi::distinct('project_id')->count('project_id'),
            'total_vendor'         => Realisasi::whereNotNull('vendor')->distinct('vendor')->count('vendor'),
            'realisasi_bulan_ini'  => Realisasi::where('tahun', $currentYear)
                                               ->where('periode', $currentMonth)
                                               ->sum('realisasi_biaya_final'),
            'total_kontrak'        => $totalKontrak,
            'total_nilai_kontrak'  => $totalNilaiKontrak,
            'total_prognosa'       => $totalPrognosa,
            'persentase_realisasi' => $persentaseRealisasi,
        ];

        // === CHART 1: Orang (Service Manager) vs Kontrak yang Dipegang ===
        $smStats = (clone $kontrakQuery)
            ->select('service_manager', DB::raw('COUNT(*) as contract_count'), DB::raw('SUM(project_value) as total_value'))
            ->whereNotNull('service_manager')
            ->groupBy('service_manager')
            ->orderByDesc('contract_count')
            ->get();

        // === CHART 2: Total Nilai Kontrak Vendor (Semua & Masing-Masing) ===
        // Group by client
        $nilaiKontrakPerClient = (clone $kontrakQuery)
            ->select('project_client', DB::raw('SUM(project_value) as total'))
            ->groupBy('project_client')
            ->orderByDesc('total')
            ->get();

        // Masing-masing kontrak per client
        $vendorContractsBreakdown = (clone $kontrakQuery)
            ->select('project_client', 'project_id', 'project_name', 'project_value', 'costbased')
            ->whereNotNull('project_client')
            ->orderBy('project_client')
            ->orderByDesc('project_value')
            ->get()
            ->groupBy('project_client');

        // === CHART 3: Realisasi Nilai Kontrak Vendor (Semua & Masing-Masing) ===
        // Group by client
        $realisasiPerClient = (clone $realisasiQuery)
            ->leftJoin('kontrak', 'realisasi.project_id', '=', 'kontrak.project_id')
            ->select('kontrak.project_client', DB::raw('SUM(realisasi.realisasi_biaya_final) as total'), DB::raw("SUM(CASE WHEN realisasi.status = 'PAID' THEN realisasi.realisasi_biaya_final ELSE 0 END) as total_paid"))
            ->whereNotNull('kontrak.project_client')
            ->groupBy('kontrak.project_client')
            ->orderByDesc('total')
            ->get();

        // Masing-masing kontrak per client (realisasi)
        $vendorRealisasiBreakdown = (clone $realisasiQuery)
            ->leftJoin('kontrak', 'realisasi.project_id', '=', 'kontrak.project_id')
            ->select('kontrak.project_client', 'realisasi.project_id', 'realisasi.project_name', DB::raw('SUM(realisasi.realisasi_biaya_final) as total'), DB::raw("SUM(CASE WHEN realisasi.status = 'PAID' THEN realisasi.realisasi_biaya_final ELSE 0 END) as total_paid"))
            ->whereNotNull('kontrak.project_client')
            ->groupBy('kontrak.project_client', 'realisasi.project_id', 'realisasi.project_name')
            ->orderBy('kontrak.project_client')
            ->orderByDesc('total')
            ->get()
            ->groupBy('project_client');

        // === CHART 4: Realisasi & Prognosa per Bulan ===
        $periodeOrder = Realisasi::$periodeOrder;
        $realisasiPerBulan = (clone $realisasiQuery)
            ->select('periode', DB::raw('SUM(realisasi_biaya_final) as total'))
            ->groupBy('periode')
            ->get()
            ->sortBy(fn($item) => $periodeOrder[$item->periode] ?? 99)
            ->values();

        $prognosaPerBulan = (clone $prognosaQuery)
            ->select('periode', DB::raw('SUM(prognosa_biaya) as total'))
            ->groupBy('periode')
            ->get()
            ->sortBy(fn($item) => $periodeOrder[$item->periode] ?? 99)
            ->values();

        // === FILTER DROPDOWNS ===
        if ($isSMUser) {
            $smNames = auth()->user()->getSupervisedServiceManagers();
            $projectNameList = \App\Models\Kontrak::whereIn('service_manager', $smNames)
                ->distinct()->orderBy('project_name')->whereNotNull('project_name')->pluck('project_name');
        } else {
            $projectNameList  = \App\Models\Kontrak::distinct()->orderBy('project_name')->whereNotNull('project_name')->pluck('project_name');
        }

        $serviceManagerList = \App\Models\Kontrak::whereNotNull('service_manager')->distinct()->pluck('service_manager')
            ->concat(Realisasi::whereNotNull('pic')->distinct()->pluck('pic'))
            ->unique()
            ->sort()
            ->values();
        $clientList       = \App\Models\Kontrak::distinct()->orderBy('project_client')->whereNotNull('project_client')->pluck('project_client');
        $periodeList      = collect($this->periodeList);

        // === PROJECT HEALTH & ACTION CENTER (FOR SM & ADMIN) ===
        $projectHealthList = [];
        $healthCounts = [
            'safe'     => 0,
            'warning'  => 0,
            'critical' => 0,
        ];
        $actionCounts = [
            'pending_basto'     => 0,
            'critical_projects' => 0,
            'unbilled_realisasi'=> 0,
        ];

        // Ambil daftar project relevan untuk dihitung health status-nya
        $supervisedProjects = (clone $kontrakQuery)->get(['project_id', 'project_name', 'project_value', 'costbased', 'service_manager']);
        
        foreach ($supervisedProjects as $kp) {
            $pId = $kp->project_id;
            $pVal = (float) $kp->project_value;
            $rQ = Realisasi::where('project_id', $pId);
            $pQ = \App\Models\Prognosa::where('project_id', $pId);
            if ($filterTahun) {
                $rQ->where('tahun', $filterTahun);
                $pQ->where('tahun_normalized', $filterTahun);
            }
            $realisasiSum = (float) $rQ->sum('realisasi_biaya_final');
            $prognosaSum  = (float) $pQ->sum('prognosa_biaya');
            
            $serapanPct = $pVal > 0 ? ($realisasiSum / $pVal * 100) : 0;
            $sisaBudget = $pVal - (float) (clone $rQ)->paid()->sum('realisasi_biaya_final');

            if ($serapanPct >= 90) {
                $status = 'critical';
                $statusLabel = 'Kritis / Overbudget';
                $badgeClass  = 'danger';
                $healthCounts['critical']++;
            } elseif ($serapanPct >= 75) {
                $status = 'warning';
                $statusLabel = 'Waspada (75-90%)';
                $badgeClass  = 'warning';
                $healthCounts['warning']++;
            } else {
                $status = 'safe';
                $statusLabel = 'Sehat (<75%)';
                $badgeClass  = 'success';
                $healthCounts['safe']++;
            }

            $projectHealthList[] = [
                'project_id'     => $pId,
                'project_name'   => $kp->project_name,
                'service_manager'=> $kp->service_manager,
                'pagu'           => $pVal,
                'costbased'      => $kp->costbased !== null ? (float) $kp->costbased : null,
                'realisasi'      => $realisasiSum,
                'prognosa'       => $prognosaSum,
                'sisa'           => $sisaBudget,
                'serapan_pct'    => round($serapanPct, 1),
                'status'         => $status,
                'status_label'   => $statusLabel,
                'badge_class'    => $badgeClass,
            ];
        }

        // Urutkan project health: critical dulu, lalu warning, lalu safe
        usort($projectHealthList, function($a, $b) {
            $priority = ['critical' => 1, 'warning' => 2, 'safe' => 3];
            return ($priority[$a['status']] <=> $priority[$b['status']]) ?: ($b['serapan_pct'] <=> $a['serapan_pct']);
        });

        // Action Center Counts
        if ($isSMUser) {
            $actionCounts['pending_basto'] = \App\Models\Basto::where('status', 'submitted')->where('sm_user_id', auth()->id())->count();
        } else {
            $actionCounts['pending_basto'] = \App\Models\Basto::where('status', 'submitted')->count();
        }
        $actionCounts['critical_projects'] = $healthCounts['critical'];
        $actionCounts['unbilled_realisasi'] = (clone $realisasiQuery)->where(function($q) {
            $q->whereNull('status')->orWhere('status', 'PENDING')->orWhere('status', 'WAIT INV')->orWhere('status', 'IN PROGRES');
        })->count();

        // Transaksi terbaru
        $recentTransaksi = Realisasi::orderBy('updated_at', 'desc')->limit(8)->get();

        // === METRIK OPERASIONAL DMO (DMO COMMAND CENTER) ===
        $dmoBase = \App\Models\Basto::query();
        if (auth()->check() && auth()->user()->hasRole('dmo')) {
            $dmoBase->where('dmo_user_id', auth()->id());
        }
        $dmoRevisionCount  = (clone $dmoBase)->where('qc_status', 'revision_needed')->count();
        $dmoDraftCount     = (clone $dmoBase)->where('status', 'draft')->count();
        $dmoSubmittedCount = (clone $dmoBase)->where('status', 'submitted')->count();
        
        $allBastoProjectIds = \App\Models\Basto::distinct()->pluck('project_id')->toArray();
        $dmoProjectsWithoutBastoCount = Realisasi::distinct()->whereNotIn('project_id', $allBastoProjectIds)->count('project_id');
        $dmoTotalTransactionsCount    = Realisasi::count();
        $dmoMonthlyTransactionsCount  = $dmoTotalTransactionsCount;

        // === POIN 3: MATRIKS STATUS TERMIN & PENAGIHAN PROYEK (VISUAL KOTAK MERAH / KUNING / HIJAU) ===
        $allInvoices = \App\Models\Invoice::all()->groupBy('project_id');
        $allPOs = \App\Models\PurchaseOrder::all()->groupBy('project_id');
        $allBastos = \App\Models\Basto::all()->groupBy('project_id');

        $terminMatrixList = [];
        $matrixSummary = [
            'paid'     => 0, // Hijau
            'process'  => 0, // Kuning
            'overdue'  => 0, // Merah
            'upcoming' => 0, // Abu-abu
        ];

        foreach ($supervisedProjects as $kp) {
            $pId = $kp->project_id;
            $pInvoices = $allInvoices->get($pId, collect());
            $pPOs = $allPOs->get($pId, collect());
            $pBastos = $allBastos->get($pId, collect());
            $hasApprovedBasto = $pBastos->where('status', 'approved')->isNotEmpty();

            $milestones = [];
            // 4 Termin Standar
            $terminLabels = [
                1 => ['label' => 'Termin 1 (DP 20%)', 'desc' => 'Uang Muka / Kick-off'],
                2 => ['label' => 'Termin 2 (50%)', 'desc' => 'Progres Lapangan 50%'],
                3 => ['label' => 'Termin 3 (75%)', 'desc' => 'Progres Lapangan 75%'],
                4 => ['label' => 'Termin 4 (100%)', 'desc' => 'Pelunasan / BASTO Sah'],
            ];

            foreach ($terminLabels as $tKe => $tMeta) {
                $inv = $pInvoices->first(function($item) use ($tKe) {
                    return (int)$item->termin_ke === $tKe || str_contains($item->termin_label ?? '', "Termin $tKe");
                });

                if ($inv) {
                    if ($inv->payment_status === 'paid') {
                        $boxStatus = 'paid';
                        $boxClass  = 'success';
                        $statusText = 'LUNAS';
                        $matrixSummary['paid']++;
                    } elseif ($inv->payment_status === 'partial') {
                        $boxStatus = 'process';
                        $boxClass  = 'info';
                        $statusText = 'SEBAGIAN';
                        $matrixSummary['process']++;
                    } elseif ($inv->isOverdue()) {
                        $boxStatus = 'overdue';
                        $boxClass  = 'danger';
                        $statusText = 'OVERDUE';
                        $matrixSummary['overdue']++;
                    } else {
                        $boxStatus = 'process';
                        $boxClass  = 'warning';
                        $statusText = 'DITAGIH';
                        $matrixSummary['process']++;
                    }

                    $milestones[$tKe] = [
                        'status'      => $boxStatus,
                        'class'       => $boxClass,
                        'text'        => $statusText,
                        'amount'      => (float) $inv->invoice_amount,
                        'amount_fmt'  => 'Rp ' . number_format($inv->invoice_amount, 0, ',', '.'),
                        'inv_number'  => $inv->invoice_number,
                        'due_date'    => $inv->due_date ? $inv->due_date->format('d/m/Y') : '-',
                        'label'       => $tMeta['label'],
                        'desc'        => $tMeta['desc'],
                    ];
                } else {
                    $isOverdueUnbilled = false;
                    if ($tKe === 1 && ($pPOs->isNotEmpty() || $hasApprovedBasto)) {
                        $isOverdueUnbilled = true;
                    } elseif ($tKe === 4 && $hasApprovedBasto) {
                        $isOverdueUnbilled = true;
                    }

                    if ($isOverdueUnbilled) {
                        $milestones[$tKe] = [
                            'status'      => 'overdue',
                            'class'       => 'danger',
                            'text'        => 'BLM TAGIH',
                            'amount'      => 0,
                            'amount_fmt'  => 'Belum terbit faktur',
                            'inv_number'  => null,
                            'due_date'    => 'Segera Buat',
                            'label'       => $tMeta['label'],
                            'desc'        => $tMeta['desc'],
                        ];
                        $matrixSummary['overdue']++;
                    } else {
                        $milestones[$tKe] = [
                            'status'      => 'upcoming',
                            'class'       => 'secondary',
                            'text'        => 'BELUM TEMPO',
                            'amount'      => 0,
                            'amount_fmt'  => 'Menunggu termin',
                            'inv_number'  => null,
                            'due_date'    => '-',
                            'label'       => $tMeta['label'],
                            'desc'        => $tMeta['desc'],
                        ];
                        $matrixSummary['upcoming']++;
                    }
                }
            }

            $terminMatrixList[] = [
                'project_id'       => $kp->project_id,
                'project_name'     => $kp->project_name,
                'service_manager'  => $kp->service_manager,
                'pagu'             => (float) $kp->project_value,
                'costbased'        => $kp->costbased !== null ? (float) $kp->costbased : null,
                'po_count'         => $pPOs->count(),
                'milestones'       => $milestones,
            ];
        }

        // === INFORMASI ADDENDUM KONTRAK TERKINI (UNTUK SM, ADMIN, QC, DMO) ===
        $recentAddendumsQuery = \App\Models\KontrakAddendum::with('dmoUser')
            ->where('status', 'approved')
            ->orderBy('created_at', 'desc');

        if ($isSMUser && $supervisedProjects->isNotEmpty()) {
            $recentAddendumsQuery->whereIn('project_id', $supervisedProjects->pluck('project_id'));
        }

        $recentAddendums = $recentAddendumsQuery->limit(5)->get();
        if ($recentAddendums->isEmpty()) {
            $legacyQuery = Kontrak::whereNotNull('amandemen')->where('amandemen', '!=', '');
            if ($isSMUser && $supervisedProjects->isNotEmpty()) {
                $legacyQuery->whereIn('project_id', $supervisedProjects->pluck('project_id'));
            }
            $legacyList = $legacyQuery->orderBy('updated_at', 'desc')->limit(5)->get();
            $recentAddendums = $legacyList->map(function ($k) {
                $trimmedAmd = trim((string)$k->amandemen);
                $shortLabel = 'Addendum';
                if (preg_match_all('/(ad+endum|amandemen|amd)\s*(iii|ii|i|[0-9]+)/i', $trimmedAmd, $matches)) {
                    $lastMatch = strtoupper(end($matches[2]));
                    if ($lastMatch === 'III' || $lastMatch === '3') $shortLabel = 'Addendum III';
                    elseif ($lastMatch === 'II' || $lastMatch === '2') $shortLabel = 'Addendum II';
                    elseif ($lastMatch === 'IV' || $lastMatch === '4') $shortLabel = 'Addendum IV';
                    elseif ($lastMatch === 'I' || $lastMatch === '1') $shortLabel = 'Addendum I';
                    elseif (is_numeric($lastMatch)) $shortLabel = 'Addendum ' . $lastMatch;
                    elseif (in_array($lastMatch, ['I', 'II', 'III', 'IV', 'V'])) $shortLabel = 'Addendum ' . $lastMatch;
                    else $shortLabel = 'Addendum I';
                } elseif (preg_match_all('/-\s*a([1-9])/i', $trimmedAmd, $m2)) {
                    $cnt = (int) end($m2[1]);
                    $roman = ['', 'I', 'II', 'III', 'IV', 'V'][$cnt] ?? (string)$cnt;
                    $shortLabel = 'Addendum ' . $roman;
                } elseif (preg_match('/(BA-[0-9A-Z\/\-]+)/i', $trimmedAmd, $mba)) {
                    $shortLabel = $mba[1];
                } elseif (preg_match('/([0-9]{4,}[0-9A-Z\.\/\-]+)/i', $trimmedAmd, $mno)) {
                    $shortLabel = 'No. ' . substr($mno[1], 0, 15);
                }

                return (object) [
                    'id'                   => null,
                    'project_id'           => $k->project_id,
                    'addendum_number'      => $shortLabel,
                    'full_number'          => $trimmedAmd,
                    'jenis_addendum'       => 'nilai_pagu',
                    'nominal_perubahan'    => max(0, (float)$k->project_value - (float)($k->original_project_value ?: $k->project_value)),
                    'pagu_sebelumnya'      => (float)($k->original_project_value ?: $k->project_value),
                    'pagu_baru'            => (float)$k->project_value,
                    'tanggal_selesai_baru' => $k->end_date ? $k->end_date->format('Y-m-d') : null,
                    'keterangan_alasan'    => $trimmedAmd,
                    'created_at'           => $k->updated_at ?: now(),
                    'file_surat_pdf'       => null,
                    'kontrak_ref'          => $k,
                ];
            });
        } else {
            $allAddendumProjectIds = $recentAddendums->pluck('project_id')->unique();
            $addendumKontraks = Kontrak::whereIn('project_id', $allAddendumProjectIds)->get()->keyBy('project_id');
            foreach ($recentAddendums as $add) {
                $add->kontrak_ref = $addendumKontraks->get($add->project_id);
            }
        }

        $viewData = compact(
            'stats', 'realisasiPerBulan', 'prognosaPerBulan',
            'smStats', 'nilaiKontrakPerClient', 'vendorContractsBreakdown',
            'realisasiPerClient', 'vendorRealisasiBreakdown', 'recentTransaksi',
            'projectNameList', 'serviceManagerList', 'clientList', 'periodeList',
            'filterProject', 'filterSM', 'filterClient', 'filterPeriode', 'filterTahun', 'tahunList',
            'projectHealthList', 'healthCounts', 'actionCounts',
            'terminMatrixList', 'matrixSummary',
            'totalBastos', 'qcPendingCount', 'qcRevisionCount', 'qcVerifiedCount',
            'passRate', 'qcQueue', 'criteriaCompliance', 'totalWithChecklist', 'recentInspections',
            'dmoRevisionCount', 'dmoDraftCount', 'dmoSubmittedCount', 'dmoProjectsWithoutBastoCount', 'dmoMonthlyTransactionsCount', 'dmoTotalTransactionsCount',
            'recentAddendums'
        );

        if ((auth()->check() && auth()->user()->hasRole('osm_qc')) || $request->get('view') === 'qc') {
            return view('dashboard.qc', $viewData);
        }

        return view('dashboard.index', $viewData);
    }

    /**
     * Cetak Ringkasan Eksekutif Portofolio Proyek (Executive Portfolio Summary)
     */
    public function executiveSummary(Request $request)
    {
        $isSMUser = auth()->check() && auth()->user()->limitedToSupervisedProjects();
        $isAdmin  = auth()->check() && auth()->user()->hasRole('admin');

        $smName = $request->input('service_manager');
        $filterTahun = $request->input('tahun');

        $tahunList = Realisasi::distinct()->whereNotNull('tahun')->where('tahun', '!=', '')->orderBy('tahun', 'desc')->pluck('tahun');
        if ($tahunList->isEmpty()) {
            $tahunList = collect(['2026']);
        }

        if ($isSMUser) {
            $smNames = auth()->user()->getSupervisedServiceManagers();
            $smDisplayName = auth()->user()->name;
            $kontrakList = \App\Models\Kontrak::whereIn('service_manager', $smNames)->get();
        } else {
            if ($smName && $smName !== 'all') {
                $smNames = [$smName];
                $smDisplayName = $smName;
                $kontrakList = \App\Models\Kontrak::where('service_manager', $smName)->get();
            } else {
                $smNames = [];
                $smDisplayName = 'Seluruh Service Manager (Konsolidasi)';
                $kontrakList = \App\Models\Kontrak::all();
            }
        }

        $availableSMs = \App\Models\Kontrak::whereNotNull('service_manager')
            ->where('service_manager', '!=', '')
            ->distinct()
            ->orderBy('service_manager')
            ->pluck('service_manager');

        // Kontrak Portofolio
        $projectIds = $kontrakList->pluck('project_id')->toArray();

        // Metrics
        $totalNilaiKontrak = $kontrakList->sum('project_value');

        $rQuery = Realisasi::whereIn('project_id', $projectIds);
        $pQuery = \App\Models\Prognosa::whereIn('project_id', $projectIds);
        if ($filterTahun) {
            $rQuery->where('tahun', $filterTahun);
            $pQuery->where('tahun_normalized', $filterTahun);
        }
        $totalRealisasi = $rQuery->sum('realisasi_biaya_final');
        $totalPrognosa = $pQuery->sum('prognosa_biaya');
        $persentaseRealisasi = $totalNilaiKontrak > 0 ? ($totalRealisasi / $totalNilaiKontrak * 100) : 0;
        $sisaBudget = $totalNilaiKontrak - (float) (clone $rQuery)->paid()->sum('realisasi_biaya_final');

        // Project Breakdown
        $projectItems = [];
        foreach ($kontrakList as $k) {
            $rItemQ = Realisasi::where('project_id', $k->project_id);
            $pItemQ = \App\Models\Prognosa::where('project_id', $k->project_id);
            if ($filterTahun) {
                $rItemQ->where('tahun', $filterTahun);
                $pItemQ->where('tahun_normalized', $filterTahun);
            }
            $realisasi = (float) $rItemQ->sum('realisasi_biaya_final');
            $prognosa  = (float) $pItemQ->sum('prognosa_biaya');
            $pagu      = (float) $k->project_value;
            $serapan   = $pagu > 0 ? ($realisasi / $pagu * 100) : 0;
            
            $bastoApproved = \App\Models\Basto::where('project_id', $k->project_id)->where('status', 'approved')->count();
            $bastoSubmitted = \App\Models\Basto::where('project_id', $k->project_id)->where('status', 'submitted')->count();

            $status = $serapan >= 90 ? 'critical' : ($serapan >= 75 ? 'warning' : 'safe');
            $statusLabel = $serapan >= 90 ? 'Kritis / Over' : ($serapan >= 75 ? 'Waspada' : 'Sehat');
            $badgeColor = $serapan >= 90 ? 'danger' : ($serapan >= 75 ? 'warning' : 'success');

            $projectItems[] = [
                'project_id'    => $k->project_id,
                'project_name'  => $k->project_name,
                'client'        => $k->project_client ?? 'PT PGN Tbk',
                'pagu'          => $pagu,
                'costbased'     => $k->costbased !== null ? (float) $k->costbased : null,
                'realisasi'     => $realisasi,
                'prognosa'      => $prognosa,
                'sisa'          => $pagu - (float) (clone $rItemQ)->paid()->sum('realisasi_biaya_final'),
                'serapan'       => round($serapan, 1),
                'basto_info'    => "{$bastoApproved} Disetujui" . ($bastoSubmitted > 0 ? ", {$bastoSubmitted} Pending" : ""),
                'status'        => $status,
                'status_label'  => $statusLabel,
                'badge_color'   => $badgeColor,
            ];
        }

        // BASTO summary
        $bastoQuery = \App\Models\Basto::whereIn('project_id', $projectIds);
        $totalBasto = (clone $bastoQuery)->count();
        $bastoApprovedTotal = (clone $bastoQuery)->where('status', 'approved')->count();
        $bastoPendingTotal = (clone $bastoQuery)->where('status', 'submitted')->count();
        $bastoDraftTotal = (clone $bastoQuery)->where('status', 'draft')->count();

        return view('dashboard.executive_summary', compact(
            'smDisplayName', 'totalNilaiKontrak', 'totalRealisasi',
            'totalPrognosa', 'persentaseRealisasi', 'sisaBudget',
            'projectItems', 'totalBasto', 'bastoApprovedTotal', 'bastoPendingTotal', 'bastoDraftTotal', 'availableSMs',
            'filterTahun', 'tahunList'
        ));
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    protected function validateRealisasi(Request $request, ?string $excludeId = null): array
    {
        return $request->validate([
            'project_id'               => 'required|string|max:100',
            'project_name'             => 'required|string|max:1000',
            'item_biaya'               => 'nullable|string|max:255',
            'satuan_kerja'             => 'nullable|string|max:100',
            'pic'                      => 'nullable|string|max:150',
            'periode'                  => ['required', Rule::in($this->periodeList)],
            'invoice_realisasi'        => ['nullable', Rule::in($this->periodeList)],
            'invoice_tahun'            => 'nullable|required_with:invoice_realisasi|integer|min:2000|max:2099',
            'realisasi_biaya_original' => 'nullable|numeric|min:0',
            'currency'                 => ['nullable', Rule::in($this->currencyList)],
            'realisasi_biaya_idr'      => 'nullable|numeric|min:0',
            'status'                   => 'nullable|string|max:50',
            'vendor'                   => 'nullable|string|max:255',
            'sifat'                    => 'nullable|string|max:50',
            'link_evidence'            => 'nullable|string|max:2000',
            'tahun'                    => 'required|integer|min:2000|max:2099',
            'data_flag'                => 'nullable|string|max:100',
            'realisasi_biaya_final'    => 'nullable|numeric|min:0',
            'source_row'               => 'nullable|integer',
        ], [
            'project_id.required'  => 'Project ID wajib diisi.',
            'project_name.required' => 'Project Name wajib diisi.',
            'periode.required'     => 'Periode wajib dipilih.',
            'periode.in'           => 'Periode tidak valid. Pilih bulan yang tersedia.',
            'tahun.required'       => 'Tahun wajib diisi.',
            'tahun.integer'        => 'Tahun harus berupa angka.',
            'tahun.min'            => 'Tahun minimal 2000.',
        ]);
    }

    protected function normalizeInput(array $data): array
    {
        // Auto-fill PIC dari akun login user (Poin 5 Rekomendasi Mentor)
        if (empty($data['pic']) || (auth()->check() && auth()->user()->hasRole(['dmo', 'admin']))) {
            $data['pic'] = auth()->user()->name ?? (auth()->user()->hasRole('admin') ? 'ADMIN' : 'DMO');
        }
        if (empty($data['satuan_kerja'])) {
            $data['satuan_kerja'] = auth()->user()->satuan_kerja ?? 'DMO';
        }

        $upperFields = ['project_id', 'item_biaya', 'satuan_kerja', 'pic', 'status', 'vendor', 'sifat', 'currency', 'data_flag'];
        foreach ($upperFields as $field) {
            if (!empty($data[$field])) {
                $data[$field] = strtoupper(trim($data[$field]));
            }
        }

        // Trim project_name tapi pertahankan case
        if (!empty($data['project_name'])) {
            $data['project_name'] = trim($data['project_name']);
        }

        return $data;
    }

    /**
     * Global Quick Search Endpoint (Ctrl + K)
     */
    public function quickSearch(Request $request)
    {
        $q = trim($request->input('q', ''));
        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $results = [];

        // 1. Kontrak / Proyek
        $kontraks = \App\Models\Kontrak::where('project_id', 'like', "%{$q}%")
            ->orWhere('project_name', 'like', "%{$q}%")
            ->orWhere('contract_number', 'like', "%{$q}%")
            ->orWhere('project_client', 'like', "%{$q}%")
            ->limit(4)
            ->get();

        foreach ($kontraks as $k) {
            $results[] = [
                'type'     => 'Kontrak / Proyek',
                'badge'    => 'bg-primary',
                'icon'     => 'bi-folder-check',
                'title'    => "{$k->project_id} — {$k->project_name}",
                'subtitle' => "Client: {$k->project_client} | Nilai: Rp " . number_format($k->project_value, 0, ',', '.'),
                'url'      => route('dashboard', ['project_name' => $k->project_name]),
            ];
        }

        // 2. Realisasi
        $realisasis = Realisasi::where('project_id', 'like', "%{$q}%")
            ->orWhere('project_name', 'like', "%{$q}%")
            ->orWhere('vendor', 'like', "%{$q}%")
            ->orWhere('item_biaya', 'like', "%{$q}%")
            ->limit(4)
            ->get();

        foreach ($realisasis as $r) {
            $results[] = [
                'type'     => 'Realisasi',
                'badge'    => 'bg-success',
                'icon'     => 'bi-cash-stack',
                'title'    => "Realisasi #{$r->id}: {$r->project_id} - {$r->item_biaya}",
                'subtitle' => "Vendor: {$r->vendor} | {$r->periode} {$r->tahun} | Rp " . number_format($r->realisasi_biaya_final, 0, ',', '.'),
                'url'      => route('realisasi.show', $r->id),
            ];
        }

        // 3. Invoice
        $invoices = \App\Models\Invoice::where('invoice_number', 'like', "%{$q}%")
            ->orWhere('project_id', 'like', "%{$q}%")
            ->orWhere('customer', 'like', "%{$q}%")
            ->limit(4)
            ->get();

        foreach ($invoices as $inv) {
            $results[] = [
                'type'     => 'Invoice',
                'badge'    => 'bg-danger',
                'icon'     => 'bi-receipt',
                'title'    => "Invoice {$inv->invoice_number}",
                'subtitle' => "Customer: {$inv->customer} | Total: Rp " . number_format($inv->invoice_amount, 0, ',', '.') . " (" . strtoupper($inv->payment_status) . ")",
                'url'      => route('invoice.index', ['search' => $inv->invoice_number]),
            ];
        }

        // 4. BASTO
        $bastos = \App\Models\Basto::where('basto_number', 'like', "%{$q}%")
            ->orWhere('project_id', 'like', "%{$q}%")
            ->orWhere('project_name', 'like', "%{$q}%")
            ->limit(4)
            ->get();

        foreach ($bastos as $b) {
            $results[] = [
                'type'     => 'BASTO',
                'badge'    => 'bg-info text-dark',
                'icon'     => 'bi-file-earmark-check',
                'title'    => "BASTO: {$b->basto_number}",
                'subtitle' => "Proyek: {$b->project_name} | Status: " . strtoupper($b->status),
                'url'      => route('basto.show', $b->id),
            ];
        }

        return response()->json(array_slice($results, 0, 10));
    }
}

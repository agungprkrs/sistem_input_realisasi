<?php

namespace App\Http\Controllers;

use App\Models\Kontrak;
use App\Models\Prognosa;
use App\Models\Realisasi;
use App\Models\RealisasiLog;
use App\Services\RealisasiImportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class RealisasiController extends Controller
{
    private const FILTER_KEYS = [
        'search', 'project_id', 'project_name', 'pic',
        'periode', 'status', 'vendor', 'tahun',
        'satuan_kerja', 'item_biaya',
    ];

    private const XLSX_MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    protected array $periodeList = [
        'JANUARI', 'FEBRUARI', 'MARET', 'APRIL', 'MEI', 'JUNI',
        'JULI', 'AGUSTUS', 'SEPTEMBER', 'OKTOBER', 'NOVEMBER', 'DESEMBER',
    ];

    protected array $currencyList = ['IDR', 'USD', 'EUR', 'SGD', 'JPY'];

    protected array $statusList = ['PAID', 'UNPAID', 'PENDING', 'CANCEL', 'PROSES'];

    protected array $sifatList = ['MONTHLY', 'YEARLY', 'ONE-TIME', 'WEEKLY'];

    public function __construct(protected RealisasiImportService $importService)
    {
    }

    // =========================================================================
    // INDEX
    // =========================================================================
    public function index(Request $request)
    {
        $filters = $request->only(self::FILTER_KEYS);

        $realisasi  = $this->orderedQuery($filters)->paginate(25)->appends($request->query());
        $totalCount = Realisasi::filter($filters)->count();
        $totalIDR   = Realisasi::filter($filters)->sum('realisasi_biaya_final');

        $projectIds = $this->distinctValues('project_id');
        $picList    = $this->distinctValues('pic');
        $vendorList = $this->distinctValues('vendor');
        $tahunList  = $this->distinctValues('tahun', 'desc');

        return view('realisasi.index', compact(
            'realisasi', 'filters', 'totalCount', 'totalIDR',
            'projectIds', 'picList', 'vendorList', 'tahunList'
        ));
    }

    // =========================================================================
    // CREATE
    // =========================================================================
    public function create()
    {
        return view('realisasi.create', $this->formData() + [
            'projectNames' => $this->suggestions('project_name'),
        ]);
    }

    // =========================================================================
    // STORE
    // =========================================================================
    public function store(Request $request)
    {
        $validated = $this->normalizeInput($this->validateRealisasi($request));
        $recordKey = Realisasi::generateRecordKey($validated);

        $existing = Realisasi::where('record_key', $recordKey)->first();
        if ($existing) {
            return back()->withInput()->withErrors([
                'record_key' => 'Data dengan kombinasi yang sama (Project ID, Item Biaya, PIC, Periode, Vendor, Sifat, Tahun) sudah ada. ID: #'
                    . $existing->id . '. Gunakan fitur Edit jika ingin memperbarui.',
            ]);
        }

        $validated['record_key'] = $recordKey;
        $realisasi = Realisasi::create($validated);

        RealisasiLog::record($realisasi->id, 'CREATE', null, $realisasi->toArray(), null, $request->ip());

        return redirect()->route('realisasi.index')
            ->with('success', "Data realisasi #{$realisasi->id} berhasil ditambahkan.");
    }

    // =========================================================================
    // SHOW
    // =========================================================================
    public function show(string $id)
    {
        $realisasi = Realisasi::findOrFail($id);
        $logs = RealisasiLog::where('realisasi_id', $id)
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        return view('realisasi.show', compact('realisasi', 'logs'));
    }

    // =========================================================================
    // EDIT
    // =========================================================================
    public function edit(string $id)
    {
        return view('realisasi.edit', $this->formData() + [
            'realisasi' => Realisasi::findOrFail($id),
        ]);
    }

    // =========================================================================
    // UPDATE — memperbarui record lama (bukan insert baru)
    // =========================================================================
    public function update(Request $request, string $id)
    {
        $realisasi = Realisasi::findOrFail($id);
        $oldData   = $realisasi->toArray();

        $validated    = $this->normalizeInput($this->validateRealisasi($request));
        $newRecordKey = Realisasi::generateRecordKey($validated);

        if ($newRecordKey !== $realisasi->record_key) {
            $conflicting = Realisasi::where('record_key', $newRecordKey)
                ->where('id', '!=', $id)
                ->first();

            if ($conflicting) {
                return back()->withInput()->withErrors([
                    'record_key' => 'Kombinasi data yang diubah sudah dimiliki record lain (ID: #'
                        . $conflicting->id . '). Periksa kembali data Anda.',
                ]);
            }
        }

        $validated['record_key'] = $newRecordKey;
        $realisasi->update($validated);

        RealisasiLog::record(
            $realisasi->id, 'UPDATE',
            $oldData, $realisasi->fresh()->toArray(),
            null, $request->ip()
        );

        return redirect()->route('realisasi.index')
            ->with('success', "Data realisasi #{$id} berhasil diperbarui.");
    }

    // =========================================================================
    // DESTROY
    // =========================================================================
    public function destroy(Request $request, string $id)
    {
        $realisasi = Realisasi::findOrFail($id);
        $oldData   = $realisasi->toArray();

        $realisasi->delete();

        RealisasiLog::record($id, 'DELETE', $oldData, null, null, $request->ip());

        return redirect()->route('realisasi.index')
            ->with('success', "Data realisasi #{$id} berhasil dihapus.");
    }

    // =========================================================================
    // IMPORT
    // =========================================================================
    public function importForm()
    {
        return view('realisasi.import');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ], [
            'file.required' => 'File wajib dipilih.',
            'file.mimes'    => 'Format file harus .xlsx, .xls, atau .csv.',
            'file.max'      => 'Ukuran file maksimal 10MB.',
        ]);

        $filePath = $request->file('file')->store('imports', 'local');
        $fullPath = storage_path('app/' . $filePath);

        try {
            $summary = $this->importService->import($fullPath, null, $request->ip());
        } finally {
            if (file_exists($fullPath)) {
                unlink($fullPath);
            }
        }

        return redirect()->route('realisasi.import.form')->with('import_summary', $summary);
    }

    // =========================================================================
    // EXPORT — sesuai filter aktif
    // =========================================================================
    public function export(Request $request)
    {
        $data = $this->orderedQuery($request->only(self::FILTER_KEYS))->get();

        $headers = [
            'No', 'Source Row', 'Project ID', 'Project Name', 'Item Biaya',
            'Satuan Kerja', 'PIC', 'Periode', 'Realisasi Biaya Original',
            'Currency', 'Realisasi Biaya IDR', 'Status', 'Vendor', 'Sifat',
            'Link Evidence', 'Tahun', 'Data Flag', 'Realisasi Biaya Final',
        ];

        [$spreadsheet, $sheet, $lastCol] = $this->makeSheet('Realisasi', $headers);

        foreach ($data as $i => $row) {
            $excelRow = $i + 2;

            $this->writeRow($sheet, $excelRow, [
                $i + 1,
                $row->source_row,
                $row->project_id,
                $row->project_name,
                $row->item_biaya,
                $row->satuan_kerja,
                $row->pic,
                $row->periode,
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
            ]);

            if ($i % 2 === 1) {
                $sheet->getStyle("A{$excelRow}:{$lastCol}{$excelRow}")
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('F5F8FC');
            }
        }

        $sheet->freezePane('A2');

        return $this->downloadSpreadsheet($spreadsheet, 'Realisasi_Export_' . date('Ymd_His') . '.xlsx');
    }

    // =========================================================================
    // DOWNLOAD TEMPLATE
    // =========================================================================
    public function downloadTemplate()
    {
        $headers = [
            'Source_Row', 'Project_ID', 'Project_Name', 'Item_Biaya',
            'Satuan_Kerja', 'PIC', 'Periode', 'Realisasi_Biaya_Original',
            'Currency', 'Realisasi_Biaya_IDR', 'Status', 'Vendor', 'Sifat',
            'Link_Evidence', 'Tahun', 'Data_Flag', 'Realisasi_Biaya_Final',
        ];

        [$spreadsheet, $sheet, $lastCol] = $this->makeSheet('Template Realisasi', $headers);

        $this->writeRow($sheet, 2, [
            '1', 'PS-024-00',
            'Pekerjaan Jasa Operasi dan Pemeliharaan Terintegrasi Gas Management System',
            'UPAH', 'DMO', 'ULFA', 'JANUARI',
            '863767114', 'IDR', '863767114', 'PAID', 'PERSADA', 'MONTHLY',
            '', '2026', '', '863767114',
        ]);

        $sheet->getStyle("A2:{$lastCol}2")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'E8F4FD']],
        ]);

        return $this->downloadSpreadsheet($spreadsheet, 'Template_Import_Realisasi.xlsx');
    }

    // =========================================================================
    // DASHBOARD
    // =========================================================================
    public function dashboard(Request $request)
    {
        $currentYear  = date('Y');
        $currentMonth = $this->periodeList[(int) date('n') - 1];

        $filterProject = $request->input('project_name');
        $filterSM      = $request->input('service_manager');
        $filterClient  = $request->input('client');
        $filterPeriode = $request->input('periode');

        // Kolom di-qualify dengan nama tabel agar tidak ambigu saat query di-join ke tabel kontrak.
        $kontrakQuery = Kontrak::query();
        $realisasiQuery = Realisasi::query();
        $prognosaQuery = Prognosa::query();

        if ($filterProject) {
            $kontrakQuery->where('kontrak.project_name', 'like', "%{$filterProject}%");
            $realisasiQuery->where('realisasi.project_name', 'like', "%{$filterProject}%");
            $prognosaQuery->where('project_name', 'like', "%{$filterProject}%");
        }

        if ($filterClient) {
            $kontrakQuery->where('kontrak.project_client', $filterClient);
            $realisasiQuery->where('realisasi.vendor', $filterClient);
        }

        if ($filterPeriode) {
            $realisasiQuery->where('realisasi.periode', $filterPeriode);
            $prognosaQuery->where('periode', $filterPeriode);
        }

        if ($filterSM) {
            $this->applyServiceManagerFilter($filterSM, $kontrakQuery, $realisasiQuery, $prognosaQuery);
        }

        // --- Stats cards ---
        $totalKontrak      = (clone $kontrakQuery)->count();
        $totalNilaiKontrak = (clone $kontrakQuery)->sum('project_value');
        $totalRealisasi    = (clone $realisasiQuery)->sum('realisasi_biaya_final');
        $totalPrognosa     = (clone $prognosaQuery)->sum('prognosa_biaya');

        $stats = [
            'total_transaksi'      => Realisasi::count(),
            'total_realisasi'      => $totalRealisasi,
            'total_project'        => Realisasi::distinct('project_id')->count('project_id'),
            'total_vendor'         => Realisasi::whereNotNull('vendor')->distinct('vendor')->count('vendor'),
            'realisasi_bulan_ini'  => Realisasi::where('tahun', $currentYear)
                                               ->where('periode', $currentMonth)
                                               ->sum('realisasi_biaya_final'),
            'total_kontrak'        => $totalKontrak,
            'total_nilai_kontrak'  => $totalNilaiKontrak,
            'total_prognosa'       => $totalPrognosa,
            'persentase_realisasi' => $totalNilaiKontrak > 0 ? $totalRealisasi / $totalNilaiKontrak * 100 : 0,
        ];

        // --- Chart 1: Service Manager vs jumlah kontrak ---
        $smStats = (clone $kontrakQuery)
            ->select('service_manager', DB::raw('COUNT(*) as contract_count'), DB::raw('SUM(project_value) as total_value'))
            ->whereNotNull('service_manager')
            ->groupBy('service_manager')
            ->orderByDesc('contract_count')
            ->get();

        // --- Chart 2: Nilai kontrak per client + rincian per kontrak ---
        $nilaiKontrakPerClient = (clone $kontrakQuery)
            ->select('project_client', DB::raw('SUM(project_value) as total'))
            ->groupBy('project_client')
            ->orderByDesc('total')
            ->get();

        $vendorContractsBreakdown = (clone $kontrakQuery)
            ->select('project_client', 'project_id', 'project_name', 'project_value')
            ->whereNotNull('project_client')
            ->orderBy('project_client')
            ->orderByDesc('project_value')
            ->get()
            ->groupBy('project_client');

        // --- Chart 3: Realisasi per client + rincian per kontrak ---
        $realisasiPerClient = $this->realisasiJoinedKontrak($realisasiQuery)
            ->select('kontrak.project_client', DB::raw('SUM(realisasi.realisasi_biaya_final) as total'))
            ->groupBy('kontrak.project_client')
            ->orderByDesc('total')
            ->get();

        $vendorRealisasiBreakdown = $this->realisasiJoinedKontrak($realisasiQuery)
            ->select(
                'kontrak.project_client',
                'realisasi.project_id',
                'realisasi.project_name',
                DB::raw('SUM(realisasi.realisasi_biaya_final) as total')
            )
            ->groupBy('kontrak.project_client', 'realisasi.project_id', 'realisasi.project_name')
            ->orderBy('kontrak.project_client')
            ->orderByDesc('total')
            ->get()
            ->groupBy('project_client');

        // --- Chart 4: Realisasi & prognosa per bulan ---
        $periodeOrder = Realisasi::$periodeOrder;
        $sortByPeriode = fn ($item) => $periodeOrder[$item->periode] ?? 99;

        $realisasiPerBulan = (clone $realisasiQuery)
            ->select('realisasi.periode', DB::raw('SUM(realisasi.realisasi_biaya_final) as total'))
            ->groupBy('realisasi.periode')
            ->get()
            ->sortBy($sortByPeriode)
            ->values();

        $prognosaPerBulan = (clone $prognosaQuery)
            ->select('periode', DB::raw('SUM(prognosa_biaya) as total'))
            ->groupBy('periode')
            ->get()
            ->sortBy($sortByPeriode)
            ->values();

        // --- Dropdown filter ---
        $projectNameList = Kontrak::whereNotNull('project_name')->distinct()->orderBy('project_name')->pluck('project_name');
        $clientList      = Kontrak::whereNotNull('project_client')->distinct()->orderBy('project_client')->pluck('project_client');
        $periodeList     = collect($this->periodeList);

        $serviceManagerList = Kontrak::whereNotNull('service_manager')->distinct()->pluck('service_manager')
            ->concat(Realisasi::whereNotNull('pic')->distinct()->pluck('pic'))
            ->unique()
            ->sort()
            ->values();

        $recentTransaksi = Realisasi::orderBy('updated_at', 'desc')->limit(8)->get();

        return view('dashboard.index', compact(
            'stats', 'realisasiPerBulan', 'prognosaPerBulan',
            'smStats', 'nilaiKontrakPerClient', 'vendorContractsBreakdown',
            'realisasiPerClient', 'vendorRealisasiBreakdown', 'recentTransaksi',
            'projectNameList', 'serviceManagerList', 'clientList', 'periodeList',
            'filterProject', 'filterSM', 'filterClient', 'filterPeriode'
        ));
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    protected function validateRealisasi(Request $request): array
    {
        return $request->validate([
            'source_row'               => ['nullable', 'integer', 'min:0'],
            'project_id'               => ['required', 'string', 'max:50'],
            'project_name'             => ['required', 'string', 'max:500'],
            'item_biaya'               => ['required', 'string', 'max:255'],
            'satuan_kerja'             => ['nullable', 'string', 'max:255'],
            'pic'                      => ['nullable', 'string', 'max:255'],
            'periode'                  => ['required', Rule::in($this->periodeList)],
            'realisasi_biaya_original' => ['required', 'numeric', 'min:0'],
            'currency'                 => ['required', Rule::in($this->currencyList)],
            'realisasi_biaya_idr'      => ['nullable', 'numeric', 'min:0'],
            'status'                   => ['required', Rule::in($this->statusList)],
            'vendor'                   => ['nullable', 'string', 'max:255'],
            'sifat'                    => ['nullable', Rule::in($this->sifatList)],
            'link_evidence'            => ['nullable', 'string', 'max:1000'],
            'tahun'                    => ['required', 'integer', 'between:2000,2100'],
            'data_flag'                => ['nullable', 'string', 'max:100'],
            'realisasi_biaya_final'    => ['nullable', 'numeric', 'min:0'],
        ]);
    }

    /**
     * Trim + uppercase field teks, kosongkan string kosong jadi null,
     * dan isi nilai IDR/final jika belum diisi.
     */
    protected function normalizeInput(array $data): array
    {
        $upperFields = [
            'project_id', 'item_biaya', 'satuan_kerja', 'pic',
            'periode', 'currency', 'status', 'vendor', 'sifat',
        ];

        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $value = trim($value);
                $data[$key] = $value === '' ? null : $value;
            }
        }

        foreach ($upperFields as $field) {
            if (! empty($data[$field])) {
                $data[$field] = mb_strtoupper($data[$field]);
            }
        }

        $data['currency'] ??= 'IDR';

        if ($data['currency'] === 'IDR') {
            $data['realisasi_biaya_idr'] ??= $data['realisasi_biaya_original'];
        }

        $data['realisasi_biaya_final'] ??= $data['realisasi_biaya_idr'] ?? $data['realisasi_biaya_original'];

        return $data;
    }

    /** Query realisasi dengan filter + urutan: tahun, bulan (Des → Jan), project. */
    protected function orderedQuery(array $filters): Builder
    {
        $months = "'" . implode("','", $this->periodeList) . "'";

        return Realisasi::filter($filters)
            ->orderBy('tahun', 'desc')
            ->orderByRaw("FIELD(periode, {$months}) DESC")
            ->orderBy('project_id');
    }

    protected function distinctValues(string $column, string $direction = 'asc'): Collection
    {
        return Realisasi::whereNotNull($column)->distinct()->orderBy($column, $direction)->pluck($column);
    }

    /** Pasangan key => value (sama) untuk datalist/autocomplete. */
    protected function suggestions(string $column): Collection
    {
        return Realisasi::whereNotNull($column)->distinct()->orderBy($column)->pluck($column, $column);
    }

    protected function formData(): array
    {
        return [
            'periodeList'   => $this->periodeList,
            'currencyList'  => $this->currencyList,
            'statusList'    => $this->statusList,
            'sifatList'     => $this->sifatList,
            'projectIds'    => $this->suggestions('project_id'),
            'picList'       => $this->suggestions('pic'),
            'vendorList'    => $this->suggestions('vendor'),
            'satuanList'    => $this->suggestions('satuan_kerja'),
            'itemBiayaList' => $this->suggestions('item_biaya'),
        ];
    }

    /** Nama pada filter dashboard bisa berupa Service Manager (kontrak) atau PIC (realisasi). */
    protected function applyServiceManagerFilter(
        string $name,
        Builder $kontrakQuery,
        Builder $realisasiQuery,
        Builder $prognosaQuery
    ): void
    {
        if (Kontrak::where('service_manager', $name)->exists()) {
            $projects = Kontrak::where('service_manager', $name)->pluck('project_id');

            $kontrakQuery->where('kontrak.service_manager', $name);
            $realisasiQuery->whereIn('realisasi.project_id', $projects);
            $prognosaQuery->whereIn('project_id', $projects);
        } elseif (Realisasi::where('pic', $name)->exists()) {
            $projects = Realisasi::where('pic', $name)->pluck('project_id');

            $realisasiQuery->where('realisasi.pic', $name);
            $prognosaQuery->where('pic', $name);
            $kontrakQuery->whereIn('kontrak.project_id', $projects);
        } else {
            $kontrakQuery->where('kontrak.service_manager', $name);
            $realisasiQuery->where('realisasi.pic', $name);
        }
    }

    protected function realisasiJoinedKontrak(Builder $realisasiQuery): Builder
    {
        return (clone $realisasiQuery)
            ->join('kontrak', 'realisasi.project_id', '=', 'kontrak.project_id')
            ->whereNotNull('kontrak.project_client');
    }

    /** @return array{0: Spreadsheet, 1: Worksheet, 2: string} */
    protected function makeSheet(string $title, array $headers): array
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($title);

        $this->writeRow($sheet, 1, $headers);

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));

        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        return [$spreadsheet, $sheet, $lastCol];
    }

    protected function writeRow(Worksheet $sheet, int $row, array $values): void
    {
        foreach (array_values($values) as $i => $value) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . $row, $value);
        }
    }

    protected function downloadSpreadsheet(Spreadsheet $spreadsheet, string $filename)
    {
        $lastCol = $spreadsheet->getActiveSheet()->getHighestColumn();
        for ($i = 1; $i <= Coordinate::columnIndexFromString($lastCol); $i++) {
            $spreadsheet->getActiveSheet()
                ->getColumnDimension(Coordinate::stringFromColumnIndex($i))
                ->setAutoSize(true);
        }

        return response()->streamDownload(
            fn () => (new Xlsx($spreadsheet))->save('php://output'),
            $filename,
            ['Content-Type' => self::XLSX_MIME, 'Cache-Control' => 'max-age=0']
        );
    }
}

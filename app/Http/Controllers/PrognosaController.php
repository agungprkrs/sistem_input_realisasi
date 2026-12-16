<?php

namespace App\Http\Controllers;

use App\Models\Prognosa;
use App\Models\Realisasi;
use App\Models\Kontrak;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PrognosaController extends Controller
{
    public function __construct()
    {
        // SM, DMO, QC, Procurement, Admin bisa melihat monitoring prognosa
        $this->middleware('role:dmo,osm_service_manager,osm_qc,procurement,admin');
    }

    // =========================================================================
    // INDEX — Dashboard Monitoring Prognosa & Budget Alert
    // =========================================================================
    public function index(Request $request)
    {
        $tahun           = (int) $request->get('tahun', date('Y'));
        $project_id      = $request->get('project_id');
        $service_manager = $request->get('service_manager');

        $periodeOrder = ['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI',
                         'JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER'];

        $isSM = auth()->check() && auth()->user()->limitedToSupervisedProjects();
        $smProjects = null;
        if ($isSM) {
            $smNames = auth()->user()->getSupervisedServiceManagers();
            $smProjects = Kontrak::whereIn('service_manager', $smNames)->pluck('project_id')->toArray();
        } elseif (!empty($service_manager)) {
            $smProjects = Kontrak::where('service_manager', $service_manager)->pluck('project_id')->toArray();
        }

        // List Service Manager untuk dropdown filter
        $smDropdownList = User::where('role', 'osm_service_manager')->orderBy('name')->pluck('name')->toArray();
        $extraSMs = Kontrak::whereNotNull('service_manager')->where('service_manager', '!=', '')->distinct()->pluck('service_manager')->toArray();
        $smList = array_values(array_unique(array_filter(array_merge($smDropdownList, $extraSMs))));
        sort($smList);

        // ---- Realisasi per project ----
        $realisasiQuery = Realisasi::select('project_id')
            ->selectRaw('MAX(project_name) as project_name')
            ->selectRaw('SUM(realisasi_biaya_final) as total_realisasi')
            ->selectRaw("SUM(CASE WHEN status = 'PAID' THEN realisasi_biaya_final ELSE 0 END) as total_paid")
            ->selectRaw('COUNT(*) as cnt')
            ->where('tahun', $tahun)
            ->groupBy('project_id');

        if ($project_id) {
            $realisasiQuery->where('project_id', $project_id);
        }

        if ($smProjects !== null) {
            $realisasiQuery->whereIn('project_id', $smProjects);
        }

        $realisasiByProject = $realisasiQuery->orderByDesc('total_realisasi')->get();
        $realisasiMap = $realisasiByProject->keyBy('project_id');

        // ---- Prognosa per project ----
        $prognosaQuery = Prognosa::select('project_id')
            ->selectRaw('MAX(project_name) as project_name')
            ->selectRaw('SUM(prognosa_biaya) as total_prognosa')
            ->where(function ($q) use ($tahun) {
                $q->where('tahun_original', $tahun)
                  ->orWhere('tahun_normalized', $tahun);
            })
            ->groupBy('project_id');

        if ($project_id) {
            $prognosaQuery->where('project_id', $project_id);
        }

        if ($smProjects !== null) {
            $prognosaQuery->whereIn('project_id', $smProjects);
        }

        $prognosaByProject = $prognosaQuery->get()->keyBy('project_id');

        // ---- Kontrak (budget = project_value) ----
        $kontrakBudgetsQuery = Kontrak::query();
        if ($project_id) {
            $kontrakBudgetsQuery->where('project_id', $project_id);
        }
        if ($isSM) {
            $kontrakBudgetsQuery->whereIn('service_manager', $smNames);
        } elseif (!empty($service_manager)) {
            $kontrakBudgetsQuery->where('service_manager', $service_manager);
        }
        $kontrakRows = $kontrakBudgetsQuery->get(['project_id', 'project_name', 'project_value', 'original_project_value', 'service_manager', 'actual_cost_konfirmasi', 'amandemen']);
        $kontrakBudgets = [];
        foreach ($kontrakRows as $k) {
            $pid = $k->project_id;
            if (!isset($kontrakBudgets[$pid])) {
                $kontrakBudgets[$pid] = (object) [
                    'project_id'              => $pid,
                    'project_name'            => $k->project_name,
                    'project_value'           => (float) $k->project_value,
                    'service_manager'         => $k->service_manager,
                    'actual_cost_konfirmasi'  => $k->actual_cost_konfirmasi,
                ];
            } else {
                $kontrakBudgets[$pid]->project_value += (float) $k->project_value;
                if (empty($kontrakBudgets[$pid]->service_manager) && !empty($k->service_manager)) {
                    $kontrakBudgets[$pid]->service_manager = $k->service_manager;
                }
            }
        }

        // Gabungkan seluruh Project ID dalam cakupan
        $allProjectIds = array_unique(array_merge(
            $realisasiByProject->pluck('project_id')->toArray(),
            $prognosaByProject->keys()->toArray(),
            array_keys($kontrakBudgets)
        ));
        sort($allProjectIds);

        // Riwayat addendum approved untuk seluruh proyek terpantau
        $addendumsMap = \App\Models\KontrakAddendum::whereIn('project_id', $allProjectIds)
            ->where('status', 'approved')
            ->orderBy('created_at', 'asc')
            ->get()
            ->groupBy('project_id');

        // ---- Build comparison table ----
        $comparisonData = [];
        $alertProjects  = [];

        foreach ($allProjectIds as $pid) {
            $budget = (float) ($kontrakBudgets[$pid]->project_value ?? 0);
            $realisasi = (float) ($realisasiMap[$pid]->total_realisasi ?? 0);
            $prognosa = (float) ($prognosaByProject[$pid]->total_prognosa ?? 0);
            $pName = $kontrakBudgets[$pid]->project_name ?? ($realisasiMap[$pid]->project_name ?? ($prognosaByProject[$pid]->project_name ?? $pid));
            $sm = $kontrakBudgets[$pid]->service_manager ?? '—';

            // Rincian Addendum Proyek
            $pAddendums = $addendumsMap[$pid] ?? collect();
            $addendumCount = $pAddendums->count();
            $latestAddendum = $pAddendums->last();
            $totalPerubahanPagu = (float) $pAddendums->sum('nominal_perubahan');
            $paguAwal = $addendumCount > 0 ? (float) $pAddendums->first()->pagu_sebelumnya : $budget;

            // Dukungan Catatan Amandemen Riil / Historis
            $kRow = $kontrakRows->where('project_id', $pid)->first();
            if ($addendumCount === 0 && !empty(trim((string)($kRow?->amandemen ?? '')))) {
                $trimmedAmd = trim((string)$kRow->amandemen);
                $cnt = 1;
                if (preg_match_all('/(addendum|amandemen|amd)\s*(iii|ii|i|[0-9]+)/i', $trimmedAmd, $matches)) {
                    $lastMatch = strtoupper(end($matches[2]));
                    if ($lastMatch === 'III' || $lastMatch === '3') $cnt = 3;
                    elseif ($lastMatch === 'II' || $lastMatch === '2') $cnt = 2;
                    elseif ($lastMatch === 'IV' || $lastMatch === '4') $cnt = 4;
                    elseif (is_numeric($lastMatch)) $cnt = (int)$lastMatch;
                    else $cnt = 1;
                } elseif (preg_match_all('/-\s*a([1-9])/i', $trimmedAmd, $m2)) {
                    $cnt = (int) end($m2[1]);
                }
                $addendumCount = max(1, $cnt);
                $paguAwal = $kRow->original_project_value > 0 ? (float)$kRow->original_project_value : $budget;
                $totalPerubahanPagu = (float)($budget - $paguAwal);
                $latestAddendum = (object)[
                    'addendum_number'   => $trimmedAmd,
                    'effective_date'    => null,
                    'created_at'        => null,
                    'keterangan_alasan' => $trimmedAmd,
                    'id'                => null,
                ];
            }

            // Serapan % (vs budget)
            $serapan = $budget > 0 ? ($realisasi / $budget) * 100 : 0;
            // Sisa budget
            $sisaBudget = $budget - (float) ($realisasiMap->get($pid)->total_paid ?? 0);

            $comparisonData[] = [
                'project_id'           => $pid,
                'project_name'         => $pName,
                'service_manager'      => $sm,
                'budget'               => $budget,
                'prognosa'             => $prognosa,
                'realisasi'            => $realisasi,
                'sisa_budget'          => $sisaBudget,
                'serapan_pct'          => round($serapan, 1),
                'variance_rp'          => $realisasi - $prognosa,
                'variance_pct'         => $prognosa > 0 ? round((($realisasi - $prognosa) / $prognosa) * 100, 1) : 0,
                'variance_status'      => $realisasi > $prognosa ? 'over' : ($realisasi < $prognosa ? 'under' : 'exact'),
                'is_over_budget'       => $realisasi > $budget && $budget > 0,
                'is_near_budget'       => $serapan >= 85 && $serapan < 100,
                'addendum_count'       => $addendumCount,
                'pagu_awal'            => $paguAwal,
                'total_perubahan_pagu' => $totalPerubahanPagu,
                'latest_addendum'      => $latestAddendum ? [
                    'number'  => $latestAddendum->addendum_number,
                    'date'    => !empty($latestAddendum->effective_date) ? date('d/m/Y', strtotime($latestAddendum->effective_date)) : (!empty($latestAddendum->created_at) ? date('d/m/Y', strtotime($latestAddendum->created_at)) : '-'),
                    'alasan'  => $latestAddendum->keterangan_alasan,
                    'file_id' => $latestAddendum->id,
                ] : null,
            ];

            if ($realisasi > $budget && $budget > 0) {
                $alertProjects[] = $pName . " (over budget " . number_format($realisasi - $budget, 0, ',', '.') . ")";
            } elseif ($serapan >= 85 && $budget > 0) {
                $alertProjects[] = $pName . " (serapan {$serapan}%)";
            }
        }

        // Sort by serapan descending
        usort($comparisonData, fn($a, $b) => $b['serapan_pct'] <=> $a['serapan_pct']);

        // ---- Realisasi per periode (monthly trend - single year) ----
        $trendQuery = Realisasi::select('periode')
            ->selectRaw('SUM(realisasi_biaya_final) as total')
            ->where('tahun', $tahun)
            ->when($project_id, fn($q) => $q->where('project_id', $project_id))
            ->when($smProjects !== null, fn($q) => $q->whereIn('project_id', $smProjects))
            ->groupBy('periode')
            ->get()
            ->keyBy('periode');

        $prognosaMonthly = Prognosa::select('periode')
            ->selectRaw('SUM(prognosa_biaya) as total')
            ->where(function ($q) use ($tahun) {
                $q->where('tahun_original', $tahun)->orWhere('tahun_normalized', $tahun);
            })
            ->when($project_id, fn($q) => $q->where('project_id', $project_id))
            ->when($smProjects !== null, fn($q) => $q->whereIn('project_id', $smProjects))
            ->groupBy('periode')
            ->get()
            ->keyBy('periode');

        $monthlyTrend = [];
        foreach ($periodeOrder as $p) {
            $monthlyTrend[] = [
                'periode'   => $p,
                'realisasi' => (float) ($trendQuery[$p]->total ?? 0),
                'prognosa'  => (float) ($prognosaMonthly[$p]->total ?? 0),
            ];
        }

        // ---- Summary cards & Variance ----
        $totalRealisasi = array_sum(array_column($comparisonData, 'realisasi'));
        $totalPrognosa  = array_sum(array_column($comparisonData, 'prognosa'));
        $totalBudget    = array_sum(array_column($comparisonData, 'budget'));
        $overBudgetCnt  = count(array_filter($comparisonData, fn($d) => $d['is_over_budget']));
        $totalVarianceRp = $totalRealisasi - $totalPrognosa;
        $totalVariancePct = $totalPrognosa > 0 ? round(($totalVarianceRp / $totalPrognosa) * 100, 1) : 0;

        // ---- Multi-Year Timeline: Deteksi seluruh tahun kontrak, realisasi, dan prognosa ----
        $currentCalYear = (int) date('Y');
        $contractYears = [];
        $kontrakDates = Kontrak::select('start_date', 'end_date')->get();
        foreach ($kontrakDates as $kd) {
            if ($kd->start_date) {
                $y = (int) date('Y', strtotime($kd->start_date));
                if ($y > 2000 && $y < 2100) $contractYears[] = $y;
            }
            if ($kd->end_date) {
                $y = (int) date('Y', strtotime($kd->end_date));
                if ($y > 2000 && $y < 2100) $contractYears[] = $y;
            }
        }

        $allDetectedYears = array_unique(array_filter(array_merge(
            Realisasi::whereNotNull('tahun')->distinct()->pluck('tahun')->map(fn($y) => (int)$y)->toArray(),
            Prognosa::whereNotNull('tahun_normalized')->distinct()->pluck('tahun_normalized')->map(fn($y) => (int)$y)->toArray(),
            Prognosa::whereNotNull('tahun_original')->distinct()->pluck('tahun_original')->map(fn($y) => (int)$y)->toArray(),
            Kontrak::whereNotNull('tahun')->distinct()->pluck('tahun')->map(fn($y) => (int)$y)->toArray(),
            Kontrak::whereNotNull('tahun_selesai')->distinct()->pluck('tahun_selesai')->map(fn($y) => (int)$y)->toArray(),
            $contractYears,
            [$currentCalYear, $currentCalYear + 1, $tahun - 1, $tahun, $tahun + 1, 2027, 2028]
        )));
        
        $minTimelineYear = min(min($allDetectedYears), 2025);
        $maxTimelineYear = max(max($allDetectedYears), 2028);
        $timelineYears = range($minTimelineYear, $maxTimelineYear);

        // Dropdown Project & Tahun dinamis
        rsort($allDetectedYears);
        $tahunList = array_values($allDetectedYears);

        // ---- Query Realisasi & Prognosa Multi-Tahun untuk Timeline Kontinu (Ga Putus) ----
        $multiYearRealisasi = Realisasi::select('tahun', 'periode')
            ->selectRaw('SUM(realisasi_biaya_final) as total')
            ->whereIn('tahun', $timelineYears)
            ->when($project_id, fn($q) => $q->where('project_id', $project_id))
            ->when($smProjects !== null, fn($q) => $q->whereIn('project_id', $smProjects))
            ->groupBy('tahun', 'periode')
            ->get();

        $realisasiMultiMap = [];
        foreach ($multiYearRealisasi as $row) {
            $pKey = strtoupper(trim((string)$row->periode));
            $realisasiMultiMap[(int)$row->tahun . '_' . $pKey] = (float)$row->total;
        }

        $multiYearPrognosa = Prognosa::select(
                DB::raw('COALESCE(NULLIF(tahun_normalized, 0), tahun_original) as tahun_eff'),
                'periode'
            )
            ->selectRaw('SUM(prognosa_biaya) as total')
            ->where(function ($q) use ($timelineYears) {
                $q->whereIn('tahun_original', $timelineYears)
                  ->orWhereIn('tahun_normalized', $timelineYears);
            })
            ->when($project_id, fn($q) => $q->where('project_id', $project_id))
            ->when($smProjects !== null, fn($q) => $q->whereIn('project_id', $smProjects))
            ->groupBy('tahun_eff', 'periode')
            ->get();

        $prognosaMultiMap = [];
        foreach ($multiYearPrognosa as $row) {
            $pKey = strtoupper(trim((string)$row->periode));
            $effYear = (int)$row->tahun_eff;
            $prognosaMultiMap[$effYear . '_' . $pKey] = (float)$row->total;
        }

        $timelineTrend = [];
        $seqIdx = 0;
        foreach ($timelineYears as $ty) {
            $yearShort = substr((string)$ty, -2);
            foreach ($periodeOrder as $p) {
                $key = $ty . '_' . $p;
                $monthShort = substr($p, 0, 3);
                $rVal = $realisasiMultiMap[$key] ?? 0;
                $pVal = $prognosaMultiMap[$key] ?? 0;

                $timelineTrend[] = [
                    'index'          => $seqIdx,
                    'year'           => (int)$ty,
                    'periode'        => $p,
                    'short_label'    => $monthShort . ' ' . $yearShort,
                    'full_label'     => ucfirst(strtolower($p)) . ' ' . $ty,
                    'realisasi'      => (float)$rVal,
                    'prognosa'       => (float)$pVal,
                    'is_active_year' => ($ty === $tahun),
                ];
                $seqIdx++;
            }
        }

        if ($smProjects !== null) {
            $projectIds = Kontrak::whereIn('project_id', $smProjects)->orderBy('project_id')->pluck('project_id');
            if ($projectIds->isEmpty()) {
                $projectIds = Realisasi::whereIn('project_id', $smProjects)->distinct()->orderBy('project_id')->pluck('project_id');
            }
        } else {
            $projectIds = Kontrak::distinct()->orderBy('project_id')->pluck('project_id');
            if ($projectIds->isEmpty()) {
                $projectIds = Realisasi::distinct()->orderBy('project_id')->pluck('project_id');
            }
        }

        return view('prognosa.index', compact(
            'comparisonData', 'monthlyTrend', 'timelineTrend', 'timelineYears', 'alertProjects',
            'totalRealisasi', 'totalPrognosa', 'totalBudget', 'overBudgetCnt',
            'totalVarianceRp', 'totalVariancePct',
            'tahun', 'project_id', 'service_manager', 'tahunList', 'projectIds', 'smList', 'isSM'
        ));
    }

    // =========================================================================
    // DETAIL — Detail monitoring per project (breakdown per item/periode)
    // =========================================================================
    public function show(Request $request, string $projectId)
    {
        $tahun = (int) $request->get('tahun', date('Y'));

        $isSM = auth()->check() && auth()->user()->limitedToSupervisedProjects();

        if ($isSM) {
            $smNames = auth()->user()->getSupervisedServiceManagers();
            $hasAccess = Kontrak::where('project_id', $projectId)->whereIn('service_manager', $smNames)->exists();
            if (!$hasAccess) {
                abort(403, 'Unauthorized access to project.');
            }
        }

        $periodeOrder = ['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI',
                         'JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER'];

        // Kontrak info
        $kontrak = Kontrak::where('project_id', $projectId)->first();

        // Realisasi breakdown per item, vendor & periode
        $realisasiItems = Realisasi::select('item_biaya', 'vendor', 'periode', 'pic', 'status')
            ->selectRaw('SUM(realisasi_biaya_final) as total, COUNT(*) as tx_count')
            ->where('project_id', $projectId)
            ->where('tahun', $tahun)
            ->groupBy('item_biaya', 'vendor', 'periode', 'pic', 'status')
            ->orderByRaw("FIELD(periode, 'JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI','JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER') DESC")
            ->orderBy('total', 'desc')
            ->get();

        // Prognosa breakdown per activity & periode
        $prognosaItems = Prognosa::select('activity', 'periode')
            ->selectRaw('SUM(prognosa_biaya) as total')
            ->where('project_id', $projectId)
            ->where(function ($q) use ($tahun) {
                $q->where('tahun_original', $tahun)->orWhere('tahun_normalized', $tahun);
            })
            ->groupBy('activity', 'periode')
            ->get();

        // Monthly comparison (prognosa vs realisasi)
        $realisasiByPeriode = $realisasiItems->groupBy('periode')
            ->map(fn($items) => $items->sum('total'));

        $prognosaByPeriode = $prognosaItems->groupBy('periode')
            ->map(fn($items) => $items->sum('total'));

        $monthlyComparison = [];
        foreach ($periodeOrder as $p) {
            $monthlyComparison[] = [
                'periode'   => $p,
                'realisasi' => (float) ($realisasiByPeriode[$p] ?? 0),
                'prognosa'  => (float) ($prognosaByPeriode[$p] ?? 0),
            ];
        }

        $totalRealisasi = $realisasiItems->sum('total');
        $totalPrognosa  = $prognosaItems->sum('total');
        $budget         = (float) ($kontrak->project_value ?? 0);
        $serapanPct     = $budget > 0 ? round(($totalRealisasi / $budget) * 100, 1) : 0;

        $prognosaRecords = Prognosa::with('purchaseOrder')
            ->where('project_id', $projectId)
            ->where(function ($q) use ($tahun) {
                $q->where('tahun_original', $tahun)->orWhere('tahun_normalized', $tahun);
            })
            ->orderByRaw("FIELD(periode, 'JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI','JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER') ASC")
            ->get();

        $availablePOs = \App\Models\PurchaseOrder::where('project_id', $projectId)
            ->where('prognosa_tahun', $tahun)
            ->get();

        $allProjectPOs = \App\Models\PurchaseOrder::with('createdBy')
            ->where('project_id', $projectId)
            ->orderBy('order_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $allProjectBastos = \App\Models\Basto::where('project_id', $projectId)
            ->orderBy('submitted_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $allProjectRealisasi = Realisasi::where('project_id', $projectId)
            ->where('tahun', $tahun)
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // Rekapitulasi belanja riil per rekanan vendor
        $vendorBreakdown = $allProjectRealisasi->groupBy(fn($r) => $r->vendor ?: 'Non-Vendor / Internal')
            ->map(function ($items, $v) {
                return (object) [
                    'vendor' => $v,
                    'count'  => $items->count(),
                    'total'  => (float) $items->sum('realisasi_biaya_final'),
                ];
            })
            ->sortByDesc('total')
            ->values();

        $currentCalYear = (int) date('Y');
        $existingYears = array_unique(array_filter(array_merge(
            Realisasi::whereNotNull('tahun')->distinct()->pluck('tahun')->map(fn($y) => (int)$y)->toArray(),
            Prognosa::whereNotNull('tahun_normalized')->distinct()->pluck('tahun_normalized')->map(fn($y) => (int)$y)->toArray(),
            Kontrak::whereNotNull('tahun')->distinct()->pluck('tahun')->map(fn($y) => (int)$y)->toArray(),
            Kontrak::whereNotNull('tahun_selesai')->distinct()->pluck('tahun_selesai')->map(fn($y) => (int)$y)->toArray(),
            [$currentCalYear, $currentCalYear + 1]
        )));
        rsort($existingYears);
        $tahunList = array_values($existingYears);

        // Riwayat addendum untuk proyek ini
        $projectAddendums = \App\Models\KontrakAddendum::where('project_id', $projectId)
            ->where('status', 'approved')
            ->orderBy('created_at', 'asc')
            ->get();
        $addendumCount = $projectAddendums->count();
        $latestAddendum = $projectAddendums->last();
        $totalPerubahanPagu = (float) $projectAddendums->sum('nominal_perubahan');
        $paguAwal = $addendumCount > 0 ? (float) $projectAddendums->first()->pagu_sebelumnya : $budget;

        // Dukungan Catatan Amandemen Riil / Historis
        if ($addendumCount === 0 && !empty(trim((string)($kontrak?->amandemen ?? '')))) {
            $trimmedAmd = trim((string)$kontrak->amandemen);
            $cnt = 1;
            if (preg_match_all('/(addendum|amandemen|amd)\s*(iii|ii|i|[0-9]+)/i', $trimmedAmd, $matches)) {
                $lastMatch = strtoupper(end($matches[2]));
                if ($lastMatch === 'III' || $lastMatch === '3') $cnt = 3;
                elseif ($lastMatch === 'II' || $lastMatch === '2') $cnt = 2;
                elseif ($lastMatch === 'IV' || $lastMatch === '4') $cnt = 4;
                elseif (is_numeric($lastMatch)) $cnt = (int)$lastMatch;
                else $cnt = 1;
            } elseif (preg_match_all('/-\s*a([1-9])/i', $trimmedAmd, $m2)) {
                $cnt = (int) end($m2[1]);
            }
            $addendumCount = max(1, $cnt);
            $paguAwal = $kontrak->original_project_value > 0 ? (float)$kontrak->original_project_value : $budget;
            $totalPerubahanPagu = (float)($budget - $paguAwal);
            $latestAddendum = (object)[
                'addendum_number'   => $trimmedAmd,
                'effective_date'    => null,
                'keterangan_alasan' => $trimmedAmd,
                'id'                => null,
            ];
        }

        // Pemicu Pengingat Re-budgeting SM (Saran 4)
        $unallocatedPrognosa = max(0, $budget - $totalPrognosa);
        $needsPrognosaAdjustment = ($addendumCount > 0) && ($totalPerubahanPagu > 0) && ($unallocatedPrognosa > 0);

        return view('prognosa.show', compact(
            'kontrak', 'projectId', 'tahun', 'tahunList',
            'monthlyComparison', 'realisasiItems', 'prognosaItems', 'prognosaRecords', 'availablePOs',
            'allProjectPOs', 'allProjectBastos', 'allProjectRealisasi', 'vendorBreakdown',
            'totalRealisasi', 'totalPrognosa', 'budget', 'serapanPct',
            'projectAddendums', 'addendumCount', 'latestAddendum', 'totalPerubahanPagu', 'paguAwal',
            'unallocatedPrognosa', 'needsPrognosaAdjustment'
        ));
    }

    /**
     * AJAX Quick Detail Modal for Service Manager & QC.
     */
    public function quickDetail(Request $request, string $projectId)
    {
        $tahun = (int) $request->get('tahun', date('Y'));

        $isSM = auth()->check() && auth()->user()->hasRole('osm_service_manager');
        if ($isSM) {
            $smNames = auth()->user()->getSupervisedServiceManagers();
            $hasAccess = Kontrak::where('project_id', $projectId)->whereIn('service_manager', $smNames)->exists();
            if (!$hasAccess) {
                abort(403, 'Akses ditolak: Proyek ini berada di luar penugasan Service Manager Anda.');
            }
        }

        $kontrak = Kontrak::where('project_id', $projectId)->first();

        // 1. Rekanan Vendor & Purchase Orders (Semua pengadaan terkait project)
        $orders = \App\Models\PurchaseOrder::with('createdBy')
            ->where('project_id', $projectId)
            ->orderBy('order_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // 2. Transaksi Realisasi Riil
        $realisasi = Realisasi::where('project_id', $projectId)
            ->where(function ($q) use ($tahun) {
                if ($tahun) {
                    $q->where('tahun', $tahun);
                }
            })
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // 3. Dokumen BASTO & QC
        $bastos = \App\Models\Basto::where('project_id', $projectId)
            ->orderBy('submitted_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // 4. Estimasi Prognosa
        $prognosas = Prognosa::with('purchaseOrder')
            ->where('project_id', $projectId)
            ->where(function ($q) use ($tahun) {
                $q->where('tahun_original', $tahun)->orWhere('tahun_normalized', $tahun);
            })
            ->orderByRaw("FIELD(periode, 'JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI','JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER') ASC")
            ->get();

        // Kalkulasi Keuangan
        $budget = (float) ($kontrak->project_value ?? 0);
        $totalRealisasi = (float) $realisasi->sum('realisasi_biaya_final');
        $sisaBudget = $budget - (float) $realisasi->filter(fn($r) => strtoupper($r->status ?? '') === 'PAID')->sum('realisasi_biaya_final');
        $serapanPct = $budget > 0 ? round(($totalRealisasi / $budget) * 100, 1) : 0;

        return view('prognosa.partials.quick_detail_modal', compact(
            'kontrak', 'projectId', 'tahun', 'orders', 'realisasi', 'bastos', 'prognosas',
            'budget', 'totalRealisasi', 'sisaBudget', 'serapanPct'
        ))->render();
    }

    /**
     * Update/Create estimasi Prognosa bulanan (Service Manager & Admin).
     */
    public function updateMonthlyPrognosa(Request $request)
    {
        if (!auth()->user()->hasRole(['osm_service_manager', 'admin'])) {
            abort(403, 'Hanya Service Manager dan Admin yang dapat memperbarui estimasi Prognosa.');
        }

        $validated = $request->validate([
            'project_id'     => 'required|string',
            'periode'        => 'required|string',
            'tahun'          => 'required|integer',
            'prognosa_biaya' => 'required|numeric|min:0',
            'activity'       => 'nullable|string|max:255',
        ]);

        $prognosa = Prognosa::updateOrCreate(
            [
                'project_id'       => $validated['project_id'],
                'periode'          => strtoupper($validated['periode']),
                'tahun_normalized' => $validated['tahun'],
            ],
            [
                'prognosa_biaya'   => $validated['prognosa_biaya'],
                'activity'         => $validated['activity'] ?? 'Estimasi Biaya Operasional',
                'tahun_original'   => $validated['tahun'],
                'project_name'     => $request->input('project_name', $validated['project_id']),
                'data_source'      => 'sm_manual',
            ]
        );

        \App\Models\ActivityLog::log(
            'UPDATE_PROGNOSA_SM',
            'prognosa',
            (string) $prognosa->id,
            null,
            null,
            "Memperbarui estimasi Prognosa {$prognosa->project_id} periode {$prognosa->periode} {$validated['tahun']} menjadi Rp " . number_format($prognosa->prognosa_biaya, 0, ',', '.')
        );

        return redirect()->back()->with('success', 'Estimasi Prognosa berhasil diperbarui.');
    }

    /**
     * Rekonsiliasi & Override Konflik Data Prognosa (SM vs PO Pengadaan).
     */
    public function reconcileOverride(Request $request, $id)
    {
        if (!auth()->user()->hasRole(['osm_service_manager', 'admin'])) {
            abort(403, 'Hanya Service Manager dan Admin yang berwenang merekonsiliasi data Prognosa.');
        }

        $prognosa = Prognosa::findOrFail($id);
        $action = $request->input('action', 'use_po');
        $poId = $request->input('po_id', $prognosa->po_id);

        if ($action === 'use_po' && $poId) {
            $po = \App\Models\PurchaseOrder::find($poId);
            if ($po) {
                $prognosa->update([
                    'prognosa_biaya' => $po->po_amount,
                    'po_id'          => $po->id,
                    'data_source'    => 'procurement_po',
                    'is_overridden'  => true,
                    'activity'       => 'Rekonsiliasi Real PO #' . $po->po_number . ' (' . ($po->vendor_name ?: 'Procurement') . ')',
                ]);

                \App\Models\ActivityLog::log(
                    'RECONCILE_PROGNOSA_PO',
                    'prognosa',
                    (string) $prognosa->id,
                    null,
                    null,
                    "Rekonsiliasi Prognosa ID #{$prognosa->id} ({$prognosa->project_id} - {$prognosa->periode} {$prognosa->tahun_normalized}) menggunakan data riil PO #{$po->po_number} Rp " . number_format($po->po_amount, 0, ',', '.')
                );
            }
        } elseif ($action === 'reset_sm') {
            $prognosa->update([
                'is_overridden' => false,
                'data_source'   => 'sm_manual',
            ]);

            \App\Models\ActivityLog::log(
                'RESET_PROGNOSA_SM',
                'prognosa',
                (string) $prognosa->id,
                null,
                null,
                "Mengembalikan status Prognosa ID #{$prognosa->id} ({$prognosa->project_id} - {$prognosa->periode}) ke Estimasi SM"
            );
        }

        return redirect()->back()->with('success', 'Data Prognosa berhasil direkonsiliasi.');
    }
}

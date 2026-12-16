<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Kontrak;
use App\Models\Realisasi;
use App\Models\Prognosa;
use Illuminate\Support\Facades\DB;

class CostKontrakController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin,dmo,osm_service_manager,osm_qc,procurement');
    }

    /**
     * Tampilkan Halaman Monitoring Cost Kontrak (Cost vs Realisasi).
     */
    public function index(Request $request)
    {
        $filters = $request->only(['search', 'service_manager', 'client', 'tahun', 'health_status']);

        $user = auth()->user();
        $isSM = $user->limitedToSupervisedProjects();

        // Query Kontrak
        $query = Kontrak::query();

        // Jika Service Manager, batasi ke proyek supervisinya
        if ($isSM) {
            $smNames = $user->getSupervisedServiceManagers();
            $query->whereIn('service_manager', $smNames);
        }

        if (!empty($filters['search'])) {
            $s = $filters['search'];
            $query->where(function($q) use ($s) {
                $q->where('project_id', 'like', "%{$s}%")
                  ->orWhere('project_name', 'like', "%{$s}%")
                  ->orWhere('project_client', 'like', "%{$s}%");
            });
        }

        if (!empty($filters['service_manager'])) {
            $query->where('service_manager', $filters['service_manager']);
        }

        if (!empty($filters['client'])) {
            $query->where('project_client', $filters['client']);
        }

        if (!empty($filters['tahun'])) {
            $query->where('tahun', $filters['tahun']);
        }

        $allProjects = $query->orderBy('project_id')->get();

        // Hitung realisasi per project_id
        $realisasiSums = Realisasi::groupBy('project_id')
            ->select('project_id', DB::raw('SUM(realisasi_biaya_final) as total_realisasi'))
            ->pluck('total_realisasi', 'project_id');

        $paidSums = Realisasi::paid()->groupBy('project_id')->selectRaw('project_id, SUM(realisasi_biaya_final) as t')->pluck('t', 'project_id');

        $paidInvoiceSums = \App\Models\Invoice::where('payment_status', 'paid')
            ->groupBy('project_id')
            ->selectRaw('project_id, SUM(subtotal) as t')
            ->pluck('t', 'project_id');

        $invoiceSums = \App\Models\Invoice::groupBy('project_id')
            ->select('project_id', DB::raw('SUM(subtotal) as total_inv'))
            ->pluck('total_inv', 'project_id');

        $prognosaSums = Prognosa::groupBy('project_id')
            ->select('project_id', DB::raw('SUM(prognosa_biaya) as total_prognosa'))
            ->pluck('total_prognosa', 'project_id');

        // Riwayat addendum approved untuk seluruh proyek terpantau
        $addendumsMap = \App\Models\KontrakAddendum::whereIn('project_id', $allProjects->pluck('project_id'))
            ->where('status', 'approved')
            ->orderBy('created_at', 'asc')
            ->get()
            ->groupBy('project_id');

        // Kalkulasi baris data & status kesehatan
        $projectRows = [];
        $totalPaguAll = 0;
        $totalRealAll = 0;
        $totalPaidAll = 0;
        $healthCounts = [
            'safe'     => 0,
            'warning'  => 0,
            'critical' => 0,
        ];

        foreach ($allProjects as $p) {
            $pagu = (float) $p->project_value;
            $real = (float) ($realisasiSums[$p->project_id] ?? 0);
            if ($real <= 0 && isset($invoiceSums[$p->project_id])) {
                $real = (float) $invoiceSums[$p->project_id];
            }
            $prog = (float) ($prognosaSums[$p->project_id] ?? 0);
            $paid = (float) ($paidSums[$p->project_id] ?? 0);
            if ((float) ($realisasiSums[$p->project_id] ?? 0) <= 0) {
                $paid = (float) ($paidInvoiceSums[$p->project_id] ?? 0);
            }
            $totalPaidAll += $paid;
            $sisa = max(0, $pagu - $paid);
            $pct  = $pagu > 0 ? round(($real / $pagu) * 100, 1) : 0;

            // Rincian Addendum Proyek
            $pAddendums = $addendumsMap[$p->project_id] ?? collect();
            $addendumCount = $pAddendums->count();
            $latestAddendum = $pAddendums->last();
            $totalPerubahanPagu = (float) $pAddendums->sum('nominal_perubahan');
            $paguAwal = $addendumCount > 0 ? (float) $pAddendums->first()->pagu_sebelumnya : $pagu;

            // Dukungan Catatan Amandemen Riil / Historis (jika belum diinput via modul addendum PDF baru)
            if ($addendumCount === 0 && !empty(trim((string)$p->amandemen))) {
                $trimmedAmd = trim((string)$p->amandemen);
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
                $paguAwal = $p->original_project_value > 0 ? (float)$p->original_project_value : $pagu;
                $totalPerubahanPagu = (float)($pagu - $paguAwal);
                $latestAddendum = (object)[
                    'addendum_number'   => $trimmedAmd,
                    'effective_date'    => null,
                    'created_at'        => null,
                    'keterangan_alasan' => $trimmedAmd,
                    'id'                => null,
                ];
            }

            if ($pct >= 90) {
                $status = 'critical';
                $statusLabel = 'Kritis (>90%)';
            } elseif ($pct >= 75) {
                $status = 'warning';
                $statusLabel = 'Waspada (75-90%)';
            } else {
                $status = 'safe';
                $statusLabel = 'Sehat (<75%)';
            }

            // Filter status kesehatan jika dipilih
            if (!empty($filters['health_status']) && $filters['health_status'] !== $status) {
                continue;
            }

            $healthCounts[$status]++;
            $totalPaguAll += $pagu;
            $totalRealAll += $real;

            $projectRows[] = [
                'project_id'           => $p->project_id,
                'project_name'         => $p->project_name,
                'client'               => $p->project_client ?: '-',
                'service_manager'      => $p->service_manager ?: '-',
                'tahun'                => $p->tahun,
                'pagu'                 => $pagu,
                'realisasi'            => $real,
                'prognosa'             => $prog,
                'sisa'                 => $sisa,
                'serapan_pct'          => $pct,
                'status'               => $status,
                'status_label'         => $statusLabel,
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
        }

        // Urutkan default: Kritis dulu, lalu Waspada, lalu Sehat
        usort($projectRows, function($a, $b) {
            $priority = ['critical' => 1, 'warning' => 2, 'safe' => 3];
            return ($priority[$a['status']] <=> $priority[$b['status']]) ?: ($b['serapan_pct'] <=> $a['serapan_pct']);
        });

        $totalSisaAll = max(0, $totalPaguAll - $totalPaidAll);
        $totalSerapanPct = $totalPaguAll > 0 ? round(($totalRealAll / $totalPaguAll) * 100, 1) : 0;

        // Dropdown data
        $smList = Kontrak::distinct()->whereNotNull('service_manager')->where('service_manager', '!=', '')->orderBy('service_manager')->pluck('service_manager');
        $clientList = Kontrak::distinct()->whereNotNull('project_client')->where('project_client', '!=', '')->orderBy('project_client')->pluck('project_client');
        $tahunList = Kontrak::distinct()->whereNotNull('tahun')->orderBy('tahun', 'desc')->pluck('tahun');

        return view('monitoring.cost_kontrak', compact(
            'projectRows', 'filters', 'totalPaguAll', 'totalRealAll', 'totalSisaAll', 'totalSerapanPct',
            'healthCounts', 'smList', 'clientList', 'tahunList'
        ));
    }
}

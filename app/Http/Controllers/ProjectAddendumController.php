<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Kontrak;
use App\Models\KontrakAddendum;
use App\Models\User;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Storage;

class ProjectAddendumController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:dmo,osm_qc,osm_service_manager')->only(['store']);
        $this->middleware('role:osm_service_manager,admin')->only(['approve', 'reject']);
    }

    /**
     * DMO mencatatkan Addendum / Amandemen Kontrak resmi dengan upload berkas PDF.
     * Pagu dan masa kontrak langsung diperbarui seketika. Service Manager menerima informasinya.
     */
    public function store(Request $request, $projectId)
    {
        $kontrak = Kontrak::where('project_id', $projectId)->firstOrFail();

        $request->validate([
            'addendum_number'      => 'required|string|max:150',
            'jenis_addendum'       => 'required|in:nilai_pagu,jangka_waktu,keduanya',
            'nominal_perubahan'    => 'nullable',
            'tanggal_selesai_baru' => 'nullable|date',
            'effective_date'       => 'nullable|date',
            'file_surat_pdf'       => 'required|file|mimes:pdf|max:10240',
            'keterangan_alasan'    => 'required|string|max:1000',
        ], [
            'addendum_number.required'   => 'Nomor Surat Addendum wajib diisi.',
            'file_surat_pdf.required'    => 'Wajib mengunggah berkas scan PDF surat addendum resmi.',
            'file_surat_pdf.mimes'       => 'Berkas addendum harus berformat PDF.',
            'file_surat_pdf.max'         => 'Ukuran file PDF maksimal 10 MB.',
            'keterangan_alasan.required' => 'Keterangan dan latar belakang addendum wajib diisi.',
        ]);

        $jenis = $request->jenis_addendum;
        $rawNominal = $request->input('nominal_perubahan', '0');
        // Handle negative sign if any
        $isNegative = str_starts_with(trim((string) $rawNominal), '-');
        $cleanNominal = preg_replace('/[^\d]/', '', (string) $rawNominal);
        $nominal = !empty($cleanNominal) ? (float) $cleanNominal : 0;
        if ($isNegative) {
            $nominal = -$nominal;
        }

        if (in_array($jenis, ['nilai_pagu', 'keduanya']) && $nominal == 0) {
            return back()->withErrors(['nominal_perubahan' => 'Nominal perubahan pagu wajib diisi jika jenis addendum mencakup pagu.'])->withInput();
        }

        if (in_array($jenis, ['jangka_waktu', 'keduanya']) && empty($request->tanggal_selesai_baru)) {
            return back()->withErrors(['tanggal_selesai_baru' => 'Tanggal selesai baru wajib diisi jika jenis addendum mencakup jangka waktu.'])->withInput();
        }

        $paguSebelumnya = (float) $kontrak->project_value;
        $paguBaru = in_array($jenis, ['nilai_pagu', 'keduanya']) ? ($paguSebelumnya + $nominal) : $paguSebelumnya;

        if ($paguBaru < 0) {
            return back()->withErrors(['nominal_perubahan' => 'Akumulasi pagu baru tidak boleh bernilai negatif.'])->withInput();
        }

        $tglSelesaiSebelumnya = $kontrak->end_date;
        $tglSelesaiBaru = in_array($jenis, ['jangka_waktu', 'keduanya']) ? $request->tanggal_selesai_baru : $tglSelesaiSebelumnya;
        $tahunSelesaiBaru = $tglSelesaiBaru ? (int) date('Y', strtotime($tglSelesaiBaru)) : $kontrak->tahun_selesai;

        // Upload Berkas PDF
        $file = $request->file('file_surat_pdf');
        $sanitizedName = preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $file->getClientOriginalName());
        $filename = 'ADD_' . time() . '_' . $sanitizedName;
        $filePath = $file->storeAs('addendums', $filename, 'public');

        // Cari ID Service Manager penanggung jawab untuk referensi relasi
        $smUser = User::where('name', $kontrak->service_manager)
            ->orWhere('username', $kontrak->service_manager)
            ->first();

        if (!$smUser && $kontrak->service_manager) {
            $smUsers = User::where('role', 'osm_service_manager')->get();
            $projSmUpper = strtoupper(trim($kontrak->service_manager));
            foreach ($smUsers as $u) {
                if (str_contains($projSmUpper, strtoupper(trim($u->name))) ||
                    str_contains($projSmUpper, strtoupper(trim($u->username)))) {
                    $smUser = $u;
                    break;
                }
            }
        }

        $oldKontrak = $kontrak->toArray();

        // Addendum langsung resmi berlaku (Status approved / applied)
        $addendum = KontrakAddendum::create([
            'project_id'                 => $kontrak->project_id,
            'addendum_number'            => trim($request->addendum_number),
            'jenis_addendum'             => $jenis,
            'nominal_perubahan'          => $nominal,
            'pagu_sebelumnya'            => $paguSebelumnya,
            'pagu_baru'                  => $paguBaru,
            'tanggal_selesai_sebelumnya' => $tglSelesaiSebelumnya,
            'tanggal_selesai_baru'       => $tglSelesaiBaru,
            'tahun_selesai_baru'         => $tahunSelesaiBaru,
            'effective_date'             => $request->effective_date ?: now()->toDateString(),
            'file_surat_pdf'             => $filePath,
            'keterangan_alasan'          => trim($request->keterangan_alasan),
            'status'                     => 'approved',
            'dmo_user_id'                => auth()->id(),
            'sm_user_id'                 => $smUser?->id,
            'approved_at'                => now(),
        ]);

        // Perbarui data master kontrak secara otomatis
        if (in_array($jenis, ['nilai_pagu', 'keduanya'])) {
            $kontrak->project_value = $paguBaru;
        }

        if (in_array($jenis, ['jangka_waktu', 'keduanya']) && $tglSelesaiBaru) {
            $kontrak->end_date = $tglSelesaiBaru;
            $kontrak->tahun_selesai = $tahunSelesaiBaru;
        }

        // Catat ringkasan amandemen pada field catatan kontrak
        $authorName = auth()->user()->name ?? 'Staf';
        $authorRole = strtoupper(auth()->user()->role ?? 'DMO');
        $addendumNote = "Addendum {$addendum->addendum_number} (dicatat " . now()->format('d/m/Y') . " oleh {$authorName} [{$authorRole}]): " . $addendum->keterangan_alasan;
        $kontrak->amandemen = $kontrak->amandemen ? ($kontrak->amandemen . "\n" . $addendumNote) : $addendumNote;
        $kontrak->save();

        ActivityLog::log(
            'CREATE',
            'kontrak_addendums',
            (string) $addendum->id,
            $oldKontrak,
            $kontrak->toArray(),
            "{$authorRole} ({$authorName}) mencatat Addendum #{$addendum->addendum_number} untuk proyek {$kontrak->project_id}. Pagu resmi menjadi Rp " . number_format($kontrak->project_value, 0, ',', '.')
        );

        $smInfo = $kontrak->service_manager ? " (SM: {$kontrak->service_manager})" : "";
        return redirect()->route('admin.master-data.index', ['tab' => 'projects'])
            ->with('success', "Addendum #{$addendum->addendum_number} untuk proyek '{$kontrak->project_id}' berhasil dicatat. Pagu dan masa kontrak telah resmi diperbarui{$smInfo}.");
    }

    /**
     * Service Manager menyetujui pengajuan addendum (Pagu & Waktu resmi diperbarui).
     */
    public function approve(Request $request, $id)
    {
        $addendum = KontrakAddendum::findOrFail($id);
        $kontrak = Kontrak::where('project_id', $addendum->project_id)->firstOrFail();
        $user = auth()->user();

        // Otorisasi Service Manager penanggung jawab
        if (!$user->hasRole('admin')) {
            $userSmName = strtoupper(trim($user->name));
            $userSmUsername = strtoupper(trim($user->username));
            $projSm = strtoupper(trim($kontrak->service_manager ?? ''));

            $isSupervised = ($projSm !== '' && (str_contains($projSm, $userSmName) || str_contains($projSm, $userSmUsername))) || 
                            ($addendum->sm_user_id === $user->id);

            if (!$isSupervised) {
                return back()->with('error', "Otorisasi Ditolak: Anda bukan Service Manager penanggung jawab proyek {$kontrak->project_id}.");
            }
        }

        if ($addendum->status === 'approved') {
            return back()->with('info', "Addendum #{$addendum->addendum_number} telah disetujui sebelumnya.");
        }

        $oldKontrak = $kontrak->toArray();

        // Terapkan perubahan ke master kontrak
        if (in_array($addendum->jenis_addendum, ['nilai_pagu', 'keduanya'])) {
            $kontrak->project_value = $addendum->pagu_baru;
        }

        if (in_array($addendum->jenis_addendum, ['jangka_waktu', 'keduanya']) && $addendum->tanggal_selesai_baru) {
            $kontrak->end_date = $addendum->tanggal_selesai_baru;
            $kontrak->tahun_selesai = $addendum->tahun_selesai_baru ?: (int) date('Y', strtotime($addendum->tanggal_selesai_baru));
        }

        // Catat amandemen resmi pada field teks kontrak
        $addendumNote = "Addendum {$addendum->addendum_number} (disetujui " . now()->format('d/m/Y') . "): " . $addendum->keterangan_alasan;
        $kontrak->amandemen = $kontrak->amandemen ? ($kontrak->amandemen . "\n" . $addendumNote) : $addendumNote;
        $kontrak->save();

        $addendum->update([
            'status'      => 'approved',
            'approved_at' => now(),
            'sm_user_id'  => $user->id,
        ]);

        ActivityLog::log(
            'APPROVE',
            'kontrak_addendums',
            (string) $addendum->id,
            $oldKontrak,
            $kontrak->toArray(),
            "Service Manager {$user->name} menyetujui Addendum #{$addendum->addendum_number} proyek {$kontrak->project_id}. Pagu resmi menjadi Rp " . number_format($kontrak->project_value, 0, ',', '.')
        );

        return back()->with('success', "Addendum #{$addendum->addendum_number} telah DISETUJUI. Pagu dan masa kontrak proyek {$kontrak->project_id} telah resmi diperbarui.");
    }

    /**
     * Service Manager menolak pengajuan addendum.
     */
    public function reject(Request $request, $id)
    {
        $addendum = KontrakAddendum::findOrFail($id);
        $kontrak = Kontrak::where('project_id', $addendum->project_id)->firstOrFail();
        $user = auth()->user();

        // Otorisasi Service Manager penanggung jawab
        if (!$user->hasRole('admin')) {
            $userSmName = strtoupper(trim($user->name));
            $userSmUsername = strtoupper(trim($user->username));
            $projSm = strtoupper(trim($kontrak->service_manager ?? ''));

            $isSupervised = ($projSm !== '' && (str_contains($projSm, $userSmName) || str_contains($projSm, $userSmUsername))) || 
                            ($addendum->sm_user_id === $user->id);

            if (!$isSupervised) {
                return back()->with('error', "Otorisasi Ditolak: Anda bukan Service Manager penanggung jawab proyek {$kontrak->project_id}.");
            }
        }

        $request->validate([
            'rejection_notes' => 'required|string|max:500',
        ], [
            'rejection_notes.required' => 'Catatan alasan penolakan wajib diisi agar DMO dapat memperbaikinya.',
        ]);

        $addendum->update([
            'status'          => 'rejected',
            'rejected_at'     => now(),
            'sm_user_id'      => $user->id,
            'rejection_notes' => trim($request->rejection_notes),
        ]);

        ActivityLog::log(
            'REJECT',
            'kontrak_addendums',
            (string) $addendum->id,
            null,
            $addendum->toArray(),
            "Service Manager {$user->name} menolak Addendum #{$addendum->addendum_number} proyek {$kontrak->project_id}. Catatan: {$request->rejection_notes}"
        );

        return back()->with('info', "Addendum #{$addendum->addendum_number} untuk proyek {$kontrak->project_id} telah DITOLAK dengan catatan revisi.");
    }

    /**
     * Tampilkan atau unduh berkas scan PDF resmi addendum.
     */
    public function downloadFile($id)
    {
        $addendum = KontrakAddendum::findOrFail($id);

        if (!$addendum->file_surat_pdf || !Storage::disk('public')->exists($addendum->file_surat_pdf)) {
            abort(404, 'Berkas fisik PDF surat addendum tidak ditemukan di server.');
        }

        $fullPath = Storage::disk('public')->path($addendum->file_surat_pdf);
        return response()->file($fullPath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . basename($fullPath) . '"',
        ]);
    }

    /**
     * Ekspor Rekapitulasi Seluruh Amandemen Kontrak ke file CSV (Kompatibel Excel).
     * Menggabungkan addendum digital resmi dan catatan amandemen historis.
     */
    public function export(Request $request)
    {
        $query = KontrakAddendum::with('dmoUser', 'smUser')->orderBy('created_at', 'desc');

        if (auth()->user()->hasRole('osm_service_manager')) {
            $smNames = auth()->user()->getSupervisedServiceManagers();
            $smProjects = Kontrak::whereIn('service_manager', $smNames)->pluck('project_id')->toArray();
            $query->whereIn('project_id', $smProjects);
        }

        $addendums = $query->get();
        $coveredProjectIds = $addendums->pluck('project_id')->unique()->toArray();

        // Sertakan juga proyek yang memiliki catatan amandemen historis (dari import Excel)
        $legacyQuery = Kontrak::whereNotNull('amandemen')
            ->where('amandemen', '!=', '')
            ->whereNotIn('project_id', $coveredProjectIds);

        if (auth()->user()->hasRole('osm_service_manager')) {
            $smNames = auth()->user()->getSupervisedServiceManagers();
            $legacyQuery->whereIn('service_manager', $smNames);
        }

        $legacyKontraks = $legacyQuery->orderBy('project_id', 'asc')->get();

        $allProjectIds = array_unique(array_merge($coveredProjectIds, $legacyKontraks->pluck('project_id')->toArray()));
        $kontraks = Kontrak::whereIn('project_id', $allProjectIds)->get()->keyBy('project_id');

        $filename = 'Rekapitulasi_Amandemen_Kontrak_PGNCOM_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($addendums, $legacyKontraks, $kontraks) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar rapi & otomatis terformat di Microsoft Excel
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Baris Header
            fputcsv($handle, [
                'No',
                'Project ID',
                'Nama Proyek',
                'Klien',
                'Service Manager',
                'Nomor Addendum',
                'Jenis Addendum',
                'Pagu Sebelum (Rp)',
                'Pagu Baru (Rp)',
                'Selisih Nominal (Rp)',
                'Tgl Selesai Sebelum',
                'Tgl Selesai Baru',
                'Tahun Selesai Baru',
                'Tanggal Efektif',
                'DMO Pencatat',
                'Tanggal Dicatat',
                'Status',
                'Keterangan & Latar Belakang',
            ], ';');

            $rowNo = 1;

            // 1. Data Addendum Digital Resmi Sistem
            foreach ($addendums as $a) {
                $k = $kontraks->get($a->project_id);
                fputcsv($handle, [
                    $rowNo++,
                    $a->project_id,
                    $k?->project_name ?? '-',
                    $k?->project_client ?? '-',
                    $k?->service_manager ?? ($a->smUser?->name ?? '-'),
                    $a->addendum_number,
                    match($a->jenis_addendum) {
                        'nilai_pagu'   => 'Nilai Pagu',
                        'jangka_waktu' => 'Jangka Waktu',
                        'keduanya'     => 'Pagu & Jangka Waktu',
                        default        => $a->jenis_addendum
                    },
                    (float) $a->pagu_sebelumnya,
                    (float) $a->pagu_baru,
                    (float) $a->nominal_perubahan,
                    $a->tanggal_selesai_sebelumnya ? date('d/m/Y', strtotime($a->tanggal_selesai_sebelumnya)) : '-',
                    $a->tanggal_selesai_baru ? date('d/m/Y', strtotime($a->tanggal_selesai_baru)) : '-',
                    $a->tahun_selesai_baru ?: '-',
                    $a->effective_date ? date('d/m/Y', strtotime($a->effective_date)) : '-',
                    $a->dmoUser?->name ?? 'DMO',
                    $a->created_at ? $a->created_at->format('d/m/Y H:i') : '-',
                    strtoupper($a->status),
                    $a->keterangan_alasan,
                ], ';');
            }

            // 2. Data Catatan Amandemen Historis Kontrak (Baseline Excel)
            foreach ($legacyKontraks as $lk) {
                fputcsv($handle, [
                    $rowNo++,
                    $lk->project_id,
                    $lk->project_name ?? '-',
                    $lk->project_client ?? '-',
                    $lk->service_manager ?? '-',
                    'Amandemen Historis',
                    'Amandemen Kontrak',
                    (float) $lk->project_value,
                    (float) $lk->project_value,
                    0,
                    $lk->end_date ? $lk->end_date->format('d/m/Y') : '-',
                    $lk->end_date ? $lk->end_date->format('d/m/Y') : '-',
                    $lk->tahun_selesai ?: ($lk->end_date ? $lk->end_date->format('Y') : '-'),
                    '-',
                    'Import Master Excel',
                    $lk->created_at ? $lk->created_at->format('d/m/Y H:i') : '-',
                    'TERCATAT (HISTORIS)',
                    $lk->amandemen,
                ], ';');
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}


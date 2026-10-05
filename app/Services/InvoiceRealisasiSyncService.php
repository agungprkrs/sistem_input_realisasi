<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Realisasi;
use App\Models\Kontrak;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InvoiceRealisasiSyncService
{
    /**
     * Sinkronisasi dari Invoice ke Realisasi.
     * Ketika status pembayaran invoice berubah (misal: paid / partial / unpaid),
     * sinkronkan status baris Realisasi terkait.
     */
    public function syncInvoiceToRealisasi(Invoice $invoice): int
    {
        if (empty($invoice->project_id)) {
            return 0;
        }

        $projectId = $invoice->project_id;
        $vendor = $invoice->customer;
        $updatedCount = 0;

        // Query realisasi yang relevan untuk project ini
        $realisasiQuery = Realisasi::where('project_id', $projectId);

        // Jika invoice lunas
        if ($invoice->payment_status === 'paid') {
            $updatedCount = $realisasiQuery
                ->where('status', '!=', 'PAID')
                ->update(['status' => 'PAID']);
        } elseif ($invoice->payment_status === 'partial') {
            $updatedCount = $realisasiQuery
                ->whereIn('status', ['UNPAID', 'WAIT INV', 'POPAY'])
                ->update(['status' => 'PROSES']);
        } elseif ($invoice->payment_status === 'unpaid') {
            // Jika dikembalikan ke unpaid dan sebelumnya lunas
            // Hanya update jika tidak ada invoice lain yang lunas untuk project ini
            $hasOtherPaidInvoice = Invoice::where('project_id', $projectId)
                ->where('id', '!=', $invoice->id)
                ->where('payment_status', 'paid')
                ->exists();

            if (!$hasOtherPaidInvoice) {
                $updatedCount = $realisasiQuery
                    ->where('status', 'PAID')
                    ->update(['status' => 'WAIT INV']);
            }
        }

        // Sinkronisasi vendor jika di realisasi masih kosong / generic
        if (!empty($vendor) && $vendor !== 'Umum / Tidak Terdata') {
            Realisasi::where('project_id', $projectId)
                ->where(function ($q) {
                    $q->whereNull('vendor')
                      ->orWhere('vendor', '')
                      ->orWhere('vendor', 'Umum / Tidak Terdata');
                })
                ->update(['vendor' => $vendor]);
        }

        return $updatedCount;
    }

    /**
     * Sinkronisasi dari Realisasi ke Invoice.
     * Ketika status baris Realisasi diubah (misal: quickUpdateStatus / edit),
     * sinkronkan status invoice terkait.
     */
    public function syncRealisasiToInvoice(Realisasi $realisasi, ?string $newStatus = null): int
    {
        $status = strtoupper($newStatus ?? $realisasi->status ?? '');
        $projectId = $realisasi->project_id;

        if (empty($projectId)) {
            return 0;
        }

        $invoices = Invoice::where('project_id', $projectId)->get();
        if ($invoices->isEmpty()) {
            return 0;
        }

        $updatedCount = 0;
        foreach ($invoices as $invoice) {
            if ($status === 'PAID') {
                if ($invoice->payment_status !== 'paid') {
                    $invoice->update([
                        'payment_status' => 'paid',
                        'payment_amount' => $invoice->invoice_amount > 0 ? $invoice->invoice_amount : $realisasi->realisasi_biaya_final,
                    ]);
                    $updatedCount++;
                }
            } elseif (in_array($status, ['WAIT INV', 'UNPAID'])) {
                // Cek apakah masih ada realisasi lain di project ini yang PAID
                $hasOtherPaidRealisasi = Realisasi::where('project_id', $projectId)
                    ->where('id', '!=', $realisasi->id)
                    ->where('status', 'PAID')
                    ->exists();

                if (!$hasOtherPaidRealisasi && $invoice->payment_status === 'paid') {
                    $invoice->update([
                        'payment_status' => 'unpaid',
                        'payment_amount' => 0,
                    ]);
                    $updatedCount++;
                }
            }
        }

        return $updatedCount;
    }

    /**
     * Inisialisasi & Rekonsiliasi Otomatis (Reconcile All):
     * Memeriksa seluruh project di database dan menyinkronkan data antar tabel:
     * 1. Menghubungkan invoice yang ada dengan status realisasi.
     * 2. Membuatkan entitas invoice dari data realisasi jika belum ada (opsional).
     */
    public function reconcileAll(bool $populateMissingInvoices = true): array
    {
        $stats = [
            'invoices_synced'    => 0,
            'realisasis_synced'  => 0,
            'invoices_created'   => 0,
        ];

        DB::transaction(function () use (&$stats, $populateMissingInvoices) {
            // 1. Sinkronisasi Invoice yang sudah ada -> Realisasi
            $paidInvoices = Invoice::where('payment_status', 'paid')->get();
            foreach ($paidInvoices as $inv) {
                $affected = Realisasi::where('project_id', $inv->project_id)
                    ->where('status', '!=', 'PAID')
                    ->update(['status' => 'PAID']);
                $stats['realisasis_synced'] += $affected;
            }

            // 2. Sinkronisasi Realisasi PAID -> Invoice
            $paidProjects = Realisasi::where('status', 'PAID')
                ->pluck('project_id')
                ->unique()
                ->filter();

            foreach ($paidProjects as $pid) {
                $affected = Invoice::where('project_id', $pid)
                    ->where('payment_status', '!=', 'paid')
                    ->update([
                        'payment_status' => 'paid',
                        'payment_amount' => DB::raw('invoice_amount'),
                    ]);
                $stats['invoices_synced'] += $affected;
            }

            // 3. Auto-populate Invoice dari data Realisasi untuk project yang belum punya invoice di modul pengadaan
            if ($populateMissingInvoices) {
                $projectsInRealisasi = Realisasi::whereNotNull('project_id')
                    ->where('project_id', '!=', '')
                    ->select(
                        'project_id',
                        'project_name',
                        'vendor',
                        DB::raw('SUM(realisasi_biaya_final) as total_amount'),
                        DB::raw('MAX(status) as max_status'),
                        DB::raw('MAX(tahun) as latest_year')
                    )
                    ->groupBy('project_id', 'project_name', 'vendor')
                    ->get();

                foreach ($projectsInRealisasi as $pRow) {
                    $hasInv = Invoice::where('project_id', $pRow->project_id)->exists();
                    if (!$hasInv) {
                        $isPaid = strtoupper($pRow->max_status ?? '') === 'PAID';
                        $amount = (float) $pRow->total_amount;
                        if ($amount <= 0) continue;

                        $subtotal = round($amount / 1.11, 2);
                        $ppn = round($amount - $subtotal, 2);
                        $year = $pRow->latest_year ?: date('Y');

                        $cleanCode = preg_replace('/[^A-Za-z0-9]/', '', $pRow->project_id);
                        $invNumber = 'INV/' . $cleanCode . '/' . $year;

                        Invoice::create([
                            'invoice_number'   => $invNumber,
                            'project_id'       => $pRow->project_id,
                            'project_name'     => $pRow->project_name ?: 'Proyek ' . $pRow->project_id,
                            'customer'         => $pRow->vendor ?: 'Umum / Rekanan',
                            'invoice_date'     => now()->subMonths(1)->startOfMonth(),
                            'due_date'         => now()->subMonths(1)->endOfMonth(),
                            'subtotal'         => $subtotal,
                            'tax_ppn_percent'  => 11.00,
                            'tax_ppn_amount'   => $ppn,
                            'total_after_tax'  => $amount,
                            'invoice_amount'   => $amount,
                            'payment_amount'   => $isPaid ? $amount : 0,
                            'payment_status'   => $isPaid ? 'paid' : 'unpaid',
                            'notes'            => 'Auto-sinkronisasi dari data realisasi pengadaan',
                        ]);

                        $stats['invoices_created']++;
                    }
                }
            }
        });

        return $stats;
    }
}

<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\InvoiceRealisasiSyncService;

class SyncInvoiceRealisasiCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'sync:invoice-realisasi {--populate : Buat entitas Invoice jika project belum memiliki invoice di modul pengadaan}';

    /**
     * The console command description.
     */
    protected $description = 'Sinkronisasi dua arah status pembayaran antara modul Invoice dan Realisasi Biaya';

    /**
     * Execute the console command.
     */
    public function handle(InvoiceRealisasiSyncService $syncService): int
    {
        $this->info('Memulai rekonsiliasi status Invoice dan Realisasi Biaya...');

        $populate = $this->option('populate');
        $stats = $syncService->reconcileAll($populate);

        $this->info("✓ Realisasi disinkronkan: {$stats['realisasis_synced']} record");
        $this->info("✓ Invoice disinkronkan: {$stats['invoices_synced']} record");
        if ($populate) {
            $this->info("✓ Invoice baru dibuat: {$stats['invoices_created']} record");
        }

        $this->newLine();
        $this->info('Sinkronisasi selesai dengan sukses.');

        return Command::SUCCESS;
    }
}

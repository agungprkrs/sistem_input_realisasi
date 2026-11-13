<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Kontrak;
use App\Models\PurchaseOrder;
use App\Models\Realisasi;
use App\Models\Basto;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class RealisasiProjectViewTest extends TestCase
{
    use DatabaseTransactions;

    public function test_realisasi_page_defaults_to_clean_grouped_projects_view_with_vendors()
    {
        $dmo = User::where('role', 'dmo')->first() ?? User::factory()->create([
            'role' => 'dmo',
            'status' => 'active',
            'username' => 'dmo_test_' . time(),
        ]);

        $projectId = 'PRJ-GROUP-' . time();
        $kontrak = Kontrak::create([
            'project_id' => $projectId,
            'project_name' => 'Proyek Pengelompokan Bersih',
            'service_manager' => 'GILANG',
            'project_client' => 'PT PGN Subholding',
            'project_value' => 750000000,
        ]);

        // Rekanan PO
        PurchaseOrder::create([
            'project_id' => $projectId,
            'po_number' => 'PO-GRP-001',
            'vendor_name' => 'PT Rekanan Terdaftar Sejati',
            'po_title' => 'Pengadaan Sparepart Jaringan',
            'po_amount' => 125000000,
            'termin_type' => 'OTC',
            'order_date' => '2026-03-01',
            'status' => 'issued',
        ]);

        // Transaksi Realisasi 1
        Realisasi::create([
            'project_id' => $projectId,
            'project_name' => 'Proyek Pengelompokan Bersih',
            'item_biaya' => 'Biaya Instalasi Kabel',
            'vendor' => 'PT Rekanan Terdaftar Sejati',
            'realisasi_biaya_final' => 50000000,
            'periode' => 'MARET',
            'tahun' => 2026,
            'status' => 'PAID',
            'pic' => 'NOVITA',
        ]);

        // Transaksi Realisasi 2 (proyek sama, membuktikan keluar semua penuh dalam 1 proyek)
        Realisasi::create([
            'project_id' => $projectId,
            'project_name' => 'Proyek Pengelompokan Bersih',
            'item_biaya' => 'Biaya Maintenance Bulanan',
            'vendor' => 'PT Rekanan Terdaftar Sejati',
            'realisasi_biaya_final' => 25000000,
            'periode' => 'APRIL',
            'tahun' => 2026,
            'status' => 'PAID',
            'pic' => 'NOVITA',
        ]);

        // 1. Akses default: Tampilan Per Proyek
        $response = $this->actingAs($dmo)->get(route('realisasi.index'));
        $response->assertStatus(200);
        $response->assertSee('Tampilan Per Proyek');
        $response->assertSee('Buka Semua Proyek');
        $response->assertSee($projectId);
        $response->assertSee('PT Rekanan Terdaftar Sejati');
        $response->assertSee('Biaya Instalasi Kabel');
        $response->assertSee('Biaya Maintenance Bulanan');
        $response->assertSee('2 Trx');

        // 2. Akses flat mode: Semua Transaksi Riil
        $responseFlat = $this->actingAs($dmo)->get(route('realisasi.index', ['view_mode' => 'flat']));
        $responseFlat->assertStatus(200);
        $responseFlat->assertSee('Semua Transaksi Riil');
    }
}

<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Kontrak;
use App\Models\PurchaseOrder;
use App\Models\Realisasi;
use App\Models\Basto;
use App\Models\Prognosa;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class PrognosaQuickDetailTest extends TestCase
{
    use DatabaseTransactions;

    public function test_service_manager_can_view_quick_detail_of_their_project_with_vendors_and_empty_state()
    {
        $sm = User::factory()->create([
            'name' => 'GILANG',
            'role' => 'osm_service_manager',
            'username' => 'gilang_sm_' . time(),
            'status' => 'active',
        ]);

        $otherSm = User::factory()->create([
            'name' => 'BUDI_OTHER',
            'role' => 'osm_service_manager',
            'username' => 'budi_sm_' . time(),
            'status' => 'active',
        ]);

        // Project 1: milik Gilang dengan Vendor PO & BASTO
        $kontrak1 = Kontrak::create([
            'project_id' => 'PRJ-SM-' . time(),
            'project_name' => 'Pengadaan Fasilitas Telekomunikasi',
            'service_manager' => 'GILANG',
            'project_client' => 'PT Client Satu',
            'project_value' => 500000000,
            'contract_number' => 'CTR/2026/001',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);

        $po = PurchaseOrder::create([
            'project_id' => $kontrak1->project_id,
            'po_number' => 'PO-2026-999',
            'vendor_name' => 'PT Mitra Telekomunikasi Utama',
            'po_title' => 'Pengadaan Kabel Fiber & Switch',
            'po_amount' => 150000000,
            'termin_type' => 'MRC',
            'prognosa_periode' => 'MARET',
            'prognosa_tahun' => 2026,
            'order_date' => '2026-03-01',
            'payment_due_date' => '2026-03-31',
            'status' => 'completed',
        ]);

        $basto = Basto::create([
            'project_id' => $kontrak1->project_id,
            'basto_number' => 'BASTO-2026-001',
            'supply_chain' => 'PT Mitra Telekomunikasi Utama',
            'cost_value' => 150000000,
            'qc_status' => 'verified',
            'qc_verification_code' => 'QC-PASSED-999',
            'status' => 'approved',
            'submitted_at' => now(),
        ]);

        // Project 2: milik Gilang TANPA vendor (seperti LAT-001 yang belum diinput pengadaan)
        $kontrakEmpty = Kontrak::create([
            'project_id' => 'LAT-EMPTY-' . time(),
            'project_name' => 'Proyek Uji Coba LAT Kosong',
            'service_manager' => 'GILANG',
            'project_client' => 'PT PGN Subholding',
            'project_value' => 100000000,
            'contract_number' => 'CTR/LAT/001',
        ]);

        // Project 3: milik Budi
        $kontrakOther = Kontrak::create([
            'project_id' => 'PRJ-OTHER-' . time(),
            'project_name' => 'Proyek Milik Budi',
            'service_manager' => 'BUDI_OTHER',
            'project_value' => 200000000,
        ]);

        // 1. SM Gilang bisa melihat quick-detail proyek miliknya yang ada vendor
        $response = $this->actingAs($sm)->get(route('prognosa.quick-detail', $kontrak1->project_id) . '?tahun=2026');
        $response->assertStatus(200);
        $response->assertSee('PT Mitra Telekomunikasi Utama');
        $response->assertSee('PO-2026-999');
        $response->assertSee('MRC');
        $response->assertSee('QC-PASSED-999');
        $response->assertSee('150.000.000');

        // 2. SM Gilang melihat LAT-EMPTY (tanpa vendor) -> tampil empty state bersih, tidak dipaksakan data dummy
        $responseEmpty = $this->actingAs($sm)->get(route('prognosa.quick-detail', $kontrakEmpty->project_id) . '?tahun=2026');
        $responseEmpty->assertStatus(200);
        $responseEmpty->assertSee('Belum Ada Rekanan Vendor / PO Pengadaan Terdaftar');
        $responseEmpty->assertDontSee('PT Mitra Telekomunikasi Utama');

        // 3. SM Gilang mengakses proyek milik Budi -> 403 Forbidden
        $responseDenied = $this->actingAs($sm)->get(route('prognosa.quick-detail', $kontrakOther->project_id) . '?tahun=2026');
        $responseDenied->assertStatus(403);
    }

    public function test_quality_control_qc_can_view_any_service_manager_project()
    {
        $qcUser = User::factory()->create([
            'name' => 'QC SUPERVISOR',
            'role' => 'osm_qc',
            'username' => 'qc_user_' . time(),
            'status' => 'active',
        ]);

        $kontrak = Kontrak::create([
            'project_id' => 'PRJ-QC-' . time(),
            'project_name' => 'Proyek Khusus Pengawasan QC',
            'service_manager' => 'EXTERNAL_SM',
            'project_value' => 750000000,
        ]);

        // QC memiliki hak supervisi seluruh SM sehingga dapat membuka quick detail proyek mana saja
        $response = $this->actingAs($qcUser)->get(route('prognosa.quick-detail', $kontrak->project_id) . '?tahun=2026');
        $response->assertStatus(200);
        $response->assertSee('QC Supervised');
        $response->assertSee($kontrak->project_id);
    }
}

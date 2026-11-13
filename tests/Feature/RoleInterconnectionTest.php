<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Kontrak;
use App\Models\PurchaseOrder;
use App\Models\Prognosa;
use App\Models\Realisasi;
use App\Models\Basto;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;

class RoleInterconnectionTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Test alur lengkap end-to-end yang menghubungkan role per role:
     * DMO -> Procurement -> DMO Realisasi -> DMO BASTO -> Service Manager Approval -> QC Inspection -> Admin Monitoring -> Invoice Payment
     */
    public function test_complete_end_to_end_role_interconnection_workflow()
    {
        Storage::fake('public');

        // 1. Siapkan aktor dari masing-masing role
        $dmo = User::where('role', 'dmo')->first();
        $procurement = User::where('role', 'procurement')->first();
        $sm = User::where('role', 'osm_service_manager')->where('name', 'like', '%GILANG%')->first()
            ?? User::where('role', 'osm_service_manager')->first();
        $qc = User::where('role', 'osm_qc')->first();
        $admin = User::where('role', 'admin')->first();

        $this->assertNotNull($dmo, 'Role DMO harus ada');
        $this->assertNotNull($procurement, 'Role Procurement harus ada');
        $this->assertNotNull($sm, 'Role Service Manager harus ada');
        $this->assertNotNull($qc, 'Role QC harus ada');
        $this->assertNotNull($admin, 'Role Admin harus ada');

        $projectId = 'PROJ-E2E-' . time();
        $projectName = 'Proyek Terkoneksi End-to-End Multi Role';

        // ── STEP 1: DMO Menginisiasi Proyek & Kontrak ──
        $responseStep1 = $this->actingAs($dmo)->post(route('admin.master-data.projects.store'), [
            'project_id'       => $projectId,
            'project_name'     => $projectName,
            'project_value'    => '1.000.000.000',
            'costbased'        => '800.000.000',
            'service_manager'  => $sm->name,
            'tahun'            => 2026,
            'tahun_selesai'    => 2026,
            'start_date'       => '2026-01-01',
            'end_date'         => '2026-12-31',
            'contract_number'  => 'SPK-E2E-2026-001',
        ]);
        $responseStep1->assertRedirect();
        $kontrak = Kontrak::where('project_id', $projectId)->first();
        $this->assertNotNull($kontrak, 'Proyek berhasil dibuat oleh DMO');

        // Service Manager dapat melihat proyek ini di portofolionya
        $responseSmView = $this->actingAs($sm)->get(route('sm.executive-summary'));
        $responseSmView->assertStatus(200);

        // ── STEP 2: Procurement Menerbitkan PO Pengadaan untuk Proyek ──
        $poNumber = 'PO-E2E-' . time();
        $vendorName = 'PT REKANAN ELEKTRONIKA UTAMA';
        $responseStep2 = $this->actingAs($procurement)->post(route('procurement.orders.store'), [
            'project_id'       => $projectId,
            'vendor_name'      => $vendorName,
            'po_number'        => $poNumber,
            'po_title'         => 'Pengadaan Perangkat Router & Switch Core',
            'po_amount'        => 250000000,
            'order_date'       => '2026-03-01',
            'termin_type'      => 'OTC',
            'prognosa_periode' => 'OKTOBER',
            'prognosa_tahun'   => 2026,
        ]);
        $responseStep2->assertSessionHas('success');

        // Otomatis tersinkronisasi ke Prognosa untuk Service Manager
        $prognosa = Prognosa::where('project_id', $projectId)
            ->where('periode', 'OKTOBER')
            ->where('tahun_original', 2026)
            ->first();
        $this->assertNotNull($prognosa, 'PO procurement otomatis membuat prognosa untuk Service Manager');

        // ── STEP 3: DMO Menginput Realisasi Berbasis PO Pengadaan Tersebut ──
        $responseStep3 = $this->actingAs($dmo)->post(route('realisasi.store'), [
            'project_id'               => $projectId,
            'project_name'             => $projectName,
            'service_manager'          => $sm->name,
            'item_biaya'               => 'OTC',
            'vendor'                   => $vendorName,
            'pic'                      => 'DMO STAFF',
            'periode'                  => 'OKTOBER',
            'tahun'                    => 2026,
            'currency'                 => 'IDR',
            'realisasi_biaya_original' => 250000000,
            'realisasi_biaya_idr'      => 250000000,
            'realisasi_biaya_final'    => 250000000,
            'status'                   => 'UNPAID',
        ]);
        $responseStep3->assertRedirect(route('realisasi.index'));

        $realisasi = Realisasi::where('project_id', $projectId)->first();
        $this->assertNotNull($realisasi, 'Realisasi berhasil dicatat oleh DMO');

        // ── STEP 4: DMO Mengajukan BASTO dengan Rekanan & Lampiran Multi-Berkas ──
        $fileDoc = UploadedFile::fake()->create('bast_operasional.docx', 400, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $filePdf = UploadedFile::fake()->create('laporan_uji_terima.pdf', 800, 'application/pdf');

        $responseStep4 = $this->actingAs($dmo)->post(route('basto.store'), [
            'project_id'       => $projectId,
            'project_name'     => $projectName,
            'sm_user_id'       => $sm->id,
            'cost_no'          => $poNumber,
            'supply_chain'     => $vendorName,
            'cost_value'       => '', // Biarkan kosong sesuai instruksi user
            'cost_based'       => 250000000,
            'cost_date_start'  => '2026-03-01',
            'cost_date_end'    => '2026-03-31',
            'notes'            => 'Pekerjaan pengadaan perangkat telah selesai 100% dan terpasang di rak data center.',
            'attachments'      => [$filePdf, $fileDoc],
        ]);
        $responseStep4->assertRedirect();

        $basto = Basto::where('project_id', $projectId)->first();
        $this->assertNotNull($basto, 'BASTO berhasil dibuat oleh DMO');
        $this->assertEquals('submitted', $basto->status);
        $this->assertCount(2, $basto->all_attachments, 'Lampiran multi-format berhasil tersimpan');

        // ── STEP 5: Quality Control (QC) Melakukan Inspeksi & Verifikasi Berkas (QC Gatekeeper) ──
        $responseStep5 = $this->actingAs($qc)->patch(route('basto.qc-verify', $basto->id), [
            'qc_status' => 'verified',
            'qc_notes'  => 'Berkas lampiran PDF dan Word lengkap, spesifikasi fisik sesuai standar QC.',
            'checklist' => [
                'dokumen_lengkap' => '1',
                'tanda_tangan'    => '1',
                'spesifikasi'     => '1',
                'berita_acara'    => '1',
            ],
        ]);
        $responseStep5->assertRedirect();

        $basto->refresh();
        $this->assertEquals('verified', $basto->qc_status, 'BASTO berhasil diverifikasi oleh Tim QC');

        // ── STEP 6: Service Manager Mereview & Meng-Approve BASTO (Setelah Lolos QC) ──
        $responseStep6 = $this->actingAs($sm)->patch(route('basto.approve', $basto->id));
        $responseStep6->assertRedirect();

        $basto->refresh();
        $this->assertEquals('approved', $basto->status, 'BASTO berhasil disetujui oleh Service Manager setelah lolos QC');

        // ── STEP 7: Administrator Memonitor Portofolio (Hanya Monitoring) ──
        // Admin tidak dapat membuat BASTO (403)
        $this->actingAs($admin)->get(route('basto.create'))->assertStatus(403);
        // Namun Admin dapat memonitoring BASTO yang telah disetujui
        $responseStep7 = $this->actingAs($admin)->get(route('basto.show', $basto->id));
        $responseStep7->assertStatus(200);
        $responseStep7->assertSee($basto->basto_number);
        $responseStep7->assertSee('QC PASSED');

        // ── STEP 8: Procurement & Admin Mencatat Invoice Vendor & Melakukan Pembayaran ──
        $invNumber = 'INV-E2E-' . time();
        $responseStep8a = $this->actingAs($procurement)->post(route('invoice.store'), [
            'invoice_number' => $invNumber,
            'project_id'     => $projectId,
            'customer'       => $vendorName,
            'invoice_date'   => '2026-03-25',
            'due_date'       => '2026-04-25',
            'subtotal'       => 250000000,
            'invoice_amount' => 250000000,
            'notes'          => 'Tagihan pengadaan router switch core',
        ]);
        $responseStep8a->assertSessionHasNoErrors();

        $invoice = Invoice::where('invoice_number', $invNumber)->first();
        $this->assertNotNull($invoice, 'Invoice vendor berhasil dicatat');

        // Pembayaran invoice melunasi dan mengupdate status realisasi otomatis menjadi PAID
        $this->actingAs($admin)->post(route('invoice.payment.store', $invoice->id), [
            'payment_date'      => '2026-04-10',
            'payment_amount'    => $invoice->invoice_amount,
            'payment_reference' => 'TRF-PAY-' . time(),
        ]);

        $realisasi->refresh();
        $this->assertEquals('PAID', $realisasi->status, 'Realisasi otomatis tersinkronisasi menjadi PAID setelah pelunasan invoice');
    }
}

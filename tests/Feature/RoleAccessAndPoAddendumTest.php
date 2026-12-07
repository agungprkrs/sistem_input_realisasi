<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Kontrak;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderAddendum;
use App\Models\Prognosa;
use App\Models\Realisasi;
use App\Models\Basto;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class RoleAccessAndPoAddendumTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function getOrCreateUser(string $role, string $username): User
    {
        return User::firstOrCreate(
            ['username' => $username],
            [
                'name'     => strtoupper($role) . ' Test User',
                'email'    => "{$username}@test.com",
                'password' => bcrypt('password'),
                'role'     => $role,
                'status'   => 'active',
            ]
        );
    }

    private function createSampleProject(): Kontrak
    {
        return Kontrak::create([
            'project_id'    => 'TEST-RBAC-' . uniqid(),
            'project_name'  => 'Proyek Uji Coba RBAC & Amandemen',
            'project_value' => 500000000,
            'tahun'         => 2026,
            'start_date'    => '2026-01-01',
            'end_date'      => '2026-12-31',
        ]);
    }

    /**
     * Test 1: DMO can input Kontrak, PO, Amandemen Kontrak, Amandemen PO, Realisasi, and BASTO.
     */
    public function test_dmo_has_full_operational_input_access()
    {
        $dmo = $this->getOrCreateUser('dmo', 'dmo_test_user');
        $this->actingAs($dmo);

        $project = $this->createSampleProject();

        // 1. Can store PO
        $poResponse = $this->post(route('procurement.orders.store'), [
            'project_id'        => $project->project_id,
            'po_number'         => 'PO-DMO-' . uniqid(),
            'vendor_name'       => 'PT Vendor DMO',
            'po_title'          => 'Pengadaan Server DMO',
            'po_amount'         => 100000000,
            'order_date'        => '2026-02-01',
            'termin_type'       => 'OTC',
            'prognosa_periode'  => 'FEBRUARI',
            'prognosa_tahun'    => 2026,
        ]);
        $poResponse->assertRedirect(route('procurement.orders'));

        $po = PurchaseOrder::where('project_id', $project->project_id)->first();
        $this->assertNotNull($po);

        // 2. Can store PO Addendum
        $pdf = UploadedFile::fake()->create('addendum_dmo.pdf', 100, 'application/pdf');
        $poAmdResponse = $this->post(route('procurement.orders.addendum.store', $po->id), [
            'addendum_number'   => 'AMD-PO-DMO-' . uniqid(),
            'jenis_addendum'    => 'nilai_nominal',
            'nominal_baru'      => 120000000,
            'effective_date'    => '2026-02-15',
            'file_surat_pdf'    => $pdf,
            'keterangan_alasan' => 'Penambahan modul hardware server',
        ]);
        $poAmdResponse->assertRedirect(route('procurement.orders'));
        $po->refresh();
        $this->assertEquals(120000000, (float) $po->po_amount);

        // 3. Can store Kontrak Addendum
        $pdfKontrak = UploadedFile::fake()->create('addendum_kontrak.pdf', 100, 'application/pdf');
        $kontrakAmdResponse = $this->post(route('admin.master-data.projects.addendum.store', $project->project_id), [
            'addendum_number'      => 'AMD-CTR-DMO-' . uniqid(),
            'jenis_addendum'       => 'nilai_pagu',
            'nominal_perubahan'    => 50000000,
            'effective_date'       => '2026-03-01',
            'file_surat_pdf'       => $pdfKontrak,
            'keterangan_alasan'    => 'Penambahan lingkup pekerjaan',
        ]);
        $kontrakAmdResponse->assertRedirect(route('admin.master-data.index', ['tab' => 'projects']));

        // 4. Can store Realisasi
        $realisasiResponse = $this->post(route('realisasi.store'), [
            'project_id'            => $project->project_id,
            'project_name'          => $project->project_name,
            'item_biaya'            => 'Belanja Server',
            'vendor'                => 'PT Vendor DMO',
            'periode'               => 'FEBRUARI',
            'tahun'                 => 2026,
            'realisasi_biaya_final' => 50000000,
            'mata_uang'             => 'IDR',
            'status'                => 'PROSES',
            'sifat'                 => 'ONE-TIME',
            'satuan_kerja'          => 'DMO',
            'pic'                   => 'DMO Test User',
        ]);
        $realisasiResponse->assertRedirect(route('realisasi.index'));

        // 5. Can store BASTO
        $sm = $this->getOrCreateUser('osm_service_manager', 'sm_for_basto_test');
        $pdfBasto = UploadedFile::fake()->create('basto_dmo.pdf', 100, 'application/pdf');
        $bastoResponse = $this->post(route('basto.store'), [
            'project_id'            => $project->project_id,
            'project_name'          => $project->project_name,
            'basto_number'          => 'BASTO-DMO-' . uniqid(),
            'basto_date'            => '2026-02-20',
            'sm_user_id'            => $sm->id,
            'total_amount'          => 50000000,
            'file_attachment'       => $pdfBasto,
            'keterangan'            => 'Pekerjaan server selesai 100%',
        ]);
        $bastoResponse->assertStatus(302);
    }

    /**
     * Test 2: Admin can input Realisasi and Invoice, but CANNOT store PO or BASTO.
     */
    public function test_admin_can_input_realisasi_and_invoice_but_cannot_store_po_or_basto()
    {
        $admin = $this->getOrCreateUser('admin', 'admin_test_user');
        $this->actingAs($admin);

        $project = $this->createSampleProject();

        // 1. Admin can store Realisasi
        $realisasiResponse = $this->post(route('realisasi.store'), [
            'project_id'            => $project->project_id,
            'project_name'          => $project->project_name,
            'item_biaya'            => 'Operasional Admin',
            'vendor'                => 'PT Admin Vendor',
            'periode'               => 'MARET',
            'tahun'                 => 2026,
            'realisasi_biaya_final' => 15000000,
            'mata_uang'             => 'IDR',
            'status'                => 'PROSES',
            'sifat'                 => 'ONE-TIME',
            'satuan_kerja'          => 'ADMIN',
            'pic'                   => 'Admin User',
        ]);
        $realisasiResponse->assertRedirect(route('realisasi.index'));

        // 2. Admin can store Invoice
        $pdfInv = UploadedFile::fake()->create('invoice_admin.pdf', 100, 'application/pdf');
        $invoiceResponse = $this->post(route('invoice.store'), [
            'project_id'     => $project->project_id,
            'invoice_number' => 'INV-ADM-' . uniqid(),
            'customer'       => 'PT Admin Vendor',
            'invoice_amount' => 15000000,
            'invoice_date'   => '2026-03-05',
            'due_date'       => '2026-04-05',
            'file_attachment'=> $pdfInv,
        ]);
        $invoiceResponse->assertRedirect(route('invoice.index'));

        // 3. Admin CANNOT store PO (Forbidden 403)
        $poResponse = $this->post(route('procurement.orders.store'), [
            'project_id'        => $project->project_id,
            'po_number'         => 'PO-ADM-' . uniqid(),
            'vendor_name'       => 'PT Vendor Forbidden',
            'po_title'          => 'Pengadaan Admin',
            'po_amount'         => 50000000,
            'order_date'        => '2026-03-01',
        ]);
        $poResponse->assertStatus(403);

        // 4. Admin CANNOT store BASTO (Forbidden 403)
        $bastoResponse = $this->post(route('basto.store'), [
            'project_id'   => $project->project_id,
            'project_name' => $project->project_name,
            'basto_number' => 'BASTO-ADM-' . uniqid(),
        ]);
        $bastoResponse->assertStatus(403);
    }

    /**
     * Test 3: Procurement can input PO and Amandemen PO, but CANNOT store invoice.
     */
    public function test_procurement_can_input_po_and_po_addendum_but_cannot_store_invoice()
    {
        $proc = $this->getOrCreateUser('procurement', 'proc_test_user');
        $this->actingAs($proc);

        $project = $this->createSampleProject();

        // 1. Can store PO
        $poResponse = $this->post(route('procurement.orders.store'), [
            'project_id'        => $project->project_id,
            'po_number'         => 'PO-PROC-' . uniqid(),
            'vendor_name'       => 'PT Vendor Procurement',
            'po_title'          => 'Pengadaan Switch Jaringan',
            'po_amount'         => 80000000,
            'order_date'        => '2026-04-01',
            'termin_type'       => 'OTC',
            'prognosa_periode'  => 'APRIL',
            'prognosa_tahun'    => 2026,
        ]);
        $poResponse->assertRedirect(route('procurement.orders'));

        $po = PurchaseOrder::where('project_id', $project->project_id)->first();
        $this->assertNotNull($po);

        // 2. Can store PO Addendum
        $poAmdResponse = $this->post(route('procurement.orders.addendum.store', $po->id), [
            'addendum_number'   => 'AMD-PO-PROC-' . uniqid(),
            'jenis_addendum'    => 'nilai_nominal',
            'nominal_baru'      => 95000000,
            'effective_date'    => '2026-04-10',
            'keterangan_alasan' => 'Penambahan unit SFP module',
        ]);
        $poAmdResponse->assertRedirect(route('procurement.orders'));
        $po->refresh();
        $this->assertEquals(95000000, (float) $po->po_amount);

        // 3. Procurement CANNOT store Invoice (Forbidden 403)
        $invoiceResponse = $this->post(route('invoice.store'), [
            'project_id'     => $project->project_id,
            'invoice_number' => 'INV-PROC-' . uniqid(),
            'amount'         => 95000000,
        ]);
        $invoiceResponse->assertStatus(403);
    }

    /**
     * Test 4: QC can input PO, Amandemen Kontrak, Amandemen PO, Realisasi, and BASTO.
     */
    public function test_qc_can_input_po_contract_addendum_po_addendum_realisasi_and_basto()
    {
        $qc = $this->getOrCreateUser('osm_qc', 'qc_test_user');
        $this->actingAs($qc);

        $project = $this->createSampleProject();

        // 1. QC can store PO
        $poResponse = $this->post(route('procurement.orders.store'), [
            'project_id'        => $project->project_id,
            'po_number'         => 'PO-QC-' . uniqid(),
            'vendor_name'       => 'PT Vendor QC',
            'po_title'          => 'Pengadaan Perangkat QC',
            'po_amount'         => 60000000,
            'order_date'        => '2026-05-01',
            'termin_type'       => 'OTC',
            'prognosa_periode'  => 'MEI',
            'prognosa_tahun'    => 2026,
        ]);
        $poResponse->assertRedirect(route('procurement.orders'));

        $po = PurchaseOrder::where('project_id', $project->project_id)->first();
        $this->assertNotNull($po);

        // 2. QC can store PO Addendum
        $poAmdResponse = $this->post(route('procurement.orders.addendum.store', $po->id), [
            'addendum_number'   => 'AMD-PO-QC-' . uniqid(),
            'jenis_addendum'    => 'nilai_nominal',
            'nominal_baru'      => 65000000,
            'effective_date'    => '2026-05-15',
            'keterangan_alasan' => 'Penyesuaian spesifikasi hasil uji QC',
        ]);
        $poAmdResponse->assertRedirect(route('procurement.orders'));

        // 3. QC can store Contract Addendum
        $pdfKontrak = UploadedFile::fake()->create('addendum_qc.pdf', 100, 'application/pdf');
        $kontrakAmdResponse = $this->post(route('admin.master-data.projects.addendum.store', $project->project_id), [
            'addendum_number'      => 'AMD-CTR-QC-' . uniqid(),
            'jenis_addendum'       => 'nilai_pagu',
            'nominal_perubahan'    => 20000000,
            'effective_date'       => '2026-05-20',
            'file_surat_pdf'       => $pdfKontrak,
            'keterangan_alasan'    => 'Penambahan pagu pekerjaan perbaikan kualitas',
        ]);
        $kontrakAmdResponse->assertRedirect(route('admin.master-data.index', ['tab' => 'projects']));

        // 4. QC can store Realisasi
        $realisasiResponse = $this->post(route('realisasi.store'), [
            'project_id'            => $project->project_id,
            'project_name'          => $project->project_name,
            'item_biaya'            => 'Inspeksi & Alat QC',
            'vendor'                => 'PT Vendor QC',
            'periode'               => 'MEI',
            'tahun'                 => 2026,
            'realisasi_biaya_final' => 30000000,
            'mata_uang'             => 'IDR',
            'status'                => 'PROSES',
            'sifat'                 => 'ONE-TIME',
            'satuan_kerja'          => 'QC',
            'pic'                   => 'QC Test User',
        ]);
        $realisasiResponse->assertRedirect(route('realisasi.index'));

        // 5. QC can access create form and store BASTO
        $createFormResponse = $this->get(route('basto.create'));
        $createFormResponse->assertStatus(200);

        $sm = $this->getOrCreateUser('osm_service_manager', 'sm_for_qc_basto');
        $pdfBasto = UploadedFile::fake()->create('basto_qc.pdf', 100, 'application/pdf');
        $bastoResponse = $this->post(route('basto.store'), [
            'project_id'            => $project->project_id,
            'project_name'          => $project->project_name,
            'basto_number'          => 'BASTO-QC-' . uniqid(),
            'basto_date'            => '2026-05-25',
            'sm_user_id'            => $sm->id,
            'total_amount'          => 30000000,
            'file_attachment'       => $pdfBasto,
            'keterangan'            => 'BASTO hasil inspeksi lapangan QC',
        ]);
        $bastoResponse->assertStatus(302);
    }

    /**
     * Test 5: Service Manager (SM) can input PO, Amandemen Kontrak, Amandemen PO, and Realisasi.
     */
    public function test_sm_can_input_po_contract_addendum_po_addendum_and_realisasi_but_cannot_store_basto()
    {
        $sm = $this->getOrCreateUser('osm_service_manager', 'sm_test_user');
        $this->actingAs($sm);

        $project = $this->createSampleProject();

        // 1. SM can store PO
        $poResponse = $this->post(route('procurement.orders.store'), [
            'project_id'        => $project->project_id,
            'po_number'         => 'PO-SM-' . uniqid(),
            'vendor_name'       => 'PT Vendor SM',
            'po_title'          => 'Pengadaan Layanan Managed Service',
            'po_amount'         => 70000000,
            'order_date'        => '2026-06-01',
            'termin_type'       => 'OTC',
            'prognosa_periode'  => 'JUNI',
            'prognosa_tahun'    => 2026,
        ]);
        $poResponse->assertRedirect(route('procurement.orders'));

        $po = PurchaseOrder::where('project_id', $project->project_id)->first();
        $this->assertNotNull($po);

        // 2. SM can store PO Addendum
        $poAmdResponse = $this->post(route('procurement.orders.addendum.store', $po->id), [
            'addendum_number'   => 'AMD-PO-SM-' . uniqid(),
            'jenis_addendum'    => 'nilai_nominal',
            'nominal_baru'      => 85000000,
            'effective_date'    => '2026-06-15',
            'keterangan_alasan' => 'Perpanjangan SLA layanan managed service',
        ]);
        $poAmdResponse->assertRedirect(route('procurement.orders'));

        // 3. SM can access projects tab and see Addendum modal
        $pageResponse = $this->get(route('admin.master-data.index', ['tab' => 'projects']));
        $pageResponse->assertStatus(200);
        $pageResponse->assertSee('modalCreateAddendum');

        // 3b. SM can store Contract Addendum
        $pdfKontrak = UploadedFile::fake()->create('addendum_sm.pdf', 100, 'application/pdf');
        $kontrakAmdResponse = $this->post(route('admin.master-data.projects.addendum.store', $project->project_id), [
            'addendum_number'      => 'AMD-CTR-SM-' . uniqid(),
            'jenis_addendum'       => 'nilai_pagu',
            'nominal_perubahan'    => 35000000,
            'effective_date'       => '2026-06-20',
            'file_surat_pdf'       => $pdfKontrak,
            'keterangan_alasan'    => 'Revisi pagu managed service oleh SM',
        ]);
        $kontrakAmdResponse->assertRedirect(route('admin.master-data.index', ['tab' => 'projects']));

        // 4. SM can store Realisasi
        $realisasiResponse = $this->post(route('realisasi.store'), [
            'project_id'            => $project->project_id,
            'project_name'          => $project->project_name,
            'item_biaya'            => 'Biaya Managed Service SM',
            'vendor'                => 'PT Vendor SM',
            'periode'               => 'JUNI',
            'tahun'                 => 2026,
            'realisasi_biaya_final' => 35000000,
            'mata_uang'             => 'IDR',
            'status'                => 'PROSES',
            'sifat'                 => 'ONE-TIME',
            'satuan_kerja'          => 'SERVICE_MANAGER',
            'pic'                   => 'SM Test User',
        ]);
        $realisasiResponse->assertRedirect(route('realisasi.index'));

        // 5. SM CANNOT store BASTO (Forbidden 403, SM is approver)
        $bastoResponse = $this->post(route('basto.store'), [
            'project_id'   => $project->project_id,
            'project_name' => $project->project_name,
            'basto_number' => 'BASTO-SM-' . uniqid(),
        ]);
        $bastoResponse->assertStatus(403);
    }

    /**
     * Test 6: Amandemen PO with MRC schedules synchronizes to prognosa table properly.
     */
    public function test_po_addendum_mrc_schedule_synchronizes_to_prognosa()
    {
        $dmo = $this->getOrCreateUser('dmo', 'dmo_mrc_tester');
        $this->actingAs($dmo);

        $project = $this->createSampleProject();

        // 1. Initial MRC PO with 2 schedules (Rp 40jt + Rp 60jt = Rp 100jt)
        $this->post(route('procurement.orders.store'), [
            'project_id'  => $project->project_id,
            'po_number'   => 'PO-MRC-' . uniqid(),
            'vendor_name' => 'PT Fiber Net MRC',
            'po_title'    => 'Sewa Bandwidth Tahunan',
            'po_amount'   => 100000000,
            'order_date'  => '2026-01-10',
            'termin_type' => 'MRC',
            'schedules'   => [
                [
                    'nominal'          => 40000000,
                    'prognosa_periode' => 'FEBRUARI',
                    'prognosa_tahun'   => 2026,
                    'keterangan'       => 'Termin 1 (DP 40%)',
                ],
                [
                    'nominal'          => 60000000,
                    'prognosa_periode' => 'MEI',
                    'prognosa_tahun'   => 2026,
                    'keterangan'       => 'Termin 2 (Pelunasan 60%)',
                ],
            ],
        ]);

        $po = PurchaseOrder::where('project_id', $project->project_id)->first();
        $this->assertNotNull($po);
        $this->assertEquals(2, Prognosa::where('po_id', $po->id)->count());

        // 2. Perform PO Addendum with 3 schedules (Rp 30jt, Rp 40jt, Rp 50jt = Rp 120jt)
        $pdf = UploadedFile::fake()->create('addendum_mrc.pdf', 100, 'application/pdf');
        $addendumResponse = $this->post(route('procurement.orders.addendum.store', $po->id), [
            'addendum_number'   => 'AMD-PO-MRC-' . uniqid(),
            'jenis_addendum'    => 'keduanya',
            'effective_date'    => '2026-02-01',
            'file_surat_pdf'    => $pdf,
            'keterangan_alasan' => 'Restrukturisasi termin pembayaran bandwidth menjadi 3 tahap',
            'schedules'         => [
                [
                    'nominal'          => 30000000,
                    'prognosa_periode' => 'MARET',
                    'prognosa_tahun'   => 2026,
                    'keterangan'       => 'Termin 1 Baru',
                ],
                [
                    'nominal'          => 40000000,
                    'prognosa_periode' => 'JUNI',
                    'prognosa_tahun'   => 2026,
                    'keterangan'       => 'Termin 2 Baru',
                ],
                [
                    'nominal'          => 50000000,
                    'prognosa_periode' => 'SEPTEMBER',
                    'prognosa_tahun'   => 2026,
                    'keterangan'       => 'Termin 3 Baru',
                ],
            ],
        ]);
        $addendumResponse->assertRedirect(route('procurement.orders'));

        // 3. Verify PO amount & schedules updated
        $po->refresh();
        $this->assertEquals(120000000, (float) $po->po_amount);
        $this->assertCount(3, $po->payment_schedules);

        // 4. Verify Addendum record
        $this->assertDatabaseHas('purchase_order_addendums', [
            'purchase_order_id'  => $po->id,
            'nominal_sebelumnya' => 100000000,
            'nominal_baru'       => 120000000,
        ]);

        // 5. Verify Prognosa records synchronized to 3 records
        $prognosas = Prognosa::where('po_id', $po->id)->orderBy('id')->get();
        $this->assertCount(3, $prognosas);
        $this->assertEquals(30000000, (float) $prognosas[0]->prognosa_biaya);
        $this->assertEquals('MARET', $prognosas[0]->periode);
        $this->assertEquals(40000000, (float) $prognosas[1]->prognosa_biaya);
        $this->assertEquals('JUNI', $prognosas[1]->periode);
        $this->assertEquals(50000000, (float) $prognosas[2]->prognosa_biaya);
        $this->assertEquals('SEPTEMBER', $prognosas[2]->periode);
    }

    /**
     * Test 7: When an addendum is created, other roles receive notification in navbar.
     */
    public function test_addendum_updates_generate_notifications_for_other_roles()
    {
        $dmo = $this->getOrCreateUser('dmo', 'dmo_notif_sender');
        $sm = $this->getOrCreateUser('osm_service_manager', 'sm_notif_receiver');

        $project = Kontrak::create([
            'project_id'      => 'NOTIF-PROJ-' . uniqid(),
            'project_name'    => 'Proyek Notifikasi Amandemen',
            'project_value'   => 400000000,
            'service_manager' => $sm->name,
            'tahun'           => 2026,
            'start_date'      => '2026-01-01',
            'end_date'        => '2026-12-31',
        ]);

        // DMO inputs Contract Addendum
        $this->actingAs($dmo);
        $pdf = UploadedFile::fake()->create('addendum_notif.pdf', 100, 'application/pdf');
        $this->post(route('admin.master-data.projects.addendum.store', $project->project_id), [
            'addendum_number'   => 'AMD-NOTIF-' . uniqid(),
            'jenis_addendum'    => 'nilai_pagu',
            'nominal_perubahan' => 50000000,
            'effective_date'    => '2026-07-01',
            'file_surat_pdf'    => $pdf,
            'keterangan_alasan' => 'Uji notifikasi navbar',
        ])->assertRedirect();

        // SM checks navbar, must see notification about DMO's addendum
        $this->actingAs($sm);
        $smResponse = $this->get(route('dashboard'));
        $smResponse->assertStatus(200);
        $smResponse->assertSee("Amandemen Kontrak: {$project->project_id}");
        $smResponse->assertSee($dmo->name);

        // DMO himself does NOT see notification of his own action
        $this->actingAs($dmo);
        $dmoResponse = $this->get(route('dashboard'));
        $dmoResponse->assertStatus(200);
        $dmoResponse->assertDontSee("Amandemen Kontrak: {$project->project_id}");
    }
}

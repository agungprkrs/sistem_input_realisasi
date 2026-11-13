<?php

namespace Tests\Feature;

use App\Models\Kontrak;
use App\Models\Prognosa;
use App\Models\PurchaseOrder;
use App\Models\Realisasi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class OperationalEnhancementsTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Test Feature 1: Admin can quick-update vendor invoice status to PAID in 1-click.
     */
    public function test_admin_can_quick_update_vendor_invoice_status()
    {
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin);

        // Find or create temporary test realisasi within transaction
        $kontrak = Kontrak::first();
        $realisasi = Realisasi::create([
            'project_id' => $kontrak ? $kontrak->project_id : 'PROJ-TEST-OP',
            'project_name' => 'Project Op Test',
            'periode' => 'JANUARI',
            'tahun' => 2026,
            'item_biaya' => 'Vendor Test Invoice',
            'status' => 'UNPAID',
            'realisasi_biaya_final' => 50000000,
        ]);

        $response = $this->post(route('monitoring.invoice-vendor.update-status', $realisasi->id), [
            'status' => 'PAID',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals('PAID', $realisasi->fresh()->status);
    }

    /**
     * Test unauthorized role (e.g. QC) cannot quick-update vendor invoice status.
     */
    public function test_non_admin_cannot_quick_update_vendor_invoice_status()
    {
        $qc = User::where('role', 'osm_qc')->first();
        if ($qc) {
            $this->actingAs($qc);

            $kontrak = Kontrak::first();
            $realisasi = Realisasi::create([
                'project_id' => $kontrak ? $kontrak->project_id : 'PROJ-TEST-OP',
                'project_name' => 'Project Op Test',
                'periode' => 'JANUARI',
                'tahun' => 2026,
                'status' => 'UNPAID',
            ]);

            $response = $this->post(route('monitoring.invoice-vendor.update-status', $realisasi->id), [
                'status' => 'PAID',
            ]);

            $response->assertStatus(403);
            $this->assertEquals('UNPAID', $realisasi->fresh()->status);
        }
    }

    /**
     * Test Feature 4: Early warning for vendor invoice aging > 90 days.
     */
    public function test_vendor_invoice_overdue_90_days_flag_and_filter()
    {
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin);

        $kontrak = Kontrak::first();

        // Invoice from earlier period (> 90 days ago) that is unpaid
        $overdueInvoice = Realisasi::create([
            'project_id' => $kontrak ? $kontrak->project_id : 'PROJ-TEST-OP',
            'project_name' => 'Project Op Test',
            'periode' => 'JANUARI',
            'tahun' => 2026,
            'item_biaya' => 'Vendor Old Invoice',
            'status' => 'UNPAID',
            'realisasi_biaya_final' => 75000000,
        ]);

        // Model attribute calculation
        $this->assertTrue($overdueInvoice->is_overdue_90_days);

        // Filter request
        $response = $this->get(route('monitoring.invoice-vendor', ['risk_aging' => '1']));
        $response->assertStatus(200);
        $response->assertSee('Risiko Hangus');
    }

    /**
     * Test Feature 2: Procurement PO creation with Term of Payment (TOP) auto-projects due date & Prognosa.
     */
    public function test_procurement_po_creation_with_top_and_prognosa_sync()
    {
        $procurement = User::where('role', 'procurement')->first();
        $this->actingAs($procurement);

        $kontrak = Kontrak::first();
        $this->assertNotNull($kontrak, 'Kontrak must exist in database');

        $poDate = Carbon::create(2026, 1, 15);
        $topDays = 120; // 4 months -> due in May 2026 (MEI 2026)

        $response = $this->post(route('procurement.orders.store'), [
            'project_id' => $kontrak->project_id,
            'po_number' => 'PO-TEST-OP-120',
            'po_title' => 'Pengadaan Switch Core Datacenter',
            'vendor_name' => 'PT Mitra Pengadaan Sukses',
            'order_date' => $poDate->toDateString(),
            'po_amount' => 125000000,
            'term_of_payment' => $topDays,
            'description' => 'Pengadaan Perangkat Jaringan',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Check PO record
        $po = PurchaseOrder::where('po_number', 'PO-TEST-OP-120')->first();
        $this->assertNotNull($po);
        $this->assertEquals(120, $po->term_of_payment);
        $this->assertEquals('MEI', $po->prognosa_periode);
        $this->assertEquals(2026, $po->prognosa_tahun);

        // Check auto-created Prognosa record
        $prognosa = Prognosa::where('po_id', $po->id)->first();
        $this->assertNotNull($prognosa);
        $this->assertEquals('MEI', $prognosa->periode);
        $this->assertEquals(2026, $prognosa->tahun_normalized);
        $this->assertEquals(125000000, $prognosa->prognosa_biaya);
        $this->assertEquals('procurement_po', $prognosa->data_source);
        $this->assertFalse((bool) $prognosa->is_overridden);
    }

    /**
     * Test Feature 3: Service Manager can reconcile & override prognosa using PO data.
     */
    public function test_service_manager_can_reconcile_prognosa_with_po()
    {
        $sm = User::where('role', 'osm_service_manager')->first();
        $this->actingAs($sm);

        $kontrak = Kontrak::first();

        // Create PO
        $po = PurchaseOrder::create([
            'project_id' => $kontrak->project_id,
            'po_number' => 'PO-RECON-001',
            'po_title' => 'Pengadaan Kabel Fiber Optik',
            'vendor_name' => 'PT Vendor Reconcile',
            'order_date' => '2026-02-01',
            'po_amount' => 150000000,
            'term_of_payment' => 60,
            'payment_due_date' => '2026-04-02',
            'prognosa_periode' => 'APRIL',
            'prognosa_tahun' => 2026,
            'status' => 'approved',
        ]);

        // Create manual SM prognosa with lower rough estimate
        $prognosa = Prognosa::create([
            'project_id' => $kontrak->project_id,
            'project_name' => $kontrak->project_name,
            'periode' => 'APRIL',
            'tahun_normalized' => 2026,
            'prognosa_biaya' => 80000000, // SM initial rough estimate
            'data_source' => 'sm_manual',
            'po_id' => $po->id,
            'is_overridden' => false,
        ]);

        // SM executes reconcile override
        $response = $this->post(route('prognosa.reconcile', $prognosa->id), [
            'action' => 'use_po',
            'po_id' => $po->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $prognosa->refresh();
        $this->assertTrue((bool) $prognosa->is_overridden);
        $this->assertEquals(150000000, $prognosa->prognosa_biaya);
        $this->assertEquals('procurement_po', $prognosa->data_source);

        // SM can also reset back if needed
        $resetResponse = $this->post(route('prognosa.reconcile', $prognosa->id), [
            'action' => 'reset_sm',
        ]);
        $resetResponse->assertRedirect();
        $prognosa->refresh();
        $this->assertFalse((bool) $prognosa->is_overridden);
        $this->assertEquals('sm_manual', $prognosa->data_source);
    }

    /**
     * Test executive summary displays all projects (consolidated) when no SM is filtered.
     */
    public function test_executive_summary_shows_all_projects_when_not_filtered()
    {
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin);

        $response = $this->get(route('sm.executive-summary'));
        $response->assertStatus(200);
        $response->assertSee('Seluruh Service Manager (Konsolidasi)');
        $response->assertViewHas('projectItems', function ($items) {
            return count($items) === Kontrak::count();
        });
    }

    /**
     * Test executive summary filters by specific SM when parameter is given.
     */
    public function test_executive_summary_filters_by_specific_sm()
    {
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin);

        $response = $this->get(route('sm.executive-summary', ['service_manager' => 'GILANG']));
        $response->assertStatus(200);
        $response->assertSee('GILANG');
        $response->assertViewHas('projectItems', function ($items) {
            $expectedCount = Kontrak::where('service_manager', 'GILANG')->count();

            return count($items) === $expectedCount;
        });
    }

    /**
     * Test prognosa monitoring filters by specific service manager.
     */
    public function test_prognosa_monitoring_filters_by_service_manager()
    {
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin);

        $sm = Kontrak::whereNotNull('service_manager')->where('service_manager', '!=', '')->value('service_manager') ?? 'GILANG';
        $response = $this->get(route('prognosa.index', ['service_manager' => $sm]));
        $response->assertStatus(200);
        $response->assertViewHas('service_manager', $sm);
        $response->assertViewHas('smList');
        $response->assertViewHas('comparisonData');

        $comparisonData = $response->viewData('comparisonData');
        foreach ($comparisonData as $item) {
            if ($item['service_manager'] !== '—') {
                $this->assertEquals($sm, $item['service_manager']);
            }
        }
    }

    /**
     * Test Feature: Procurement can create multiple POs with OTC & MRC in a single submission.
     */
    public function test_procurement_can_create_multiple_pos_with_otc_and_mrc()
    {
        $procurement = User::where('role', 'procurement')->first();
        $this->actingAs($procurement);

        $kontrak = Kontrak::first();
        $this->assertNotNull($kontrak);

        $poNumber1 = 'PO-MULTI-OTC-' . time();
        $poNumber2 = 'PO-MULTI-MRC-' . time();

        $response = $this->post(route('procurement.orders.store'), [
            'project_id' => $kontrak->project_id,
            'items' => [
                [
                    'po_number'        => $poNumber1,
                    'vendor_name'      => 'PT Vendor Hardware OTC',
                    'po_title'         => 'Pengadaan Perangkat Server Baru',
                    'po_amount'        => 85000000,
                    'order_date'       => '2026-03-10',
                    'termin_type'      => 'OTC',
                    'prognosa_periode' => 'MARET',
                    'prognosa_tahun'   => 2026,
                ],
                [
                    'po_number'        => $poNumber2,
                    'vendor_name'      => 'PT Vendor Jasa MRC',
                    'po_title'         => 'Jasa Maintenance Bulanan',
                    'po_amount'        => 15000000,
                    'order_date'       => '2026-04-01',
                    'termin_type'      => 'MRC',
                    'prognosa_periode' => 'APRIL',
                    'prognosa_tahun'   => 2026,
                ],
            ],
        ]);

        $response->assertRedirect(route('procurement.orders'));
        $response->assertSessionHas('success');

        // Verify PO 1 (OTC)
        $po1 = PurchaseOrder::where('po_number', $poNumber1)->first();
        $this->assertNotNull($po1);
        $this->assertEquals('OTC', $po1->termin_type);
        $this->assertEquals(85000000, $po1->po_amount);
        $this->assertEquals('MARET', $po1->prognosa_periode);

        // Verify Prognosa 1
        $prog1 = Prognosa::where('po_id', $po1->id)->first();
        $this->assertNotNull($prog1);
        $this->assertEquals('MARET', $prog1->periode);
        $this->assertEquals(85000000, $prog1->prognosa_biaya);

        // Verify PO 2 (MRC)
        $po2 = PurchaseOrder::where('po_number', $poNumber2)->first();
        $this->assertNotNull($po2);
        $this->assertEquals('MRC', $po2->termin_type);
        $this->assertEquals(15000000, $po2->po_amount);
        $this->assertEquals('APRIL', $po2->prognosa_periode);

        // Verify Prognosa 2
        $prog2 = Prognosa::where('po_id', $po2->id)->first();
        $this->assertNotNull($prog2);
        $this->assertEquals('APRIL', $prog2->periode);
        $this->assertEquals(15000000, $prog2->prognosa_biaya);
    }

    public function test_dmo_can_create_po_and_sync_to_prognosa()
    {
        $dmo = User::where('role', 'dmo')->first();
        $this->actingAs($dmo);

        $kontrak = Kontrak::first();
        $this->assertNotNull($kontrak);

        $poNumber = 'PO-DMO-' . time();

        $response = $this->post(route('procurement.orders.store'), [
            'project_id' => $kontrak->project_id,
            'items' => [
                [
                    'po_number'        => $poNumber,
                    'vendor_name'      => 'PT Vendor Rekanan DMO',
                    'po_title'         => 'Pengadaan Peralatan Jaringan DMO',
                    'po_amount'        => 25000000,
                    'order_date'       => '2026-05-15',
                    'termin_type'      => 'OTC',
                    'prognosa_periode' => 'MEI',
                    'prognosa_tahun'   => 2026,
                ],
            ],
        ]);

        $response->assertRedirect(route('procurement.orders'));
        $response->assertSessionHas('success');

        $po = PurchaseOrder::where('po_number', $poNumber)->first();
        $this->assertNotNull($po);
        $this->assertEquals(25000000, $po->po_amount);
        $this->assertEquals('OTC', $po->termin_type);

        $prog = Prognosa::where('po_id', $po->id)->first();
        $this->assertNotNull($prog);
        $this->assertEquals('MEI', $prog->periode);
        $this->assertEquals(25000000, $prog->prognosa_biaya);
        $this->assertEquals('DMO', $prog->satuan_kerja);
    }

    /**
     * Test Feature: PO creation modal has locked 'Diinput Oleh' field reflecting auth user,
     * and PO list table displays creator role badges (DMO / PROCUREMENT).
     */
    public function test_orders_page_displays_locked_diinput_oleh_and_creator_badge_for_dmo_and_procurement()
    {
        $dmo = User::where('role', 'dmo')->first();
        $this->actingAs($dmo);

        $response = $this->get(route('procurement.orders'));
        $response->assertStatus(200);

        // Assert locked 'Diinput Oleh' input exists in modal
        $response->assertSee('Diinput Oleh');
        $response->assertSee('Terkunci');
        $response->assertSee($dmo->name . ' (DMO)');
        $response->assertSee('readonly', false);
        $response->assertSee('disabled', false);

        // Create PO as DMO
        $kontrak = Kontrak::first();
        $poDmoNumber = 'PO-CREATOR-DMO-' . time();
        $poDmo = PurchaseOrder::create([
            'po_number'          => $poDmoNumber,
            'project_id'         => $kontrak->project_id,
            'project_name'       => $kontrak->project_name,
            'vendor_name'        => 'PT DMO Vendor',
            'po_title'           => 'Pengadaan Peralatan DMO Server',
            'po_amount'          => 12000000,
            'termin_type'        => 'OTC',
            'order_date'         => now()->format('Y-m-d'),
            'created_by_user_id' => $dmo->id,
            'status'             => 'issued',
        ]);

        // Create PO as Procurement
        $procurement = User::where('role', 'procurement')->first();
        $poProcNumber = 'PO-CREATOR-PROC-' . time();
        $poProc = PurchaseOrder::create([
            'po_number'          => $poProcNumber,
            'project_id'         => $kontrak->project_id,
            'project_name'       => $kontrak->project_name,
            'vendor_name'        => 'PT Procurement Vendor',
            'po_title'           => 'Pengadaan Lisensi Software',
            'po_amount'          => 35000000,
            'termin_type'        => 'MRC',
            'order_date'         => now()->format('Y-m-d'),
            'created_by_user_id' => $procurement->id,
            'status'             => 'issued',
        ]);

        // Reload orders page
        $response = $this->get(route('procurement.orders'));
        $response->assertStatus(200);
        $response->assertSee($poDmoNumber);
        $response->assertSee($poProcNumber);
        $response->assertSee('DMO');
        $response->assertSee('PROCUREMENT');
        $response->assertSee($dmo->name);
        $response->assertSee($procurement->name);
    }

    /**
     * Test Feature: Realisasi create form pulls projects, SM, Pengadaan (OTC/MRC),
     * and saves transaction directly with periode into database.
     */
    public function test_realisasi_create_page_pulls_project_data_and_po_with_periode_saved()
    {
        $dmo = User::where('role', 'dmo')->first();
        $this->actingAs($dmo);

        $kontrak = Kontrak::first();
        $this->assertNotNull($kontrak);

        // Clear existing POs for this project to ensure clean state
        PurchaseOrder::where('project_id', $kontrak->project_id)->delete();

        // Create POs for this project (2 OTC, 1 MRC with different vendors)
        $poOtc1 = PurchaseOrder::create([
            'po_number'          => 'PO-TEST-OTC1-' . time(),
            'project_id'         => $kontrak->project_id,
            'project_name'       => $kontrak->project_name,
            'vendor_name'        => 'PT VENDOR OTC SATU',
            'po_title'           => 'Pengadaan Perangkat Keras',
            'po_amount'          => 20000000,
            'termin_type'        => 'OTC',
            'prognosa_periode'   => 'MEI',
            'prognosa_tahun'     => 2026,
            'order_date'         => '2026-05-01',
            'created_by_user_id' => $dmo->id,
            'status'             => 'issued',
        ]);

        $poOtc2 = PurchaseOrder::create([
            'po_number'          => 'PO-TEST-OTC2-' . time(),
            'project_id'         => $kontrak->project_id,
            'project_name'       => $kontrak->project_name,
            'vendor_name'        => 'PT VENDOR OTC DUA',
            'po_title'           => 'Pengadaan Kabel Jaringan',
            'po_amount'          => 15000000,
            'termin_type'        => 'OTC',
            'prognosa_periode'   => 'JUNI',
            'prognosa_tahun'     => 2026,
            'order_date'         => '2026-06-01',
            'created_by_user_id' => $dmo->id,
            'status'             => 'issued',
        ]);

        $poMrc = PurchaseOrder::create([
            'po_number'          => 'PO-TEST-MRC-' . time(),
            'project_id'         => $kontrak->project_id,
            'project_name'       => $kontrak->project_name,
            'vendor_name'        => 'PT VENDOR MRC TIGA',
            'po_title'           => 'Sewa Internet Dedicated',
            'po_amount'          => 10000000,
            'termin_type'        => 'MRC',
            'prognosa_periode'   => 'JULI',
            'prognosa_tahun'     => 2026,
            'order_date'         => '2026-07-01',
            'created_by_user_id' => $dmo->id,
            'status'             => 'issued',
        ]);

        // Access Realisasi Create Page
        $response = $this->get(route('realisasi.create'));
        $response->assertStatus(200);
        $response->assertViewHas('kontrakMap');

        $kontrakMap = $response->viewData('kontrakMap');
        $this->assertArrayHasKey($kontrak->project_id, $kontrakMap);

        $projectInfo = $kontrakMap[$kontrak->project_id];
        $this->assertContains('OTC', $projectInfo['termin_types']);
        $this->assertContains('MRC', $projectInfo['termin_types']);
        $this->assertContains('PT VENDOR OTC SATU', $projectInfo['vendors']);
        $this->assertContains('PT VENDOR OTC DUA', $projectInfo['vendors']);
        $this->assertContains('PT VENDOR MRC TIGA', $projectInfo['vendors']);

        // Vendors for OTC should have 2 vendors
        $this->assertCount(2, $projectInfo['vendors_by_termin']['OTC']);
        $this->assertContains('PT VENDOR OTC SATU', $projectInfo['vendors_by_termin']['OTC']);
        $this->assertContains('PT VENDOR OTC DUA', $projectInfo['vendors_by_termin']['OTC']);

        // Vendors for MRC should have 1 vendor
        $this->assertCount(1, $projectInfo['vendors_by_termin']['MRC']);
        $this->assertContains('PT VENDOR MRC TIGA', $projectInfo['vendors_by_termin']['MRC']);

        // Submit realisasi using OTC and vendor
        $submitResponse = $this->post(route('realisasi.store'), [
            'project_id'               => $kontrak->project_id,
            'project_name'             => $kontrak->project_name,
            'item_biaya'               => 'OTC',
            'vendor'                   => 'PT VENDOR OTC SATU',
            'periode'                  => 'OKTOBER',
            'tahun'                    => 2026,
            'currency'                 => 'IDR',
            'realisasi_biaya_original' => 20000000,
            'realisasi_biaya_final'    => 20000000,
            'status'                   => 'PAID',
        ]);

        $submitResponse->assertRedirect(route('realisasi.index'));
        $submitResponse->assertSessionHas('success');

        // Verify in database: periode is directly saved into realisasi table!
        $saved = Realisasi::where('project_id', $kontrak->project_id)
            ->where('item_biaya', 'OTC')
            ->where('vendor', 'PT VENDOR OTC SATU')
            ->where('periode', 'OKTOBER')
            ->first();

        $this->assertNotNull($saved);
        $this->assertEquals('OKTOBER', $saved->periode);
        $this->assertEquals(2026, $saved->tahun);
        $this->assertEquals('DMO', $saved->satuan_kerja);
        $this->assertEquals(20000000, $saved->realisasi_biaya_final);
    }

    public function test_admin_can_access_and_create_realisasi_just_like_dmo()
    {
        $admin = User::where('role', 'admin')->first();
        $this->assertNotNull($admin);
        $this->actingAs($admin);

        // 1. Admin can access realisasi create page and see the form
        $createPageResponse = $this->get(route('realisasi.create'));
        $createPageResponse->assertStatus(200);
        $createPageResponse->assertSee('Tambah Data Realisasi');
        $createPageResponse->assertSee('Tambah Realisasi'); // Sidebar link

        $kontrak = Kontrak::first();
        $this->assertNotNull($kontrak);

        // Clean up previous realisasi to avoid duplicate keys in test
        Realisasi::where('project_id', $kontrak->project_id)
            ->where('periode', 'DESEMBER')
            ->where('tahun', 2026)
            ->delete();

        // 2. Admin submits a realisasi record
        $submitResponse = $this->post(route('realisasi.store'), [
            'project_id'               => $kontrak->project_id,
            'project_name'             => $kontrak->project_name,
            'item_biaya'               => 'OTC',
            'vendor'                   => 'PT VENDOR ADMIN UJI',
            'periode'                  => 'DESEMBER',
            'tahun'                    => 2026,
            'currency'                 => 'IDR',
            'realisasi_biaya_original' => 12500000,
            'realisasi_biaya_final'    => 12500000,
            'status'                   => 'PAID',
        ]);

        $submitResponse->assertRedirect(route('realisasi.index'));
        $submitResponse->assertSessionHas('success');

        // 3. Verify in database: created by admin, pic auto-set to admin name
        $saved = Realisasi::where('project_id', $kontrak->project_id)
            ->where('vendor', 'PT VENDOR ADMIN UJI')
            ->where('periode', 'DESEMBER')
            ->where('tahun', 2026)
            ->first();

        $this->assertNotNull($saved);
        $this->assertEquals(strtoupper($admin->name), $saved->pic);
        $this->assertEquals('DESEMBER', $saved->periode);
        $this->assertEquals(12500000, $saved->realisasi_biaya_final);
    }

    /**
     * Test Special Feature for Admin: Toggle to Biaya Lainnya (Belanja Dadakan Non-PO)
     * Value enters realisasi directly without prognosa.
     */
    public function test_admin_can_toggle_and_create_biaya_lainnya_without_prognosa()
    {
        $admin = User::where('role', 'admin')->first();
        $this->assertNotNull($admin);
        $this->actingAs($admin);

        // 1. Admin visits create page and sees both sections and their switches
        $pageResponse = $this->get(route('realisasi.create'));
        $pageResponse->assertStatus(200);
        $pageResponse->assertSee('Informasi Transaksi');
        $pageResponse->assertSee('Switch PO:');
        $pageResponse->assertSee('togglePoSection');
        $pageResponse->assertSee('Biaya Lainnya (Belanja Dadakan / Non-PO)');
        $pageResponse->assertSee('toggleBiayaLainnyaSection');

        $kontrak = Kontrak::first();
        $this->assertNotNull($kontrak);

        $prognosaCountBefore = Prognosa::count();

        // 2. Admin submits in Biaya Lainnya mode with Rupiah formatting
        $response = $this->post(route('realisasi.store'), [
            'input_mode'              => 'biaya_lainnya',
            'project_id'              => $kontrak->project_id,
            'keperluan_biaya_lainnya' => 'Konsumsi Rapat Koordinasi Site Darurat',
            'periode_biaya_lainnya'   => 'NOVEMBER',
            'tahun_biaya_lainnya'     => 2026,
            'nilai_rp_biaya_lainnya'  => '2.750.000',
            'vendor_biaya_lainnya'    => 'Katering Berkah Bersama',
        ]);

        $response->assertRedirect(route('realisasi.index'));
        $response->assertSessionHas('success');

        // 3. Verify in Realisasi table
        $saved = Realisasi::where('project_id', $kontrak->project_id)
            ->where('periode', 'NOVEMBER')
            ->where('tahun', 2026)
            ->where('data_flag', 'BIAYA_LAINNYA_NON_PO')
            ->first();

        $this->assertNotNull($saved);
        $this->assertEquals('BIAYA LAINNYA: KONSUMSI RAPAT KOORDINASI SITE DARURAT', $saved->item_biaya);
        $this->assertEquals('KATERING BERKAH BERSAMA', $saved->vendor);
        $this->assertEquals('NON-PO', $saved->sifat);
        $this->assertEquals(2750000, $saved->realisasi_biaya_final);
        $this->assertEquals(strtoupper($admin->name), $saved->pic);

        // 4. Verify that NO prognosa was created
        $prognosaCountAfter = Prognosa::count();
        $this->assertEquals($prognosaCountBefore, $prognosaCountAfter);
    }
}



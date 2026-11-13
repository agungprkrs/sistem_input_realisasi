<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Kontrak;
use App\Models\PurchaseOrder;
use App\Models\Prognosa;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class MrcPaymentScheduleTest extends TestCase
{
    use DatabaseTransactions;
    /**
     * Test pembuatan PO MRC dengan multi-termin jadwal pembayaran bulanan fleksibel.
     * Sesuai sketsa user: Total 100jt dipecah ke Februari 2027 (20jt), Mei 2027 (30jt), Agustus 2027 (50jt).
     */
    public function test_mrc_po_creates_multiple_prognosa_records_per_schedule(): void
    {
        $procurement = User::where('role', 'procurement')->first();
        if (!$procurement) {
            $procurement = User::create([
                'name' => 'Procurement Officer',
                'username' => 'procurement_test',
                'email' => 'procurement_test@pgncom.co.id',
                'password' => bcrypt('password'),
                'role' => 'procurement',
                'status' => 'active',
            ]);
        }

        $this->actingAs($procurement);

        $kontrak = Kontrak::first();
        $this->assertNotNull($kontrak);

        $poNumber = 'PO-MRC-SCHED-' . time();

        $response = $this->post(route('procurement.orders.store'), [
            'project_id' => $kontrak->project_id,
            'items' => [
                [
                    'po_number'        => $poNumber,
                    'vendor_name'      => 'PT Rekanan Fiber Jaringan',
                    'po_title'         => 'Pengadaan Managed Services Fiber Optic Bulanan',
                    'po_amount'        => 100000000,
                    'order_date'       => '2027-01-15',
                    'termin_type'      => 'MRC',
                    'notes'            => 'Termin 1 (20% DP Feb), Termin 2 (30% Mei), Termin 3 (50% Pelunasan Ags)',
                    'schedules'        => [
                        [
                            'nominal'          => 20000000,
                            'prognosa_periode' => 'FEBRUARI',
                            'prognosa_tahun'   => 2027,
                            'keterangan'       => 'Termin 1 (DP 20%)',
                        ],
                        [
                            'nominal'          => 30000000,
                            'prognosa_periode' => 'MEI',
                            'prognosa_tahun'   => 2027,
                            'keterangan'       => 'Termin 2 (Progress 30%)',
                        ],
                        [
                            'nominal'          => 50000000,
                            'prognosa_periode' => 'AGUSTUS',
                            'prognosa_tahun'   => 2027,
                            'keterangan'       => 'Termin 3 (Pelunasan 50%)',
                        ],
                    ],
                ],
            ],
        ]);

        $response->assertRedirect(route('procurement.orders'));
        $response->assertSessionHas('success');

        // 1. Verifikasi Data PO tersimpan
        $po = PurchaseOrder::where('po_number', $poNumber)->first();
        $this->assertNotNull($po);
        $this->assertEquals(100000000, (float) $po->po_amount);
        $this->assertEquals('MRC', $po->termin_type);
        $this->assertNotNull($po->payment_schedules);
        $this->assertCount(3, $po->payment_schedules);

        // 2. Verifikasi Baris Prognosa otomatis terpecah 3 record sesuai jadwal bulan & tahun
        $prognosaRecords = Prognosa::where('po_id', $po->id)->orderBy('id')->get();
        $this->assertCount(3, $prognosaRecords);

        // Record 1: Februari 2027 Rp 20 Juta
        $this->assertEquals('FEBRUARI', $prognosaRecords[0]->periode);
        $this->assertEquals(2027, $prognosaRecords[0]->tahun_normalized);
        $this->assertEquals(20000000, (float) $prognosaRecords[0]->prognosa_biaya);
        $this->assertStringContainsString('FEBRUARI 2027', $prognosaRecords[0]->keterangan);

        // Record 2: Mei 2027 Rp 30 Juta
        $this->assertEquals('MEI', $prognosaRecords[1]->periode);
        $this->assertEquals(2027, $prognosaRecords[1]->tahun_normalized);
        $this->assertEquals(30000000, (float) $prognosaRecords[1]->prognosa_biaya);
        $this->assertStringContainsString('MEI 2027', $prognosaRecords[1]->keterangan);

        // Record 3: Agustus 2027 Rp 50 Juta
        $this->assertEquals('AGUSTUS', $prognosaRecords[2]->periode);
        $this->assertEquals(2027, $prognosaRecords[2]->tahun_normalized);
        $this->assertEquals(50000000, (float) $prognosaRecords[2]->prognosa_biaya);
        $this->assertStringContainsString('AGUSTUS 2027', $prognosaRecords[2]->keterangan);

        // 3. Verifikasi total alokasi pas 100 Juta
        $this->assertEquals(100000000, $prognosaRecords->sum('prognosa_biaya'));
    }

    /**
     * Test pembuatan PO OTC tetap single prognosa record.
     */
    public function test_otc_po_creates_single_prognosa_record(): void
    {
        $procurement = User::where('role', 'procurement')->first();
        $this->actingAs($procurement);

        $kontrak = Kontrak::first();
        $poNumber = 'PO-OTC-SINGLE-' . time();

        $response = $this->post(route('procurement.orders.store'), [
            'project_id' => $kontrak->project_id,
            'items' => [
                [
                    'po_number'        => $poNumber,
                    'vendor_name'      => 'PT Hardware Solusi',
                    'po_title'         => 'Pengadaan Perangkat Switch Cisco',
                    'po_amount'        => 45000000,
                    'order_date'       => '2026-06-10',
                    'termin_type'      => 'OTC',
                    'prognosa_periode' => 'JUNI',
                    'prognosa_tahun'   => 2026,
                ],
            ],
        ]);

        $response->assertRedirect(route('procurement.orders'));

        $po = PurchaseOrder::where('po_number', $poNumber)->first();
        $this->assertNotNull($po);
        $this->assertEquals('OTC', $po->termin_type);
        $this->assertNull($po->payment_schedules);

        $prognosaRecords = Prognosa::where('po_id', $po->id)->get();
        $this->assertCount(1, $prognosaRecords);
        $this->assertEquals(45000000, (float) $prognosaRecords[0]->prognosa_biaya);
        $this->assertEquals('JUNI', $prognosaRecords[0]->periode);
        $this->assertEquals(2026, $prognosaRecords[0]->tahun_normalized);
    }
}


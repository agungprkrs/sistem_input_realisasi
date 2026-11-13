<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Basto;
use App\Models\Kontrak;

class BastoFormFieldsTest extends TestCase
{
    use \Illuminate\Foundation\Testing\DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_dmo_can_see_basto_create_form_with_cost_fields()
    {
        $dmo = User::where('role', 'dmo')->first();
        $this->assertNotNull($dmo, 'User with role dmo must exist');

        $response = $this->actingAs($dmo)->get(route('basto.create'));
        $response->assertStatus(200);
        $response->assertSee('Project ID');
        $response->assertSee('Nama Project');
        $response->assertSee('cost_no');
        $response->assertSee('cost_value');
        $response->assertSee('cost_date_start');
        $response->assertSee('cost_date_end');
        $response->assertSee('cost_based');
        $response->assertSee('supply_chain');
    }

    public function test_dmo_can_submit_basto_with_all_cost_and_supply_chain_fields()
    {
        $dmo = User::where('role', 'dmo')->first();
        $sm  = User::where('role', 'osm_service_manager')->first();
        $this->assertNotNull($dmo);
        $this->assertNotNull($sm);

        $testData = [
            'project_id'      => 'PROJ-TEST-BASTO-' . rand(100, 999),
            'project_name'    => 'Pengadaan Infrastruktur Jaringan Gas Wilayah 1',
            'cost_no'         => 'SPK-2026-PGN-0099',
            'cost_value'      => 450000000.00,
            'cost_date_start' => '2026-01-15',
            'cost_date_end'   => '2026-06-30',
            'cost_based'      => 400000000.00,
            'supply_chain'    => 'PT Rekan Prima Solusi',
            'sm_user_id'      => $sm->id,
            'notes'           => 'Pekerjaan telah rampung 100% dan lolos uji fungsi.',
        ];

        $response = $this->actingAs($dmo)->post(route('basto.store'), $testData);

        $basto = Basto::where('project_id', $testData['project_id'])->first();
        $this->assertNotNull($basto, 'BASTO record should be created in database');
        $response->assertRedirect(route('basto.show', $basto->id));

        // Assert all 8 fields match
        $this->assertEquals($testData['project_id'], $basto->project_id);
        $this->assertEquals($testData['project_name'], $basto->project_name);
        $this->assertEquals($testData['cost_no'], $basto->cost_no);
        $this->assertEquals($testData['cost_value'], (float) $basto->cost_value);
        $this->assertEquals($testData['cost_date_start'], $basto->cost_date_start->format('Y-m-d'));
        $this->assertEquals($testData['cost_date_end'], $basto->cost_date_end->format('Y-m-d'));
        $this->assertEquals($testData['cost_based'], (float) $basto->cost_based);
        $this->assertEquals($testData['supply_chain'], $basto->supply_chain);

        // Verify that basto.show displays all fields cleanly
        $showResponse = $this->actingAs($dmo)->get(route('basto.show', $basto->id));
        $showResponse->assertStatus(200);
        $showResponse->assertSee($testData['cost_no']);
        $showResponse->assertSee($testData['supply_chain']);
        $showResponse->assertSee('Informasi Finansial &amp; Kontrak (Cost &amp; Supply Chain)', false);
    }

    public function test_dmo_can_submit_basto_with_multiple_files_and_various_formats()
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $dmo = User::where('role', 'dmo')->first();
        $sm  = User::where('role', 'osm_service_manager')->first();

        $pdfFile = \Illuminate\Http\UploadedFile::fake()->create('basto_fisik.pdf', 500, 'application/pdf');
        $docxFile = \Illuminate\Http\UploadedFile::fake()->create('basto_lampiran.docx', 300, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $xlsxFile = \Illuminate\Http\UploadedFile::fake()->create('basto_rekap.xlsx', 250, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $testData = [
            'project_id'      => 'PROJ-TEST-MULTI-FORMAT',
            'project_name'    => 'Pengadaan Testing Multi Format BASTO',
            'cost_no'         => 'PO-2026-TEST-MULTI',
            'cost_value'      => '', // Biarkan kosong sesuai instruksi user
            'cost_based'      => 100000000.00,
            'supply_chain'    => 'PT Rekan Prima Solusi',
            'sm_user_id'      => $sm->id,
            'notes'           => 'Multi attachment test',
            'attachments'     => [$pdfFile, $docxFile, $xlsxFile],
        ];

        $response = $this->actingAs($dmo)->post(route('basto.store'), $testData);

        $basto = Basto::where('project_id', 'PROJ-TEST-MULTI-FORMAT')->first();
        $this->assertNotNull($basto);
        $response->assertRedirect(route('basto.show', $basto->id));

        // Cost value should be null/empty
        $this->assertNull($basto->cost_value);

        // Attachments should contain 3 files
        $this->assertNotNull($basto->attachments);
        $this->assertCount(3, $basto->attachments);
        $this->assertEquals('basto_fisik.pdf', $basto->attachments[0]['name']);
        $this->assertEquals('basto_lampiran.docx', $basto->attachments[1]['name']);
        $this->assertEquals('basto_rekap.xlsx', $basto->attachments[2]['name']);

        // Legacy attachment_file should point to first file
        $this->assertEquals($basto->attachments[0]['path'], $basto->attachment_file);

        // Test downloading each attachment
        $dl0 = $this->actingAs($dmo)->get(route('basto.attachment', ['basto' => $basto->id, 'index' => 0]));
        $dl0->assertStatus(200);

        $dl1 = $this->actingAs($dmo)->get(route('basto.attachment', ['basto' => $basto->id, 'index' => 1]));
        $dl1->assertStatus(200);

        $dl2 = $this->actingAs($dmo)->get(route('basto.attachment', ['basto' => $basto->id, 'index' => 2]));
        $dl2->assertStatus(200);

        // Test show view displays all files
        $showResp = $this->actingAs($dmo)->get(route('basto.show', $basto->id));
        $showResp->assertStatus(200);
        $showResp->assertSee('basto_fisik.pdf');
        $showResp->assertSee('basto_lampiran.docx');
        $showResp->assertSee('basto_rekap.xlsx');
    }
}

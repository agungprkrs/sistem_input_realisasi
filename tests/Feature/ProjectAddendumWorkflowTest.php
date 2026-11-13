<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Kontrak;
use App\Models\KontrakAddendum;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ProjectAddendumWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        KontrakAddendum::whereIn('project_id', ['TEST-ADD-001', 'TEST-ADD-002', 'TEST-ADD-003', 'TEST-SM-GILANG', 'TEST-SM-SANDI'])->delete();
        Kontrak::whereIn('project_id', ['TEST-ADD-001', 'TEST-ADD-002', 'TEST-ADD-003', 'TEST-SM-GILANG', 'TEST-SM-SANDI'])->delete();
        parent::tearDown();
    }

    public function test_dmo_can_input_addendum_and_immediately_update_contract_budget()
    {
        $dmo = User::where('role', 'dmo')->first() ?? User::factory()->create(['role' => 'dmo', 'status' => 'active']);
        $sm = User::where('role', 'osm_service_manager')->first() ?? User::factory()->create([
            'role'   => 'osm_service_manager',
            'name'   => 'GILANG',
            'status' => 'active',
        ]);

        $project = Kontrak::firstOrCreate(
            ['project_id' => 'TEST-ADD-001'],
            [
                'project_name'           => 'Proyek Uji Coba Addendum',
                'project_value'          => 1000000000,
                'original_project_value' => 1000000000,
                'service_manager'        => $sm->name,
                'start_date'             => '2026-01-01',
                'end_date'               => '2026-12-31',
                'tahun'                  => 2026,
                'status'                 => 'ACTIVE',
            ]
        );

        $file = UploadedFile::fake()->create('surat_addendum.pdf', 500, 'application/pdf');

        $response = $this->actingAs($dmo)->post(route('admin.master-data.projects.addendum.store', $project->project_id), [
            'addendum_number'      => '001/ADD/TEST/2026',
            'jenis_addendum'       => 'nilai_pagu',
            'nominal_perubahan'    => '200.000.000',
            'effective_date'       => '2026-06-01',
            'keterangan_alasan'    => 'Penambahan pagu pekerjaan tambahan rute FO dari klien',
            'file_surat_pdf'       => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Verifikasi record addendum tersimpan dan langsung disetujui/diterapkan
        $addendum = KontrakAddendum::where('addendum_number', '001/ADD/TEST/2026')->first();
        $this->assertNotNull($addendum);
        $this->assertEquals('approved', $addendum->status);
        $this->assertEquals(200000000, (float) $addendum->nominal_perubahan);
        $this->assertEquals(1200000000, (float) $addendum->pagu_baru);
        $this->assertEquals(1000000000, (float) $addendum->pagu_sebelumnya);

        // Pagu proyek di master kontrak LANGSUNG NAIK tanpa perlu approval SM manual
        $project->refresh();
        $this->assertEquals(1200000000, (float) $project->project_value);
        $this->assertEquals(1000000000, (float) $project->original_project_value);

        // File PDF tersimpan di storage disk
        $this->assertTrue(Storage::disk('public')->exists($addendum->file_surat_pdf));
    }

    public function test_dmo_can_input_addendum_with_extension_of_time()
    {
        $dmo = User::where('role', 'dmo')->first() ?? User::factory()->create(['role' => 'dmo', 'status' => 'active']);
        $sm = User::where('role', 'osm_service_manager')->first() ?? User::factory()->create([
            'role'   => 'osm_service_manager',
            'name'   => 'GILANG',
            'status' => 'active',
        ]);

        $project = Kontrak::firstOrCreate(
            ['project_id' => 'TEST-ADD-002'],
            [
                'project_name'           => 'Proyek Uji Coba Multiyear Waktu',
                'project_value'          => 500000000,
                'original_project_value' => 500000000,
                'service_manager'        => $sm->name,
                'start_date'             => '2026-01-01',
                'end_date'               => '2026-12-31',
                'tahun'                  => 2026,
                'status'                 => 'ACTIVE',
            ]
        );

        $file = UploadedFile::fake()->create('surat_addendum_waktu.pdf', 500, 'application/pdf');

        $response = $this->actingAs($dmo)->post(route('admin.master-data.projects.addendum.store', $project->project_id), [
            'addendum_number'      => '002/ADD/TEST/2026',
            'jenis_addendum'       => 'keduanya',
            'nominal_perubahan'    => '100.000.000',
            'tanggal_selesai_baru' => '2027-04-30',
            'effective_date'       => '2026-11-01',
            'keterangan_alasan'    => 'Perpanjangan waktu dan tambahan pagu',
            'file_surat_pdf'       => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Master kontrak terupdate otomatis
        $project->refresh();
        $this->assertEquals(600000000, (float) $project->project_value);
        $this->assertEquals('2027-04-30', $project->end_date->format('Y-m-d'));
        $this->assertEquals(2027, $project->tahun_selesai);
    }

    public function test_service_manager_can_access_master_data_and_view_addendum_information()
    {
        $sm = User::where('role', 'osm_service_manager')->first() ?? User::factory()->create([
            'role'   => 'osm_service_manager',
            'status' => 'active',
        ]);
        $response = $this->actingAs($sm)->get(route('admin.master-data.index', ['tab' => 'projects']));
        $response->assertStatus(200);
        $response->assertSee('Proyek Binaan &amp; Riwayat Addendum', false);
    }

    public function test_service_manager_only_sees_their_own_projects_and_cannot_see_other_sm_projects()
    {
        $smGilang = User::firstOrCreate(['username' => 'gilang_test'], [
            'name'     => 'GILANG TEST',
            'email'    => 'gilang_test@test.com',
            'password' => bcrypt('password'),
            'role'     => 'osm_service_manager',
            'status'   => 'active',
        ]);
        $smGilang->update(['status' => 'active']);

        $smSandi = User::firstOrCreate(['username' => 'sandi_test'], [
            'name'     => 'SANDI TEST',
            'email'    => 'sandi_test@test.com',
            'password' => bcrypt('password'),
            'role'     => 'osm_service_manager',
            'status'   => 'active',
        ]);
        $smSandi->update(['status' => 'active']);

        $projGilang = Kontrak::firstOrCreate(
            ['project_id' => 'TEST-SM-GILANG'],
            [
                'project_name'    => 'Proyek Khusus Gilang',
                'project_value'   => 100000000,
                'service_manager' => 'GILANG TEST',
                'tahun'           => 2026,
            ]
        );

        $projSandi = Kontrak::firstOrCreate(
            ['project_id' => 'TEST-SM-SANDI'],
            [
                'project_name'    => 'Proyek Khusus Sandi',
                'project_value'   => 200000000,
                'service_manager' => 'SANDI TEST',
                'tahun'           => 2026,
            ]
        );

        // Gilang login -> hanya melihat proyek Gilang, tidak melihat proyek Sandi
        $responseGilang = $this->actingAs($smGilang)->get(route('admin.master-data.index', ['tab' => 'projects', 'search' => 'TEST-SM']));
        $responseGilang->assertStatus(200);
        $responseGilang->assertSee('TEST-SM-GILANG');
        $responseGilang->assertDontSee('TEST-SM-SANDI');

        // Sandi login -> hanya melihat proyek Sandi, tidak melihat proyek Gilang
        $responseSandi = $this->actingAs($smSandi)->get(route('admin.master-data.index', ['tab' => 'projects', 'search' => 'TEST-SM']));
        $responseSandi->assertStatus(200);
        $responseSandi->assertSee('TEST-SM-SANDI');
        $responseSandi->assertDontSee('TEST-SM-GILANG');
    }

    public function test_quality_control_qc_can_access_master_data_and_view_all_projects_and_addendums()
    {
        $qc = User::where('role', 'osm_qc')->first() ?? User::factory()->create(['role' => 'osm_qc', 'status' => 'active']);
        $qc->update(['status' => 'active']);

        $projGilang = Kontrak::firstOrCreate(
            ['project_id' => 'TEST-SM-GILANG'],
            [
                'project_name'    => 'Proyek Khusus Gilang',
                'project_value'   => 100000000,
                'service_manager' => 'GILANG TEST',
                'tahun'           => 2026,
            ]
        );

        $projSandi = Kontrak::firstOrCreate(
            ['project_id' => 'TEST-SM-SANDI'],
            [
                'project_name'    => 'Proyek Khusus Sandi',
                'project_value'   => 200000000,
                'service_manager' => 'SANDI TEST',
                'tahun'           => 2026,
            ]
        );

        // QC login -> dapat melihat SEMUA proyek secara global
        $response = $this->actingAs($qc)->get(route('admin.master-data.index', ['tab' => 'projects', 'search' => 'TEST-SM']));
        $response->assertStatus(200);
        $response->assertSee('TEST-SM-GILANG');
        $response->assertSee('TEST-SM-SANDI');
        $response->assertSee('Monitoring Master Proyek &amp; Addendum Kontrak', false);
    }

    public function test_export_rekapitulasi_addendum_csv()
    {
        $dmo = User::firstOrCreate(['username' => 'dmo_export'], [
            'name'     => 'DMO Export Test',
            'email'    => 'dmo_export@test.com',
            'password' => bcrypt('password'),
            'role'     => 'dmo',
            'status'   => 'active',
        ]);

        $project = Kontrak::firstOrCreate(
            ['project_id' => 'TEST-ADD-003'],
            [
                'project_name'           => 'Proyek Export Addendum Test',
                'project_value'          => 750000000,
                'original_project_value' => 750000000,
                'service_manager'        => 'GILANG TEST',
                'tahun'                  => 2026,
                'status'                 => 'ACTIVE',
            ]
        );

        KontrakAddendum::create([
            'project_id'                 => 'TEST-ADD-003',
            'addendum_number'            => 'EXP-001/ADD/2026',
            'jenis_addendum'             => 'nilai_pagu',
            'nominal_perubahan'          => 50000000,
            'pagu_sebelumnya'            => 750000000,
            'pagu_baru'                  => 800000000,
            'status'                     => 'approved',
            'dmo_user_id'                => $dmo->id,
            'effective_date'             => '2026-07-01',
            'keterangan_alasan'          => 'Testing export csv addendum',
        ]);

        $response = $this->actingAs($dmo)->get(route('admin.master-data.addendums.export'));
        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('Rekapitulasi_Amandemen_Kontrak_PGNCOM_', $response->headers->get('Content-Disposition'));
    }

    public function test_addendum_badge_displayed_in_cost_kontrak_and_prognosa()
    {
        $qc = User::firstOrCreate(['username' => 'qc_badge_test'], [
            'name'     => 'QC Badge Inspector',
            'email'    => 'qc_badge@test.com',
            'password' => bcrypt('password'),
            'role'     => 'osm_qc',
            'status'   => 'active',
        ]);

        $project = Kontrak::firstOrCreate(
            ['project_id' => 'TEST-ADD-001'],
            [
                'project_name'           => 'Proyek Uji Coba Addendum',
                'project_value'          => 1200000000,
                'original_project_value' => 1000000000,
                'service_manager'        => 'GILANG TEST',
                'tahun'                  => 2026,
                'status'                 => 'ACTIVE',
            ]
        );

        KontrakAddendum::firstOrCreate(
            ['addendum_number' => '001/ADD/TEST/2026'],
            [
                'project_id'                 => 'TEST-ADD-001',
                'jenis_addendum'             => 'nilai_pagu',
                'nominal_perubahan'          => 200000000,
                'pagu_sebelumnya'            => 1000000000,
                'pagu_baru'                  => 1200000000,
                'status'                     => 'approved',
                'keterangan_alasan'          => 'Penambahan pagu test badge',
            ]
        );

        // Cost Kontrak harus menampilkan Addendum I
        $resCost = $this->actingAs($qc)->get(route('monitoring.cost-kontrak', ['search' => 'TEST-ADD-001']));
        $resCost->assertStatus(200);
        $resCost->assertSee('Addendum I');

        // Prognosa Index harus menampilkan Addendum I
        $resProg = $this->actingAs($qc)->get(route('prognosa.index', ['project_id' => 'TEST-ADD-001']));
        $resProg->assertStatus(200);
        $resProg->assertSee('Addendum I');
    }

    public function test_dashboard_and_prognosa_show_enhancements()
    {
        $smGilang = User::firstOrCreate(['username' => 'gilang_test'], [
            'name'     => 'GILANG TEST',
            'email'    => 'gilang_test@test.com',
            'password' => bcrypt('password'),
            'role'     => 'osm_service_manager',
            'status'   => 'active',
        ]);

        $project = Kontrak::firstOrCreate(
            ['project_id' => 'TEST-SM-GILANG'],
            [
                'project_name'           => 'Proyek Binaan Gilang',
                'project_value'          => 500000000,
                'original_project_value' => 400000000,
                'service_manager'        => 'GILANG TEST',
                'tahun'                  => 2026,
                'status'                 => 'ACTIVE',
            ]
        );

        KontrakAddendum::firstOrCreate(
            ['addendum_number' => 'ADD/GILANG/001'],
            [
                'project_id'        => 'TEST-SM-GILANG',
                'jenis_addendum'    => 'nilai_pagu',
                'nominal_perubahan' => 100000000,
                'pagu_sebelumnya'   => 400000000,
                'pagu_baru'         => 500000000,
                'status'            => 'approved',
                'keterangan_alasan' => 'Tambahan pagu pekerjaan gilang',
            ]
        );

        // Dashboard SM menampilkan widget riwayat addendum terkini
        $resDash = $this->actingAs($smGilang)->get(route('dashboard'));
        $resDash->assertStatus(200);
        $resDash->assertSee('Informasi &amp; Riwayat Amandemen Kontrak Terkini', false);

        // Detail Prognosa menampilkan re-budgeting prompt karena budget > total prognosa
        $resShow = $this->actingAs($smGilang)->get(route('prognosa.show', 'TEST-SM-GILANG'));
        $resShow->assertStatus(200);
        $resShow->assertSee('Pagu Proyek Mengalami Penambahan Melalui Addendum');
        $resShow->assertSee('Sesuaikan Alokasi Bulanan');
    }

    public function test_prognosa_multi_year_continuous_timeline_chart()
    {
        $admin = User::firstOrCreate(['username' => 'admin_timeline_test'], [
            'name'     => 'Admin Timeline Test',
            'email'    => 'admin_timeline@test.com',
            'password' => bcrypt('password'),
            'role'     => 'admin',
            'status'   => 'active',
        ]);

        $response = $this->actingAs($admin)->get(route('prognosa.index', ['tahun' => 2026]));
        $response->assertStatus(200);
        $response->assertViewHas('timelineTrend');
        $response->assertViewHas('timelineYears');

        // Check view elements
        $response->assertSee('chartScrollTrack');
        $response->assertSee('chartInnerCanvasWrapper');
        $response->assertSee('btnSlideLeft');
        $response->assertSee('btnSlideRight');
        $response->assertSee('chartYearText');
        $response->assertSee('Timeline multi-tahun kontinu');
    }
}

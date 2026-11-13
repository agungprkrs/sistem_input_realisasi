<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tambah kolom original_project_value di tabel kontrak jika belum ada
        if (Schema::hasTable('kontrak') && !Schema::hasColumn('kontrak', 'original_project_value')) {
            Schema::table('kontrak', function (Blueprint $table) {
                $table->decimal('original_project_value', 15, 2)->nullable()->after('project_value');
            });

            // Backfill original_project_value dari project_value saat ini
            DB::statement("UPDATE kontrak SET original_project_value = project_value WHERE original_project_value IS NULL");
        }

        // 2. Buat tabel kontrak_addendums untuk tracking riwayat addendum dan approval digital SM
        if (!Schema::hasTable('kontrak_addendums')) {
            Schema::create('kontrak_addendums', function (Blueprint $table) {
                $table->id();
                $table->string('project_id', 100)->index();
                $table->string('addendum_number', 150);
                $table->string('jenis_addendum', 50)->default('nilai_pagu'); // nilai_pagu, jangka_waktu, keduanya
                $table->decimal('nominal_perubahan', 15, 2)->default(0);
                $table->decimal('pagu_sebelumnya', 15, 2)->default(0);
                $table->decimal('pagu_baru', 15, 2)->default(0);
                $table->date('tanggal_selesai_sebelumnya')->nullable();
                $table->date('tanggal_selesai_baru')->nullable();
                $table->integer('tahun_selesai_baru')->nullable();
                $table->date('effective_date')->nullable();
                $table->string('file_surat_pdf', 255)->nullable();
                $table->text('keterangan_alasan')->nullable();
                $table->string('status', 30)->default('submitted'); // submitted, approved, rejected
                $table->unsignedBigInteger('dmo_user_id')->nullable()->index();
                $table->unsignedBigInteger('sm_user_id')->nullable()->index();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('rejected_at')->nullable();
                $table->text('rejection_notes')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kontrak_addendums');

        if (Schema::hasTable('kontrak') && Schema::hasColumn('kontrak', 'original_project_value')) {
            Schema::table('kontrak', function (Blueprint $table) {
                $table->dropColumn('original_project_value');
            });
        }
    }
};


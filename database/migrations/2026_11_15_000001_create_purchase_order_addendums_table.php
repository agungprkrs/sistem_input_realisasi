<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('purchase_order_addendums', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->string('addendum_number', 150)->comment('Nomor Surat Addendum PO');
            $table->string('jenis_addendum', 50)->default('nilai_nominal')->comment('nilai_nominal, jadwal_termin, keduanya, lainnya');
            $table->decimal('nominal_sebelumnya', 15, 2)->nullable();
            $table->decimal('nominal_baru', 15, 2)->nullable();
            $table->date('effective_date')->nullable();
            $table->string('file_surat_pdf')->nullable();
            $table->json('payment_schedules')->nullable()->comment('Pecahan termin MRC yang diperbarui');
            $table->text('keterangan_alasan')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['purchase_order_id', 'addendum_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_order_addendums');
    }
};


<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('invoices', 'purchase_order_id')) {
                $table->unsignedBigInteger('purchase_order_id')->nullable()->index()->after('project_id');
            }
            if (!Schema::hasColumn('invoices', 'po_number')) {
                $table->string('po_number', 100)->nullable()->index()->after('purchase_order_id');
            }
            if (!Schema::hasColumn('invoices', 'termin_ke')) {
                $table->integer('termin_ke')->nullable()->default(1)->after('po_number');
            }
            if (!Schema::hasColumn('invoices', 'termin_label')) {
                $table->string('termin_label', 150)->nullable()->after('termin_ke');
            }
            if (!Schema::hasColumn('invoices', 'term_of_payment')) {
                $table->integer('term_of_payment')->nullable()->default(30)->after('due_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn([
                'purchase_order_id',
                'po_number',
                'termin_ke',
                'termin_label',
                'term_of_payment',
            ]);
        });
    }
};

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrderAddendum extends Model
{
    use HasFactory;

    protected $table = 'purchase_order_addendums';

    protected $fillable = [
        'purchase_order_id',
        'addendum_number',
        'jenis_addendum',
        'nominal_sebelumnya',
        'nominal_baru',
        'effective_date',
        'file_surat_pdf',
        'payment_schedules',
        'keterangan_alasan',
        'created_by_user_id',
    ];

    protected $casts = [
        'nominal_sebelumnya' => 'decimal:2',
        'nominal_baru'       => 'decimal:2',
        'effective_date'     => 'date',
        'payment_schedules'  => 'array',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function getJenisLabelAttribute(): string
    {
        return match ($this->jenis_addendum) {
            'nilai_nominal'  => 'Perubahan Nilai Nominal',
            'jadwal_termin'  => 'Perubahan Jadwal / Termin Pembayaran',
            'keduanya'       => 'Perubahan Nilai & Jadwal Termin',
            default          => ucfirst($this->jenis_addendum ?? 'Lainnya'),
        };
    }
}


<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KontrakAddendum extends Model
{
    use HasFactory;

    protected $table = 'kontrak_addendums';

    protected $fillable = [
        'project_id',
        'addendum_number',
        'jenis_addendum',
        'nominal_perubahan',
        'pagu_sebelumnya',
        'pagu_baru',
        'tanggal_selesai_sebelumnya',
        'tanggal_selesai_baru',
        'tahun_selesai_baru',
        'effective_date',
        'file_surat_pdf',
        'keterangan_alasan',
        'status',
        'dmo_user_id',
        'sm_user_id',
        'approved_at',
        'rejected_at',
        'rejection_notes',
    ];

    protected $casts = [
        'nominal_perubahan'          => 'decimal:2',
        'pagu_sebelumnya'            => 'decimal:2',
        'pagu_baru'                  => 'decimal:2',
        'effective_date'             => 'date',
        'tanggal_selesai_sebelumnya' => 'date',
        'tanggal_selesai_baru'       => 'date',
        'tahun_selesai_baru'         => 'integer',
        'approved_at'                => 'datetime',
        'rejected_at'                => 'datetime',
    ];

    public function kontrak()
    {
        return $this->belongsTo(Kontrak::class, 'project_id', 'project_id');
    }

    public function dmoUser()
    {
        return $this->belongsTo(User::class, 'dmo_user_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'dmo_user_id');
    }

    public function smUser()
    {
        return $this->belongsTo(User::class, 'sm_user_id');
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'approved', 'applied' => '<span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill fw-bold"><i class="bi bi-check-circle-fill me-1"></i>RESMI DITERAPKAN</span>',
            'rejected'            => '<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1 rounded-pill fw-bold"><i class="bi bi-x-circle-fill me-1"></i>DIBATALKAN</span>',
            default               => '<span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill fw-bold"><i class="bi bi-check-circle-fill me-1"></i>RESMI DITERAPKAN</span>',
        };
    }

    public function getJenisLabelAttribute(): string
    {
        return match ($this->jenis_addendum) {
            'nilai_pagu'    => 'Penambahan Pagu Anggaran',
            'jangka_waktu'  => 'Perpanjangan Waktu Kontrak',
            'keduanya'      => 'Pagu & Jangka Waktu',
            default         => ucfirst(str_replace('_', ' ', $this->jenis_addendum ?? 'nilai_pagu')),
        };
    }
}


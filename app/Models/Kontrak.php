<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kontrak extends Model
{
    protected $table = 'kontrak';

    protected $fillable = [
        'project_id', 'tahun', 'tahun_selesai', 'status', 'service_manager', 'project_client',
        'project_classification', 'project_name', 'contract_number',
        'category_contract', 'skema', 'date_of_contract', 'start_date', 'end_date',
        'project_value', 'original_project_value', 'costbased', 'actual_cost_konfirmasi', 'actual_cost_admin',
        'persentase', 'amandemen', 'tkdn', 'description', 'resource_management',
    ];

    protected $casts = [
        'project_value'           => 'decimal:2',
        'original_project_value'  => 'decimal:2',
        'costbased'               => 'decimal:2',
        'actual_cost_konfirmasi'  => 'decimal:2',
        'actual_cost_admin'       => 'decimal:2',
        'persentase'              => 'decimal:6',
        'tkdn'                    => 'decimal:6',
        'date_of_contract'        => 'date',
        'start_date'              => 'date',
        'end_date'                => 'date',
        'tahun'                   => 'integer',
        'tahun_selesai'           => 'integer',
    ];

    /**
     * Label tahun anggaran (misal: "2026" atau "2026 - 2027").
     */
    public function getTahunAnggaranLabelAttribute(): string
    {
        $start = $this->tahun;
        $end = $this->tahun_selesai;

        if ($start && $end && $start !== $end) {
            return "Th. {$start} - {$end}";
        }
        return $start ? "Th. {$start}" : ($end ? "Th. {$end}" : '-');
    }

    /**
     * Format rentang tanggal pelaksanaan kontrak (misal: "01/01/2026 - 31/12/2026").
     */
    public function getPeriodeKontrakFormattedAttribute(): ?string
    {
        if ($this->start_date && $this->end_date) {
            return $this->start_date->format('d/m/Y') . ' s/d ' . $this->end_date->format('d/m/Y');
        } elseif ($this->start_date) {
            return 'Mulai: ' . $this->start_date->format('d/m/Y');
        } elseif ($this->end_date) {
            return 'Sampai: ' . $this->end_date->format('d/m/Y');
        }
        return null;
    }

    /**
     * Riwayat seluruh addendum proyek.
     */
    public function addendums()
    {
        return $this->hasMany(KontrakAddendum::class, 'project_id', 'project_id')->orderBy('created_at', 'desc');
    }

    /**
     * Riwayat addendum yang sudah disetujui (Approved).
     */
    public function approvedAddendums()
    {
        return $this->hasMany(KontrakAddendum::class, 'project_id', 'project_id')->where('status', 'approved')->orderBy('created_at', 'asc');
    }

    /**
     * Addendum yang menunggu persetujuan SM (Pending).
     */
    public function pendingAddendums()
    {
        return $this->hasMany(KontrakAddendum::class, 'project_id', 'project_id')->where('status', 'submitted')->orderBy('created_at', 'desc');
    }
}

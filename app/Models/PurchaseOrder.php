<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    use HasFactory;

    protected $table = 'purchase_orders';

    protected $fillable = [
        'po_number',
        'project_id',
        'project_name',
        'vendor_name',
        'po_title',
        'description',
        'po_amount',
        'termin_type',
        'term_of_payment',
        'payment_due_date',
        'prognosa_periode',
        'prognosa_tahun',
        'payment_schedules',
        'order_date',
        'delivery_deadline',
        'status',
        'contract_file',
        'notes',
        'created_by_user_id',
    ];

    protected $casts = [
        'po_amount'         => 'decimal:2',
        'term_of_payment'   => 'integer',
        'payment_due_date'  => 'date',
        'prognosa_tahun'    => 'integer',
        'payment_schedules' => 'array',
        'order_date'        => 'date',
        'delivery_deadline' => 'date',
    ];

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function kontrak()
    {
        return $this->belongsTo(Kontrak::class, 'project_id', 'project_id');
    }

    public function prognosa()
    {
        return $this->hasOne(Prognosa::class, 'po_id');
    }

    public function prognosas()
    {
        return $this->hasMany(Prognosa::class, 'po_id');
    }

    public function bastos()
    {
        return $this->hasMany(Basto::class, 'project_id', 'project_id');
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class, 'purchase_order_id');
    }

    public function addendums()
    {
        return $this->hasMany(PurchaseOrderAddendum::class, 'purchase_order_id')->orderBy('id', 'desc');
    }

    /**
     * Accessor untuk badge class status PO.
     */
    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'completed'      => 'bg-success bg-opacity-10 text-success border border-success border-opacity-25',
            'issued'         => 'bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25',
            'in_progress'    => 'bg-info bg-opacity-10 text-info border border-info border-opacity-25',
            'basto_verified' => 'bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25',
            default          => 'bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25',
        };
    }

    /**
     * Accessor untuk label teks status PO.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'completed'      => 'Selesai (Completed)',
            'issued'         => 'Diterbitkan (Issued)',
            'in_progress'    => 'Dalam Proses',
            'basto_verified' => 'BASTO Lolos QC',
            default          => ucfirst($this->status ?? 'Draft'),
        };
    }

    /**
     * Cek apakah ada dokumen BASTO yang telah disetujui (Approved) untuk proyek PO ini.
     */
    public function hasApprovedBasto(): bool
    {
        return Basto::where('project_id', $this->project_id)
            ->where('status', 'approved')
            ->exists();
    }

    /**
     * Ambil data BASTO yang telah disetujui untuk proyek ini (jika ada).
     */
    public function getApprovedBasto()
    {
        return Basto::where('project_id', $this->project_id)
            ->where('status', 'approved')
            ->orderBy('reviewed_at', 'desc')
            ->first();
    }

    /**
     * Cek apakah Admin telah menginput tagihan vendor (Realisasi atau Invoice) untuk proyek PO ini.
     * Syarat sah:
     * 1. Ada faktur di tabel invoices resmi, ATAU
     * 2. Status di tabel realisasi sudah diverifikasi/diproses Admin menjadi 'PROSES' atau 'PAID'.
     * Jika status di realisasi masih 'WAIT INV' atau 'UNPAID' dan belum ada di tabel invoices,
     * berarti berkas tagihan vendor BELUM masuk / belum dicatat oleh Admin (Step 9).
     */
    public function hasVendorInvoice(): bool
    {
        // 1. Cek apakah ada record di tabel invoices resmi spesifik PO ini atau Proyek + Vendor ini
        $hasInvoiceModel = Invoice::where(function ($q) {
                $q->where('purchase_order_id', $this->id)
                  ->orWhere(function ($q2) {
                      $q2->where('project_id', $this->project_id)
                         ->where('customer', $this->vendor_name);
                  });
            })
            ->whereNotNull('invoice_number')
            ->where('invoice_number', '!=', '')
            ->where('invoice_number', '!=', '-')
            ->exists();

        if ($hasInvoiceModel) {
            return true;
        }

        // 2. Cek di tabel Realisasi: statusnya sudah diverifikasi/diproses Admin menjadi PROSES atau PAID
        return Realisasi::where('project_id', $this->project_id)
            ->where('vendor', $this->vendor_name)
            ->whereIn('status', ['PROSES', 'PAID'])
            ->exists();
    }

    /**
     * Ambil informasi ringkas tagihan vendor yang diinput Admin untuk proyek ini.
     */
    public function getPendingInvoice()
    {
        $inv = Invoice::where('project_id', $this->project_id)
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->orderBy('id', 'desc')
            ->first();

        if ($inv) {
            return (object) [
                'type' => 'invoice',
                'no_invoice' => $inv->invoice_number,
                'amount' => (float) ($inv->total_after_tax ?: $inv->invoice_amount),
                'status' => strtoupper($inv->payment_status),
            ];
        }

        $realisasi = Realisasi::where('project_id', $this->project_id)
            ->whereIn('status', ['PROSES', 'PAID'])
            ->orderBy('id', 'desc')
            ->first();

        if ($realisasi) {
            return (object) [
                'type' => 'realisasi',
                'no_invoice' => 'Invoice Diproses',
                'amount' => (float) $realisasi->realisasi_biaya_final,
                'status' => $realisasi->status,
            ];
        }

        return null;
    }

    /**
     * Cek apakah syarat 3-Way Match sudah 100% lengkap (PO Aktif + BASTO Approved + Tagihan Admin).
     */
    public function isMatchReady(): bool
    {
        return $this->hasApprovedBasto() && $this->hasVendorInvoice();
    }

    /**
     * Hitung total realisasi pengeluaran aktual terkait proyek PO ini.
     */
    public function getActualSpendAttribute(): float
    {
        return (float) Realisasi::where('project_id', $this->project_id)
            ->where('vendor', $this->vendor_name)
            ->sum('realisasi_biaya_final');
    }

    /**
     * Hitung selisih hemat atau over-budget (Pagu PO - Realisasi).
     */
    public function getCostVarianceAttribute(): float
    {
        return (float) $this->po_amount - $this->actual_spend;
    }
}

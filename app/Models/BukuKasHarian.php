<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BukuKasHarian extends Model
{
    // Menentukan nama tabel secara eksplisit dalam bahasa Indonesia
    protected $table = 'buku_kas_harian';

    protected $fillable = [
        'date',
        'user_id',
        'status',
        'starting_cash',
        'system_cash_sales',
        'system_qris_sales',
        'system_expenses',
        'actual_cash',
        'discrepancy',
        'opened_at',
        'closed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * Relasi ke model Pengguna (Kasir yang bertugas menutup kas)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'user_id');
    }
}

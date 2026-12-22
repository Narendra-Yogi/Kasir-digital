<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PengaturanToko extends Model
{
    protected $table = 'pengaturan_toko';

    protected $fillable = [
        'store_name',
        'store_address',
        'store_phone',
        'receipt_footer',
    ];

    public static function ambil(): self
    {
        return Cache::remember('pengaturan_toko', 3600, function () {
            return self::firstOrCreate(
                ['id' => 1],
                [
                    'store_name' => 'GEPREK LEGEND',
                    'store_address' => 'Jl. Raya Kuliner No. 1',
                    'store_phone' => null,
                    'receipt_footer' => 'Terima kasih sudah berbelanja di GEPREK LEGEND',
                ]
            );
        });
    }
}

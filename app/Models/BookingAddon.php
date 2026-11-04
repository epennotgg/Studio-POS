<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class BookingAddon extends Model
{
    protected $guarded = [];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public static function getAllActive()
    {
        try {
            if (Schema::hasTable('booking_addons')) {
                return self::where('is_active', true)->orderBy('id')->get();
            }
        } catch (\Throwable $e) {
            // Fallback
        }

        return collect([]);
    }

    public static function getExtraPersonPrice(): float
    {
        try {
            if (Schema::hasTable('booking_addons')) {
                $addon = self::where('slug', 'tambah_orang')
                    ->orWhere('name', 'like', '%Tambah Orang%')
                    ->first();
                if ($addon) {
                    return (float) $addon->price;
                }
            }
        } catch (\Throwable $e) {
            // Fallback
        }
        return 50000;
    }
}

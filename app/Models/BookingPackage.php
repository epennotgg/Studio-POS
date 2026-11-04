<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class BookingPackage extends Model
{
    protected $guarded = [];

    protected $casts = [
        'price' => 'decimal:2',
        'max_people' => 'integer',
        'has_extra_person_charge' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function packageItems()
    {
        return $this->hasMany(BookingPackageItem::class, 'booking_package_id');
    }

    public function getFeaturesAttribute(): array
    {
        if (empty($this->features_json)) {
            return [
                'bg' => '-',
                'pose' => '-',
                'members' => $this->max_people ? "Maks. {$this->max_people} Orang" : 'Unlimited member',
                'costume' => '-',
                'print' => '-',
                'softfile' => 'G-Drive Link',
            ];
        }
        $decoded = is_array($this->features_json)
            ? $this->features_json
            : json_decode($this->features_json, true);

        return is_array($decoded) ? $decoded : [];
    }

    public function getCategoryLabelAttribute(): string
    {
        $labels = [
            'family_graduation' => 'Family / Graduation',
            'prewedding_indoor' => 'Prewedding Indoor',
            'studio_outdoor' => 'Studio Outdoor',
            'sewa_event' => 'Sewa Event',
            'custom' => 'Custom',
        ];
        return $labels[$this->category_key] ?? $this->category_key;
    }

    /**
     * Generates a dynamic display label like "Paket 1 - Rp 250.000 (Max 5 orang)"
     * while preserving compatibility with existing bookings.
     */
    public function getDisplayLabelAttribute(): string
    {
        $priceFormatted = number_format((float) $this->price / 1000, 0, ',', '.') . 'k';
        if ($this->category_key === 'family_graduation') {
            $maxInfo = $this->max_people ? " (max {$this->max_people} orang)" : '';
            return "{$this->name} {$priceFormatted}{$maxInfo}";
        }
        if ($this->category_key === 'prewedding_indoor') {
            return "{$this->name} {$priceFormatted}";
        }
        return "{$this->name} ({$priceFormatted})";
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->price, 0, ',', '.');
    }

    /**
     * Safely retrieve all active packages or fallback if table is not migrated yet.
     */
    public static function getAllActive()
    {
        try {
            if (Schema::hasTable('booking_packages')) {
                return self::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
            }
        } catch (\Throwable $e) {
            // Fallback below
        }

        return collect([]);
    }
}

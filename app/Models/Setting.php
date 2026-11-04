<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $guarded = [];

    public static function getValue(string $key, $default = null)
    {
        try {
            if (!Schema::hasTable('settings')) {
                return $default;
            }
            $setting = self::where('key', $key)->first();
            return $setting ? $setting->value : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    public static function setValue(string $key, $value, ?string $description = null): void
    {
        try {
            if (!Schema::hasTable('settings')) {
                return;
            }
            $data = ['value' => is_array($value) ? json_encode($value) : $value];
            if ($description !== null) {
                $data['description'] = $description;
            }
            self::updateOrCreate(['key' => $key], $data);
        } catch (\Throwable $e) {
            // Ignore if table not ready
        }
    }
}

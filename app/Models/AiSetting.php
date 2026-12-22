<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiSetting extends Model
{
    protected $fillable = [
        'name',
        'provider',
        'api_key',
        'model',
        'is_active',
        'is_default',
    ];

    protected $casts = [
        'api_key' => 'encrypted',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
    ];

    protected static function booted(): void
    {
        // Pastikan hanya ada 1 API yang menjadi default
        static::saving(function (AiSetting $setting) {
            if ($setting->is_default) {
                static::where('id', '!=', $setting->id)->update(['is_default' => false]);
            }
        });
    }
}
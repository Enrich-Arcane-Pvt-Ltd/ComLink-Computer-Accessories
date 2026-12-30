<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShippingFee extends Model
{
    use HasFactory;

    protected $fillable = [
        'province',
        'city',
        'fee',
        'is_free',
        'is_active',
    ];

    protected $casts = [
        'fee' => 'decimal:2',
        'is_free' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Resolve effective shipping fee for a given city using SystemSetting mode + ShippingFee rules.
     */
    public static function resolveForCity(?string $city): float
    {
        $settings = SystemSetting::first();
        $mode = $settings?->shipping_fee_mode ?? 'free';

        if ($mode === 'free') {
            return 0.0;
        }

        if ($mode === 'fixed') {
            return max(0.0, (float) ($settings?->shipping_fixed_fee ?? 0));
        }

        if ($city) {
            $row = static::where('is_active', true)
                ->whereRaw('LOWER(city) = ?', [strtolower(trim($city))])
                ->first();

            if ($row) {
                return $row->is_free ? 0.0 : max(0.0, (float) $row->fee);
            }
        }

        // Fallback to fixed fee if city-specific rule is not configured
        return max(0.0, (float) ($settings?->shipping_fixed_fee ?? 0));
    }
}

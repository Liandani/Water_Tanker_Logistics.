<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TariffScheme extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category',
        'type',
        'calculation_type',
        'amount',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Calculate the signed price adjustment (positive for addition, negative for discount).
     */
    public function calculateAdjustment(int $volume, float $distance, float $baseSubtotal): float
    {
        $rawAmount = (float) $this->amount;

        $magnitude = match ($this->calculation_type) {
            'per_liter' => $volume * $rawAmount,
            'per_km' => $distance * $rawAmount,
            'percentage' => $baseSubtotal * ($rawAmount / 100),
            default => $rawAmount,
        };

        $signed = $this->type === 'discount' ? -$magnitude : $magnitude;

        return round($signed, 2);
    }

    /**
     * Human-readable representation of this tariff scheme rate.
     */
    public function formattedRate(): string
    {
        $prefix = $this->type === 'discount' ? '- ' : '+ ';
        $amount = (float) $this->amount;

        return match ($this->calculation_type) {
            'per_liter' => $prefix.'Rp '.number_format($amount, 0, ',', '.').'/Liter',
            'per_km' => $prefix.'Rp '.number_format($amount, 0, ',', '.').'/KM',
            'percentage' => $prefix.rtrim(rtrim(number_format($amount, 2, ',', '.'), '0'), ',').'%',
            default => $prefix.'Rp '.number_format($amount, 0, ',', '.'),
        };
    }
}

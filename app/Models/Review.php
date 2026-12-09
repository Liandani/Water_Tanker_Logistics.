<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'customer_id',
        'driver_id',
        'driver_rating',
        'app_satisfaction',
        'ease_of_use',
        'service_speed',
        'recommend_app',
        'review',
        'admin_notes',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'driver_rating' => 'integer',
            'app_satisfaction' => 'integer',
            'recommend_app' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }
}

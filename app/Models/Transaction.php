<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'plan_id',
        'user_id',
        'razorpay_order_id',
        'razorpay_payment_id',
        'amount',
        'base_amount',
        'tax_amount',
        'unit_amount',
        'discount_amount',
        'cycles_charged',
        'anchor_mode',
        'currency',
        'status',
        'payment_method',
        'payment_type',
        'period_start',
        'period_end',
        'payment_date',
        'description',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'base_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'unit_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'cycles_charged' => 'integer',
        'period_start' => 'date:Y-m-d',
        'period_end' => 'date:Y-m-d',
        'payment_date' => 'date:Y-m-d',
    ];
}

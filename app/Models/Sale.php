<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sale extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'sale_number',
        'sale_date',
        'gross_revenue',
        'discount_amount',
        'net_revenue',
        'cogs_amount',
        'gross_profit',
        'payment_method',
        'recorded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'gross_revenue' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'net_revenue' => 'decimal:2',
            'cogs_amount' => 'decimal:2',
            'gross_profit' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}

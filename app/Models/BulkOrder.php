<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BulkOrder extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'reference_number',
        'customer_name',
        'whatsapp_number',
        'event_type',
        'event_date',
        'delivery_time',
        'fulfillment_type',
        'delivery_address',
        'items_summary',
        'subtotal',
        'delivery_fee',
        'additional_fee',
        'discount_amount',
        'total_amount',
        'dp_amount',
        'paid_amount',
        'payment_scheme',
        'status',
        'notes',
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'items_summary' => 'array',
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'additional_fee' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'dp_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}

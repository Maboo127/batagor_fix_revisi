<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'payment_id',
        'gateway',
        'external_transaction_id',
        'order_code',
        'transaction_status',
        'fraud_status',
        'payment_type',
        'gross_amount',
        'signature_valid',
        'is_processed',
        'payload',
        'processed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gross_amount' => 'decimal:2',
            'signature_valid' => 'boolean',
            'is_processed' => 'boolean',
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}

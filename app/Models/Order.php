<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_number',
        'queue_date',
        'queue_number',
        'queue_code',
        'order_source',
        'order_type',
        'table_number',
        'customer_name',
        'customer_phone',
        'bulk_order_id',
        'status',
        'payment_status',
        'payment_method',
        'subtotal',
        'additional_fee',
        'discount_amount',
        'total_amount',
        'estimated_cogs',
        'customer_notes',
        'stock_deducted_at',
        'paid_at',
        'ready_at',
        'completed_at',
        'cancelled_at',
        'status_history',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'queue_date' => 'date',
            'queue_number' => 'integer',
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'subtotal' => 'decimal:2',
            'additional_fee' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'estimated_cogs' => 'decimal:2',
            'stock_deducted_at' => 'datetime',
            'paid_at' => 'datetime',
            'ready_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'status_history' => 'array',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function bulkOrder(): BelongsTo
    {
        return $this->belongsTo(BulkOrder::class);
    }

    public function confirmation(): HasOne
    {
        return $this->hasOne(OrderConfirmation::class);
    }

    public function sale(): HasOne
    {
        return $this->hasOne(Sale::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function appendStatusHistory(OrderStatus $status, ?string $actor = null, ?string $note = null): void
    {
        $history = $this->status_history ?? [];
        $history[] = [
            'status' => $status->value,
            'label' => $status->label(),
            'actor' => $actor ?? 'Sistem',
            'note' => $note,
            'at' => now()->toIso8601String(),
        ];

        $this->status_history = $history;
    }
}

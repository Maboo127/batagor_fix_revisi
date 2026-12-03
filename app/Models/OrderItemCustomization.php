<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemCustomization extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_item_id',
        'product_customization_id',
        'group_name',
        'option_name',
        'extra_price',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'extra_price' => 'decimal:2',
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function productCustomization(): BelongsTo
    {
        return $this->belongsTo(ProductCustomization::class);
    }
}

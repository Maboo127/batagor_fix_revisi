<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'expense_number',
        'category',
        'title',
        'amount',
        'expense_date',
        'payment_method',
        'ingredient_purchase_id',
        'notes',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expense_date' => 'date',
        ];
    }

    public function ingredientPurchase(): BelongsTo
    {
        return $this->belongsTo(IngredientPurchase::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

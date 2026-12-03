<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'cost_price',
        'image_path',
        'is_available',
        'is_popular',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'is_available' => 'boolean',
            'is_popular' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order');
    }

    public function customizations(): HasMany
    {
        return $this->hasMany(ProductCustomization::class)->orderBy('sort_order');
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(ProductRecipe::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function computedUnitCogs(): float
    {
        if ($this->relationLoaded('recipes') ? $this->recipes->isNotEmpty() : $this->recipes()->exists()) {
            $recipes = $this->relationLoaded('recipes') ? $this->recipes : $this->recipes()->with('ingredient')->get();

            return (float) $recipes->sum(function (ProductRecipe $recipe): float {
                $unitCost = (float) ($recipe->ingredient?->average_unit_cost ?? $recipe->ingredient?->last_purchase_price ?? 0);

                return (float) $recipe->quantity_used * $unitCost;
            });
        }

        return (float) $this->cost_price;
    }
}

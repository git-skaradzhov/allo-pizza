<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Ingredient extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'price',
        'portion_weight',
        'is_removable',
        'is_extra',
        'extra_category_ids',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_removable' => 'boolean',
            'is_extra' => 'boolean',
            'extra_category_ids' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_ingredient')
            ->withPivot('is_default');
    }

    /**
     * Whether this extra may be added to the product: an empty category
     * list means every product that allows extras.
     */
    public function isOfferedAsExtraFor(Product $product): bool
    {
        $categoryIds = array_map('intval', $this->extra_category_ids ?? []);

        return $categoryIds === [] || in_array((int) $product->category_id, $categoryIds, true);
    }

    public function priceForVariant(ProductVariant $variant): float
    {
        return \App\Support\ExtraPricing::priceFor($this, $variant);
    }

    public function portionWeightForVariant(ProductVariant $variant): ?string
    {
        return \App\Support\ExtraWeight::for($this, $variant);
    }
}

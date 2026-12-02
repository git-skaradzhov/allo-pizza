<?php

namespace App\Services;

use App\Enums\CartItemType;
use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StoreSetting;
use App\Support\ComboGiftPromotionResult;

/**
 * "Комбо меню": N pizzas of the eligible size earn one gift per order.
 * The condition is fixed in config; the admin switches it on, sets the
 * dates and names the gift in the store settings.
 */
class ComboGiftPromotionService
{
    public function __construct(
        protected StoreService $storeService,
    ) {}

    public function isRunning(?StoreSetting $settings = null): bool
    {
        return ($settings ?? $this->storeService->settings())->isComboPromotionRunning();
    }

    public function evaluate(Cart $cart): ComboGiftPromotionResult
    {
        $cart->loadMissing(['items.product.category', 'items.variant']);

        $lines = $cart->items->map(fn ($item): array => [
            'category_slug' => $item->product?->category?->slug,
            'diameter' => (int) ($item->variant?->diameter ?? 0),
            'quantity' => (int) $item->quantity,
            'is_product' => $item->item_type === CartItemType::Product,
        ])->all();

        return $this->evaluateLines($lines);
    }

    /**
     * @param  array<int, array{category_slug: ?string, diameter: int, quantity: int, is_product?: bool}>  $lines
     */
    public function evaluateLines(array $lines): ComboGiftPromotionResult
    {
        $settings = $this->storeService->settings();

        if (! $this->isRunning($settings)) {
            return new ComboGiftPromotionResult;
        }

        $minQuantity = (int) config('promotions.combo_gift.min_quantity', 2);
        $eligibleQuantity = 0;

        foreach ($lines as $line) {
            if ($this->matches($line)) {
                $eligibleQuantity += (int) $line['quantity'];
            }
        }

        return new ComboGiftPromotionResult(
            enabled: true,
            eligibleQuantity: $eligibleQuantity,
            remainingUntilGift: max(0, $minQuantity - $eligibleQuantity),
            gift: $settings->comboPromotionGift(),
            qualifies: $eligibleQuantity >= $minQuantity,
        );
    }

    public function isVariantEligible(Product $product, ProductVariant $variant): bool
    {
        if (! $this->isRunning()) {
            return false;
        }

        $product->loadMissing('category');

        return $this->matches([
            'category_slug' => $product->category?->slug,
            'diameter' => (int) ($variant->diameter ?? 0),
            'is_product' => true,
        ]);
    }

    public function isProductEligible(Product $product): bool
    {
        if (! $this->isRunning()) {
            return false;
        }

        $product->loadMissing('variants');

        return $product->variants
            ->where('is_active', true)
            ->contains(fn (ProductVariant $variant): bool => $this->isVariantEligible($product, $variant));
    }

    /**
     * @param  array{category_slug: ?string, diameter: int, is_product?: bool}  $line
     */
    protected function matches(array $line): bool
    {
        if (($line['is_product'] ?? true) === false) {
            return false;
        }

        return ($line['category_slug'] ?? null) === config('promotions.combo_gift.eligible_category_slug', 'pizza')
            && (int) ($line['diameter'] ?? 0) === (int) config('promotions.combo_gift.eligible_diameter', 30);
    }
}

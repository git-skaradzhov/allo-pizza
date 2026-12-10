<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\ProductVariant;
use App\Support\ExtraPricing;
use App\Support\ExtraWeight;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MushroomCornExtrasTest extends TestCase
{
    use RefreshDatabase;

    public function test_mushrooms_and_corn_are_offered_as_extras_priced_by_pizza_size(): void
    {
        $standard = new ProductVariant(['extra_price_multiplier' => 1.00, 'extra_weight_bonus_grams' => 0]);
        $large = new ProductVariant(['extra_price_multiplier' => 1.50, 'extra_weight_bonus_grams' => 25]);

        foreach (['Гъби', 'Царевица'] as $name) {
            $ingredient = Ingredient::query()->where('name', $name)->firstOrFail();

            $this->assertTrue($ingredient->is_extra, "$name should be an extra");
            $this->assertTrue($ingredient->is_active, "$name should be active");

            $this->assertSame(0.50, ExtraPricing::priceFor($ingredient, $standard));
            $this->assertSame('50 гр', ExtraWeight::for($ingredient, $standard));

            $this->assertSame(0.75, ExtraPricing::priceFor($ingredient, $large));
            $this->assertSame('75 гр', ExtraWeight::for($ingredient, $large));
        }

        $this->assertTrue(Ingredient::query()->where('name', 'Гъби')->value('is_removable'));
        $this->assertSame(1, Ingredient::query()->where('name', 'Гъби')->count());
    }
}

<?php

use App\Models\Ingredient;
use Illuminate\Database\Migrations\Migration;

/**
 * Offers mushrooms and corn as pizza extras (0.50 € / 50 гр; the 45 см
 * variant's multiplier makes them 0.75 € / 75 гр). Only these two rows are
 * touched so admin edits to the other extras on production are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['Гъби' => 11, 'Царевица' => 12] as $name => $sortOrder) {
            $ingredient = Ingredient::query()->firstOrNew(['name' => $name]);

            $ingredient->fill([
                'price' => 0.50,
                'portion_weight' => '50 гр',
                'sort_order' => $sortOrder,
                'is_extra' => true,
                'is_active' => true,
            ]);

            if (! $ingredient->exists) {
                $ingredient->is_removable = false;
            }

            $ingredient->save();
        }
    }

    public function down(): void
    {
        Ingredient::query()->where('name', 'Гъби')->update([
            'price' => 0,
            'portion_weight' => null,
            'is_extra' => false,
        ]);

        Ingredient::query()->where('name', 'Царевица')->update(['is_active' => false]);
    }
};

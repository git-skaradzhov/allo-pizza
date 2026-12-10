<?php

use App\Models\Category;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lets an extra be limited to some categories (null = offered everywhere
 * extras are allowed). Mushrooms and corn go on pizzas only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ingredients', function (Blueprint $table) {
            $table->json('extra_category_ids')->nullable()->after('is_extra');
        });

        $pizzaCategoryId = Category::query()->where('slug', 'pizza')->value('id');

        if ($pizzaCategoryId) {
            DB::table('ingredients')
                ->whereIn('name', ['Гъби', 'Царевица'])
                ->update(['extra_category_ids' => json_encode([(int) $pizzaCategoryId])]);
        }
    }

    public function down(): void
    {
        Schema::table('ingredients', function (Blueprint $table) {
            $table->dropColumn('extra_category_ids');
        });
    }
};

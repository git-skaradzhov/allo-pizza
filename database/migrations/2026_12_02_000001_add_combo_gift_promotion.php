<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('store_settings', 'combo_promotion_enabled')) {
            Schema::table('store_settings', function (Blueprint $table) {
                $table->boolean('combo_promotion_enabled')->default(false);
                $table->string('combo_promotion_gift')->nullable();
                $table->timestamp('combo_promotion_starts_at')->nullable();
                $table->timestamp('combo_promotion_ends_at')->nullable();
            });
        }

        if (! Schema::hasColumn('orders', 'promo_gift')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('promo_gift')->nullable()->after('promo_code');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'promo_gift')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('promo_gift');
            });
        }

        if (Schema::hasColumn('store_settings', 'combo_promotion_enabled')) {
            Schema::table('store_settings', function (Blueprint $table) {
                $table->dropColumn([
                    'combo_promotion_enabled',
                    'combo_promotion_gift',
                    'combo_promotion_starts_at',
                    'combo_promotion_ends_at',
                ]);
            });
        }
    }
};

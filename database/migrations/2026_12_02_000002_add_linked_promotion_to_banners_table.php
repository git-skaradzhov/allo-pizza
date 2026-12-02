<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('banners', 'linked_promotion')) {
            Schema::table('banners', function (Blueprint $table) {
                $table->string('linked_promotion', 50)->nullable()->after('is_highlighted');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('banners', 'linked_promotion')) {
            Schema::table('banners', function (Blueprint $table) {
                $table->dropColumn('linked_promotion');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add per-order localized estimated delivery snapshot columns to orders.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'estimated_delivery_ar')) {
                $table->string('estimated_delivery_ar')->nullable()->after('free_shipping_locked');
            }
            if (!Schema::hasColumn('orders', 'estimated_delivery_en')) {
                $table->string('estimated_delivery_en')->nullable()->after('estimated_delivery_ar');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $dropCols = [];
            if (Schema::hasColumn('orders', 'estimated_delivery_ar')) {
                $dropCols[] = 'estimated_delivery_ar';
            }
            if (Schema::hasColumn('orders', 'estimated_delivery_en')) {
                $dropCols[] = 'estimated_delivery_en';
            }
            if ($dropCols !== []) {
                $table->dropColumn($dropCols);
            }
        });
    }
};

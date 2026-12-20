<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Preserve 3-decimal OMR baisa precision (1 OMR = 1000 baisa)
            $table->decimal('subtotal', 10, 3)->default(0.000)->change();
            $table->decimal('discount_amount', 10, 3)->default(0.000)->change();
            $table->decimal('shipping_fee', 10, 3)->default(0.000)->change();
            $table->decimal('total', 10, 3)->default(0.000)->change();

            if (!Schema::hasColumn('orders', 'free_shipping_locked')) {
                $table->boolean('free_shipping_locked')->default(false)->after('shipping_fee');
            }
            if (!Schema::hasColumn('orders', 'stockout_resolution')) {
                $table->string('stockout_resolution', 100)->nullable()->after('free_shipping_locked');
            }
            if (!Schema::hasColumn('orders', 'terms_version')) {
                $table->string('terms_version', 64)->nullable()->after('notes');
            }
            if (!Schema::hasColumn('orders', 'terms_accepted_at')) {
                $table->timestamp('terms_accepted_at')->nullable()->after('terms_version');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            foreach (['free_shipping_locked', 'stockout_resolution', 'terms_version', 'terms_accepted_at'] as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

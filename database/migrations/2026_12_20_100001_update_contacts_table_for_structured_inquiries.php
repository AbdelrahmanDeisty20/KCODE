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
        Schema::table('contacts', function (Blueprint $table) {
            if (Schema::hasColumn('contacts', 'phone')) {
                $table->string('phone')->nullable()->change();
            }

            if (!Schema::hasColumn('contacts', 'topic')) {
                $table->string('topic', 64)->nullable()->index()->after('id');
            }
            if (!Schema::hasColumn('contacts', 'products_json')) {
                $table->json('products_json')->nullable()->after('message');
            }
            if (!Schema::hasColumn('contacts', 'routine_json')) {
                $table->json('routine_json')->nullable()->after('products_json');
            }
            if (!Schema::hasColumn('contacts', 'order_reference')) {
                $table->string('order_reference', 100)->nullable()->after('routine_json');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            foreach (['topic', 'products_json', 'routine_json', 'order_reference'] as $col) {
                if (Schema::hasColumn('contacts', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

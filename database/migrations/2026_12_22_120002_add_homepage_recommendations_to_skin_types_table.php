<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skin_types', function (Blueprint $table) {
            $table->json('recommended_skus_json')->nullable()->after('image');
            $table->json('sensitive_recommended_skus_json')->nullable()->after('recommended_skus_json');
        });
    }

    public function down(): void
    {
        Schema::table('skin_types', function (Blueprint $table) {
            $table->dropColumn(['recommended_skus_json', 'sensitive_recommended_skus_json']);
        });
    }
};

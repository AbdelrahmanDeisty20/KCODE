<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add optional nullable user_id so articles default to Dashboard management (null)
     * while supporting optional user/blog_author attribution if ever assigned.
     */
    public function up(): void
    {
        Schema::table('skincare_guide_articles', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('skincare_guide_articles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};

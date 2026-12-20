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
        Schema::table('faqs', function (Blueprint $table) {
            if (!Schema::hasColumn('faqs', 'slug')) {
                $table->string('slug', 100)->nullable()->unique()->after('id');
            }
            if (!Schema::hasColumn('faqs', 'topic_key')) {
                $table->string('topic_key', 64)->nullable()->index()->after('slug');
            }
            if (!Schema::hasColumn('faqs', 'topic_ar')) {
                $table->string('topic_ar')->nullable()->after('topic_key');
            }
            if (!Schema::hasColumn('faqs', 'topic_en')) {
                $table->string('topic_en')->nullable()->after('topic_ar');
            }
            if (!Schema::hasColumn('faqs', 'is_featured')) {
                $table->boolean('is_featured')->default(false)->after('is_active');
            }
            if (!Schema::hasColumn('faqs', 'actions_json')) {
                $table->json('actions_json')->nullable()->after('answer_en');
            }
            if (!Schema::hasColumn('faqs', 'terms_json')) {
                $table->json('terms_json')->nullable()->after('actions_json');
            }

            $table->string('question_ar', 500)->change();
            $table->string('question_en', 500)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('faqs', function (Blueprint $table) {
            foreach (['slug', 'topic_key', 'topic_ar', 'topic_en', 'is_featured', 'actions_json', 'terms_json'] as $col) {
                if (Schema::hasColumn('faqs', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

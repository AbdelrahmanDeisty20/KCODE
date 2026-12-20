<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create database tables for the controllable KCODE Skincare Guide API & Dashboard.
     */
    public function up(): void
    {
        Schema::create('skincare_guide_settings', function (Blueprint $table) {
            $table->id();
            $table->string('title_ar')->default('دليل العناية');
            $table->string('title_en')->default('Skincare Guide');
            $table->string('title_emphasis_ar')->nullable();
            $table->string('title_emphasis_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->json('topics_json')->nullable();
            $table->json('home_sections_json')->nullable();
            $table->string('methodology_title_ar')->nullable();
            $table->string('methodology_title_en')->nullable();
            $table->json('methodology_paragraphs_ar')->nullable();
            $table->json('methodology_paragraphs_en')->nullable();
            $table->string('outro_title_ar')->nullable();
            $table->string('outro_title_en')->nullable();
            $table->text('outro_description_ar')->nullable();
            $table->text('outro_description_en')->nullable();
            $table->string('outro_cta_text_ar')->nullable();
            $table->string('outro_cta_text_en')->nullable();
            $table->string('outro_cta_route')->default('/routine');
            $table->string('back_label_ar')->default('العودة إلى الدليل');
            $table->string('back_label_en')->default('Back to the guide');
            $table->string('read_next_label_ar')->default('اقرأ أيضًا');
            $table->string('read_next_label_en')->default('Read next');
            $table->string('byline_label_ar')->default('من فريق KCODE');
            $table->string('byline_label_en')->default('By KCODE');
            $table->string('sources_title_default_ar')->default('المصادر التي راجعناها');
            $table->string('sources_title_default_en')->default('Sources We Reviewed');
            $table->string('seo_canonical_ar')->nullable();
            $table->string('seo_canonical_en')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('skincare_guide_articles', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('guide_id')->nullable()->unique();
            $table->string('slug')->unique();
            $table->string('topic_key', 64)->default('routines')->index();
            $table->unsignedTinyInteger('topic_id')->default(1);
            $table->string('badge_ar', 100)->nullable();
            $table->string('badge_en', 100)->nullable();
            $table->string('home_section', 64)->default('highlights')->index();
            $table->integer('sort_order')->default(0);
            $table->integer('filter_order')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('reading_time_minutes')->default(1);
            $table->string('reading_time_ar', 100)->nullable();
            $table->string('reading_time_en', 100)->nullable();

            // Featured showcase card copy
            $table->string('featured_eyebrow_ar')->nullable();
            $table->string('featured_eyebrow_en')->nullable();
            $table->string('featured_title_ar')->nullable();
            $table->string('featured_title_en')->nullable();
            $table->string('featured_subtitle_ar')->nullable();
            $table->string('featured_subtitle_en')->nullable();
            $table->text('featured_description_ar')->nullable();
            $table->text('featured_description_en')->nullable();
            $table->string('featured_cta_text_ar')->nullable();
            $table->string('featured_cta_text_en')->nullable();

            // Core bilingual article fields
            $table->string('byline_ar')->nullable();
            $table->string('byline_en')->nullable();
            $table->string('title_ar', 500);
            $table->string('title_en', 500);
            $table->string('card_title_ar', 500)->nullable();
            $table->string('card_title_en', 500)->nullable();
            $table->text('summary_ar')->nullable();
            $table->text('summary_en')->nullable();
            $table->text('card_summary_ar')->nullable();
            $table->text('card_summary_en')->nullable();
            $table->text('answer_ar')->nullable();
            $table->text('answer_en')->nullable();
            $table->string('answer_jump_label_ar')->nullable();
            $table->string('answer_jump_label_en')->nullable();
            $table->string('answer_jump_target', 100)->nullable();

            // Visual cover & alt text
            $table->string('cover_image')->nullable();
            $table->string('cover_variant', 100)->nullable();
            $table->text('image_alt_ar')->nullable();
            $table->text('image_alt_en')->nullable();

            // Interactive options & structured body
            $table->string('layout_variant', 64)->default('short');
            $table->boolean('has_in_page_nav')->default(false);
            $table->string('in_page_nav_title_ar')->nullable();
            $table->string('in_page_nav_title_en')->nullable();
            $table->boolean('has_calculator')->default(false);
            $table->json('calculator_config')->nullable();
            $table->json('sections_json')->nullable();

            // Examples drawer, sources drawer, read next
            $table->string('examples_title_ar')->nullable();
            $table->string('examples_title_en')->nullable();
            $table->text('examples_note_ar')->nullable();
            $table->text('examples_note_en')->nullable();
            $table->string('sources_title_ar')->nullable();
            $table->string('sources_title_en')->nullable();
            $table->json('sources_json')->nullable();
            $table->string('read_next_slug')->nullable()->index();

            // Search index & SEO metadata
            $table->text('search_priority')->nullable();
            $table->longText('search_keywords')->nullable();
            $table->string('seo_title_ar', 500)->nullable();
            $table->string('seo_title_en', 500)->nullable();
            $table->text('meta_description_ar')->nullable();
            $table->text('meta_description_en')->nullable();
            $table->timestamps();
        });

        Schema::create('skincare_guide_article_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')
                ->constrained('skincare_guide_articles')
                ->cascadeOnDelete();
            $table->foreignId('product_id')
                ->nullable()
                ->constrained('products')
                ->nullOnDelete();
            $table->string('sku', 64)->index();
            $table->string('display_role', 64)->default('comparison')->index();
            $table->string('section_anchor', 64)->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('hide_when_out_of_stock')->default(true);
            $table->string('badge_ar')->nullable();
            $table->string('badge_en')->nullable();
            $table->string('title_override_ar')->nullable();
            $table->string('title_override_en')->nullable();
            $table->string('size_override', 100)->nullable();
            $table->text('pick_for_ar')->nullable();
            $table->text('pick_for_en')->nullable();
            $table->text('reason_ar')->nullable();
            $table->text('reason_en')->nullable();
            $table->text('caution_ar')->nullable();
            $table->text('caution_en')->nullable();
            $table->string('cta_label_ar')->nullable();
            $table->string('cta_label_en')->nullable();
            $table->timestamps();

            $table->unique(['article_id', 'sku', 'display_role'], 'sg_article_sku_role_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('skincare_guide_article_products');
        Schema::dropIfExists('skincare_guide_articles');
        Schema::dropIfExists('skincare_guide_settings');
    }
};

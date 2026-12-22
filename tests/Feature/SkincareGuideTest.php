<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SkincareGuideArticle;
use App\Models\SkincareGuideSetting;
use App\Models\SubCategory;
use App\Models\User;
use App\Support\StaticCache;
use Database\Seeders\SyncSkincareGuideSeeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SkincareGuideTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropAllTables();

        $migrations = glob(database_path('migrations/*.php'));
        sort($migrations);

        $skipMigrations = [
            '2026_07_26_154500_change_order_status_to_enum_in_orders_table.php',
            '2026_11_12_000001_fix_product_short_name_ar.php',
            '2026_11_18_115000_prefix_categories_and_brands_image_paths.php',
        ];

        foreach ($migrations as $file) {
            if (in_array(basename($file), $skipMigrations, true)) {
                continue;
            }

            $migration = require $file;
            if (is_object($migration) && method_exists($migration, 'up')) {
                $migration->up();
            }
        }

        StaticCache::flushAll();
    }

    private function seedCatalogProductsForGuide(): array
    {
        $brand = Brand::create([
            'name_ar' => 'دكتور ألثيا',
            'name_en' => 'Dr.Althea',
            'slug'    => 'dr-althea',
            'status'  => 'active',
        ]);

        $cat = Category::create([
            'name_ar' => 'مرطب',
            'name_en' => 'Moisturizer',
            'slug'    => 'moisturizer',
            'status'  => 'active',
        ]);

        $subCat = SubCategory::create([
            'category_id' => $cat->id,
            'name_ar'     => 'كريم مرطب',
            'name_en'     => 'Gel Cream',
            'slug'        => 'gel-cream',
            'status'      => 'active',
        ]);

        $specs = [
            'KC0089' => ['id_offset' => 1, 'name' => '345 Relief Cream', 'size' => '50 mL', 'stock' => 25],
            'KC0238' => ['id_offset' => 2, 'name' => '345 Relief Serum', 'size' => '30 mL', 'stock' => 18],
            'KC0090' => ['id_offset' => 3, 'name' => '345 Relief Cream Mist', 'size' => '60 mL', 'stock' => 12],
            'KC0223' => ['id_offset' => 4, 'name' => 'Oat-In Calming Gel Cream', 'size' => '100 mL', 'stock' => 15],
            'KC0252' => ['id_offset' => 5, 'name' => 'Barrier Reboot Water Gel Cream', 'size' => '100 mL', 'stock' => 10],
            'KC0060' => ['id_offset' => 6, 'name' => 'TXA Niacinamide Capsule Cream', 'size' => '55 g', 'stock' => 20],
            'KC0077' => ['id_offset' => 7, 'name' => 'Relief Sun: Rice + Probiotics SPF50+ PA++++', 'size' => '50 mL', 'stock' => 30],
            'KC0076' => ['id_offset' => 8, 'name' => 'Relief Sun Aqua-Fresh: Rice + B5 SPF50+ PA++++', 'size' => '50 mL', 'stock' => 22],
            'KC0007' => ['id_offset' => 9, 'name' => 'Zero-cast Moisturizing Finish Sunscreen', 'size' => '50 mL', 'stock' => 14],
            'KC0115' => ['id_offset' => 10, 'name' => 'Madagascar Centella Hyalu-Cica Water-Fit Sun Serum SPF50+ PA++++', 'size' => '50 mL', 'stock' => 40],
            'KC0217' => ['id_offset' => 11, 'name' => 'Hyaluronic Acid Watery Sun Gel SPF50+ PA++++', 'size' => '50 mL', 'stock' => 19],
            'KC0140' => ['id_offset' => 12, 'name' => 'DIVE IN Low Molecular Hyaluronic Acid Cleansing Foam', 'size' => '150 mL', 'stock' => 16],
            'KC0019' => ['id_offset' => 13, 'name' => 'Rice Ceramide 7 Hydrating Barrier Serum', 'size' => '50 mL', 'stock' => 11],
            'KC0155' => ['id_offset' => 14, 'name' => 'Advanced Snail 92 All In One Cream', 'size' => '100 mL', 'stock' => 13],
        ];

        $products = [];
        foreach ($specs as $sku => $meta) {
            $products[$sku] = Product::create([
                'name_ar'         => $meta['name'],
                'name_en'         => $meta['name'],
                'short_name_ar'   => $meta['name'],
                'short_name_en'   => $meta['name'],
                'description_ar'  => 'وصف المنتج',
                'description_en'  => 'Product description',
                'ingredients_ar'  => 'ماء',
                'ingredients_en'  => 'Water',
                'how_to_use_ar'   => 'ضعه يومياً',
                'how_to_use_en'   => 'Apply daily',
                'category_id'     => $cat->id,
                'sub_category_id' => $subCat->id,
                'brand_id'        => $brand->id,
                'price'           => 9.900,
                'size'            => $meta['size'],
                'stock'           => $meta['stock'],
                'sku'             => $sku,
                'status'          => 'active',
            ]);
        }

        return $products;
    }

    public function test_seeder_and_index_api_work_in_both_locales_and_filter_topics(): void
    {
        $this->seedCatalogProductsForGuide();
        $this->seed(SyncSkincareGuideSeeder::class);

        // Idempotent second run must not duplicate rows
        $this->seed(SyncSkincareGuideSeeder::class);
        $this->assertDatabaseCount('skincare_guide_settings', 1);
        $this->assertDatabaseCount('skincare_guide_articles', 11);
        $this->assertDatabaseCount('skincare_guide_article_products', 14);
        $this->assertTrue(File::exists(storage_path('app/public/skincare-guide/covers/dr-althea-345.png')));

        // EN Index
        $enRes = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/skincare-guide');

        $enRes->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.guide.title', 'Skincare Guide')
            ->assertJsonPath('data.guide.topics.3.label', 'Skin Concerns')
            ->assertJsonPath('data.featured.slug', 'dr-althea-345-cream-serum-mist')
            ->assertJsonPath('data.featured.featured.cta_text', 'Compare all three')
            ->assertJsonCount(5, 'data.guide.topics')
            ->assertJsonCount(11, 'data.articles')
            ->assertJsonCount(3, 'data.sections.highlights')
            ->assertJsonCount(4, 'data.sections.labels')
            ->assertJsonCount(3, 'data.sections.daily_routine');

        // AR Index
        $arRes = $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson('/api/skincare-guide');

        $arRes->assertOk()
            ->assertJsonPath('data.guide.title', 'دليل العناية')
            ->assertJsonPath('data.guide.outro.cta_route', '/routine')
            ->assertJsonCount(2, 'data.guide.methodology.paragraphs');

        // Filter by comparisons -> returns filter_order 0 (relief-sun) before filter_order 1 (dr-althea-345)
        $cmpRes = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/skincare-guide?topic=comparisons');

        $cmpRes->assertOk()
            ->assertJsonPath('data.active_topic', 'comparisons')
            ->assertJsonCount(2, 'data.articles')
            ->assertJsonPath('data.articles.0.slug', 'beauty-of-joseon-relief-sun-vs-aqua-fresh')
            ->assertJsonPath('data.articles.1.slug', 'dr-althea-345-cream-serum-mist');
    }

    public function test_article_detail_endpoints_return_structured_blocks_and_live_sku_products(): void
    {
        $products = $this->seedCatalogProductsForGuide();
        $this->seed(SyncSkincareGuideSeeder::class);

        // 1. Comparison article with live DB product ID resolution by SKU (even though IDs differ from product-map.csv)
        $res102 = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/skincare-guide/dr-althea-345-cream-serum-mist');

        $res102->assertOk()
            ->assertJsonPath('data.guide_id', 102)
            ->assertJsonPath('data.read_next.slug', 'hyaluronic-acid-serum-or-moisturizer')
            ->assertJsonCount(3, 'data.sections')
            ->assertJsonPath('data.sections.1.type', 'pairblock')
            ->assertJsonCount(3, 'data.sections.1.products')
            ->assertJsonPath('data.sections.1.products.0.sku', 'KC0089')
            ->assertJsonPath('data.sections.1.products.0.product_id', $products['KC0089']->id)
            ->assertJsonPath('data.sections.1.products.0.product_url', '/product/' . $products['KC0089']->id . '?lang=en')
            ->assertJsonCount(3, 'data.sources.items');

        // 2. Research article with chart & in-page nav + numeric lookup
        $res24 = $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson('/api/skincare-guide/24');

        $res24->assertOk()
            ->assertJsonPath('data.slug', 'double-cleansing-at-night')
            ->assertJsonPath('data.has_in_page_nav', true)
            ->assertJsonCount(4, 'data.in_page_nav.items')
            ->assertJsonPath('data.sections.1.type', 'chartblock')
            ->assertJsonPath('data.sections.1.chart.bars.0.percent', 59.3)
            ->assertJsonPath('data.sections.1.chart.bars.2.percent', 5.8);

        // 3. Calculator article (ppm) — verifies EN '55 g' and AR 'فريق KCODE' + '55 غ'
        $res103 = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/skincare-guide/skincare-ppm-to-percent');

        $res103->assertOk()
            ->assertJsonPath('data.byline', 'By KCODE')
            ->assertJsonPath('data.has_calculator', true)
            ->assertJsonPath('data.calculator.default_value', '50,000')
            ->assertJsonPath('data.calculator.default_output', '5%')
            ->assertJsonPath('data.sections.0.formula.percent', '5%')
            ->assertJsonPath('data.sections.2.products.0.sku', 'KC0060')
            ->assertJsonPath('data.sections.2.products.0.size', '55 g');

        $res103Ar = $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson('/api/skincare-guide/skincare-ppm-to-percent')
            ->assertOk();
        $res103Ar->assertJsonPath('data.byline', 'فريق KCODE')
            ->assertJsonPath('data.sections.2.products.0.size', '55 غ');

        // Verify AR size localization across comparison article overrides (50 مل, 30 مل, 60 مل)
        $res102Ar = $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson('/api/skincare-guide/dr-althea-345-cream-serum-mist')
            ->assertOk();
        $res102Ar->assertJsonPath('data.byline', 'فريق KCODE')
            ->assertJsonPath('data.sections.1.products.0.size', '50 مل')
            ->assertJsonPath('data.sections.1.products.1.size', '30 مل')
            ->assertJsonPath('data.sections.1.products.2.size', '60 مل');

        // 4. Examples drawer article
        $res9 = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/skincare-guide/evening-skincare-order');

        $res9->assertOk()
            ->assertJsonCount(3, 'data.examples.items')
            ->assertJsonPath('data.examples.items.0.sku', 'KC0140');

        // 5. Non-existent article returns 404
        $this->getJson('/api/skincare-guide/non-existent-article-slug')->assertStatus(404);
    }

    public function test_oily_skin_picks_hide_out_of_stock_choices_in_real_time_despite_cache(): void
    {
        $this->seedCatalogProductsForGuide();
        $this->seed(SyncSkincareGuideSeeder::class);

        // Warm article cache when both KC0223 and KC0252 are in stock
        $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/skincare-guide/oily-skin-moisturizer')
            ->assertOk()
            ->assertJsonPath('data.picks_availability.available_count', 2)
            ->assertJsonCount(2, 'data.sections.2.products')
            ->assertJsonPath('data.sections.2.heading', 'Two Lightweight Moisturizers for Oily Skin');

        // Simulate raw stock decrement (no Eloquent observer triggered!) on KC0223
        Product::where('sku', 'KC0223')->update(['stock' => 0]);

        $oneLeftRes = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/skincare-guide/oily-skin-moisturizer');

        $oneLeftRes->assertOk()
            ->assertJsonPath('data.picks_availability.total_count', 2)
            ->assertJsonPath('data.picks_availability.available_count', 1)
            ->assertJsonCount(1, 'data.sections.2.products')
            ->assertJsonPath('data.sections.2.products.0.sku', 'KC0252')
            ->assertJsonPath('data.sections.2.heading', 'A Lightweight Moisturizer for Oily Skin')
            ->assertJsonPath('data.answer_jump.label', 'See our available moisturizer pick')
            ->assertJsonPath('data.sections.2.shop_cta.category_id', 5)
            ->assertJsonPath('data.sections.2.shop_cta.skin_type_id', 1);

        // Both out of stock -> editorial sections & shop CTA remain intact while purchase choices and answer_jump are null/hidden
        Product::where('sku', 'KC0252')->update(['stock' => 0]);

        $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson('/api/skincare-guide/oily-skin-moisturizer')
            ->assertOk()
            ->assertJsonPath('data.picks_availability.available_count', 0)
            ->assertJsonPath('data.answer_jump', null)
            ->assertJsonCount(0, 'data.sections.2.products')
            ->assertJsonPath('data.sections.2.shop_cta.url', '/shop?lang=ar&category_id=5&skin_type_id=1&in_stock=1');
    }

    public function test_bilingual_search_supports_arabic_english_numerals_and_compounds(): void
    {
        $this->seedCatalogProductsForGuide();
        $this->seed(SyncSkincareGuideSeeder::class);

        $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson('/api/skincare-guide/search?q=' . urlencode('التنظيف المزدوج'))
            ->assertOk()
            ->assertJsonPath('data.results.0.slug', 'double-cleansing-at-night');

        $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/skincare-guide/search?q=' . urlencode('٥٠٠٠٠ ppm'))
            ->assertOk()
            ->assertJsonPath('data.results.0.slug', 'skincare-ppm-to-percent');

        $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/skincare-guide/search?q=' . urlencode('dralthea mist'))
            ->assertOk()
            ->assertJsonPath('data.results.0.slug', 'dr-althea-345-cream-serum-mist');

        $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson('/api/skincare-guide/search?q=5')
            ->assertOk()
            ->assertJsonPath('data.results.0.slug', 'skincare-ppm-to-percent');

        $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/skincare-guide/search?q=' . urlencode('50000 ppm'))
            ->assertOk()
            ->assertJsonPath('data.results.0.slug', 'skincare-ppm-to-percent');

        $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson('/api/skincare-guide/search?q=' . urlencode('دبل كلينز'))
            ->assertOk()
            ->assertJsonPath('data.results.0.slug', 'double-cleansing-at-night');

        $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson('/api/skincare-guide/search?q=' . urlencode('ريليف صن'))
            ->assertOk()
            ->assertJsonPath('data.results.0.slug', 'beauty-of-joseon-relief-sun-vs-aqua-fresh');

        $this->getJson('/api/skincare-guide/search?q=the')
            ->assertOk()
            ->assertJsonPath('data.count', 0);
    }

    public function test_dashboard_model_updates_invalidate_cache_and_sitemap(): void
    {
        $this->seedCatalogProductsForGuide();
        $this->seed(SyncSkincareGuideSeeder::class);

        // Warm caches
        $this->withHeaders(['Accept-Language' => 'en'])->getJson('/api/skincare-guide')->assertOk();
        $this->get('/api/sitemap.xml')->assertOk();

        // Update article directly in DB (as Dashboard does)
        $article = SkincareGuideArticle::where('slug', 'dry-skin-after-washing')->firstOrFail();
        $article->update([
            'title_en' => 'Updated Tight Skin Guide Title',
        ]);

        // Reflects immediately via cache observer without re-running seeders
        $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/skincare-guide/dry-skin-after-washing')
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated Tight Skin Guide Title');

        $sitemap = $this->get('/api/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('/skincare-guide/dry-skin-after-washing', $sitemap);
        $this->assertStringContainsString('/skincare-guide</loc>', $sitemap);

        // Update settings singleton
        $setting = SkincareGuideSetting::firstOrFail();
        $setting->update(['title_en' => 'KCODE Edited Guide']);

        $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/skincare-guide')
            ->assertOk()
            ->assertJsonPath('data.guide.title', 'KCODE Edited Guide');
    }

    public function test_filament_admin_resources_render_cleanly_for_dashboard_control(): void
    {
        $this->seedCatalogProductsForGuide();
        $this->seed(SyncSkincareGuideSeeder::class);

        $admin = User::create([
            'name'     => 'Admin Tester',
            'email'    => 'admin-guide@kcode.test',
            'password' => bcrypt('secret123'),
            'type'     => 'admin',
            'status'   => 'active',
        ]);

        $article = SkincareGuideArticle::firstOrFail();
        $setting = SkincareGuideSetting::firstOrFail();

        $this->assertNull($article->user_id);

        $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/skincare-guide/' . $article->slug)
            ->assertOk()
            ->assertJsonPath('data.user_id', null)
            ->assertJsonPath('data.author', null);

        $this->actingAs($admin)
            ->get('/admin/skincare-guide-articles')
            ->assertOk()
            ->assertSee($article->slug)
            ->assertSee('From Dashboard');

        // Optional user attribution renders user name + type in Dashboard & API cleanly
        $author = User::create([
            'name'     => 'KCODE Writer',
            'email'    => 'writer-guide@kcode.test',
            'password' => bcrypt('secret123'),
            'type'     => 'blog_author',
            'status'   => 'active',
        ]);
        $article->update(['user_id' => $author->id]);

        $this->actingAs($admin)
            ->get('/admin/skincare-guide-articles')
            ->assertOk()
            ->assertSee('KCODE Writer (Blog Author)');

        $this->actingAs($admin)
            ->withSession(['locale' => 'ar'])
            ->get('/admin/skincare-guide-articles')
            ->assertOk()
            ->assertSee('من الداشبورد')
            ->assertSee('KCODE Writer (كاتب مقالات)');

        $this->withSession(['locale' => 'en']);

        $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/skincare-guide/' . $article->slug)
            ->assertOk()
            ->assertJsonPath('data.user_id', $author->id)
            ->assertJsonPath('data.author.name', 'KCODE Writer')
            ->assertJsonPath('data.author.type', 'blog_author');

        $this->actingAs($admin)
            ->get('/admin/skincare-guide-articles/create')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/skincare-guide-articles/' . $article->id . '/edit')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/skincare-guide-settings')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/skincare-guide-settings/' . $setting->id . '/edit')
            ->assertOk();
    }
}

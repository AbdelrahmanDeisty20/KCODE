<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\SkincareGuideArticle;
use App\Models\SkincareGuideArticleProduct;
use App\Models\SkincareGuideSetting;
use App\Support\StaticCache;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class SyncSkincareGuideSeeder extends Seeder
{
    /**
     * Seed KCODE Skincare Guide global settings, 11 bilingual articles, linked products,
     * scientific sources, search metadata, and cover images into the database & public storage.
     */
    public function run(): void
    {
        $seedPath = database_path('seeders/data/skincare_guide/guide_seed.json');
        if (!File::exists($seedPath)) {
            throw new RuntimeException('Skincare guide seed JSON not found at database/seeders/data/skincare_guide/guide_seed.json');
        }

        $payload = json_decode(File::get($seedPath), true);
        if (!is_array($payload) || empty($payload['articles'])) {
            throw new RuntimeException('Invalid skincare guide seed payload.');
        }

        $this->publishAssetsToStorage();

        $productIdsBySku = Product::query()
            ->whereNotNull('sku')
            ->pluck('id', 'sku')
            ->mapWithKeys(fn ($id, $sku) => [strtoupper(trim((string) $sku)) => $id])
            ->all();

        DB::transaction(function () use ($payload, $productIdsBySku): void {
            if (!empty($payload['settings'])) {
                SkincareGuideSetting::updateOrCreate(
                    ['id' => 1],
                    $payload['settings']
                );
            }

            foreach ($payload['articles'] as $articleRow) {
                $products = $articleRow['products'] ?? [];
                unset($articleRow['products']);

                $article = SkincareGuideArticle::updateOrCreate(
                    ['slug' => $articleRow['slug']],
                    $articleRow
                );

                $keptKeys = [];
                foreach ($products as $prodRow) {
                    $sku = strtoupper(trim((string) $prodRow['sku']));
                    $role = (string) ($prodRow['display_role'] ?? 'comparison');
                    $keptKeys[] = "{$sku}|{$role}";

                    SkincareGuideArticleProduct::updateOrCreate(
                        [
                            'article_id'   => $article->id,
                            'sku'          => $sku,
                            'display_role' => $role,
                        ],
                        [
                            'product_id'             => $productIdsBySku[$sku] ?? null,
                            'section_anchor'         => $prodRow['section_anchor'] ?? null,
                            'sort_order'             => (int) ($prodRow['sort_order'] ?? 0),
                            'is_active'              => (bool) ($prodRow['is_active'] ?? true),
                            'hide_when_out_of_stock' => (bool) ($prodRow['hide_when_out_of_stock'] ?? true),
                            'badge_ar'               => $prodRow['badge_ar'] ?? null,
                            'badge_en'               => $prodRow['badge_en'] ?? null,
                            'title_override_ar'      => $prodRow['title_override_ar'] ?? null,
                            'title_override_en'      => $prodRow['title_override_en'] ?? null,
                            'size_override'          => $prodRow['size_override'] ?? null,
                            'pick_for_ar'            => $prodRow['pick_for_ar'] ?? null,
                            'pick_for_en'            => $prodRow['pick_for_en'] ?? null,
                            'reason_ar'              => $prodRow['reason_ar'] ?? null,
                            'reason_en'              => $prodRow['reason_en'] ?? null,
                            'caution_ar'             => $prodRow['caution_ar'] ?? null,
                            'caution_en'             => $prodRow['caution_en'] ?? null,
                            'cta_label_ar'           => $prodRow['cta_label_ar'] ?? null,
                            'cta_label_en'           => $prodRow['cta_label_en'] ?? null,
                        ]
                    );
                }

                // Clean stale seeded entries only if products list is authoritative on initial sync
                $existingRows = SkincareGuideArticleProduct::where('article_id', $article->id)->get();
                foreach ($existingRows as $existing) {
                    $composite = strtoupper(trim((string) $existing->sku)) . '|' . $existing->display_role;
                    if (!in_array($composite, $keptKeys, true)) {
                        $existing->delete();
                    }
                }
            }
        });

        StaticCache::forget('skincare_guide', 'sitemap');
        $this->command?->info('Seeded Skincare Guide settings and ' . count($payload['articles']) . ' bilingual articles cleanly.');
    }

    private function publishAssetsToStorage(): void
    {
        $sourceRoot = database_path('seeders/assets/skincare_guide');
        $sourceCovers = database_path('seeders/assets/skincare_guide/covers');
        $targetRoot = storage_path('app/public/skincare-guide');
        $targetCovers = storage_path('app/public/skincare-guide/covers');

        if (!File::exists($targetRoot)) {
            File::makeDirectory($targetRoot, 0755, true, true);
        }
        if (!File::exists($targetCovers)) {
            File::makeDirectory($targetCovers, 0755, true, true);
        }

        if (File::isDirectory($sourceRoot)) {
            foreach (File::files($sourceRoot) as $file) {
                File::copy($file->getPathname(), $targetRoot . '/' . $file->getFilename());
            }
        }

        if (File::isDirectory($sourceCovers)) {
            foreach (File::files($sourceCovers) as $file) {
                File::copy($file->getPathname(), $targetCovers . '/' . $file->getFilename());
            }
        }
    }
}

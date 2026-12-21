<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\City;
use App\Models\Concern;
use App\Models\Country;
use App\Models\PresetRoutine;
use App\Models\Product;
use App\Models\ProductConcern;
use App\Models\State;
use App\Models\SubCategory;
use App\Support\StaticCache;
use Database\Seeders\Support\PresetRoutineEnglishBuilder;
use Database\Seeders\Support\R479DataHelper;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class FixDec07DatabaseStateSeeder extends Seeder
{
    private const PATCH_SKUS = ['KC0131', 'KC0153', 'KC0167', 'KC0240', 'KC0241'];

    private const SUNSCREEN_SPEC_SKUS = [
        'KC0007', 'KC0159', 'KC0161', 'KC0203', 'KC0204',
        'KC0215', 'KC0216', 'KC0217', 'KC0218', 'KC0225',
    ];

    private const INCI_NOTE_SKUS = ['KC0166', 'KC0180', 'KC0181'];

    /**
     * Apply all non-destructive Dec 07 QA database fixes without truncating tables or regenerating primary keys.
     */
    public function run(): void
    {
        $this->call(CookiePolicySeeder::class);

        $snapshotBySku = $this->loadSnapshotBySku();
        $productsData = $this->loadJsonAssoc('database/seeders/data/r479_products.json');
        $pagesData = $this->loadJsonAssoc('database/seeders/data/r479_compact_pages.json');

        DB::transaction(function () use ($snapshotBySku, $productsData, $pagesData) {
            $this->syncMissingOmanGovernorates();
            $this->syncSpotTreatmentCategoryAndPatches($snapshotBySku);
            $this->deduplicateConcernsAndAttachPivots($snapshotBySku, $productsData);
            $this->syncProductSpecsInciAndPunctuation($snapshotBySku, $productsData, $pagesData);
            $this->syncWomenPresetRoutines();
            $this->syncMenPresetRoutines();
        });

        StaticCache::flushAll();
        $this->command?->info('Dec 07 non-destructive database state fixes applied cleanly.');
    }

    private function loadJsonAssoc(string $relativePath): array
    {
        $fullPath = base_path($relativePath);

        return File::exists($fullPath) ? (json_decode(File::get($fullPath), true) ?? []) : [];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function loadSnapshotBySku(): array
    {
        $rows = $this->loadJsonAssoc('database/seeders/data/r479_master_snapshot.json');
        $bySku = [];
        foreach ($rows as $row) {
            if (!empty($row['SKU'])) {
                $bySku[$row['SKU']] = $row;
            }
        }

        return $bySku;
    }

    private function syncMissingOmanGovernorates(): void
    {
        $oman = Country::where('name_en', 'Sultanate of Oman')
            ->orWhere('name_ar', 'سلطنة عمان')
            ->first();

        if (!$oman) {
            return;
        }

        $missingGovernorates = [
            [
                'state' => ['name_ar' => 'مسندم', 'name_en' => 'Musandam'],
                'cities' => [
                    ['name_ar' => 'خصب', 'name_en' => 'Khasab', 'fee' => 3.50],
                    ['name_ar' => 'دبا', 'name_en' => 'Dibba', 'fee' => 3.50],
                    ['name_ar' => 'بخا', 'name_en' => 'Bukha', 'fee' => 3.50],
                ],
            ],
            [
                'state' => ['name_ar' => 'البريمي', 'name_en' => 'Al Buraimi'],
                'cities' => [
                    ['name_ar' => 'البريمي', 'name_en' => 'Al Buraimi', 'fee' => 3.00],
                    ['name_ar' => 'محضة', 'name_en' => 'Mahdah', 'fee' => 3.00],
                ],
            ],
            [
                'state' => ['name_ar' => 'الظاهرة', 'name_en' => 'Ad Dhahirah'],
                'cities' => [
                    ['name_ar' => 'عبري', 'name_en' => 'Ibri', 'fee' => 3.00],
                    ['name_ar' => 'ينقل', 'name_en' => 'Yanqul', 'fee' => 3.00],
                    ['name_ar' => 'ضنك', 'name_en' => 'Dhank', 'fee' => 3.00],
                ],
            ],
            [
                'state' => ['name_ar' => 'شمال الشرقية', 'name_en' => 'Ash Sharqiyah North'],
                'cities' => [
                    ['name_ar' => 'إبراء', 'name_en' => 'Ibra', 'fee' => 2.50],
                    ['name_ar' => 'المضيبي', 'name_en' => 'Al Mudhaibi', 'fee' => 3.00],
                    ['name_ar' => 'بدية', 'name_en' => 'Bidiyah', 'fee' => 3.00],
                ],
            ],
            [
                'state' => ['name_ar' => 'جنوب الشرقية', 'name_en' => 'Ash Sharqiyah South'],
                'cities' => [
                    ['name_ar' => 'صور', 'name_en' => 'Sur', 'fee' => 3.00],
                    ['name_ar' => 'جعلان بني بو علي', 'name_en' => 'Jaalan Bani Bu Ali', 'fee' => 3.50],
                    ['name_ar' => 'الكامل والوافي', 'name_en' => 'Al Kamil Wal Wafi', 'fee' => 3.50],
                ],
            ],
            [
                'state' => ['name_ar' => 'الوسطى', 'name_en' => 'Al Wusta'],
                'cities' => [
                    ['name_ar' => 'هيما', 'name_en' => 'Haima', 'fee' => 4.00],
                    ['name_ar' => 'الدقم', 'name_en' => 'Duqm', 'fee' => 4.00],
                    ['name_ar' => 'محوت', 'name_en' => 'Mahout', 'fee' => 4.00],
                ],
            ],
        ];

        foreach ($missingGovernorates as $gov) {
            $state = State::where('country_id', $oman->id)
                ->where(function ($q) use ($gov) {
                    $q->where('name_en', $gov['state']['name_en'])
                      ->orWhere('name_ar', $gov['state']['name_ar']);
                })
                ->first();

            if (!$state) {
                $state = State::create([
                    'country_id' => $oman->id,
                    'name_ar'    => $gov['state']['name_ar'],
                    'name_en'    => $gov['state']['name_en'],
                    'is_active'  => true,
                ]);
            }

            foreach ($gov['cities'] as $cityData) {
                $city = City::where('country_id', $oman->id)
                    ->where('state_id', $state->id)
                    ->where(function ($q) use ($cityData) {
                        $q->where('name_en', $cityData['name_en'])
                          ->orWhere('name_ar', $cityData['name_ar']);
                    })
                    ->first();

                if (!$city) {
                    City::create([
                        'country_id'   => $oman->id,
                        'state_id'     => $state->id,
                        'name_ar'      => $cityData['name_ar'],
                        'name_en'      => $cityData['name_en'],
                        'is_active'    => true,
                        'shipping_fee' => $cityData['fee'],
                    ]);
                }
            }
        }
    }

    private function syncSpotTreatmentCategoryAndPatches(array $snapshotBySku): void
    {
        $sourceImg = database_path('seeders/assets/categories/spot-treatment.webp');
        $targetDir = storage_path('app/public/categories');
        if (File::exists($sourceImg)) {
            if (!File::exists($targetDir)) {
                File::makeDirectory($targetDir, 0755, true, true);
            }
            File::copy($sourceImg, $targetDir . '/spot-treatment.webp');
        }

        $desc = CategorySeeder::descriptions()['Spot Treatment'] ?? [
            'ar' => 'لصقات وعناية موضعية مركّزة للحبوب والبثور',
            'en' => 'Targeted patches and spot treatments for blemishes',
        ];

        $spotCategory = Category::firstOrCreate(
            ['name_en' => 'Spot Treatment'],
            [
                'name_ar'        => 'لصقات وعناية موضعية',
                'description_ar' => $desc['ar'],
                'description_en' => $desc['en'],
                'image'          => 'categories/spot-treatment.webp',
            ]
        );

        foreach (self::PATCH_SKUS as $sku) {
            $product = Product::where('sku', $sku)->first();
            if (!$product) {
                continue;
            }

            $snap = $snapshotBySku[$sku] ?? [];
            $subNameEn = trim((string) ($snap['Sub Category'] ?? 'Spot Treatment')) ?: 'Spot Treatment';
            $isHydrocolloid = strcasecmp($subNameEn, 'Hydrocolloid Patch') === 0;

            $subCategory = null;
            if ($isHydrocolloid) {
                $subCategory = SubCategory::find(33)
                    ?? SubCategory::whereIn('name_en', ['Hydrocolloid pimple patches', 'Hydrocolloid Patch'])->orderBy('id')->first()
                    ?? SubCategory::whereIn('name_ar', ['لصقات هيدروكولويد للحبوب', 'فيها 18 لصقة بقطر 10 مم'])->orderBy('id')->first();

                if ($subCategory) {
                    if ($subCategory->category_id !== $spotCategory->id) {
                        $subCategory->update(['category_id' => $spotCategory->id]);
                    }
                    // Merge any duplicate Hydrocolloid rows created earlier under another ID
                    SubCategory::where('id', '!=', $subCategory->id)
                        ->where(function ($q) {
                            $q->whereIn('name_en', ['Hydrocolloid pimple patches', 'Hydrocolloid Patch'])
                              ->orWhereIn('name_ar', ['لصقات هيدروكولويد للحبوب', 'فيها 18 لصقة بقطر 10 مم']);
                        })
                        ->each(function (SubCategory $dup) use ($subCategory) {
                            Product::where('sub_category_id', $dup->id)->update(['sub_category_id' => $subCategory->id]);
                            $dup->delete();
                        });
                }
            }

            if (!$subCategory) {
                $subCategory = SubCategory::firstOrCreate(
                    ['name_en' => $subNameEn, 'category_id' => $spotCategory->id],
                    ['name_ar' => 'لصقات وعناية موضعية', 'image' => Str::slug($subNameEn) . '.webp']
                );
            }

            $product->update([
                'category_id'     => $spotCategory->id,
                'sub_category_id' => $subCategory->id,
            ]);
        }
    }

    private function deduplicateConcernsAndAttachPivots(array $snapshotBySku, array $productsData): void
    {
        $canonicalNames = [
            1 => 'Acne & Blemishes',
            2 => 'Pores & Blackheads',
            3 => 'Pigmentation & Dark Spots',
            4 => 'Redness & Irritation',
            5 => 'Skin Barrier',
            6 => 'Dryness & Hydration',
            7 => 'Dullness & Lack of Glow',
            8 => 'Wrinkles & Fine Lines',
            9 => 'Eye Contour Concerns',
        ];

        $canonicalPoresId = Concern::where('id', 2)->value('id')
            ?? Concern::where('name_en', 'Pores & Blackheads')->value('id');

        $duplicateConcerns = Concern::whereNotIn('id', array_keys($canonicalNames))
            ->where(function ($q) use ($canonicalNames) {
                $q->whereNotIn('name_en', array_values($canonicalNames))
                  ->orWhereIn('name_ar', ['العناية بالشوائب والمسام', 'تقليل الإفرازات الدهنية']);
            })
            ->get();

        foreach ($duplicateConcerns as $dup) {
            if ($canonicalPoresId && $dup->id !== $canonicalPoresId) {
                $linkedProductIds = ProductConcern::where('concern_id', $dup->id)->pluck('product_id');
                foreach ($linkedProductIds as $pid) {
                    ProductConcern::firstOrCreate([
                        'product_id' => $pid,
                        'concern_id' => $canonicalPoresId,
                    ]);
                }
                ProductConcern::where('concern_id', $dup->id)->delete();

                $linkedAssessmentIds = DB::table('assessment_concerns')->where('concern_id', $dup->id)->pluck('assessment_id');
                foreach ($linkedAssessmentIds as $aid) {
                    $exists = DB::table('assessment_concerns')
                        ->where('assessment_id', $aid)
                        ->where('concern_id', $canonicalPoresId)
                        ->exists();
                    if (!$exists) {
                        DB::table('assessment_concerns')->insert([
                            'assessment_id' => $aid,
                            'concern_id'    => $canonicalPoresId,
                            'created_at'    => now(),
                            'updated_at'    => now(),
                        ]);
                    }
                }
                DB::table('assessment_concerns')->where('concern_id', $dup->id)->delete();
            }

            $dup->update([
                'status'    => 'inactive',
                'is_chosen' => false,
            ]);
        }

        // Attach missing skin types, concerns, and goals for R479 products (including KC0228..KC0259 and KC0259 pores/blackheads)
        Product::query()->chunkById(100, function ($products) use ($snapshotBySku, $productsData) {
            foreach ($products as $product) {
                $snap = $snapshotBySku[$product->sku] ?? null;
                if (!$snap) {
                    continue;
                }

                $missingSkinTypes = $product->skinTypes()->count() === 0;
                $missingConcerns = $product->concerns()->count() === 0;
                $isNewWaveSku = str_starts_with($product->sku, 'KC02') && (int) substr($product->sku, 2) >= 28;

                if ($missingSkinTypes || $missingConcerns || $isNewWaveSku || $product->sku === 'KC0259') {
                    $p = $productsData[$product->sku] ?? [];
                    $summaryHtml = $p['summaryHtml'] ?? '';
                    $fitStatus = R479DataHelper::cleanHtml(
                        R479DataHelper::extractBetween($summaryHtml, '<strong class="fit-value fit-status">', '</strong>')
                    );
                    $isSensitive = R479DataHelper::isSensitiveEligible($product->sku, $snap, $fitStatus);

                    R479DataHelper::attachPivotsFromSnapshot($product, $snap, $isSensitive);
                }
            }
        });

        // Remove any duplicate (product_id, concern_id) rows in pivot table (e.g. KC0029 concern_id=8)
        $duplicates = DB::table('product_concerns')
            ->select('product_id', 'concern_id', DB::raw('MIN(id) as keep_id'))
            ->groupBy('product_id', 'concern_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $dup) {
            DB::table('product_concerns')
                ->where('product_id', $dup->product_id)
                ->where('concern_id', $dup->concern_id)
                ->where('id', '!=', $dup->keep_id)
                ->delete();
        }
    }

    private function syncProductSpecsInciAndPunctuation(array $snapshotBySku, array $productsData, array $pagesData): void
    {
        foreach (self::SUNSCREEN_SPEC_SKUS as $sku) {
            $product = Product::where('sku', $sku)->first();
            if (!$product) {
                continue;
            }
            $specs = R479DataHelper::extractCompactSpecs($pagesData[$sku] ?? '');
            if (!empty($specs['النوع'])) {
                $product->update(['role_ar' => $specs['النوع']]);
            }
        }

        foreach (self::INCI_NOTE_SKUS as $sku) {
            $product = Product::where('sku', $sku)->first();
            if (!$product) {
                continue;
            }
            $inci = R479DataHelper::extractCompactInci($pagesData[$sku] ?? '');
            if ($inci !== '') {
                $product->update(['ingredients_ar' => $inci]);
            }
        }

        $kc0259 = Product::where('sku', 'KC0259')->first();
        $kc0259Json = $productsData['KC0259'] ?? null;
        if ($kc0259 && is_array($kc0259Json)) {
            $fixTypo = static fn (?string $text): ?string => $text !== null
                ? str_replace('كبداية أقل عند الحاجة', 'كبداية أو أقل عند الحاجة', $text)
                : null;

            $tiles = array_map(function ($tile) use ($fixTypo) {
                if (is_array($tile) && isset($tile['text'])) {
                    $tile['text'] = $fixTypo($tile['text']);
                }
                return $tile;
            }, $kc0259Json['usage_tiles'] ?? []);

            $existingUsage = is_array($kc0259->usage_instructions_json) ? $kc0259->usage_instructions_json : [];

            $existingUsage['application_method'] = $fixTypo($tiles[2]['text'] ?? ($existingUsage['application_method'] ?? ''));
            $existingUsage['gradual_start'] = $fixTypo($tiles[3]['text'] ?? ($existingUsage['gradual_start'] ?? ''));
            $existingUsage['tiles'] = $tiles;

            $kc0259->update([
                'how_to_use_ar'           => $fixTypo($kc0259Json['usage'] ?? $kc0259->how_to_use_ar),
                'usage_frequency_ar'      => $fixTypo($kc0259->usage_frequency_ar),
                'usage_instructions_json' => $existingUsage,
            ]);
        }
    }

    private function syncWomenPresetRoutines(): void
    {
        $womenConfigs = $this->loadJsonAssoc('database/seeders/data/preset_routines_data.json');
        foreach ($womenConfigs as $config) {
            $slug = $config['slug'] ?? null;
            if (!$slug) {
                continue;
            }

            $routine = PresetRoutine::forWomen()->where('slug', $slug)->first();
            if (!$routine) {
                continue;
            }

            $enriched = PresetRoutineEnglishBuilder::enrichWomenConfig($config);
            $routine->update([
                'usage_guide_json'            => $enriched['usage_guide_json'] ?? $routine->usage_guide_json,
                'complementary_products_json' => $enriched['complementary_products_json'] ?? $routine->complementary_products_json,
            ]);

            if ($slug === 'acne') {
                $azelaicProductId = Product::where('sku', 'KC0002')->value('id');
                if ($azelaicProductId) {
                    $routine->items()
                        ->where('product_id', $azelaicProductId)
                        ->update([
                            'starter_guide_ar' => null,
                            'starter_guide_en' => null,
                        ]);
                }
            }
        }
    }

    private function syncMenPresetRoutines(): void
    {
        $menConfigs = $this->loadJsonAssoc('database/seeders/data/men_routines_data.json');
        foreach ($menConfigs as $config) {
            $slug = $config['slug'] ?? null;
            if (!$slug) {
                continue;
            }

            $routine = PresetRoutine::forMen()->where('slug', $slug)->first();
            if (!$routine) {
                continue;
            }

            $enriched = PresetRoutineEnglishBuilder::enrichMenConfig($config);
            $routine->update([
                'cover_json'       => $enriched['cover_json'] ?? $routine->cover_json,
                'usage_guide_json' => $enriched['usage_guide_json'] ?? $routine->usage_guide_json,
            ]);

            foreach ($enriched['steps'] ?? [] as $step) {
                if (empty($step['sku'])) {
                    continue;
                }
                $productId = Product::where('sku', $step['sku'])->value('id');
                if (!$productId) {
                    continue;
                }
                $routine->items()
                    ->where('product_id', $productId)
                    ->update([
                        'application_ar' => $step['application_ar'] ?? null,
                        'application_en' => $step['application_en'] ?? null,
                    ]);
            }
        }
    }
}

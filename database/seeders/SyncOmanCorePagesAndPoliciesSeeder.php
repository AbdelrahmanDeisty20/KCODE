<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\CookiePolicy;
use App\Models\CouponPolicy;
use App\Models\Faq;
use App\Models\Page;
use App\Models\PointsProgramPolicy;
use App\Models\PrivacyPolicy;
use App\Models\Product;
use App\Models\ReturnPolicy;
use App\Models\Setting;
use App\Models\ShippingPolicy;
use App\Models\TermsOfUse;
use App\Support\StaticCache;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class SyncOmanCorePagesAndPoliciesSeeder extends Seeder
{
    /**
     * Non-destructively apply KCODE Oman Batch 1 Core Pages & Policy rules
     * (`database/seeders/data/core_pages/`) without truncating existing IDs
     * or exposing unresolved (`null`) pending confirmation fields.
     */
    public function run(): void
    {
        $base = base_path('database/seeders/data/core_pages');
        if (!File::isDirectory($base)) {
            throw new RuntimeException('Core pages data directory not found at database/seeders/data/core_pages/.');
        }

        DB::transaction(function () use ($base): void {
            $this->syncFaqs($base);
            $this->syncAboutUs($base);
            $this->syncShippingPolicy($base);
            $this->syncReturnPolicy($base);
            $this->syncPrivacyPolicy($base);
            $this->syncTermsOfUse($base);
            $this->syncCookiePolicy($base);
            $this->syncOmanShippingAndLaunchSettings($base);
        });

        StaticCache::flushAll();
        $this->command?->info('Synced KCODE Oman Batch 1 Core Pages & Policies cleanly.');
    }

    private function loadJson(string $path): array
    {
        if (!File::exists($path)) {
            throw new RuntimeException("Missing core pages data file: {$path}");
        }

        $decoded = json_decode(File::get($path), true);
        if (!is_array($decoded)) {
            throw new RuntimeException("Invalid JSON in core pages file: {$path}");
        }

        return $decoded;
    }

    private function stripNulls(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        $clean = [];
        $isList = array_is_list($value);
        foreach ($value as $k => $v) {
            if ($v === null) {
                continue;
            }
            $filtered = $this->stripNulls($v);
            if ($isList) {
                $clean[] = $filtered;
            } else {
                $clean[$k] = $filtered;
            }
        }

        return $clean;
    }

    private function syncFaqs(string $base): void
    {
        $ar = $this->loadJson("{$base}/03_faq/ar.json");
        $en = $this->loadJson("{$base}/03_faq/en.json");

        $featured = $en['featured'] ?? $ar['featured'] ?? [];
        $topicsAr = $ar['topics'] ?? [];
        $topicsEn = $en['topics'] ?? [];

        $enById = [];
        foreach ($en['questions'] ?? [] as $item) {
            if (!empty($item['id'])) {
                $enById[$item['id']] = $item;
            }
        }

        $syncedSlugs = [];
        foreach ($ar['questions'] ?? [] as $idx => $arItem) {
            $slug = (string) ($arItem['id'] ?? '');
            if ($slug === '' || empty($enById[$slug])) {
                continue;
            }

            $enItem = $enById[$slug];
            $topicKey = (string) ($arItem['topic'] ?? $enItem['topic'] ?? 'orders');

            Faq::updateOrCreate(
                ['slug' => $slug],
                [
                    'topic_key'    => $topicKey,
                    'topic_ar'     => $topicsAr[$topicKey] ?? $topicKey,
                    'topic_en'     => $topicsEn[$topicKey] ?? $topicKey,
                    'question_ar'  => $arItem['question'],
                    'question_en'  => $enItem['question'],
                    'answer_ar'    => $arItem['answer'],
                    'answer_en'    => $enItem['answer'],
                    'actions_json' => [
                        'ar' => $arItem['actions'] ?? [],
                        'en' => $enItem['actions'] ?? [],
                    ],
                    'terms_json'   => [
                        'ar' => $arItem['terms'] ?? [],
                        'en' => $enItem['terms'] ?? [],
                    ],
                    'sort_order'   => $idx + 1,
                    'is_active'    => true,
                    'is_featured'  => in_array($slug, $featured, true),
                ]
            );

            $syncedSlugs[] = $slug;
        }

        if ($syncedSlugs !== []) {
            Faq::whereNull('slug')
                ->orWhereNotIn('slug', $syncedSlugs)
                ->update(['is_active' => false, 'is_featured' => false]);
        }
    }

    private function syncAboutUs(string $base): void
    {
        $sourceImgDir = database_path('seeders/assets/pages/about');
        $targetImgDir = storage_path('app/public/pages/about');
        if (File::isDirectory($sourceImgDir)) {
            if (!File::exists($targetImgDir)) {
                File::makeDirectory($targetImgDir, 0755, true, true);
            }
            File::copyDirectory($sourceImgDir, $targetImgDir);
        }

        $ar = $this->loadJson("{$base}/01_about/ar.json")['referenceByXPath'] ?? [];
        $en = $this->loadJson("{$base}/01_about/en.json")['referenceByXPath'] ?? [];
        $reviewsRaw = $this->loadJson("{$base}/01_about/reviews.json");

        $skus = [];
        foreach ($reviewsRaw as $item) {
            foreach (['sku', 'secondary_sku'] as $k) {
                if (!empty($item['en'][$k])) {
                    $skus[] = $item['en'][$k];
                }
            }
        }
        $productIdsBySku = $skus !== []
            ? Product::whereIn('sku', array_values(array_unique($skus)))->pluck('id', 'sku')->all()
            : [];

        $reviewsAr = [];
        $reviewsEn = [];
        foreach ($reviewsRaw as $item) {
            foreach (['ar' => &$reviewsAr, 'en' => &$reviewsEn] as $lang => &$bucket) {
                $entry = $item[$lang] ?? [];
                $sku = $entry['sku'] ?? null;
                if ($sku && isset($productIdsBySku[$sku])) {
                    $entry['product_id'] = (int) $productIdsBySku[$sku];
                }
                if (!empty($entry['secondary_sku']) && isset($productIdsBySku[$entry['secondary_sku']])) {
                    $entry['secondary_product_id'] = (int) $productIdsBySku[$entry['secondary_sku']];
                }
                $bucket[] = $entry;
            }
            unset($bucket);
        }

        $rows = [
            [
                'key_en'   => 'hero_badge',
                'key_ar'   => 'شارة الترويسة',
                'value_ar' => $ar['/html/body/main/section[1]/div/div[1]/p'] ?? 'من نحن',
                'value_en' => $en['/html/body/main/section[1]/div/div[1]/p'] ?? 'About Us',
            ],
            [
                'key_en'   => 'hero_title',
                'key_ar'   => 'عنوان الترويسة',
                'value_ar' => $ar['/html/body/main/section[1]/div/div[1]/h1'] ?? 'نقرأ التركيبة. ونفكّر في بشرتك.',
                'value_en' => $en['/html/body/main/section[1]/div/div[1]/h1'] ?? 'A closer look at what goes on your skin.',
            ],
            [
                'key_en'   => 'hero_subtitle',
                'key_ar'   => 'نبذة الترويسة',
                'value_ar' => $ar['/html/body/main/section[1]/div/div[3]/p[1]'] ?? '',
                'value_en' => $en['/html/body/main/section[1]/div/div[3]/p[1]'] ?? '',
            ],
            [
                'key_en'   => 'hero_paragraph_2',
                'key_ar'   => 'الفقرة الثانية في الترويسة',
                'value_ar' => $ar['/html/body/main/section[1]/div/div[3]/p[2]'] ?? '',
                'value_en' => $en['/html/body/main/section[1]/div/div[3]/p[2]'] ?? '',
            ],
            [
                'key_en'   => 'hero_paragraph_3',
                'key_ar'   => 'الفقرة الثالثة في الترويسة',
                'value_ar' => $ar['/html/body/main/section[1]/div/div[3]/p[3]'] ?? '',
                'value_en' => $en['/html/body/main/section[1]/div/div[3]/p[3]'] ?? '',
            ],
            [
                'key_en'   => 'operator_notice',
                'key_ar'   => 'الشركة المشغلة',
                'value_ar' => $ar['/html/body/main/section[1]/div/div[2]'] ?? 'تدير متجر KCODE شركة KOR CODE COSMETICS TRADING L.L.C',
                'value_en' => $en['/html/body/main/section[1]/div/div[2]'] ?? 'KCODE is operated by KOR CODE COSMETICS TRADING L.L.C',
            ],
            [
                'key_en'   => 'story_badge',
                'key_ar'   => 'شارة القصة',
                'value_ar' => $ar['/html/body/main/section[2]/div[2]/div[1]/div[1]/p'] ?? 'لماذا بدأنا؟',
                'value_en' => $en['/html/body/main/section[2]/div[2]/div[1]/div[1]/p'] ?? 'Why We Started',
            ],
            [
                'key_en'   => 'story_title',
                'key_ar'   => 'عنوان القصة',
                'value_ar' => $ar['/html/body/main/section[2]/div[2]/div[1]/div[1]/h2'] ?? 'هل سبق أن اشتريت منتجًا لأنّ الجميع يتحدّث عنه؟',
                'value_en' => $en['/html/body/main/section[2]/div[2]/div[1]/div[1]/h2'] ?? 'Have you ever bought a product because everyone was talking about it?',
            ],
            [
                'key_en'   => 'story_body_1',
                'key_ar'   => 'نص القصة - الفقرة 1',
                'value_ar' => $ar['/html/body/main/section[2]/div[2]/div[1]/div[2]/p[1]'] ?? '',
                'value_en' => $en['/html/body/main/section[2]/div[2]/div[1]/div[2]/p[1]'] ?? '',
            ],
            [
                'key_en'   => 'story_body_2',
                'key_ar'   => 'نص القصة - الفقرة 2',
                'value_ar' => $ar['/html/body/main/section[2]/div[2]/div[1]/div[2]/p[2]'] ?? '',
                'value_en' => $en['/html/body/main/section[2]/div[2]/div[1]/div[2]/p[2]'] ?? '',
            ],
            [
                'key_en'   => 'story_body_3',
                'key_ar'   => 'نص القصة - الفقرة 3',
                'value_ar' => $ar['/html/body/main/section[2]/div[2]/div[1]/div[2]/p[3]'] ?? '',
                'value_en' => $en['/html/body/main/section[2]/div[2]/div[1]/div[2]/p[3]'] ?? '',
            ],
            [
                'key_en'   => 'story_turn',
                'key_ar'   => 'نقطة التحول في القصة',
                'value_ar' => $ar['/html/body/main/section[2]/div[2]/div[2]/p[1]'] ?? 'من هنا بدأت KCODE.',
                'value_en' => $en['/html/body/main/section[2]/div[2]/div[2]/p[1]'] ?? 'That’s why we started KCODE.',
            ],
            [
                'key_en'   => 'story_note',
                'key_ar'   => 'ملاحظة القصة',
                'value_ar' => $ar['/html/body/main/section[2]/div[2]/div[2]/p[2]'] ?? '',
                'value_en' => $en['/html/body/main/section[2]/div[2]/div[2]/p[2]'] ?? '',
            ],
            [
                'key_en'   => 'story_question',
                'key_ar'   => 'سؤال القصة الختامي',
                'value_ar' => $ar['/html/body/main/section[2]/div[2]/div[2]/p[3]'] ?? 'هل هذا ما تحتاجه بشرتي فعلًا؟',
                'value_en' => $en['/html/body/main/section[2]/div[2]/div[2]/p[3]'] ?? 'Does my skin really need this?',
            ],
            [
                'key_en'   => 'story_paragraph_1',
                'key_ar'   => 'فقرة القصة الأولى',
                'value_ar' => $ar['/html/body/main/section[1]/div/div[3]/p[2]'] ?? '',
                'value_en' => $en['/html/body/main/section[1]/div/div[3]/p[2]'] ?? '',
            ],
            [
                'key_en'   => 'story_paragraph_2',
                'key_ar'   => 'فقرة القصة الثانية',
                'value_ar' => $ar['/html/body/main/section[1]/div/div[3]/p[3]'] ?? '',
                'value_en' => $en['/html/body/main/section[1]/div/div[3]/p[3]'] ?? '',
            ],
            [
                'key_en'   => 'review_section_title',
                'key_ar'   => 'عنوان قسم المراجعة',
                'value_ar' => $ar['/html/body/main/section[3]/div/header/h2'] ?? 'من داخل مراجعات KCODE',
                'value_en' => $en['/html/body/main/section[3]/div/header/h2'] ?? 'Inside a KCODE Review',
            ],
            [
                'key_en'   => 'review_section_subtitle',
                'key_ar'   => 'وصف قسم المراجعة',
                'value_ar' => $ar['/html/body/main/section[3]/div/header/p'] ?? '',
                'value_en' => $en['/html/body/main/section[3]/div/header/p'] ?? '',
            ],
            [
                'key_en'   => 'examples_heading',
                'key_ar'   => 'عنوان نماذج المراجعات',
                'value_ar' => 'نماذج أخرى من مراجعاتنا',
                'value_en' => 'More Examples from Our Reviews',
            ],
            [
                'key_en'   => 'examples_toggle_more',
                'key_ar'   => 'زر عرض نماذج أخرى',
                'value_ar' => 'عرض نماذج أخرى',
                'value_en' => 'See more examples',
            ],
            [
                'key_en'   => 'examples_toggle_back',
                'key_ar'   => 'زر العودة للنماذج السابقة',
                'value_ar' => 'العودة إلى النماذج السابقة',
                'value_en' => 'Back to previous examples',
            ],
            [
                'key_en'   => 'origin_badge',
                'key_ar'   => 'شارة أصالة المنتجات',
                'value_ar' => 'أصالة منتجاتنا',
                'value_en' => $en['/html/body/main/div/div/section/div[2]/div[1]/text()[1]'] ?? 'Product Authenticity',
            ],
            [
                'key_en'   => 'origin_title',
                'key_ar'   => 'عنوان قسم من كوريا إلى يديك',
                'value_ar' => 'من كوريا إلى يديك',
                'value_en' => $en['/html/body/main/div/div/section/div[2]/h2'] ?? 'From Korea to You',
            ],
            [
                'key_en'   => 'origin_description',
                'key_ar'   => 'وصف قسم من كوريا إلى يديك',
                'value_ar' => 'نُدقّق في مصدر كلّ منتج كما نُدقّق في تركيبته. نشتري منتجاتنا مباشرةً من العلامات الكورية أو من مورّديها الرسميين في كوريا.',
                'value_en' => 'We check where each product comes from just as carefully as we review its formula. We buy directly from Korean brands or from their authorized suppliers in Korea.',
            ],
            [
                'key_en'   => 'origin_cta_label',
                'key_ar'   => 'زر تصفح المنتجات في قسم الأصالة',
                'value_ar' => 'تصفّح جميع المنتجات',
                'value_en' => 'Shop all products',
            ],
            [
                'key_en'   => 'origin_image',
                'key_ar'   => 'صورة قسم من كوريا إلى يديك',
                'value_ar' => 'pages/about/seoul-at-sunset.webp',
                'value_en' => 'pages/about/seoul-at-sunset.webp',
            ],
            [
                'key_en'   => 'origin_image_alt',
                'key_ar'   => 'وصف صورة من كوريا إلى يديك',
                'value_ar' => 'مشهد لمدينة سيول عند الغروب',
                'value_en' => 'Seoul at sunset',
            ],
            [
                'key_en'   => 'cta_title',
                'key_ar'   => 'عنوان دعوة تحليل البشرة',
                'value_ar' => $ar['/html/body/main/section[4]/h2'] ?? 'ابدئي ببشرتك',
                'value_en' => $en['/html/body/main/section[4]/h2'] ?? 'Let’s Start with Your Skin',
            ],
            [
                'key_en'   => 'cta_subtitle',
                'key_ar'   => 'وصف دعوة تحليل البشرة',
                'value_ar' => $ar['/html/body/main/section[4]/p'] ?? 'أجيبي عن أربعة أسئلة سريعة لاختيار روتين يناسب نوع بشرتك وأهدافك.',
                'value_en' => $en['/html/body/main/section[4]/p'] ?? 'Answer four quick questions to find a routine tailored to your skin type and goals.',
            ],
            [
                'key_en'   => 'cta_button',
                'key_ar'   => 'زر بدء تحليل البشرة',
                'value_ar' => $ar['/html/body/main/section[4]/a/text()[1]'] ?? 'ابدأ تحليل بشرتك',
                'value_en' => $en['/html/body/main/section[4]/a/text()[1]'] ?? 'Start skin analysis',
            ],
            [
                'key_en'   => 'cta_note',
                'key_ar'   => 'ملاحظة دعوة تحليل البشرة',
                'value_ar' => $ar['/html/body/main/section[4]/small/text()[1]'] ?? 'لا يلزم إنشاء حساب.',
                'value_en' => $en['/html/body/main/section[4]/small/text()[1]'] ?? 'No account needed.',
            ],
            [
                'key_en'   => 'meta_title',
                'key_ar'   => 'عنوان الميتا (SEO)',
                'value_ar' => 'من نحن | كيف تختار KCODE منتجات العناية الكورية بالبشرة؟',
                'value_en' => 'About KCODE | How We Choose Korean Skincare',
            ],
            [
                'key_en'   => 'meta_description',
                'key_ar'   => 'وصف الميتا (SEO)',
                'value_ar' => 'اكتشف كيف نراجع في KCODE تركيبات العناية الكورية بالبشرة، وما تعنيه النِّسب على العبوة، مع أمثلة تساعدك على اختيار ما يناسب بشرتك.',
                'value_en' => 'See how KCODE reviews Korean skincare formulas. Real examples show what the percentages on the label mean and how to choose what suits your skin.',
            ],
            [
                'key_en'   => 'reviews_json',
                'key_ar'   => 'مراجعات صفحة من نحن (JSON)',
                'value_ar' => json_encode($reviewsAr, JSON_UNESCAPED_UNICODE),
                'value_en' => json_encode($reviewsEn, JSON_UNESCAPED_UNICODE),
            ],
        ];

        foreach ($rows as $row) {
            if (trim((string) $row['value_ar']) === '' && trim((string) $row['value_en']) === '') {
                continue;
            }
            Page::updateOrCreate(
                ['type' => 'about_us', 'key_en' => $row['key_en']],
                [
                    'key_ar'   => $row['key_ar'],
                    'value_ar' => $row['value_ar'],
                    'value_en' => $row['value_en'],
                ]
            );
        }
    }

    private function syncShippingPolicy(string $base): void
    {
        $ar = $this->loadJson("{$base}/04_shipping/ar.json");
        $en = $this->loadJson("{$base}/04_shipping/en.json");
        $settings = $this->loadJson("{$base}/04_shipping/shipping-settings.json");

        $arCopy = $ar['copy'] ?? [];
        $enCopy = $en['copy'] ?? [];

        $contentAr = [
            'cards' => [
                [
                    'icon'     => 'location',
                    'title'    => 'سلطنة عُمان',
                    'subtitle' => $arCopy['delivery'] ?? 'نوصّل إلى جميع محافظات عُمان خلال 24 إلى 48 ساعة من تأكيد الطلب.',
                ],
                [
                    'icon'     => 'shield',
                    'title'    => $arCopy['table.label'] ?? 'رسوم الشحن في عُمان',
                    'subtitle' => ($arCopy['table.below'] ?? 'أقل من 25 ر.ع') . ': ' . ($arCopy['table.fee'] ?? '1.850 ر.ع') . ' · ' . ($arCopy['table.qualifies'] ?? '25 ر.ع فأكثر') . ': ' . ($arCopy['table.free'] ?? 'مجاني'),
                ],
                [
                    'icon'     => 'clock',
                    'title'    => 'الدفع عند الاستلام',
                    'subtitle' => 'متاح عند الاستلام في جميع مناطق التوصيل داخل عُمان.',
                ],
            ],
            'sections' => [
                ['title' => $arCopy['after.title'] ?? 'مساعدة في طلبك', 'paragraph' => $arCopy['after.text'] ?? ''],
                ['title' => $arCopy['address.title'] ?? 'تغيير عنوان التوصيل', 'paragraph' => $arCopy['address.body'] ?? ''],
                ['title' => $arCopy['delay.title'] ?? 'التأخير بعد 48 ساعة', 'paragraph' => $arCopy['delay.body'] ?? ''],
                ['title' => $arCopy['damaged.title'] ?? 'منتج تالف أو غير مطابق', 'paragraph' => $arCopy['damaged.body'] ?? ''],
                ['title' => 'الشحن المجاني والنفاد قبل الشحن', 'paragraph' => $arCopy['stockout.note'] ?? ''],
            ],
            'meta'     => $ar['meta'] ?? [],
            'paths'    => $ar['paths'] ?? [],
            'settings' => $this->stripNulls($settings),
        ];

        $contentEn = [
            'cards' => [
                [
                    'icon'     => 'location',
                    'title'    => 'Sultanate of Oman',
                    'subtitle' => $enCopy['delivery'] ?? 'We deliver across Oman 24–48 hours after we confirm your order.',
                ],
                [
                    'icon'     => 'shield',
                    'title'    => $enCopy['table.label'] ?? 'Shipping Fees in Oman',
                    'subtitle' => ($enCopy['table.below'] ?? 'Under OMR 25') . ': ' . ($enCopy['table.fee'] ?? 'OMR 1.850') . ' · ' . ($enCopy['table.qualifies'] ?? 'OMR 25 or more') . ': ' . ($enCopy['table.free'] ?? 'Free'),
                ],
                [
                    'icon'     => 'clock',
                    'title'    => 'Cash on Delivery',
                    'subtitle' => 'Available upon delivery across all governorates in Oman.',
                ],
            ],
            'sections' => [
                ['title' => $enCopy['after.title'] ?? 'Help with Your Order', 'paragraph' => $enCopy['after.text'] ?? ''],
                ['title' => $enCopy['address.title'] ?? 'Can I change my delivery address?', 'paragraph' => $enCopy['address.body'] ?? ''],
                ['title' => $enCopy['delay.title'] ?? 'Order delay after 48 hours', 'paragraph' => $enCopy['delay.body'] ?? ''],
                ['title' => $enCopy['damaged.title'] ?? 'Damaged or incorrect item', 'paragraph' => $enCopy['damaged.body'] ?? ''],
                ['title' => 'Free Shipping on Pre-Dispatch Stockout', 'paragraph' => $enCopy['stockout.note'] ?? ''],
            ],
            'meta'     => $en['meta'] ?? [],
            'paths'    => $en['paths'] ?? [],
            'settings' => $this->stripNulls($settings),
        ];

        $this->upsertActivePolicy(
            ShippingPolicy::class,
            $arCopy['title'] ?? 'الشحن والتوصيل',
            $enCopy['title'] ?? 'Shipping & Delivery',
            $contentAr,
            $contentEn
        );
    }

    private function upsertActivePolicy(string $modelClass, string $titleAr, string $titleEn, array $contentAr, array $contentEn): void
    {
        $existing = $modelClass::where('is_active', true)->first() ?? $modelClass::first();
        $payload = [
            'title_ar'   => $titleAr,
            'title_en'   => $titleEn,
            'content_ar' => $contentAr,
            'content_en' => $contentEn,
            'is_active'  => true,
        ];

        if ($existing) {
            $existing->update($payload);
        } else {
            $modelClass::create($payload);
        }
    }

    private function syncReturnPolicy(string $base): void
    {
        $ar = $this->loadJson("{$base}/05_returns/ar.json");
        $en = $this->loadJson("{$base}/05_returns/en.json");

        $arCopy = $ar['copy'] ?? [];
        $enCopy = $en['copy'] ?? [];

        $contentAr = [
            'cards' => [
                [
                    'icon'     => 'check',
                    'title'    => $ar['highlight']['mind.body'] ?? '7 أيام من الاستلام',
                    'subtitle' => $arCopy['mind.body'] ?? '',
                ],
                [
                    'icon'     => 'shield',
                    'title'    => $ar['highlight']['issue.body'] ?? '15 يومًا من الاستلام',
                    'subtitle' => $arCopy['issue.body'] ?? '',
                ],
            ],
            'sections' => [
                ['title' => $arCopy['mind.title'] ?? 'غيّرت رأيك؟', 'paragraph' => trim(($arCopy['mind.body'] ?? '') . ' ' . ($arCopy['mind.note'] ?? ''))],
                ['title' => $arCopy['issue.title'] ?? 'منتج معيب أو مختلف؟', 'paragraph' => trim(($arCopy['issue.body'] ?? '') . ' ' . ($arCopy['issue.note'] ?? ''))],
                ['title' => $arCopy['how.title'] ?? 'كيف تقدّم طلبك؟', 'paragraph' => trim(($arCopy['how.text'] ?? '') . ' ' . ($arCopy['how.after'] ?? ''))],
                ['title' => $arCopy['change.q'] ?? '', 'paragraph' => $arCopy['change.a'] ?? ''],
                ['title' => $arCopy['box.q'] ?? '', 'paragraph' => $arCopy['box.a'] ?? ''],
                ['title' => $arCopy['opened.q'] ?? '', 'paragraph' => $arCopy['opened.a'] ?? ''],
                ['title' => $arCopy['skin.q'] ?? '', 'paragraph' => $arCopy['skin.a'] ?? ''],
                ['title' => $arCopy['refund.q'] ?? '', 'paragraph' => $arCopy['refund.a'] ?? ''],
                ['title' => $arCopy['cancel.q'] ?? '', 'paragraph' => $arCopy['cancel.a'] ?? ''],
                ['title' => 'حقوق المستهلك في سلطنة عُمان', 'paragraph' => $arCopy['rights'] ?? ''],
            ],
            'meta'  => $ar['meta'] ?? [],
            'paths' => $ar['paths'] ?? [],
        ];

        $contentEn = [
            'cards' => [
                [
                    'icon'     => 'check',
                    'title'    => $en['highlight']['mind.body'] ?? '7 days from delivery',
                    'subtitle' => $enCopy['mind.body'] ?? '',
                ],
                [
                    'icon'     => 'shield',
                    'title'    => $en['highlight']['issue.body'] ?? '15 days from delivery',
                    'subtitle' => $enCopy['issue.body'] ?? '',
                ],
            ],
            'sections' => [
                ['title' => $enCopy['mind.title'] ?? 'Changed your mind?', 'paragraph' => trim(($enCopy['mind.body'] ?? '') . ' ' . ($enCopy['mind.note'] ?? ''))],
                ['title' => $enCopy['issue.title'] ?? 'Faulty or different item?', 'paragraph' => trim(($enCopy['issue.body'] ?? '') . ' ' . ($enCopy['issue.note'] ?? ''))],
                ['title' => $enCopy['how.title'] ?? 'How to submit a request', 'paragraph' => trim(($enCopy['how.text'] ?? '') . ' ' . ($enCopy['how.after'] ?? ''))],
                ['title' => $enCopy['change.q'] ?? '', 'paragraph' => $enCopy['change.a'] ?? ''],
                ['title' => $enCopy['box.q'] ?? '', 'paragraph' => $enCopy['box.a'] ?? ''],
                ['title' => $enCopy['opened.q'] ?? '', 'paragraph' => $enCopy['opened.a'] ?? ''],
                ['title' => $enCopy['skin.q'] ?? '', 'paragraph' => $enCopy['skin.a'] ?? ''],
                ['title' => $enCopy['refund.q'] ?? '', 'paragraph' => $enCopy['refund.a'] ?? ''],
                ['title' => $enCopy['cancel.q'] ?? '', 'paragraph' => $enCopy['cancel.a'] ?? ''],
                ['title' => 'Consumer Rights in Oman', 'paragraph' => $enCopy['rights'] ?? ''],
            ],
            'meta'  => $en['meta'] ?? [],
            'paths' => $en['paths'] ?? [],
        ];

        $this->upsertActivePolicy(
            ReturnPolicy::class,
            $arCopy['title'] ?? 'الاستبدال والإرجاع',
            $enCopy['title'] ?? 'Returns & Exchanges',
            $contentAr,
            $contentEn
        );
    }

    private function extractPrivacySections(array $copy, string $lang): array
    {
        $groups = [
            'skin_analysis' => [
                'ar'        => 'تحليل البشرة',
                'en'        => 'Skin Analysis',
                'questions' => ['answers', 'saved', 'automated'],
            ],
            'shopping' => [
                'ar'        => 'التسوّق والتواصل',
                'en'        => 'Shopping & Support',
                'questions' => ['account', 'delivery', 'payment', 'support', 'news'],
            ],
            'data_use' => [
                'ar'        => 'استخدام البيانات وحمايتها',
                'en'        => 'How We Use & Protect Data',
                'questions' => ['consent', 'providers', 'abroad', 'cookies', 'retention', 'security', 'children'],
            ],
            'rights' => [
                'ar'        => 'حقوقك وطلباتك',
                'en'        => 'Your Rights & Requests',
                'questions' => ['options', 'contact', 'complaint'],
            ],
        ];

        $questionToSection = [];
        foreach ($groups as $sectionId => $meta) {
            foreach ($meta['questions'] as $qKey) {
                $questionToSection[$qKey] = [
                    'section_id'  => $sectionId,
                    'group_title' => $meta[$lang] ?? $meta['en'],
                ];
            }
        }

        $sections = [];
        foreach ($copy as $key => $val) {
            if (!str_starts_with($key, 'question.') || !is_string($val)) {
                continue;
            }
            $suffix = substr($key, strlen('question.'));
            $ans = $copy["answer.{$suffix}"] ?? null;
            if (is_string($ans) && trim($ans) !== '') {
                $groupMeta = $questionToSection[$suffix] ?? ['section_id' => 'general', 'group_title' => $lang === 'ar' ? 'عام' : 'General'];
                $sections[] = [
                    'id'          => $suffix,
                    'section_id'  => $groupMeta['section_id'],
                    'group_title' => $groupMeta['group_title'],
                    'title'       => $val,
                    'paragraph'   => $ans,
                ];
            }
        }

        return $sections;
    }

    /**
     * Build ordered unique section_groups array from flattened sections list.
     *
     * @return array<int, array{id: string, title: string}>
     */
    private function buildSectionGroups(array $sections): array
    {
        $seen = [];
        $groups = [];
        foreach ($sections as $item) {
            $sid = (string) ($item['section_id'] ?? '');
            $title = (string) ($item['group_title'] ?? '');
            if ($sid === '' || $title === '' || isset($seen[$sid])) {
                continue;
            }
            $seen[$sid] = true;
            $groups[] = [
                'id'    => $sid,
                'title' => $title,
            ];
        }

        return $groups;
    }

    private function syncPrivacyPolicy(string $base): void
    {
        $ar = $this->loadJson("{$base}/06_privacy/ar.json");
        $en = $this->loadJson("{$base}/06_privacy/en.json");
        $settings = $this->loadJson("{$base}/06_privacy/privacy-settings.json");

        $sectionsAr = $this->extractPrivacySections($ar['copy'] ?? [], 'ar');
        $sectionsEn = $this->extractPrivacySections($en['copy'] ?? [], 'en');

        $contentAr = [
            'intro'            => $ar['copy']['page.intro'] ?? '',
            'operator_notice'  => $ar['copy']['operator'] ?? 'تدير متجر KCODE شركة KOR CODE COSMETICS TRADING L.L.C.',
            'section_groups'   => $this->buildSectionGroups($sectionsAr),
            'sections'         => $sectionsAr,
            'meta'             => $ar['meta'] ?? [],
            'publish_approved' => (bool) ($settings['publishApproved'] ?? false),
            'days_max'         => $settings['requestDecision']['daysMaxFromReceipt'] ?? 45,
        ];

        $contentEn = [
            'intro'            => $en['copy']['page.intro'] ?? '',
            'operator_notice'  => $en['copy']['operator'] ?? 'KCODE is operated by KOR CODE COSMETICS TRADING L.L.C.',
            'section_groups'   => $this->buildSectionGroups($sectionsEn),
            'sections'         => $sectionsEn,
            'meta'             => $en['meta'] ?? [],
            'publish_approved' => (bool) ($settings['publishApproved'] ?? false),
            'days_max'         => $settings['requestDecision']['daysMaxFromReceipt'] ?? 45,
        ];

        $this->upsertActivePolicy(
            PrivacyPolicy::class,
            $ar['copy']['page.title'] ?? 'سياسة الخصوصية',
            $en['copy']['page.title'] ?? 'Privacy Policy',
            $contentAr,
            $contentEn
        );
    }

    private function buildSectionsFromQuestionBlocks(array $doc): array
    {
        $copy = $doc['copy'] ?? [];
        $flat = [];

        foreach ($doc['sections'] ?? [] as $section) {
            $groupTitle = trim((string) ($copy[$section['titleKey'] ?? ''] ?? ''));
            foreach ($section['questions'] ?? [] as $q) {
                $title = $copy[$q['titleKey'] ?? ''] ?? '';
                $paragraphs = [];
                foreach ($q['blocks'] ?? [] as $block) {
                    if (!empty($block['textKey'])) {
                        $txt = $copy[$block['textKey']] ?? '';
                        if (is_string($txt) && trim($txt) !== '') {
                            $paragraphs[] = trim($txt);
                        }
                    } elseif (!empty($block['itemKeys']) && is_array($block['itemKeys'])) {
                        $bullets = [];
                        foreach ($block['itemKeys'] as $itemKey) {
                            $itemTxt = $copy[$itemKey] ?? '';
                            if (is_string($itemTxt) && trim($itemTxt) !== '') {
                                $bullets[] = '• ' . trim($itemTxt);
                            }
                        }
                        if ($bullets !== []) {
                            $paragraphs[] = implode("\n", $bullets);
                        }
                    }
                }
                if ($title !== '' && $paragraphs !== []) {
                    $flat[] = [
                        'id'          => $q['id'] ?? null,
                        'section_id'  => $section['id'] ?? null,
                        'group_title' => $groupTitle !== '' ? $groupTitle : null,
                        'title'       => $title,
                        'paragraph'   => implode("\n\n", $paragraphs),
                    ];
                }
            }
        }

        return $flat;
    }

    private function syncTermsOfUse(string $base): void
    {
        $ar = $this->loadJson("{$base}/07_terms/ar.json");
        $en = $this->loadJson("{$base}/07_terms/en.json");
        $settings = $this->loadJson("{$base}/07_terms/terms-settings.json");

        $version = (string) ($settings['legalVersion'] ?: $settings['reviewDate'] ?: '2026-12-18');
        $sectionsAr = $this->buildSectionsFromQuestionBlocks($ar);
        $sectionsEn = $this->buildSectionsFromQuestionBlocks($en);

        $contentAr = [
            'version'           => $version,
            'effective_version' => $version,
            'intro'             => $ar['copy']['page.intro'] ?? '',
            'operator_notice'   => $ar['copy']['operator'] ?? 'تدير متجر KCODE شركة KOR CODE COSMETICS TRADING L.L.C.',
            'section_groups'    => $this->buildSectionGroups($sectionsAr),
            'sections'          => $sectionsAr,
            'meta'              => $ar['meta'] ?? [],
            'publish_approved'  => (bool) ($settings['publicationApproved'] ?? false),
        ];

        $contentEn = [
            'version'           => $version,
            'effective_version' => $version,
            'intro'             => $en['copy']['page.intro'] ?? '',
            'operator_notice'   => $en['copy']['operator'] ?? 'KCODE is operated by KOR CODE COSMETICS TRADING L.L.C.',
            'section_groups'    => $this->buildSectionGroups($sectionsEn),
            'sections'          => $sectionsEn,
            'meta'              => $en['meta'] ?? [],
            'publish_approved'  => (bool) ($settings['publicationApproved'] ?? false),
        ];

        $this->upsertActivePolicy(
            TermsOfUse::class,
            $ar['copy']['page.title'] ?? 'الشروط والأحكام',
            $en['copy']['page.title'] ?? 'Terms & Conditions',
            $contentAr,
            $contentEn
        );
    }

    private function syncCookiePolicy(string $base): void
    {
        $ar = $this->loadJson("{$base}/08_cookies/ar.json");
        $en = $this->loadJson("{$base}/08_cookies/en.json");
        $settings = $this->loadJson("{$base}/08_cookies/cookies-settings.json");

        $sectionsAr = $this->buildSectionsFromQuestionBlocks($ar);
        $sectionsEn = $this->buildSectionsFromQuestionBlocks($en);

        $contentAr = [
            'intro'             => $ar['copy']['page.intro'] ?? '',
            'section_groups'    => $this->buildSectionGroups($sectionsAr),
            'sections'          => $sectionsAr,
            'optional_purposes' => $this->stripNulls($settings['optionalPurposes'] ?? []),
            'meta'              => $ar['meta'] ?? [],
            'publish_approved'  => (bool) ($settings['publishApproved'] ?? false),
        ];

        $contentEn = [
            'intro'             => $en['copy']['page.intro'] ?? '',
            'section_groups'    => $this->buildSectionGroups($sectionsEn),
            'sections'          => $sectionsEn,
            'optional_purposes' => $this->stripNulls($settings['optionalPurposes'] ?? []),
            'meta'              => $en['meta'] ?? [],
            'publish_approved'  => (bool) ($settings['publishApproved'] ?? false),
        ];

        $this->upsertActivePolicy(
            CookiePolicy::class,
            $ar['copy']['page.title'] ?? 'سياسة ملفات الارتباط',
            $en['copy']['page.title'] ?? 'Cookie Policy',
            $contentAr,
            $contentEn
        );
    }

    private function syncOmanShippingAndLaunchSettings(string $base): void
    {
        $shipping = $this->loadJson("{$base}/04_shipping/shipping-settings.json");
        $privacy = $this->loadJson("{$base}/06_privacy/privacy-settings.json");
        $terms = $this->loadJson("{$base}/07_terms/terms-settings.json");
        $cookies = $this->loadJson("{$base}/08_cookies/cookies-settings.json");

        $minorUnit = max(1, (int) ($shipping['minorUnitsPerOMR'] ?? 1000));
        $feeOmr = round(((int) ($shipping['feeBaisa'] ?? 1850)) / $minorUnit, 3);
        $freeFromOmr = round(((int) ($shipping['freeFromBaisa'] ?? 25000)) / $minorUnit, 3);
        $couponsEnabled = (bool) ($shipping['couponCodesEnabledAtLaunch'] ?? false);

        // Update Oman cities' shipping fee to provisional 1.850 OMR cleanly
        City::whereHas('country', function ($q): void {
            $q->where('name_en', 'LIKE', '%Oman%')
                ->orWhere('name_ar', 'LIKE', '%عمان%')
                ->orWhere('name_ar', 'LIKE', '%عُمان%');
        })->update(['shipping_fee' => $feeOmr]);

        $settingsRows = [
            [
                'key_en'   => 'free_shipping_min_amount',
                'key_ar'   => 'الحد الأدنى للشحن المجاني',
                'value_en' => number_format($freeFromOmr, 3, '.', ''),
                'value_ar' => number_format($freeFromOmr, 3, '.', ''),
            ],
            [
                'key_en'   => 'default_shipping_fee_omr',
                'key_ar'   => 'رسوم التوصيل الافتراضية في عُمان',
                'value_en' => number_format($feeOmr, 3, '.', ''),
                'value_ar' => number_format($feeOmr, 3, '.', ''),
            ],
            [
                'key_en'   => 'coupon_codes_enabled',
                'key_ar'   => 'تفعيل أكواد الخصم',
                'value_en' => $couponsEnabled ? '1' : '0',
                'value_ar' => $couponsEnabled ? '1' : '0',
            ],
            [
                'key_en'   => 'promo_coupon_enabled',
                'key_ar'   => 'تفعيل بانر كوبون الخصم',
                'value_en' => $couponsEnabled ? '1' : '0',
                'value_ar' => $couponsEnabled ? '1' : '0',
            ],
            [
                'key_en'   => 'points_program_enabled',
                'key_ar'   => 'تفعيل برنامج النقاط والسياسة',
                'value_en' => '0',
                'value_ar' => '0',
            ],
            [
                'key_en'   => 'authenticity_info_title_ar',
                'key_ar'   => 'عنوان ضمان الأصالة',
                'value_en' => 'Guaranteed Authenticity',
                'value_ar' => 'أصالة مضمونة',
            ],
            [
                'key_en'   => 'authenticity_info_ar',
                'key_ar'   => 'نص ضمان الأصالة',
                'value_en' => 'We source our products directly from brands and trusted supply channels, inspecting each item and its packaging before approval—never relying on barcodes alone.',
                'value_ar' => 'نوفر منتجاتنا من العلامات التجارية ومن قنوات توريد موثوقة، ثم نفحص كل منتج وعبوته قبل اعتماده للبيع ولا نكتفي بالباركود وحده للتحقق من الأصالة.',
            ],
            [
                'key_en'   => 'delivery_info_title_ar',
                'key_ar'   => 'عنوان التوصيل السريع',
                'value_en' => '24–48h Delivery',
                'value_ar' => 'توصيل خلال 24–48 ساعة',
            ],
            [
                'key_en'   => 'delivery_info_ar',
                'key_ar'   => 'نص معلومات الشحن والتوصيل',
                'value_en' => 'We deliver across Oman 24–48 hours after order confirmation, with free shipping on orders of OMR 25 or more.',
                'value_ar' => 'نوصّل إلى جميع محافظات سلطنة عُمان خلال 24 إلى 48 ساعة من تأكيد الطلب، وشحن مجاني للطلبات بقيمة 25 ر.ع فأكثر.',
            ],
            [
                'key_en'   => 'payment_info_title_ar',
                'key_ar'   => 'عنوان الدفع المرن',
                'value_en' => 'Flexible Payment',
                'value_ar' => 'دفع آمن ومرن',
            ],
            [
                'key_en'   => 'payment_info_ar',
                'key_ar'   => 'نص الدفع المرن والآمن',
                'value_en' => 'Cash on delivery is available across Oman; card payment is coming soon.',
                'value_ar' => 'الدفع نقدًا عند الاستلام متاح في جميع مناطق التوصيل داخل عُمان، والدفع بالبطاقة قريبًا.',
            ],
            [
                'key_en'   => 'return_policy_info_title_ar',
                'key_ar'   => 'عنوان سياسة الإرجاع',
                'value_en' => '7 & 15-Day Returns',
                'value_ar' => 'استبدال وإرجاع واضح',
            ],
            [
                'key_en'   => 'return_policy_info_ar',
                'key_ar'   => 'نص سياسة الإرجاع',
                'value_en' => '7 days from delivery for unopened, unused items if you change your mind, and 15 days for faulty or non-matching items.',
                'value_ar' => '7 أيام من الاستلام للاستبدال أو الإرجاع إذا غيّرت رأيك والمنتج مغلق في عبوته الأصلية، و15 يومًا للمنتج المعيب أو غير المطابق.',
            ],
            [
                'key_en'   => 'announcement_text',
                'key_ar'   => 'نص شريط الإعلان',
                'value_en' => 'Free shipping on orders of OMR 25 or more.',
                'value_ar' => 'شحن مجاني للطلبات بقيمة 25 ر.ع فأكثر.',
            ],
            [
                'key_en'   => 'announcement_code',
                'key_ar'   => 'كود الخصم في شريط الإعلان',
                'value_en' => '',
                'value_ar' => '',
            ],
            [
                'key_en'   => 'cookie_consent_revision',
                'key_ar'   => 'إصدار موافقة ملفات الارتباط',
                'value_en' => '1',
                'value_ar' => '1',
            ],
            [
                'key_en'   => 'terms_version',
                'key_ar'   => 'إصدار الشروط والأحكام',
                'value_en' => (string) ($terms['legalVersion'] ?: $terms['reviewDate'] ?: '2026-12-18'),
                'value_ar' => (string) ($terms['legalVersion'] ?: $terms['reviewDate'] ?: '2026-12-18'),
            ],
            [
                'key_en'   => 'privacy_publish_approved',
                'key_ar'   => 'اعتماد نشر سياسة الخصوصية',
                'value_en' => !empty($privacy['publishApproved']) ? '1' : '0',
                'value_ar' => !empty($privacy['publishApproved']) ? '1' : '0',
            ],
            [
                'key_en'   => 'terms_publish_approved',
                'key_ar'   => 'اعتماد نشر الشروط والأحكام',
                'value_en' => !empty($terms['publicationApproved']) ? '1' : '0',
                'value_ar' => !empty($terms['publicationApproved']) ? '1' : '0',
            ],
            [
                'key_en'   => 'cookies_publish_approved',
                'key_ar'   => 'اعتماد نشر سياسة الكوكيز',
                'value_en' => !empty($cookies['publishApproved']) ? '1' : '0',
                'value_ar' => !empty($cookies['publishApproved']) ? '1' : '0',
            ],
            [
                'key_en'   => 'contact_working_hours',
                'key_ar'   => 'ساعات عمل خدمة العملاء',
                'value_en' => 'Sunday – Thursday, 9:00 AM – 6:00 PM (Muscat Time)',
                'value_ar' => 'الأحد – الخميس، 9:00 صباحًا – 6:00 مساءً (بتوقيت مسقط)',
            ],
            [
                'key_en'   => 'contact_response_time',
                'key_ar'   => 'مدة الرد المتوقعة للتواصل',
                'value_en' => 'We usually reply within one business day by email.',
                'value_ar' => 'نرد عادةً خلال يوم عمل واحد عبر البريد الإلكتروني.',
            ],
            [
                'key_en'   => 'shop_price_ranges_json',
                'key_ar'   => 'نطاقات أسعار المتجر (JSON)',
                'value_en' => json_encode([
                    ['key' => 'under_7', 'min' => 0, 'max' => 7, 'label_ar' => 'أقل من 7 ر.ع', 'label_en' => 'Under 7 OMR'],
                    ['key' => '7_to_10', 'min' => 7, 'max' => 10, 'label_ar' => '7 – 10 ر.ع', 'label_en' => '7 – 10 OMR'],
                    ['key' => '10_to_13', 'min' => 10, 'max' => 13, 'label_ar' => '10 – 13 ر.ع', 'label_en' => '10 – 13 OMR'],
                    ['key' => 'over_13', 'min' => 13, 'max' => null, 'label_ar' => 'أكثر من 13 ر.ع', 'label_en' => 'Over 13 OMR'],
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'value_ar' => json_encode([
                    ['key' => 'under_7', 'min' => 0, 'max' => 7, 'label_ar' => 'أقل من 7 ر.ع', 'label_en' => 'Under 7 OMR'],
                    ['key' => '7_to_10', 'min' => 7, 'max' => 10, 'label_ar' => '7 – 10 ر.ع', 'label_en' => '7 – 10 OMR'],
                    ['key' => '10_to_13', 'min' => 10, 'max' => 13, 'label_ar' => '10 – 13 ر.ع', 'label_en' => '10 – 13 OMR'],
                    ['key' => 'over_13', 'min' => 13, 'max' => null, 'label_ar' => 'أكثر من 13 ر.ع', 'label_en' => 'Over 13 OMR'],
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ],
            [
                'key_en'   => 'estimated_delivery_window',
                'key_ar'   => 'مدة التوصيل المتوقعة للطلبات',
                'value_en' => '24–48 hours after order confirmation',
                'value_ar' => '24–48 ساعة بعد تأكيد الطلب',
            ],
            [
                'key_en'   => 'skin_recommendation_sensitivity_hint',
                'key_ar'   => 'توضيح الحساسية في ترشيحات الرئيسية',
                'value_en' => 'Sensitivity is a skin characteristic added to your type, not a fifth skin type.',
                'value_ar' => 'الحساسية صفة تُضاف إلى نوع بشرتك، وليست نوعاً خامساً.',
            ],
            [
                'key_en'   => 'skin_recommendation_bridge_line',
                'key_ar'   => 'جملة الانتقال لتحليل البشرة في الرئيسية',
                'value_en' => 'These products suit your skin type. For a complete step-by-step routine, start your skin analysis.',
                'value_ar' => 'هذه منتجات تناسب نوع بشرتك. وللحصول على روتين كامل مرتّب بخطواته، ابدأ تحليل بشرتك.',
            ],
        ];

        foreach ($settingsRows as $row) {
            Setting::updateOrCreate(
                ['key_en' => $row['key_en']],
                [
                    'key_ar'   => $row['key_ar'],
                    'value_ar' => $row['value_ar'],
                    'value_en' => $row['value_en'],
                ]
            );
        }

        CouponPolicy::query()->update(['is_active' => $couponsEnabled]);
        PointsProgramPolicy::query()->update(['is_active' => false]);
    }
}

<?php

namespace Database\Seeders;

use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Adds bilingual customer testimonials (general website reviews, product_id = null)
 * across Oman governorates for the homepage section «ما يقوله عملاؤنا بعد التجربة».
 *
 * Idempotent: users matched by email, reviews matched by user (product_id null),
 * backfills EN fields cleanly without duplicating reviews, and retires legacy
 * Saudi-specific mock general reviews so homepage featured reviews remain Oman-centric.
 */
class CustomerTestimonialsSeeder extends Seeder
{
    private const TAGS = [
        'order'   => ['ar' => 'الطلب والتغليف',   'en' => 'Order & Packaging'],
        'service' => ['ar' => 'خدمة العملاء',     'en' => 'Customer Service'],
        'routine' => ['ar' => 'الروتين المقترَح', 'en' => 'Suggested Routine'],
        'kcode'   => ['ar' => 'تجربة KCODE',      'en' => 'KCODE Experience'],
    ];

    public function run(): void
    {
        $legacySaudiEmails = [
            'noura.aldossary@kcodeskin.com',
            'reem.alqahtani@kcodeskin.com',
            'shahad.alharbi@kcodeskin.com',
            'mona.alsaeed@kcodeskin.com',
        ];
        $legacySaudiUserIds = User::whereIn('email', $legacySaudiEmails)->pluck('id');
        if ($legacySaudiUserIds->isNotEmpty()) {
            Review::whereNull('product_id')
                ->whereIn('user_id', $legacySaudiUserIds)
                ->delete();
        }

        Review::whereNull('product_id')
            ->where('comment', 'like', '%في السعودية%')
            ->delete();

        $testimonials = [
            // ── Featured (homepage) ─────────────────────────────
            [
                'name'       => 'مريم البلوشية',
                'name_en'    => 'Mariam Al-Balushi',
                'city'       => 'مسقط',
                'city_en'    => 'Muscat',
                'tag'        => 'order',
                'rating'     => 5,
                'featured'   => true,
                'days'       => 1,
                'comment'    => 'الطلب وصلني خلال يوم واحد والتغليف كان أنيق جداً ومحكم، حسّيت إني فاتحة هدية مش طلب أونلاين. المنتجات أصلية وتواريخها حديثة.',
                'comment_en' => 'My order arrived within a day and the packaging was neat and secure—it felt like opening a gift. Authentic products with fresh dates.',
            ],
            [
                'name'       => 'سالم الحارثي',
                'name_en'    => 'Salem Al-Harthy',
                'city'       => 'السيب',
                'city_en'    => 'Seeb',
                'tag'        => 'service',
                'rating'     => 5,
                'featured'   => true,
                'days'       => 2,
                'comment'    => 'تواصلت مع خدمة العملاء عشان أسأل عن منتج مناسب لبشرة زوجتي الحساسة، الرد كان سريع وفيه اهتمام حقيقي بالتفاصيل. تعامل راقي.',
                'comment_en' => 'I contacted customer support to ask for a product suitable for my wife’s sensitive skin. The reply was prompt and genuinely attentive to detail.',
            ],
            [
                'name'       => 'نوف الهنائية',
                'name_en'    => 'Nouf Al-Hinai',
                'city'       => 'نزوى',
                'city_en'    => 'Nizwa',
                'tag'        => 'routine',
                'rating'     => 5,
                'featured'   => true,
                'days'       => 3,
                'comment'    => 'جربت الروتين المقترح بعد اختبار البشرة، وبعد ثلاث أسابيع لاحظت فرق واضح في الحبوب والمسام. أخيراً روتين بسيط ومفهوم وفعّال.',
                'comment_en' => 'I tried the suggested routine after skin analysis, and after three weeks I saw a clear improvement in breakouts and pores. Simple, clear, and effective.',
            ],
            [
                'name'       => 'خلود المعمرية',
                'name_en'    => 'Khulood Al-Maamari',
                'city'       => 'صحار',
                'city_en'    => 'Sohar',
                'tag'        => 'kcode',
                'rating'     => 5,
                'featured'   => true,
                'days'       => 4,
                'comment'    => 'تجربة KCODE من أحلى تجارب التسوق اللي مرت علي، الموقع سهل والشرح لكل منتج واضح، وصرت أعرف بالضبط إيش يناسب بشرتي.',
                'comment_en' => 'Shopping with KCODE was a great experience—the store is easy to use, each product explanation is clear, and I know exactly what fits my skin.',
            ],

            // ── Extra (paginated list) ──────────────────────────
            [
                'name'       => 'أحمد الرواحي',
                'name_en'    => 'Ahmed Al-Rawahi',
                'city'       => 'بوشر',
                'city_en'    => 'Bawshar',
                'tag'        => 'order',
                'rating'     => 5,
                'featured'   => false,
                'days'       => 6,
                'comment'    => 'ثاني طلب لي من الموقع، نفس الجودة ونفس سرعة التوصيل. الكمية كانت مضبوطة ومافي أي منتج متضرر.',
                'comment_en' => 'Second time ordering from KCODE—same great quality and reliable 24–48h delivery. Every item arrived intact and well packed.',
            ],
            [
                'name'       => 'شيخة الكندية',
                'name_en'    => 'Shaikha Al-Kindi',
                'city'       => 'صلالة',
                'city_en'    => 'Salalah',
                'tag'        => 'service',
                'rating'     => 4,
                'featured'   => false,
                'days'       => 8,
                'comment'    => 'كان عندي استفسار بخصوص الاستبدال وتم حله بسهولة ومن غير تعقيد. التوصيل لصلالة أخذ يومين بس كان يستاهل الانتظار.',
                'comment_en' => 'I had a question about an exchange and it was resolved smoothly. Delivery to Salalah took two days and arrived in great condition.',
            ],
            [
                'name'       => 'عائشة الشكيلية',
                'name_en'    => 'Aisha Al-Shukaili',
                'city'       => 'العامرات',
                'city_en'    => 'Al Amerat',
                'tag'        => 'routine',
                'rating'     => 5,
                'featured'   => false,
                'days'       => 10,
                'comment'    => 'بشرتي جافة جداً وكنت محتارة، الروتين المقترح كان متوازن ومش مكلف، والترطيب صار يدوم معي طول اليوم.',
                'comment_en' => 'My skin is very dry and I was unsure where to start. The suggested routine felt balanced and keeps my skin hydrated all day.',
            ],
            [
                'name'       => 'يوسف العبري',
                'name_en'    => 'Yusuf Al-Abri',
                'city'       => 'صور',
                'city_en'    => 'Sur',
                'tag'        => 'kcode',
                'rating'     => 5,
                'featured'   => false,
                'days'       => 12,
                'comment'    => 'اشتريت هدية لأختي من KCODE وعجبتها جداً، والبطاقة المرفقة مع الطلب كانت لمسة حلوة. أكيد بكرر التجربة.',
                'comment_en' => 'I ordered a skincare gift for my sister from KCODE and she loved it, especially the neat packaging. Will definitely order again.',
            ],
            [
                'name'       => 'ريم الزدجالية',
                'name_en'    => 'Reem Al-Zadjali',
                'city'       => 'مسقط',
                'city_en'    => 'Muscat',
                'tag'        => 'order',
                'rating'     => 4,
                'featured'   => false,
                'days'       => 14,
                'comment'    => 'التغليف ممتاز والمنتجات أصلية، والتوصيل خلال يومين داخل مسقط كان مرتب وواضح. تجربة موفقة.',
                'comment_en' => 'Packaging is excellent and every item is authentic, with clear updates and delivery within 48 hours in Muscat.',
            ],
            [
                'name'       => 'حمد السعدي',
                'name_en'    => 'Hamad Al-Saadi',
                'city'       => 'الرستاق',
                'city_en'    => 'Rustaq',
                'tag'        => 'service',
                'rating'     => 5,
                'featured'   => false,
                'days'       => 16,
                'comment'    => 'فريق الدعم ساعدني أختار واقي شمس مناسب للبشرة الدهنية، وفعلاً ما يسبب لمعة ولا حبوب. شكراً على النصيحة الصادقة.',
                'comment_en' => 'Support helped me pick a sunscreen suited for oily skin—no heavy shine and no breakouts. Thank you for the honest guidance.',
            ],
            [
                'name'       => 'منى الغافرية',
                'name_en'    => 'Muna Al-Ghafri',
                'city'       => 'عبري',
                'city_en'    => 'Ibri',
                'tag'        => 'routine',
                'rating'     => 5,
                'featured'   => false,
                'days'       => 18,
                'comment'    => 'أول مرة ألتزم بروتين كامل لمدة شهر، والسبب إنه واضح ومرتب خطوة بخطوة. البقع الداكنة خفّت بشكل ملحوظ.',
                'comment_en' => 'First time sticking to a full routine for a month because the step-by-step guide makes it so clear. Dark marks look noticeably faded.',
            ],
            [
                'name'       => 'بدر الفارسي',
                'name_en'    => 'Bader Al-Farsi',
                'city'       => 'صحار',
                'city_en'    => 'Sohar',
                'tag'        => 'kcode',
                'rating'     => 4,
                'featured'   => false,
                'days'       => 20,
                'comment'    => 'تشكيلة المنتجات الكورية ممتازة والأسعار مناسبة مقارنة بالسوق، والمعلومات الموضحة عن كل تركيبة مفيدة جداً.',
                'comment_en' => 'Great selection of Korean skincare with fair prices and clear formula explanations before buying.',
            ],
        ];

        $created = 0;

        foreach ($testimonials as $i => $t) {
            $user = User::firstOrCreate(
                ['email' => 'testimonial' . ($i + 1) . '@kcode.om'],
                [
                    'name'     => $t['name'],
                    'name_en'  => $t['name_en'],
                    'password' => Hash::make(str()->random(32)),
                    'city'     => $t['city'],
                    'city_en'  => $t['city_en'],
                    'type'     => 'user',
                    'status'   => 'active',
                ]
            );

            $userDirty = false;
            if (blank($user->city)) {
                $user->city = $t['city'];
                $userDirty = true;
            }
            if (blank($user->name_en)) {
                $user->name_en = $t['name_en'];
                $userDirty = true;
            }
            if (blank($user->city_en)) {
                $user->city_en = $t['city_en'];
                $userDirty = true;
            }
            if ($userDirty) {
                $user->save();
            }

            $existing = Review::where('user_id', $user->id)->whereNull('product_id')->first();
            if ($existing) {
                $reviewDirty = false;
                if (blank($existing->comment_en)) {
                    $existing->comment_en = $t['comment_en'];
                    $reviewDirty = true;
                }
                if (str_contains((string) $existing->comment, 'نفس اليوم') || str_contains((string) $existing->comment, 'برنامج نقاط')) {
                    $existing->comment = $t['comment'];
                    $reviewDirty = true;
                }
                if ($existing->featured !== $t['featured']) {
                    $existing->featured = $t['featured'];
                    $reviewDirty = true;
                }
                if ($reviewDirty) {
                    $existing->save();
                }
                continue;
            }

            $date = now()->subDays($t['days']);

            $review = new Review([
                'product_id' => null,
                'user_id'    => $user->id,
                'rating'     => $t['rating'],
                'comment'    => $t['comment'],
                'comment_en' => $t['comment_en'],
                'tag_ar'     => self::TAGS[$t['tag']]['ar'],
                'tag_en'     => self::TAGS[$t['tag']]['en'],
                'featured'   => $t['featured'],
            ]);
            $review->created_at = $date;
            $review->updated_at = $date;
            $review->save();

            $created++;
        }

        ReviewSeeder::purgeSpamAndDummyReviews();

        $this->command?->info("CustomerTestimonialsSeeder: {$created} new testimonials added and EN localization synced.");
    }
}

<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $settings = [
            [
                'key_ar' => 'رقم الواتساب للاستشارة',
                'key_en' => 'whatsapp_number',
                'value_ar' => '966500000000',
                'value_en' => '966500000000',
            ],
            [
                'key_ar' => 'رقم الدعم الفني',
                'key_en' => 'support_phone',
                'value_ar' => '966500000000',
                'value_en' => '966500000000',
            ],
            [
                'key_ar' => 'الحد الأدنى للشحن المجاني',
                'key_en' => 'free_shipping_min_amount',
                'value_ar' => '25',
                'value_en' => '25',
            ],
            [
                'key_ar' => 'رمز العملة',
                'key_en' => 'currency_symbol',
                'value_ar' => 'ر.ع',
                'value_en' => 'OMR',
            ],
            [
                'key_ar' => 'نص الإعلان العلوي',
                'key_en' => 'announcement_text',
                'value_ar' => 'شحن مجاني للطلبات فوق 25 ر.ع',
                'value_en' => 'Free shipping on orders over 25 OMR',
            ],
            [
                'key_ar' => 'كود خصم الإعلان العلوي',
                'key_en' => 'announcement_code',
                'value_ar' => 'KCODE10',
                'value_en' => 'KCODE10',
            ],
            [
                'key_ar' => 'البريد الإلكتروني للدعم',
                'key_en' => 'support_email',
                'value_ar' => 'hello@kcodeskin.com',
                'value_en' => 'hello@kcodeskin.com',
            ],
            [
                'key_ar' => 'رابط إنستغرام',
                'key_en' => 'instagram_url',
                'value_ar' => 'https://instagram.com/kcodeskin',
                'value_en' => 'https://instagram.com/kcodeskin',
            ],
            [
                'key_ar' => 'رابط تيك توك',
                'key_en' => 'tiktok_url',
                'value_ar' => 'https://tiktok.com/@kcodeskin',
                'value_en' => 'https://tiktok.com/@kcodeskin',
            ],
            [
                'key_ar' => 'عنوان ضمان الأصالة',
                'key_en' => 'authenticity_info_title_ar',
                'value_ar' => 'أصالة مضمونة',
                'value_en' => 'Guaranteed Authenticity',
            ],
            [
                'key_ar' => 'نص ضمان الأصالة',
                'key_en' => 'authenticity_info_ar',
                'value_ar' => 'نوفر منتجاتنا من العلامات التجارية ومن قنوات توريد موثوقة، ثم نفحص كل منتج وعبوته قبل اعتماده للبيع ولا نكتفي بالباركود وحده للتحقق من الأصالة.',
                'value_en' => 'We source our products directly from brands and trusted supply channels, inspecting each item and its packaging before approval—never relying on barcodes alone.',
            ],
            [
                'key_ar' => 'عنوان التوصيل السريع',
                'key_en' => 'delivery_info_title_ar',
                'value_ar' => 'توصيل خلال 24–48 ساعة',
                'value_en' => '24–48h Delivery',
            ],
            [
                'key_ar' => 'نص معلومات الشحن والتوصيل',
                'key_en' => 'delivery_info_ar',
                'value_ar' => 'نوصّل إلى جميع محافظات سلطنة عُمان خلال 24 إلى 48 ساعة من تأكيد الطلب، وشحن مجاني للطلبات بقيمة 25 ر.ع فأكثر.',
                'value_en' => 'We deliver across Oman 24–48 hours after order confirmation, with free shipping on orders of OMR 25 or more.',
            ],
            [
                'key_ar' => 'عنوان الدفع المرن',
                'key_en' => 'payment_info_title_ar',
                'value_ar' => 'دفع آمن ومرن',
                'value_en' => 'Flexible Payment',
            ],
            [
                'key_ar' => 'نص الدفع المرن والآمن',
                'key_en' => 'payment_info_ar',
                'value_ar' => 'الدفع نقدًا عند الاستلام متاح في جميع مناطق التوصيل داخل عُمان، والدفع بالبطاقة قريبًا.',
                'value_en' => 'Cash on delivery is available across Oman; card payment is coming soon.',
            ],
            [
                'key_ar' => 'عنوان سياسة الإرجاع',
                'key_en' => 'return_policy_info_title_ar',
                'value_ar' => 'استبدال وإرجاع واضح',
                'value_en' => '7 & 15-Day Returns',
            ],
            [
                'key_ar' => 'نص سياسة الإرجاع',
                'key_en' => 'return_policy_info_ar',
                'value_ar' => '7 أيام من الاستلام للاستبدال أو الإرجاع إذا غيّرت رأيك والمنتج مغلق في عبوته الأصلية، و15 يومًا للمنتج المعيب أو غير المطابق.',
                'value_en' => '7 days from delivery for unopened, unused items if you change your mind, and 15 days for faulty or non-matching items.',
            ],
            [
                'key_ar' => 'كود الكوبون الترويجي للمنتجات',
                'key_en' => 'promo_coupon_code',
                'value_ar' => 'KCODE10',
                'value_en' => 'KCODE10',
            ],
            [
                'key_ar' => 'نص الكوبون الترويجي للمنتجات',
                'key_en' => 'promo_coupon_text',
                'value_ar' => 'خصم 10% على طلبك الأول KCODE10',
                'value_en' => '10% off your first order with KCODE10',
            ],
            [
                'key_ar' => 'تفعيل الكوبون الترويجي في المنتجات',
                'key_en' => 'promo_coupon_enabled',
                'value_ar' => '1',
                'value_en' => '1',
            ],
            [
                'key_ar' => 'حقوق النشر في أسفل الموقع',
                'key_en' => 'footer_copyright_ar',
                'value_ar' => 'جميع الحقوق محفوظة © KCODE 2026',
                'value_en' => 'All Rights Reserved © KCODE 2026',
            ],

            // KCODE Philosophy / فلسفتنا
            [
                'key_ar' => 'شارة فلسفتنا',
                'key_en' => 'philosophy_badge',
                'value_ar' => 'فلسفتنا',
                'value_en' => 'Our Philosophy',
            ],
            [
                'key_ar' => 'عنوان فلسفتنا',
                'key_en' => 'philosophy_title',
                'value_ar' => 'كل اختيار له سبب',
                'value_en' => 'Every Choice Has a Reason',
            ],
            [
                'key_ar' => 'الوصف الفرعي لفلسفتنا',
                'key_en' => 'philosophy_subtitle',
                'value_ar' => 'في كود، لا نتبع الترندات العابرة أو العلامات التجارية الشهيرة لمجرد شهرتها. نحن نحلل التركيبة العلمية لكل منتج قبل ترشيحه لك.',
                'value_en' => 'At KCODE, we do not follow passing trends or famous brands just for their popularity. We analyze the scientific formulation of every product before recommending it to you.',
            ],
            [
                'key_ar' => 'مقولة فلسفتنا',
                'key_en' => 'philosophy_quote',
                'value_ar' => 'العناية بالبشرة ليست عشوائية، بل هي كود علمي متناغم يستحق الفهم والدقة.',
                'value_en' => 'Skincare is not random; it is a harmonious scientific code that deserves understanding and precision.',
            ],
            // Feature 1
            [
                'key_ar' => 'عنوان الفاعلية المثبتة',
                'key_en' => 'philosophy_feature_1_title',
                'value_ar' => 'الفاعلية المثبتة',
                'value_en' => 'Proven Efficacy',
            ],
            [
                'key_ar' => 'وصف الفاعلية المثبتة',
                'key_en' => 'philosophy_feature_1_desc',
                'value_ar' => 'نختار فقط المنتجات التي تحتوي على نسب مدروسة ومثبتة علمياً من المكونات النشطة والفعالة لبشرتك.',
                'value_en' => 'We select only products that contain scientifically proven and studied percentages of active ingredients for your skin.',
            ],
            // Feature 2
            [
                'key_ar' => 'عنوان سلامة التركيبة',
                'key_en' => 'philosophy_feature_2_title',
                'value_ar' => 'سلامة التركيبة',
                'value_en' => 'Formulation Safety',
            ],
            [
                'key_ar' => 'وصف سلامة التركيبة',
                'key_en' => 'philosophy_feature_2_desc',
                'value_ar' => 'نستبعد تماماً أي منتجات تحتوي على مكونات ضارة أو مهيجة قد تضر بحاجز البشرة الطبيعي.',
                'value_en' => 'We completely exclude any products containing harmful or irritating ingredients that may damage your natural skin barrier.',
            ],
            // Feature 3
            [
                'key_ar' => 'عنوان ملائمة الاحتياج',
                'key_en' => 'philosophy_feature_3_title',
                'value_ar' => 'ملائمة الاحتياج',
                'value_en' => 'Suitability to Need',
            ],
            [
                'key_ar' => 'وصف ملائمة الاحتياج',
                'key_en' => 'philosophy_feature_3_desc',
                'value_ar' => 'كل منتج يوضع في متجرنا يتم اختياره ليحل مشكلة حقيقية ومحددة لبشرتك بناءً على تركيبته.',
                'value_en' => 'Every product placed in our store is chosen to solve a real and specific skin problem based on its formulation.',
            ],

            // KCODE Formula Evaluation Policy / كيف نقيّم التركيبة في KCODE
            [
                'key_ar' => 'عنوان منهجية تقييم التركيبة',
                'key_en' => 'formula_eval_title',
                'value_ar' => 'كيف نقيّم التركيبة في KCODE؟',
                'value_en' => 'How We Evaluate Formulations at KCODE',
            ],
            [
                'key_ar' => 'مقدمة منهجية تقييم التركيبة',
                'key_en' => 'formula_eval_subtitle',
                'value_ar' => 'وراء كل خلاصة، مراجعة تبدأ من تركيبة المنتج نفسه.',
                'value_en' => 'Behind every conclusion, a review that begins with the product formula itself.',
            ],
            [
                'key_ar' => 'تقييم التركيبة - الخطوة 1 (العنوان)',
                'key_en' => 'formula_eval_step1_title',
                'value_ar' => 'نبدأ من العبوة',
                'value_en' => 'We start from the packaging',
            ],
            [
                'key_ar' => 'تقييم التركيبة - الخطوة 1 (الشرح)',
                'key_en' => 'formula_eval_step1_desc',
                'value_ar' => 'نراجع قائمة المكونات المدوّنة على المنتج، ونقرأها كاملة لفهم ما تحتويه التركيبة فعلًا، بدل الاكتفاء بالمكوّن الذي يبرزه الإعلان.',
                'value_en' => 'We review the full ingredient list printed on the product to understand what the formula actually contains, rather than relying solely on advertised key ingredients.',
            ],
            [
                'key_ar' => 'تقييم التركيبة - الخطوة 2 (العنوان)',
                'key_en' => 'formula_eval_step2_title',
                'value_ar' => 'وجود المكوّن وحده لا يكفي',
                'value_en' => 'Ingredient presence alone is not enough',
            ],
            [
                'key_ar' => 'تقييم التركيبة - الخطوة 2 (الشرح)',
                'key_en' => 'formula_eval_step2_desc',
                'value_ar' => 'ندرس وظيفة المكوّن وترتيبه في القائمة، ونأخذ النسب المعلنة في الحسبان. ثم نقيّم دوره ضمن التركيبة: هل يدعم الهدف الأساسي للمنتج، أم يؤدي دورًا مساندًا؟',
                'value_en' => 'We evaluate ingredient position, function, and concentration to judge whether it supports the primary goal or plays a secondary role.',
            ],
            [
                'key_ar' => 'تقييم التركيبة - الخطوة 3 (العنوان)',
                'key_en' => 'formula_eval_step3_title',
                'value_ar' => 'نقرأ التركيبة ككل',
                'value_en' => 'We read the formula as a whole',
            ],
            [
                'key_ar' => 'تقييم التركيبة - الخطوة 3 (الشرح)',
                'key_en' => 'formula_eval_step3_desc',
                'value_ar' => 'نربط المكونات ببعضها وباحتياجات البشرة، ونوازن بين ما تدعمه التركيبة وما يستدعي الانتباه في ملاءمتها وتحمّلها. ثم نحوّل هذه القراءة إلى خلاصة واضحة تساعدك على فهم المنتج.',
                'value_en' => 'We connect ingredients with skin needs, balancing efficacy and tolerance into a clear insight to help you understand the product.',
            ],
            [
                'key_ar' => 'ملاحظة تقييم التركيبة الختامية',
                'key_en' => 'formula_eval_footer_note',
                'value_ar' => 'نقيّم كل منتج بمعاييرنا نفسها؛ شهرته ووجوده في المتجر لا يمنحانه توصية تلقائية.',
                'value_en' => 'Every product is evaluated against the same criteria; fame or availability in store does not grant an automatic recommendation.',
            ],
        ];

        $settings = array_merge($settings, self::routineDashboardSettings());

        foreach ($settings as $setting) {
            Setting::updateOrCreate(
                ['key_en' => $setting['key_en']],
                [
                    'key_ar' => $setting['key_ar'],
                    'value_ar' => $setting['value_ar'],
                    'value_en' => $setting['value_en'],
                ]
            );
        }
    }

    /**
     * Global Quiz Diagnosis, Usage Schedule & Conflict settings editable from Dashboard Settings.
     */
    public static function routineDashboardSettings(): array
    {
        return [
            [
                'key_ar' => 'تحذير تعارض المقشّر والريتينويد في جدول الروتين',
                'key_en' => 'routine_separate_nights_warning',
                'value_ar' => 'المقشّر والريتينويد: ليالٍ منفصلة، وليس معًا. لا تجمع ريتينويدين.',
                'value_en' => 'Exfoliant & Retinoid: Use on separate nights, never together. Do not combine two retinoids.',
            ],
            [
                'key_ar' => 'عنوان فترة الصباح في جدول الروتين',
                'key_en' => 'routine_slot_morning_label',
                'value_ar' => 'صباحًا',
                'value_en' => 'Morning',
            ],
            [
                'key_ar' => 'عنوان فترة المساء في جدول الروتين',
                'key_en' => 'routine_slot_evening_label',
                'value_ar' => 'مساءً',
                'value_en' => 'Evening',
            ],
            [
                'key_ar' => 'عنوان نتيجة تحليل البشرة',
                'key_en' => 'routine_diagnosis_title',
                'value_ar' => 'روتينك المقترح',
                'value_en' => 'Your Suggested Routine',
            ],
            [
                'key_ar' => 'بداية جملة وصف نوع البشرة في التحليل',
                'key_en' => 'routine_diagnosis_skin_prefix',
                'value_ar' => 'بحسب إجاباتك، بشرتك',
                'value_en' => 'Based on your answers, your skin is',
            ],
            [
                'key_ar' => 'نهاية جملة البشرة الحساسة في التحليل',
                'key_en' => 'routine_diagnosis_sensitive_yes',
                'value_ar' => 'وتميل إلى التحسّس.',
                'value_en' => 'and tends to get irritated easily.',
            ],
            [
                'key_ar' => 'نهاية جملة البشرة غير الحساسة في التحليل',
                'key_en' => 'routine_diagnosis_sensitive_no',
                'value_ar' => 'ولا تتحسّس بسهولة.',
                'value_en' => 'and does not irritate easily.',
            ],
            [
                'key_ar' => 'عنوان قسم استشارة الخبيرة في الروتين',
                'key_en' => 'routine_consultation_title',
                'value_ar' => 'هل تودين استشارة خبيرة؟',
                'value_en' => 'Would you like expert consultation?',
            ],
            [
                'key_ar' => 'وصف قسم استشارة الخبيرة في الروتين',
                'key_en' => 'routine_consultation_desc',
                'value_ar' => 'مستشارو KCODE متواجدون للإجابة على استفساراتك وتخصيص الروتين أكثر.',
                'value_en' => 'KCODE advisors are available to answer your questions and further customize your routine.',
            ],
            [
                'key_ar' => 'عنوان ليلة القناع بدل المرطب',
                'key_en' => 'routine_variant_mask_label',
                'value_ar' => 'ليلة القناع بدل المرطب',
                'value_en' => 'Mask Night (Instead of Moisturizer)',
            ],
            [
                'key_ar' => 'شارة تكرار ليلة القناع',
                'key_en' => 'routine_variant_mask_badge',
                'value_ar' => 'مرة إلى مرتين أسبوعيًا',
                'value_en' => '1–2 times weekly',
            ],
            [
                'key_ar' => 'ملاحظة ليلة القناع بدل المرطب',
                'key_en' => 'routine_variant_mask_note',
                'value_ar' => 'في ليلة القناع، يحلّ الماسك محل المرطب بعد السيروم.',
                'value_en' => 'On mask nights, the mask replaces moisturizer after serum.',
            ],
            [
                'key_ar' => 'عنوان ليلة قناع المسام',
                'key_en' => 'routine_variant_wash_mask_label',
                'value_ar' => 'ليلة قناع المسام',
                'value_en' => 'Pore Mask Night',
            ],
            [
                'key_ar' => 'شارة تكرار ليلة قناع المسام',
                'key_en' => 'routine_variant_wash_mask_badge',
                'value_ar' => 'مرة إلى مرتين أسبوعيًا',
                'value_en' => '1–2 times weekly',
            ],
            [
                'key_ar' => 'ملاحظة ليلة قناع المسام',
                'key_en' => 'routine_variant_wash_mask_note',
                'value_ar' => 'يُستخدم بعد الغسول وقبل التونر.',
                'value_en' => 'Use after cleanser and before toner.',
            ],
            [
                'key_ar' => 'عنوان ليلة لصقات العين',
                'key_en' => 'routine_variant_eye_patch_label',
                'value_ar' => 'ليلة لصقات العين',
                'value_en' => 'Eye Patch Night',
            ],
            [
                'key_ar' => 'شارة تكرار ليلة لصقات العين',
                'key_en' => 'routine_variant_eye_patch_badge',
                'value_ar' => '2–3 مرات أسبوعيًا',
                'value_en' => '2–3 times weekly',
            ],
            [
                'key_ar' => 'ملاحظة ليلة لصقات العين',
                'key_en' => 'routine_variant_eye_patch_note',
                'value_ar' => 'تُوضع تحت العينين لمدة 10–20 دقيقة بعد التنظيف.',
                'value_en' => 'Place under the eyes for 10–20 minutes after cleansing.',
            ],
            [
                'key_ar' => 'سبب ترشيح ماسك الترطيب العام في الدعم',
                'key_en' => 'routine_support_general_mask_reason',
                'value_ar' => 'ماسك ترطيب عام اختياري؛ ليس علاجًا للمشكلة المختارة',
                'value_en' => 'Optional general hydrating mask; not a targeted treatment for the selected concern',
            ],
            [
                'key_ar' => 'سبب ترشيح لصقات الخطوط الدقيقة للعين في الدعم',
                'key_en' => 'routine_support_eye_lines_reason',
                'value_ar' => 'عناية اختيارية للخطوط الدقيقة حول العين',
                'value_en' => 'Optional care for fine lines around the eye area',
            ],
            [
                'key_ar' => 'سبب ترشيح لصقات الحبوب في الدعم',
                'key_en' => 'routine_support_acne_patch_reason',
                'value_ar' => 'للحبة السطحية المناسبة ذات الإفرازات؛ ليس للآثار أو الرؤوس السوداء',
                'value_en' => 'For suitable surface whitehead blemishes; not for post-acne marks or blackheads',
            ],
            [
                'key_ar' => 'ساعات عمل خدمة العملاء',
                'key_en' => 'contact_working_hours',
                'value_ar' => 'الأحد – الخميس، 9:00 صباحًا – 6:00 مساءً (بتوقيت مسقط)',
                'value_en' => 'Sunday – Thursday, 9:00 AM – 6:00 PM (Muscat Time)',
            ],
            [
                'key_ar' => 'مدة الرد المتوقعة للتواصل',
                'key_en' => 'contact_response_time',
                'value_ar' => 'نرد عادةً خلال يوم عمل واحد عبر البريد الإلكتروني.',
                'value_en' => 'We usually reply within one business day by email.',
            ],
            [
                'key_ar' => 'نطاقات أسعار المتجر (JSON)',
                'key_en' => 'shop_price_ranges_json',
                'value_ar' => json_encode([
                    ['key' => 'under_7', 'min' => 0, 'max' => 7, 'label_ar' => 'أقل من 7 ر.ع', 'label_en' => 'Under 7 OMR'],
                    ['key' => '7_to_10', 'min' => 7, 'max' => 10, 'label_ar' => '7 – 10 ر.ع', 'label_en' => '7 – 10 OMR'],
                    ['key' => '10_to_13', 'min' => 10, 'max' => 13, 'label_ar' => '10 – 13 ر.ع', 'label_en' => '10 – 13 OMR'],
                    ['key' => 'over_13', 'min' => 13, 'max' => null, 'label_ar' => 'أكثر من 13 ر.ع', 'label_en' => 'Over 13 OMR'],
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'value_en' => json_encode([
                    ['key' => 'under_7', 'min' => 0, 'max' => 7, 'label_ar' => 'أقل من 7 ر.ع', 'label_en' => 'Under 7 OMR'],
                    ['key' => '7_to_10', 'min' => 7, 'max' => 10, 'label_ar' => '7 – 10 ر.ع', 'label_en' => '7 – 10 OMR'],
                    ['key' => '10_to_13', 'min' => 10, 'max' => 13, 'label_ar' => '10 – 13 ر.ع', 'label_en' => '10 – 13 OMR'],
                    ['key' => 'over_13', 'min' => 13, 'max' => null, 'label_ar' => 'أكثر من 13 ر.ع', 'label_en' => 'Over 13 OMR'],
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ],
            [
                'key_ar' => 'مدة التوصيل المتوقعة للطلبات',
                'key_en' => 'estimated_delivery_window',
                'value_ar' => '24–48 ساعة بعد تأكيد الطلب',
                'value_en' => '24–48 hours after order confirmation',
            ],
            [
                'key_ar' => 'توضيح الحساسية في ترشيحات الرئيسية',
                'key_en' => 'skin_recommendation_sensitivity_hint',
                'value_ar' => 'الحساسية صفة تُضاف إلى نوع بشرتك، وليست نوعاً خامساً.',
                'value_en' => 'Sensitivity is a skin characteristic added to your type, not a fifth skin type.',
            ],
            [
                'key_ar' => 'جملة الانتقال لتحليل البشرة في الرئيسية',
                'key_en' => 'skin_recommendation_bridge_line',
                'value_ar' => 'هذه منتجات تناسب نوع بشرتك. وللحصول على روتين كامل مرتّب بخطواته، ابدأ تحليل بشرتك.',
                'value_en' => 'These products suit your skin type. For a complete step-by-step routine, start your skin analysis.',
            ],
        ];
    }
}

<?php

namespace App\Services;

use App\Models\Setting;

class SettingService
{
    /**
     * Canonical store assurances metadata mapped to bilingual Setting keys.
     *
     * @var array<int, array<string, string>>
     */
    private const ASSURANCE_DEFINITIONS = [
        [
            'id'        => 'authenticity',
            'icon'      => 'shield',
            'title_key' => 'authenticity_info_title_ar',
            'text_key'  => 'authenticity_info_ar',
            'ar_title'  => 'أصالة مضمونة',
            'en_title'  => 'Guaranteed Authenticity',
            'ar_text'   => 'نوفر منتجاتنا من العلامات التجارية ومن قنوات توريد موثوقة، ثم نفحص كل منتج وعبوته قبل اعتماده للبيع ولا نكتفي بالباركود وحده للتحقق من الأصالة.',
            'en_text'   => 'We source our products directly from brands and trusted supply channels, inspecting each item and its packaging before approval—never relying on barcodes alone.',
        ],
        [
            'id'        => 'delivery',
            'icon'      => 'truck',
            'title_key' => 'delivery_info_title_ar',
            'text_key'  => 'delivery_info_ar',
            'ar_title'  => 'توصيل خلال 24–48 ساعة',
            'en_title'  => '24–48h Delivery',
            'ar_text'   => 'نوصّل إلى جميع محافظات سلطنة عُمان خلال 24 إلى 48 ساعة من تأكيد الطلب، وشحن مجاني للطلبات بقيمة 25 ر.ع فأكثر.',
            'en_text'   => 'We deliver across Oman 24–48 hours after order confirmation, with free shipping on orders of OMR 25 or more.',
        ],
        [
            'id'        => 'payment',
            'icon'      => 'card',
            'title_key' => 'payment_info_title_ar',
            'text_key'  => 'payment_info_ar',
            'ar_title'  => 'دفع آمن ومرن',
            'en_title'  => 'Flexible Payment',
            'ar_text'   => 'الدفع نقدًا عند الاستلام متاح في جميع مناطق التوصيل داخل عُمان، والدفع بالبطاقة قريبًا.',
            'en_text'   => 'Cash on delivery is available across Oman; card payment is coming soon.',
        ],
        [
            'id'        => 'return_policy',
            'icon'      => 'return',
            'title_key' => 'return_policy_info_title_ar',
            'text_key'  => 'return_policy_info_ar',
            'ar_title'  => 'استبدال وإرجاع واضح',
            'en_title'  => '7 & 15-Day Returns',
            'ar_text'   => '7 أيام من الاستلام للاستبدال أو الإرجاع إذا غيّرت رأيك والمنتج مغلق في عبوته الأصلية، و15 يومًا للمنتج المعيب أو غير المطابق.',
            'en_text'   => '7 days from delivery for unopened, unused items if you change your mind, and 15 days for faulty or non-matching items.',
        ],
    ];

    /**
     * Get structured KCODE Philosophy settings section.
     */
    public function getPhilosophy(): array
    {
        $badge = Setting::get('philosophy_badge', 'فلسفتنا');
        $title = Setting::get('philosophy_title', 'كل اختيار له سبب');
        $subtitle = Setting::get('philosophy_subtitle');
        $quote = Setting::get('philosophy_quote');

        $features = [
            [
                'id' => 1,
                'title' => Setting::get('philosophy_feature_1_title', 'الفاعلية المثبتة'),
                'description' => Setting::get('philosophy_feature_1_desc'),
                'icon' => 'ribbon',
            ],
            [
                'id' => 2,
                'title' => Setting::get('philosophy_feature_2_title', 'سلامة التركيبة'),
                'description' => Setting::get('philosophy_feature_2_desc'),
                'icon' => 'shield',
            ],
            [
                'id' => 3,
                'title' => Setting::get('philosophy_feature_3_title', 'ملائمة الاحتياج'),
                'description' => Setting::get('philosophy_feature_3_desc'),
                'icon' => 'compass',
            ],
        ];

        return [
            'status' => true,
            'message' => __('messages.page_retrieved_successfully'),
            'data' => [
                'badge' => $badge,
                'title' => $title,
                'subtitle' => $subtitle,
                'quote' => $quote,
                'features' => $features,
            ],
        ];
    }

    /**
     * Get all general store settings.
     */
    public function getAllSettings(): array
    {
        $isAr = app()->getLocale() === 'ar';
        $settings = collect(Setting::allMap())->mapWithKeys(function ($setting, $keyEn) use ($isAr) {
            return [$keyEn => [
                'key_ar'   => $setting['key_ar'],
                'key_en'   => $setting['key_en'],
                'value'    => $isAr ? $setting['value_ar'] : $setting['value_en'],
                'value_ar' => $setting['value_ar'],
                'value_en' => $setting['value_en'],
            ]];
        });

        return [
            'status' => true,
            'message' => __('messages.page_retrieved_successfully'),
            'data' => $settings,
        ];
    }

    /**
     * Get assurances (Authenticity, Delivery, Payment, Return policies).
     */
    public function getAssurances(?string $locale = null): array
    {
        $resolvedLocale = strtolower(substr((string) ($locale ?: app()->getLocale() ?: 'ar'), 0, 2));
        $isAr = $resolvedLocale === 'ar';

        $assurances = array_map(static function (array $def) use ($resolvedLocale, $isAr): array {
            return [
                'id'    => $def['id'],
                'title' => Setting::getForLocale($def['title_key'], $resolvedLocale, $isAr ? $def['ar_title'] : $def['en_title']),
                'icon'  => $def['icon'],
                'text'  => Setting::getForLocale($def['text_key'], $resolvedLocale, $isAr ? $def['ar_text'] : $def['en_text']),
            ];
        }, self::ASSURANCE_DEFINITIONS);

        return [
            'status'  => true,
            'message' => __('messages.page_retrieved_successfully'),
            'data'    => $assurances,
        ];
    }

    /**
     * Get Dashboard-managed contact details, working hours, response expectations, and social links.
     */
    public function getContactInfo(?string $locale = null): array
    {
        $resolvedLocale = in_array($locale, ['ar', 'en'], true) ? $locale : app()->getLocale();
        app()->setLocale($resolvedLocale);

        return [
            'status'  => true,
            'message' => __('messages.contact_info_retrieved_successfully'),
            'data'    => [
                'email'            => Setting::getForLocale('support_email', 'en', 'hello@kcodeskin.com'),
                'whatsapp_number'  => Setting::get('whatsapp_number') ?: null,
                'support_phone'    => Setting::get('support_phone') ?: null,
                'working_hours_ar' => Setting::getForLocale('contact_working_hours', 'ar', 'الأحد – الخميس، 9:00 صباحًا – 6:00 مساءً (بتوقيت مسقط)'),
                'working_hours_en' => Setting::getForLocale('contact_working_hours', 'en', 'Sunday – Thursday, 9:00 AM – 6:00 PM (Muscat Time)'),
                'response_time_ar' => Setting::getForLocale('contact_response_time', 'ar', 'نرد عادةً خلال يوم عمل واحد عبر البريد الإلكتروني.'),
                'response_time_en' => Setting::getForLocale('contact_response_time', 'en', 'We usually reply within one business day by email.'),
                'instagram_url'    => Setting::get('instagram_url') ?: null,
                'tiktok_url'       => Setting::get('tiktok_url') ?: null,
            ],
        ];
    }
}

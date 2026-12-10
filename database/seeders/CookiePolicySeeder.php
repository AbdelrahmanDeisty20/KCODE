<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CookiePolicySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $contentAr = [
            'sections' => [
                [
                    'title'     => '1. ما هي ملفات تعريف الارتباط (Cookies)؟',
                    'paragraph' => 'ملفات تعريف الارتباط هي ملفات نصية صغيرة تُحفظ على متصفحك أو جهازك عند زيارة متجر KCODE، وتساعد الموقع على العمل بسلاسة وتذكر اختياراتك الأساسية.'
                ],
                [
                    'title'     => '2. ملفات الارتباط الأساسية',
                    'paragraph' => 'نستخدم ملفات ارتباط ضرورية لحفظ جلسة التصفح، محتويات سلة التسوق، المفضلة، وتفضيلات اللغة المختارة دون الحاجة لإعادة إدخالها في كل صفحة.'
                ],
                [
                    'title'     => '3. تحسين تجربة التصفح والأداء',
                    'paragraph' => 'قد تُستخدم بيانات تقنية محدودة لقياس استقرار الموقع وسرعة استجابته وتحسين عرض المنتجات والروتينات الملائمة لك.'
                ],
                [
                    'title'     => '4. إدارة ملفات الارتباط',
                    'paragraph' => 'يمكنك التحكم في ملفات تعريف الارتباط أو حذفها في أي وقت من خلال إعدادات المتصفح. قد يؤدي تعطيل الملفات الأساسية إلى عدم حفظ السلة أو تسجيل الدخول بشكل صحيح.'
                ],
            ],
        ];

        $contentEn = [
            'sections' => [
                [
                    'title'     => '1. What Are Cookies?',
                    'paragraph' => 'Cookies are small text files stored on your browser or device when you visit the KCODE store to help the site operate smoothly and remember essential preferences.'
                ],
                [
                    'title'     => '2. Essential Cookies',
                    'paragraph' => 'We use essential cookies to keep your browsing session active and preserve your shopping cart, favorites, and selected language across pages.'
                ],
                [
                    'title'     => '3. Site Performance & Experience',
                    'paragraph' => 'Limited technical telemetry may be used to monitor store reliability, loading performance, and improve how products and routines are displayed.'
                ],
                [
                    'title'     => '4. Managing Cookies',
                    'paragraph' => 'You can manage or delete cookies at any time through your browser settings. Disabling essential cookies may affect cart persistence and account login.'
                ],
            ],
        ];

        $existing = DB::table('cookie_policies')->first();
        $payload = [
            'title_ar'   => 'سياسة ملفات الارتباط',
            'title_en'   => 'Cookie Policy',
            'content_ar' => json_encode($contentAr, JSON_UNESCAPED_UNICODE),
            'content_en' => json_encode($contentEn, JSON_UNESCAPED_UNICODE),
            'is_active'  => true,
            'updated_at' => now(),
        ];

        if ($existing) {
            DB::table('cookie_policies')->where('id', $existing->id)->update($payload);
        } else {
            $payload['created_at'] = now();
            DB::table('cookie_policies')->insert($payload);
        }
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FaqSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('faqs')->truncate();

        $faqs = [
            [
                'question_ar' => 'هل منتجات KCODE أصلية؟',
                'question_en' => 'Are your products authentic?',
                'answer_ar'   => 'نعم. منتجاتنا من العلامات التجارية مباشرةً أو مورّديها الرسميين في كوريا.',
                'answer_en'   => 'Yes. We source our products directly from brands or their authorized suppliers in Korea.',
                'sort_order'  => 1,
                'is_active'   => true,
            ],
            [
                'question_ar' => 'ما الذي يميّز اختيار المنتجات في KCODE؟',
                'question_en' => 'How does KCODE choose its products?',
                'answer_ar'   => 'يراجع فريق KCODE المكوّنات وفوائدها المتوقعة، وملاءمة المنتج لأنواع البشرة واحتياجاتها، وطريقة استخدامه وتوافقه مع بقية الروتين.',
                'answer_en'   => 'We review each product’s ingredients and benefits, who it may suit and how to use it with other products.',
                'sort_order'  => 2,
                'is_active'   => true,
            ],
            [
                'question_ar' => 'كيف يساعدني تحليل البشرة؟',
                'question_en' => 'How does skin analysis help me?',
                'answer_ar'   => 'يعتمد التحليل على ما تريد تحسينه، ونوع بشرتك، واحتياجاتها الإضافية، ومدى حساسيتها. وبناءً على إجاباتك، يقترح روتينًا من المنتجات التي راجعها فريق KCODE، مع ترتيبها وطريقة استخدامها.',
                'answer_en'   => 'Answer 4 questions about your skin. We’ll suggest a routine with products reviewed by KCODE and show you how to use them.',
                'sort_order'  => 3,
                'is_active'   => true,
            ],
            [
                'question_ar' => 'ماذا لو كانت بشرتي حساسة؟',
                'question_en' => 'What if I have sensitive skin?',
                'answer_ar'   => 'نأخذ حساسية بشرتك في الحسبان عند اقتراح الروتين، ونركّز على ملاءمة المنتجات لنوع بشرتك واحتياجاتها.',
                'answer_en'   => 'We take sensitivity into account when recommending your routine, alongside your skin type and needs.',
                'sort_order'  => 4,
                'is_active'   => true,
            ],
            [
                'question_ar' => 'هل يجب أن أشتري الروتين كاملًا؟',
                'question_en' => 'Do I need to buy the whole routine?',
                'answer_ar'   => 'لا. يمكنك اختيار ما تحتاجه من المنتجات الأساسية والمكمّلة، ومراجعة دور كل خطوة قبل إضافتها إلى السلة.',
                'answer_en'   => 'No. You can buy products individually. Check what each step does, then choose what you need.',
                'sort_order'  => 5,
                'is_active'   => true,
            ],
            [
                'question_ar' => 'متى يصل طلبي؟',
                'question_en' => 'When will my order arrive?',
                'answer_ar'   => 'نوصّل إلى جميع محافظات سلطنة عُمان خلال 24 إلى 48 ساعة من تأكيد الطلب.',
                'answer_en'   => 'We deliver across Oman in 24–48 hours after order confirmation.',
                'sort_order'  => 6,
                'is_active'   => true,
            ],
        ];

        foreach ($faqs as $faq) {
            DB::table('faqs')->insert(array_merge($faq, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }
}

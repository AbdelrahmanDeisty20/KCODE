<?php

namespace Database\Seeders;

use App\Models\ChatbotSuggestion;
use Illuminate\Database\Seeder;

class ChatbotSuggestionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $suggestions = [
            [
                'question_ar' => 'ما هو الروتين المناسب للبشرة الجافة في الشتاء؟',
                'question_en' => 'What’s a good winter routine for dry skin?',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'question_ar' => 'أفضل سيروم لتفتيح التصبغات والبقع الداكنة؟',
                'question_en' => 'Which serum works best for fading dark spots and uneven pigmentation?',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'question_ar' => 'طريقة استخدام واقي الشمس بالشكل الصحيح؟',
                'question_en' => 'How do I apply sunscreen correctly?',
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'question_ar' => 'علاج حب الشباب والحد من إفرازات الدهون؟',
                'question_en' => 'What helps reduce acne and excess oil?',
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                'question_ar' => 'ترتيب خطوات الروتين المسائي قبل النوم؟',
                'question_en' => 'In what order should I use my skincare products at night?',
                'is_active' => true,
                'sort_order' => 5,
            ],
        ];

        foreach ($suggestions as $s) {
            ChatbotSuggestion::firstOrCreate(
                ['question_ar' => $s['question_ar']],
                $s
            );
        }
    }
}

<?php

namespace App\Filament\Resources\ProductResource\Schemas;

use App\Models\Product;
use Filament\Actions;
use Filament\Forms;
use Filament\Schemas\Components;
use Filament\Tables;
use Filament\Tables\Table;
class ProductPdpTab
{
    /**
     * Build product detail page (PDP), usage guide, FAQ, and alternatives tab.
     */
    public static function make(): Components\Tabs\Tab
    {
        return
        Components\Tabs\Tab::make('إعدادات صفحة المنتج (PDP & FAQ)')
            ->schema([
                Components\Section::make('ترتيب الروتين الخماسي (Routine Position)')
                    ->schema([
                        Forms\Components\Select::make('routine_step_number')
                            ->label('رقم الخطوة في الروتين')
                            ->options([
                                1 => '1 - غسول (Cleanser)',
                                2 => '2 - تونر / إسنس (Toner)',
                                3 => '3 - سيروم / علاج (Serum)',
                                4 => '4 - مرطب (Moisturizer)',
                                5 => '5 - واقي شمس (Sunscreen)',
                            ]),

                        Forms\Components\TextInput::make('routine_step_title_ar')
                            ->label('عنوان الخطوة بالعربية')
                            ->placeholder('مثال: السيروم / العلاج المركز'),

                        Forms\Components\TextInput::make('routine_step_title_en')
                            ->label('Step Title (EN)')
                            ->placeholder('e.g. Serum / Targeted Treatment')
                            ->nullable(),

                        Forms\Components\Repeater::make('routine_steps_json')
                            ->label('خطوات الروتين الخماسية التفصيلية')
                            ->schema([
                                Forms\Components\TextInput::make('step')->numeric()->label('رقم الخطوة')->required(),
                                Forms\Components\TextInput::make('title')->label('اسم الخطوة (عربي)')->required(),
                                Forms\Components\TextInput::make('title_en')->label('Step Title (EN)')->nullable(),
                                Forms\Components\TextInput::make('subtitle')->label('ملاحظة فرعية (عربي)')->nullable(),
                                Forms\Components\TextInput::make('subtitle_en')->label('Subtitle (EN)')->nullable(),
                                Forms\Components\Toggle::make('is_current')->label('المنتج الحالي؟')->default(false),
                            ])
                            ->columns(3)
                            ->defaultItems(0)
                            ->collapsible()
                            ->columnSpanFull(),
                    ])->columns(2),

                Components\Section::make('طريقة ودواعي الاستخدام التفصيلية (Usage Instructions)')
                    ->schema([
                        Forms\Components\TextInput::make('usage_instructions_json.timing_label')
                            ->label('عنوان خانة التوقيت (عربي)')
                            ->placeholder('التوقيت'),

                        Forms\Components\TextInput::make('usage_instructions_json.timing_label_en')
                            ->label('Timing Label (EN)')
                            ->placeholder('Timing'),

                        Forms\Components\TextInput::make('usage_instructions_json.timing')
                            ->label('توقيت الاستخدام (عربي)')
                            ->placeholder('استخدام يومي (صباحاً ومساءً)'),

                        Forms\Components\TextInput::make('usage_instructions_json.timing_en')
                            ->label('Timing (EN)')
                            ->placeholder('Daily use (Morning & Evening)'),

                        Forms\Components\TextInput::make('usage_instructions_json.timing_note')
                            ->label('ملاحظة التوقيت (عربي)')
                            ->placeholder('بعد التدرّج في الاستخدام.'),

                        Forms\Components\TextInput::make('usage_instructions_json.timing_note_en')
                            ->label('Timing Note (EN)')
                            ->placeholder('After gradually introducing into your routine.'),

                        Forms\Components\TextInput::make('usage_instructions_json.amount_label')
                            ->label('عنوان خانة الكمية (عربي)')
                            ->placeholder('الكمية'),

                        Forms\Components\TextInput::make('usage_instructions_json.amount_label_en')
                            ->label('Amount Label (EN)')
                            ->placeholder('Amount'),

                        Forms\Components\TextInput::make('usage_instructions_json.amount')
                            ->label('الكمية المناسبة (عربي)')
                            ->placeholder('بضع قطرات'),

                        Forms\Components\TextInput::make('usage_instructions_json.amount_en')
                            ->label('Amount (EN)')
                            ->placeholder('A few drops'),

                        Forms\Components\TextInput::make('usage_instructions_json.amount_note')
                            ->label('ملاحظة الكمية (عربي)')
                            ->placeholder('على المناطق المستهدفة.'),

                        Forms\Components\TextInput::make('usage_instructions_json.amount_note_en')
                            ->label('Amount Note (EN)')
                            ->placeholder('On targeted areas.'),

                        Forms\Components\TextInput::make('usage_instructions_json.application_label')
                            ->label('عنوان خانة التطبيق (عربي)')
                            ->placeholder('طريقة الوضع'),

                        Forms\Components\TextInput::make('usage_instructions_json.application_label_en')
                            ->label('Application Label (EN)')
                            ->placeholder('Application'),

                        Forms\Components\TextInput::make('usage_instructions_json.application_method')
                            ->label('طريقة التطبيق (عربي)')
                            ->placeholder('ربّت بلطف'),

                        Forms\Components\TextInput::make('usage_instructions_json.application_method_en')
                            ->label('Application Method (EN)')
                            ->placeholder('Gently pat'),

                        Forms\Components\TextInput::make('usage_instructions_json.application_note')
                            ->label('ملاحظة التطبيق (عربي)')
                            ->placeholder('حتى الامتصاص، قبل المرطب.'),

                        Forms\Components\TextInput::make('usage_instructions_json.application_note_en')
                            ->label('Application Note (EN)')
                            ->placeholder('Until absorbed, before moisturizer.'),

                        Forms\Components\TextInput::make('usage_instructions_json.gradual_start_label')
                            ->label('عنوان خانة التدرج (عربي)')
                            ->placeholder('التدرّج'),

                        Forms\Components\TextInput::make('usage_instructions_json.gradual_start_label_en')
                            ->label('Gradual Start Label (EN)')
                            ->placeholder('Introduction'),

                        Forms\Components\TextInput::make('usage_instructions_json.gradual_start')
                            ->label('التدرج في البدء (عربي)')
                            ->placeholder('ابدأ تدريجيًا'),

                        Forms\Components\TextInput::make('usage_instructions_json.gradual_start_en')
                            ->label('Gradual Start (EN)')
                            ->placeholder('Start gradually'),

                        Forms\Components\TextInput::make('usage_instructions_json.gradual_start_note')
                            ->label('ملاحظة التدرج (عربي)')
                            ->placeholder('وزِد التكرار حسب تحمّل بشرتك.'),

                        Forms\Components\TextInput::make('usage_instructions_json.gradual_start_note_en')
                            ->label('Gradual Start Note (EN)')
                            ->placeholder('Increase frequency according to your skin tolerance.'),

                        Forms\Components\Textarea::make('usage_instructions_json.caution')
                            ->label('تنبيه الاستخدام (عربي)')
                            ->rows(2),

                        Forms\Components\Textarea::make('usage_instructions_json.caution_en')
                            ->label('Usage Caution (EN)')
                            ->rows(2),

                        Forms\Components\TextInput::make('usage_instructions_json.routine_role_ar')
                            ->label('دور المنتج في جدول الروتين (عربي)')
                            ->placeholder('مثال: الغسول، المرطب، سيروم للعناية بالحبوب'),

                        Forms\Components\TextInput::make('usage_instructions_json.routine_role_en')
                            ->label('Routine Schedule Role Label (EN)')
                            ->placeholder('e.g. Cleanser, Moisturizer, Serum for Breakouts'),

                        Forms\Components\Textarea::make('usage_instructions_json.routine_usage_short_ar')
                            ->label('الإرشاد المختصر في جدول الروتين /routine (عربي)')
                            ->placeholder('مثال: دلّك على بشرة مبللة ثم اشطف بالماء الفاتر.')
                            ->rows(2),

                        Forms\Components\Textarea::make('usage_instructions_json.routine_usage_short_en')
                            ->label('Routine Schedule Short Instruction (EN)')
                            ->placeholder('e.g. Massage onto damp skin, then rinse with lukewarm water.')
                            ->rows(2),

                        Forms\Components\TextInput::make('usage_instructions_json.routine_usage_badge_ar')
                            ->label('شارة الاستخدام في الروتين (عربي)')
                            ->placeholder('يومي بحسب التعليمات / يبدأ تدريجيًا'),

                        Forms\Components\TextInput::make('usage_instructions_json.routine_usage_badge_en')
                            ->label('Routine Usage Badge (EN)')
                            ->placeholder('Daily use / Start gradually'),

                        Forms\Components\Textarea::make('usage_instructions_json.routine_usage_notice_ar')
                            ->label('تنبيه الاستخدام الخاص في الروتين (عربي - للريتينول وغيره)')
                            ->rows(2),

                        Forms\Components\Textarea::make('usage_instructions_json.routine_usage_notice_en')
                            ->label('Routine Caution Notice (EN)')
                            ->rows(2),
                    ])->columns(2),

                Components\Section::make('المنتجات المكملة للروتين (Complementary Routine)')
                    ->schema([
                        Forms\Components\Repeater::make('complementary_routine_json')
                            ->label('قائمة المنتجات المكملة (أكمل روتينك)')
                            ->schema([
                                Forms\Components\Select::make('product_id')
                                    ->label('اختر المنتج المكمل')
                                    ->options(fn () => \App\Models\Product::pluck('name_en', 'id')->toArray())
                                    ->searchable()
                                    ->formatStateUsing(function ($state, $get) {
                                        if ($state) {
                                            return $state;
                                        }
                                        $sku = $get('sku');
                                        if ($sku) {
                                            return \App\Models\Product::where('sku', $sku)->value('id');
                                        }
                                        return null;
                                    })
                                    ->afterStateUpdated(function ($state, callable $set) {
                                        if ($state) {
                                            $sku = \App\Models\Product::where('id', $state)->value('sku');
                                            if ($sku) {
                                                $set('sku', $sku);
                                            }
                                        }
                                    })
                                    ->nullable(),
                                Forms\Components\Hidden::make('sku'),
                                Forms\Components\TextInput::make('category')->label('تصنيف الخطوة (عربي - غسول/مرطب/إلخ)')->required(),
                                Forms\Components\TextInput::make('category_en')->label('Category Label (EN)')->nullable(),
                                Forms\Components\TextInput::make('reason')->label('سبب التوصية في الروتين (عربي)')->required(),
                                Forms\Components\TextInput::make('reason_en')->label('Recommendation Reason (EN)')->nullable(),
                                Forms\Components\Toggle::make('optional')->label('خطوة اختيارية؟')->default(false),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->collapsible()
                            ->columnSpanFull(),
                    ]),

                Components\Section::make('الأسئلة الشائعة الخاصة بالمنتج (Product FAQs)')
                    ->schema([
                        Forms\Components\Repeater::make('product_faqs_json')
                            ->label('أسئلة وأجوبة قبل أن تختار')
                            ->schema([
                                Forms\Components\TextInput::make('id')->label('معرّف السؤال (Slug)')->default('custom_faq')->required(),
                                Forms\Components\TextInput::make('question')->label('السؤال (عربي)')->required(),
                                Forms\Components\TextInput::make('question_en')->label('Question (EN)')->nullable(),
                                Forms\Components\Textarea::make('answer')->label('الإجابة (عربي)')->rows(3)->required(),
                                Forms\Components\Textarea::make('answer_en')->label('Answer (EN)')->rows(3)->nullable(),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->collapsible()
                            ->columnSpanFull(),
                    ]),

                Components\Section::make('بدائل المنتج المخصصة (Product Alternatives)')
                    ->description('يمكنك تحديد بدائل مخصصة لهذا المنتج مع أولوية الظهور وسبب الترشيح (تظهر للعميل في واجهة بدائل المنتجات).')
                    ->schema([
                        Forms\Components\Repeater::make('alternatives')
                            ->relationship('alternatives')
                            ->label('قائمة المنتجات البديلة')
                            ->schema([
                                Forms\Components\Select::make('alternative_id')
                                    ->label('المنتج البديل')
                                    ->relationship('alternative', 'name_ar')
                                    ->searchable()
                                    ->preload()
                                    ->required(),

                                Forms\Components\TextInput::make('priority')
                                    ->label('أولوية الظهور')
                                    ->numeric()
                                    ->default(1)
                                    ->required(),

                                Forms\Components\TextInput::make('reason_ar')
                                    ->label('سبب الترشيح كبديل (عربي)')
                                    ->default('بديل مناسب لنفس نوع واحتياج البشرة')
                                    ->required(),

                                Forms\Components\TextInput::make('reason_en')
                                    ->label('Alternative Reason (EN)')
                                    ->default('Suitable alternative for skin type and routine')
                                    ->required(),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->collapsible()
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
<?php

namespace App\Filament\Resources\SkincareGuideArticleResource\Schemas;

use App\Models\Product;
use App\Models\SkincareGuideArticle;
use App\Models\User;
use Filament\Actions;
use Filament\Forms;
use Filament\Schemas\Components;
use Filament\Tables;
use Filament\Tables\Table;
class SkincareGuideArticleSectionsTab
{
    /**
     * Build article dynamic body sections and comparison chart repeater tab.
     */
    public static function make(): Components\Tabs\Tab
    {
        return
        Components\Tabs\Tab::make('أقسام ومحتوى المقال')
            ->icon('heroicon-o-queue-list')
            ->schema([
                Components\Section::make('قائمة التنقل داخل المقال (In-Page Nav)')
                    ->schema([
                        Forms\Components\Toggle::make('has_in_page_nav')
                            ->label('إظهار جدول التنقل الجانبي (In This Article)')
                            ->live()
                            ->default(false),

                        Forms\Components\TextInput::make('in_page_nav_title_ar')
                            ->label('عنوان التنقل (عربي)')
                            ->visible(fn ($get): bool => (bool) $get('has_in_page_nav')),

                        Forms\Components\TextInput::make('in_page_nav_title_en')
                            ->label('In-Page Nav Title (EN)')
                            ->visible(fn ($get): bool => (bool) $get('has_in_page_nav')),
                    ])->columns(3),

                Forms\Components\Repeater::make('sections_json')
                    ->label('أقسام المقال (Sections)')
                    ->schema([
                        Forms\Components\TextInput::make('anchor')
                            ->label('معرّف القسم (Anchor: part0, part1, picks...)')
                            ->required()
                            ->maxLength(64),

                        Forms\Components\Select::make('type')
                            ->label('نوع القسم (Block Type)')
                            ->options([
                                'block'           => 'فقرة قياسية (Standard Block)',
                                'labelblock'      => 'قراءة العبوة / شارة (Label Block)',
                                'tipblock'        => 'خلاصة KCODE (Takeaway Tip)',
                                'chartblock'      => 'رسم بياني لدراسة (Chart Block)',
                                'formulablock'    => 'صندوق معادلة التركيز (Formula Block)',
                                'renameblock'     => 'تغيير اسم العبوة (Rename Tags)',
                                'amblock'         => 'خطوات الصباح (AM Order Steps)',
                                'pmblock'         => 'خطوات المساء (PM Order Steps)',
                                'pairblock'       => 'مقارنة منتجات مرتبطة (Pair Comparison)',
                                'picks'           => 'ترشيحات KCODE المتوفرة بالمخزون (Picks)',
                                'medproductblock' => 'بطاقة منتج مفرد (Highlighted SKU)',
                            ])
                            ->default('block')
                            ->required()
                            ->live(),

                        Forms\Components\TextInput::make('nav_label_ar')
                            ->label('عنوان مختصر للتنقل (عربي)')
                            ->maxLength(255),

                        Forms\Components\TextInput::make('nav_label_en')
                            ->label('Short Nav Label (English)')
                            ->maxLength(255),

                        Forms\Components\TextInput::make('tag_ar')
                            ->label('الوسم (عربي - مثل: على العبوة / خلاصة KCODE)')
                            ->visible(fn ($get): bool => in_array($get('type'), ['labelblock', 'tipblock'], true)),

                        Forms\Components\TextInput::make('tag_en')
                            ->label('Tag (EN - e.g. On the label / KCODE Takeaway)')
                            ->visible(fn ($get): bool => in_array($get('type'), ['labelblock', 'tipblock'], true)),

                        Forms\Components\TextInput::make('signature_ar')
                            ->label('شارة الترشيح (عربي)')
                            ->visible(fn ($get): bool => $get('type') === 'picks'),

                        Forms\Components\TextInput::make('signature_en')
                            ->label('Picks Signature (EN)')
                            ->visible(fn ($get): bool => $get('type') === 'picks'),

                        Forms\Components\TextInput::make('heading_ar')
                            ->label('عنوان القسم (عربي)')
                            ->maxLength(500),

                        Forms\Components\TextInput::make('heading_en')
                            ->label('Section Heading (English)')
                            ->maxLength(500),

                        Forms\Components\Textarea::make('why_ar')
                            ->label('نص التوجيه الفرعي للترشيحات (عربي)')
                            ->rows(2)
                            ->visible(fn ($get): bool => $get('type') === 'picks'),

                        Forms\Components\Textarea::make('why_en')
                            ->label('Picks Sub-guidance (EN)')
                            ->rows(2)
                            ->visible(fn ($get): bool => $get('type') === 'picks'),

                        Components\Fieldset::make('النص التلقائي عند تناقص المخزون (Dynamic Stock Count Copy)')
                            ->visible(fn ($get): bool => $get('type') === 'picks')
                            ->schema([
                                Forms\Components\TextInput::make('single_heading_ar')->label('عنوان عند توفر خيار واحد (عربي)'),
                                Forms\Components\TextInput::make('single_heading_en')->label('Heading When 1 In Stock (EN)'),
                                Forms\Components\Textarea::make('single_why_ar')->label('وصف عند توفر خيار واحد (عربي)')->rows(2),
                                Forms\Components\Textarea::make('single_why_en')->label('Sub-copy When 1 In Stock (EN)')->rows(2),
                                Forms\Components\TextInput::make('empty_heading_ar')->label('عنوان عند نفاد الكل (عربي)'),
                                Forms\Components\TextInput::make('empty_heading_en')->label('Heading When 0 In Stock (EN)'),
                                Forms\Components\Textarea::make('empty_why_ar')->label('وصف عند نفاد الكل (عربي)')->rows(2),
                                Forms\Components\Textarea::make('empty_why_en')->label('Sub-copy When 0 In Stock (EN)')->rows(2),
                            ])->columns(2)->columnSpanFull(),

                        Forms\Components\Repeater::make('paragraphs_ar')
                            ->label('الفقرات (عربي)')
                            ->simple(Forms\Components\Textarea::make('text')->rows(2)->required())
                            ->defaultItems(0)
                            ->reorderableWithButtons(),

                        Forms\Components\Repeater::make('paragraphs_en')
                            ->label('Paragraphs (English)')
                            ->simple(Forms\Components\Textarea::make('text')->rows(2)->required())
                            ->defaultItems(0)
                            ->reorderableWithButtons(),

                        Forms\Components\Repeater::make('steps_ar')
                            ->label('خطوات الترتيب (عربي)')
                            ->simple(Forms\Components\TextInput::make('step')->required())
                            ->defaultItems(0)
                            ->reorderableWithButtons()
                            ->visible(fn ($get): bool => in_array($get('type'), ['amblock', 'pmblock'], true)),

                        Forms\Components\Repeater::make('steps_en')
                            ->label('Order Steps (English)')
                            ->simple(Forms\Components\TextInput::make('step')->required())
                            ->defaultItems(0)
                            ->reorderableWithButtons()
                            ->visible(fn ($get): bool => in_array($get('type'), ['amblock', 'pmblock'], true)),

                        Forms\Components\Repeater::make('tags')
                            ->label('بطاقات تغيير الأسماء (Rename Tags)')
                            ->schema([
                                Forms\Components\TextInput::make('label_ar')->label('الوصف (عربي)')->required(),
                                Forms\Components\TextInput::make('label_en')->label('Label (EN)')->required(),
                                Forms\Components\TextInput::make('value')->label('النص على العبوة')->required(),
                            ])
                            ->columns(3)
                            ->defaultItems(0)
                            ->visible(fn ($get): bool => $get('type') === 'renameblock')
                            ->columnSpanFull(),

                        Components\Fieldset::make('بيانات المعادلة (Formula Box)')
                            ->visible(fn ($get): bool => $get('type') === 'formulablock')
                            ->schema([
                                Forms\Components\TextInput::make('formula.source_label_ar')->label('المصدر (عربي)'),
                                Forms\Components\TextInput::make('formula.source_label_en')->label('Source Label (EN)'),
                                Forms\Components\TextInput::make('formula.ingredient_raw')->label('النص من العبوة (مثل: Niacinamide (50,000 ppm))'),
                                Forms\Components\TextInput::make('formula.percent')->label('النسبة الناتجة (مثل: 5%)'),
                                Forms\Components\TextInput::make('formula.ingredient_name_ar')->label('اسم المكوّن (عربي)'),
                                Forms\Components\TextInput::make('formula.ingredient_name_en')->label('Ingredient Name (EN)'),
                            ])->columns(2)->columnSpanFull(),

                        Components\Fieldset::make('بيانات الرسم البياني (Study Chart)')
                            ->visible(fn ($get): bool => $get('type') === 'chartblock')
                            ->schema([
                                Forms\Components\TextInput::make('chart.caption_ar')->label('عنوان الرسم (عربي)'),
                                Forms\Components\TextInput::make('chart.caption_en')->label('Chart Caption (EN)'),
                                Forms\Components\Repeater::make('chart.bars')
                                    ->label('أعمدة النسب المئوية (Bars)')
                                    ->schema([
                                        Forms\Components\TextInput::make('label_ar')->label('الطريقة (عربي)')->required(),
                                        Forms\Components\TextInput::make('label_en')->label('Method (EN)')->required(),
                                        Forms\Components\TextInput::make('percent')->label('النسبة %')->numeric()->required(),
                                    ])
                                    ->columns(3)
                                    ->defaultItems(0)
                                    ->columnSpanFull(),
                                Forms\Components\Textarea::make('chart.footnote_ar')->label('ملاحظة أسفل الرسم (عربي)')->rows(2),
                                Forms\Components\Textarea::make('chart.footnote_en')->label('Chart Footnote (EN)')->rows(2),
                                Forms\Components\TextInput::make('chart.study_label_ar')->label('نص رابط الدراسة (عربي)'),
                                Forms\Components\TextInput::make('chart.study_label_en')->label('Study Link Label (EN)'),
                                Forms\Components\TextInput::make('chart.study_url')->label('رابط الدراسة (URL)')->url()->columnSpanFull(),
                            ])->columns(2)->columnSpanFull(),

                        Forms\Components\Repeater::make('extra_paragraphs_ar')
                            ->label('فقرات ختامية بعد المعادلة/الوسوم (عربي)')
                            ->simple(Forms\Components\Textarea::make('text')->rows(2))
                            ->defaultItems(0)
                            ->visible(fn ($get): bool => in_array($get('type'), ['formulablock', 'renameblock'], true)),

                        Forms\Components\Repeater::make('extra_paragraphs_en')
                            ->label('Trailing Paragraphs (English)')
                            ->simple(Forms\Components\Textarea::make('text')->rows(2))
                            ->defaultItems(0)
                            ->visible(fn ($get): bool => in_array($get('type'), ['formulablock', 'renameblock'], true)),

                        Components\Fieldset::make('زر تصفح المتجر أسفل الترشيحات (Shop Filter CTA)')
                            ->visible(fn ($get): bool => $get('type') === 'picks')
                            ->schema([
                                Forms\Components\TextInput::make('shop_cta.text_ar')->label('نص الزر (عربي)'),
                                Forms\Components\TextInput::make('shop_cta.text_en')->label('Button Text (EN)'),
                                Forms\Components\TextInput::make('shop_cta.route')->label('المسار')->default('/shop'),
                                Forms\Components\TextInput::make('shop_cta.category_id')->label('Category ID')->numeric(),
                                Forms\Components\TextInput::make('shop_cta.skin_type_id')->label('Skin Type ID')->numeric(),
                                Forms\Components\TextInput::make('shop_cta.in_stock')->label('In Stock (0/1)')->numeric()->default(1),
                            ])->columns(3)->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->reorderableWithButtons()
                    ->itemLabel(fn (array $state): ?string => trim(($state['type'] ?? 'section') . ' · ' . ($state['heading_ar'] ?? $state['heading_en'] ?? $state['anchor'] ?? '')))
                    ->addActionLabel('إضافة قسم جديد للمقال')
                    ->columnSpanFull(),
            ]);
    }
}
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SkincareGuideArticleResource\Pages;
use App\Models\Product;
use App\Models\SkincareGuideArticle;
use App\Models\User;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SkincareGuideArticleResource extends Resource
{
    protected static ?string $model = SkincareGuideArticle::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-newspaper';

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return app()->getLocale() === 'en' ? 'Content & Static Pages' : 'المحتوى والصفحات التعريفية';
    }

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Skincare Guide Articles' : 'مقالات دليل العناية';
    }

    public static function getPluralModelLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Skincare Guide Articles' : 'مقالات دليل العناية';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Skincare Guide Article' : 'مقال دليل العناية';
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'primary';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('user:id,name,type');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Components\Tabs::make('skincare_guide_article_tabs')
                ->columnSpanFull()
                ->tabs([
                    Components\Tabs\Tab::make('التصنيف والظهور')
                        ->icon('heroicon-o-adjustments-vertical')
                        ->schema([
                            Forms\Components\TextInput::make('guide_id')
                                ->label('رقم المقال (Guide ID)')
                                ->numeric()
                                ->unique(ignoreRecord: true),

                            Forms\Components\TextInput::make('slug')
                                ->label('المعرف النصي الموحد (Slug)')
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(255),

                            Forms\Components\Select::make('topic_key')
                                ->label('الموضوع (Topic)')
                                ->options([
                                    'routines'      => 'الروتين (Routines)',
                                    'ingredients'   => 'المكوّنات (Ingredients)',
                                    'skin_concerns' => 'احتياجات البشرة (Skin concerns)',
                                    'comparisons'   => 'مقارنات (Comparisons)',
                                ])
                                ->default('routines')
                                ->required()
                                ->live()
                                ->afterStateUpdated(function (?string $state, callable $set): void {
                                    $map = [
                                        'routines'      => 1,
                                        'ingredients'   => 2,
                                        'skin_concerns' => 3,
                                        'comparisons'   => 4,
                                    ];
                                    if (isset($map[$state])) {
                                        $set('topic_id', $map[$state]);
                                    }
                                }),

                            Forms\Components\TextInput::make('topic_id')
                                ->label('رقم الموضوع (1..4)')
                                ->numeric()
                                ->default(1)
                                ->required(),

                            Forms\Components\Select::make('home_section')
                                ->label('موقع الظهور في الصفحة الرئيسية للدليل')
                                ->options([
                                    'featured'      => 'المقال الرئيسي المميز (Featured Hero)',
                                    'highlights'    => 'ما الذي تحتاجه بشرتك؟ (Highlights)',
                                    'labels'        => 'كيف تقرأ العبوة؟ (Read the Label)',
                                    'daily_routine' => 'خطوات روتينك اليومي (Daily Routine)',
                                    'none'          => 'داخل التصنيفات فقط (None)',
                                ])
                                ->default('highlights')
                                ->required(),

                            Forms\Components\Select::make('layout_variant')
                                ->label('نمط العرض (Layout Variant)')
                                ->options([
                                    'short'           => 'Short Article',
                                    'short vs'        => 'Comparison (VS)',
                                    'short vs ppmread'=> 'Calculator + Formula (PPM)',
                                    'long'            => 'Long Research Article (with In-page Nav)',
                                ])
                                ->default('short'),

                            Forms\Components\TextInput::make('sort_order')
                                ->label('ترتيب الصفحة الرئيسية')
                                ->numeric()
                                ->default(0),

                            Forms\Components\TextInput::make('filter_order')
                                ->label('ترتيب داخل التصفية (Filter Order)')
                                ->numeric()
                                ->default(0),

                            Forms\Components\TextInput::make('reading_time_minutes')
                                ->label('وقت القراءة (بالدقائق)')
                                ->numeric()
                                ->default(1),

                            Forms\Components\TextInput::make('reading_time_ar')
                                ->label('وقت القراءة (عربي)')
                                ->placeholder('دقيقة للقراءة')
                                ->maxLength(100),

                            Forms\Components\TextInput::make('reading_time_en')
                                ->label('Reading Time (English)')
                                ->placeholder('1 min read')
                                ->maxLength(100),

                            Forms\Components\TextInput::make('badge_ar')
                                ->label('الشارة التعريفية (عربي)')
                                ->maxLength(100),

                            Forms\Components\TextInput::make('badge_en')
                                ->label('Badge Label (English)')
                                ->maxLength(100),

                            Forms\Components\TextInput::make('byline_ar')
                                ->label('الكاتب / Byline (عربي)')
                                ->default('من فريق KCODE')
                                ->maxLength(255),

                            Forms\Components\TextInput::make('byline_en')
                                ->label('Byline (English)')
                                ->default('By KCODE')
                                ->maxLength(255),

                            Forms\Components\Select::make('user_id')
                                ->label('المستخدم المرتبط / الكاتب (اختياري)')
                                ->placeholder('من الداشبورد (بدون مستخدم - الافتراضي)')
                                ->helperText('اتركه فارغًا ليُعرض "من الداشبورد" دون ربط أي مستخدم، أو اختر مستخدمًا عند الحاجة.')
                                ->options(fn (): array => User::query()
                                    ->orderBy('id')
                                    ->get()
                                    ->mapWithKeys(fn (User $u): array => [
                                        $u->id => "{$u->name} ({$u->type}) — {$u->email}",
                                    ])
                                    ->all())
                                ->searchable()
                                ->nullable()
                                ->default(null),

                            Forms\Components\Select::make('read_next_slug')
                                ->label('المقال المقترح التالي (Read Next)')
                                ->options(fn (?SkincareGuideArticle $record): array => SkincareGuideArticle::query()
                                    ->when($record, fn ($q) => $q->where('id', '!=', $record->id))
                                    ->orderBy('sort_order')
                                    ->get()
                                    ->mapWithKeys(fn ($a) => [$a->slug => "{$a->title_ar} ({$a->slug})"])
                                    ->all())
                                ->searchable()
                                ->nullable(),

                            Forms\Components\Toggle::make('is_featured')
                                ->label('تعيين كمقال رئيسي مميز (Featured)')
                                ->live()
                                ->default(false),

                            Forms\Components\Toggle::make('is_active')
                                ->label('مُفعل ومنشور في الـ API')
                                ->default(true),
                        ])->columns(2),

                    Components\Tabs\Tab::make('العناوين والإجابة والغلاف')
                        ->icon('heroicon-o-photo')
                        ->schema([
                            Forms\Components\TextInput::make('title_ar')
                                ->label('العنوان الكامل للمقال (عربي)')
                                ->required()
                                ->maxLength(500),

                            Forms\Components\TextInput::make('title_en')
                                ->label('Full Article Title (English)')
                                ->required()
                                ->maxLength(500),

                            Forms\Components\TextInput::make('card_title_ar')
                                ->label('عنوان الكارت المختصر (عربي)')
                                ->maxLength(500),

                            Forms\Components\TextInput::make('card_title_en')
                                ->label('Short Card Title (English)')
                                ->maxLength(500),

                            Forms\Components\Textarea::make('summary_ar')
                                ->label('ملخص الكارت (عربي)')
                                ->rows(2),

                            Forms\Components\Textarea::make('summary_en')
                                ->label('Card Summary (English)')
                                ->rows(2),

                            Forms\Components\Textarea::make('card_summary_ar')
                                ->label('ملخص مختصر إضافي للتصفية (عربي)')
                                ->rows(2),

                            Forms\Components\Textarea::make('card_summary_en')
                                ->label('Alternate Filter Card Summary (English)')
                                ->rows(2),

                            Forms\Components\Textarea::make('answer_ar')
                                ->label('صندوق الإجابة المباشرة (عربي)')
                                ->rows(3),

                            Forms\Components\Textarea::make('answer_en')
                                ->label('Direct Quick Answer Box (English)')
                                ->rows(3),

                            Forms\Components\TextInput::make('answer_jump_label_ar')
                                ->label('نص رابط الانتقال تحت الإجابة (عربي)')
                                ->maxLength(255),

                            Forms\Components\TextInput::make('answer_jump_label_en')
                                ->label('Answer Jump Link Label (English)')
                                ->maxLength(255),

                            Forms\Components\TextInput::make('answer_jump_target')
                                ->label('معرّف القسم المستهدف (مثل picks)')
                                ->maxLength(100),

                            Forms\Components\FileUpload::make('cover_image')
                                ->label('صورة الغلاف (Cover Image)')
                                ->image()
                                ->disk('public')
                                ->directory('skincare-guide/covers')
                                ->nullable(),

                            Forms\Components\TextInput::make('cover_variant')
                                ->label('معرّف نمط الغلاف (Cover Variant)')
                                ->maxLength(100),

                            Forms\Components\Textarea::make('image_alt_ar')
                                ->label('النص البديل للصورة Alt (عربي)')
                                ->rows(2),

                            Forms\Components\Textarea::make('image_alt_en')
                                ->label('Image Alt Text (English)')
                                ->rows(2),

                            Components\Section::make('بيانات الكارت الرئيسي المميز (Featured Hero Copy)')
                                ->visible(fn ($get): bool => (bool) $get('is_featured'))
                                ->schema([
                                    Forms\Components\TextInput::make('featured_eyebrow_ar')->label('شريط علوي (عربي)'),
                                    Forms\Components\TextInput::make('featured_eyebrow_en')->label('Featured Eyebrow (EN)'),
                                    Forms\Components\TextInput::make('featured_title_ar')->label('عنوان الكارت المميز (عربي)'),
                                    Forms\Components\TextInput::make('featured_title_en')->label('Featured Heading (EN)'),
                                    Forms\Components\TextInput::make('featured_subtitle_ar')->label('العنوان الفرعي المميز (عربي)'),
                                    Forms\Components\TextInput::make('featured_subtitle_en')->label('Featured Subheading (EN)'),
                                    Forms\Components\Textarea::make('featured_description_ar')->label('وصف المميز (عربي)')->rows(2),
                                    Forms\Components\Textarea::make('featured_description_en')->label('Featured Description (EN)')->rows(2),
                                    Forms\Components\TextInput::make('featured_cta_text_ar')->label('نص زر المميز (عربي)'),
                                    Forms\Components\TextInput::make('featured_cta_text_en')->label('Featured CTA Text (EN)'),
                                ])
                                ->columns(2)
                                ->columnSpanFull(),
                        ])->columns(2),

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
                        ]),

                    Components\Tabs\Tab::make('الحاسبة التفاعلية')
                        ->icon('heroicon-o-calculator')
                        ->schema([
                            Forms\Components\Toggle::make('has_calculator')
                                ->label('تفعيل حاسبة تحويل ppm إلى % لهذا المقال')
                                ->live()
                                ->default(false),

                            Components\Section::make('إعدادات الحاسبة')
                                ->visible(fn ($get): bool => (bool) $get('has_calculator'))
                                ->schema([
                                    Forms\Components\TextInput::make('calculator_config.label_ar')->label('تسمية الحقل (عربي)'),
                                    Forms\Components\TextInput::make('calculator_config.label_en')->label('Input Label (EN)'),
                                    Forms\Components\TextInput::make('calculator_config.unit')->label('وحدة الإدخال')->default('ppm'),
                                    Forms\Components\TextInput::make('calculator_config.output_unit')->label('وحدة الناتج')->default('%'),
                                    Forms\Components\TextInput::make('calculator_config.default_value')->label('القيمة الافتراضية')->default('50,000'),
                                    Forms\Components\TextInput::make('calculator_config.default_output')->label('الناتج الافتراضي')->default('5%'),
                                    Forms\Components\TextInput::make('calculator_config.min')->label('الحد الأدنى')->numeric()->default(0),
                                    Forms\Components\TextInput::make('calculator_config.max')->label('الحد الأقصى')->numeric()->default(1000000),
                                    Forms\Components\TextInput::make('calculator_config.divisor')->label('معامل القسمة')->numeric()->default(10000),
                                    Forms\Components\TextInput::make('calculator_config.try_label_ar')->label('تسمية أزرار التجربة (عربي)')->default('جرّب'),
                                    Forms\Components\TextInput::make('calculator_config.try_label_en')->label('Try Label (EN)')->default('Try'),
                                    Forms\Components\Repeater::make('calculator_config.presets')
                                        ->label('الأزرار السريعة (Quick Presets)')
                                        ->simple(Forms\Components\TextInput::make('val')->required())
                                        ->defaultItems(0),
                                    Forms\Components\Textarea::make('calculator_config.note_ar')->label('ملاحظة توضيحية (عربي)')->rows(2),
                                    Forms\Components\Textarea::make('calculator_config.note_en')->label('Calculator Note (EN)')->rows(2),
                                    Forms\Components\Textarea::make('calculator_config.error_ar')->label('رسالة الخطأ (عربي)')->rows(2),
                                    Forms\Components\Textarea::make('calculator_config.error_en')->label('Error Message (EN)')->rows(2),
                                ])->columns(2),
                        ]),

                    Components\Tabs\Tab::make('المنتجات المرتبطة والأمثلة')
                        ->icon('heroicon-o-shopping-bag')
                        ->schema([
                            Components\Section::make('إعدادات صندوق المنتجات المصوّرة (Examples Drawer - إن وجد)')
                                ->schema([
                                    Forms\Components\TextInput::make('examples_title_ar')->label('عنوان الصندوق (عربي)'),
                                    Forms\Components\TextInput::make('examples_title_en')->label('Examples Drawer Heading (EN)'),
                                    Forms\Components\Textarea::make('examples_note_ar')->label('ملاحظة الصندوق (عربي)')->rows(2),
                                    Forms\Components\Textarea::make('examples_note_en')->label('Examples Note (EN)')->rows(2),
                                ])->columns(2)->collapsed(),

                            Forms\Components\Repeater::make('articleProducts')
                                ->relationship('articleProducts')
                                ->label('المنتجات المرتبطة بهذا المقال (يُفحص مخزونها حيًا من جدول المنتجات)')
                                ->schema([
                                    Forms\Components\Select::make('product_id')
                                        ->label('اختيار المنتج من الكتالوج')
                                        ->options(fn (): array => Product::query()
                                            ->orderBy('id')
                                            ->get()
                                            ->mapWithKeys(fn (Product $p): array => [
                                                $p->id => "[{$p->sku}] " . ($p->name_en ?: $p->name_ar) . " — Stock: {$p->stock}",
                                            ])
                                            ->all())
                                        ->searchable()
                                        ->live()
                                        ->afterStateUpdated(function ($state, callable $set): void {
                                            if ($state) {
                                                $prod = Product::find($state);
                                                if ($prod) {
                                                    $set('sku', $prod->sku);
                                                }
                                            }
                                        }),

                                    Forms\Components\TextInput::make('sku')
                                        ->label('SKU')
                                        ->required()
                                        ->maxLength(64),

                                    Forms\Components\Select::make('display_role')
                                        ->label('الدور داخل المقال')
                                        ->options([
                                            'comparison'   => 'بطاقة مقارنة (Comparison / Pairblock)',
                                            'pick'         => 'ترشيح KCODE (Picks)',
                                            'featured_sku' => 'منتج المثال (Formula / Medproductblock)',
                                            'example'      => 'مثال بالصور (Examples Drawer)',
                                        ])
                                        ->default('comparison')
                                        ->required(),

                                    Forms\Components\TextInput::make('section_anchor')
                                        ->label('معرّف القسم المرتبط (part1 / part2 / picks / examples)')
                                        ->maxLength(64),

                                    Forms\Components\TextInput::make('sort_order')
                                        ->label('الترتيب')
                                        ->numeric()
                                        ->default(0),

                                    Forms\Components\Toggle::make('is_active')
                                        ->label('مُفعل')
                                        ->default(true),

                                    Forms\Components\Toggle::make('hide_when_out_of_stock')
                                        ->label('إخفاء خيار الشراء تلقائيًا إذا نفد المخزون')
                                        ->default(true),

                                    Forms\Components\TextInput::make('badge_ar')->label('شارة/عنوان صغير (عربي)'),
                                    Forms\Components\TextInput::make('badge_en')->label('Card Badge / Role (EN)'),
                                    Forms\Components\TextInput::make('title_override_ar')->label('اسم مخصص بالكارت (عربي)'),
                                    Forms\Components\TextInput::make('title_override_en')->label('Override Card Title (EN)'),
                                    Forms\Components\TextInput::make('size_override')->label('الحجم المعروض (مثل 50 mL)'),
                                    Forms\Components\TextInput::make('pick_for_ar')->label('متى يناسبك / الخطوة (عربي)'),
                                    Forms\Components\TextInput::make('pick_for_en')->label('Pick For / Step (EN)'),
                                    Forms\Components\Textarea::make('reason_ar')->label('الوصف التحريري (عربي)')->rows(2),
                                    Forms\Components\Textarea::make('reason_en')->label('Editorial Description (EN)')->rows(2),
                                    Forms\Components\Textarea::make('caution_ar')->label('تحذير/تنبيه (عربي)')->rows(2),
                                    Forms\Components\Textarea::make('caution_en')->label('Caution Note (EN)')->rows(2),
                                    Forms\Components\TextInput::make('cta_label_ar')->label('نص زر المنتج (عربي)'),
                                    Forms\Components\TextInput::make('cta_label_en')->label('CTA Button Label (EN)'),
                                ])
                                ->columns(3)
                                ->collapsible()
                                ->collapsed()
                                ->reorderableWithButtons('sort_order')
                                ->itemLabel(fn (array $state): ?string => trim(($state['sku'] ?? 'SKU') . ' · ' . ($state['display_role'] ?? '')))
                                ->addActionLabel('ربط منتج بهذا المقال')
                                ->columnSpanFull(),
                        ]),

                    Components\Tabs\Tab::make('المصادر العلمية')
                        ->icon('heroicon-o-link')
                        ->schema([
                            Forms\Components\TextInput::make('sources_title_ar')
                                ->label('عنوان قائمة المصادر (عربي)')
                                ->default('المصادر التي راجعناها'),

                            Forms\Components\TextInput::make('sources_title_en')
                                ->label('Sources Heading (English)')
                                ->default('Sources We Reviewed'),

                            Forms\Components\Repeater::make('sources_json')
                                ->label('قائمة المراجع العلمية والروابط (References)')
                                ->schema([
                                    Forms\Components\TextInput::make('ref_id')->label('الكود (R01...)')->maxLength(20),
                                    Forms\Components\TextInput::make('label_ar')->label('وصف المصدر (عربي)')->required(),
                                    Forms\Components\TextInput::make('label_en')->label('Source Label (EN)')->required(),
                                    Forms\Components\TextInput::make('url')->label('رابط المصدر (URL)')->url()->required()->columnSpanFull(),
                                ])
                                ->columns(3)
                                ->collapsible()
                                ->collapsed()
                                ->reorderableWithButtons()
                                ->itemLabel(fn (array $state): ?string => trim(($state['ref_id'] ?? '') . ' ' . ($state['label_en'] ?? $state['label_ar'] ?? '')))
                                ->addActionLabel('إضافة مصدر علمي')
                                ->columnSpanFull(),
                        ])->columns(2),

                    Components\Tabs\Tab::make('البحث والـ SEO')
                        ->icon('heroicon-o-magnifying-glass')
                        ->schema([
                            Forms\Components\TextInput::make('seo_title_ar')->label('SEO Title (عربي)')->maxLength(500),
                            Forms\Components\TextInput::make('seo_title_en')->label('SEO Title (EN)')->maxLength(500),
                            Forms\Components\Textarea::make('meta_description_ar')->label('Meta Description (عربي)')->rows(3),
                            Forms\Components\Textarea::make('meta_description_en')->label('Meta Description (EN)')->rows(3),
                            Forms\Components\Textarea::make('search_priority')
                                ->label('كلمات بحث ذات أولوية عالية (Priority Keywords AR + EN)')
                                ->rows(2)
                                ->columnSpanFull(),
                            Forms\Components\Textarea::make('search_keywords')
                                ->label('مرادفات وكلمات البحث الكاملة (Search Keywords AR + EN)')
                                ->rows(4)
                                ->columnSpanFull(),
                        ])->columns(2),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $isEn = app()->getLocale() === 'en';

        return $table
            ->defaultSort('sort_order', 'asc')
            ->columns([
                Tables\Columns\ImageColumn::make('cover_image')
                    ->label($isEn ? 'Cover' : 'الغلاف')
                    ->disk('public')
                    ->circular(),

                Tables\Columns\TextColumn::make('guide_id')
                    ->label('ID')
                    ->badge()
                    ->color('gray')
                    ->sortable(),

                Tables\Columns\TextColumn::make('title')
                    ->label($isEn ? 'Title & Slug' : 'العنوان والمعرّف')
                    ->getStateUsing(fn (SkincareGuideArticle $record): string => $isEn
                        ? ($record->title_en ?: $record->title_ar)
                        : ($record->title_ar ?: $record->title_en))
                    ->description(fn (SkincareGuideArticle $record): string => $record->slug)
                    ->searchable(['title_ar', 'title_en', 'slug'])
                    ->limit(55)
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('topic_key')
                    ->label($isEn ? 'Topic' : 'الموضوع')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'comparisons'   => 'warning',
                        'routines'      => 'info',
                        'skin_concerns' => 'success',
                        default         => 'primary',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('home_section')
                    ->label($isEn ? 'Section' : 'القسم بالرئيسية')
                    ->badge()
                    ->color('gray')
                    ->sortable(),

                Tables\Columns\TextColumn::make('article_products_count')
                    ->counts('articleProducts')
                    ->label($isEn ? 'Products' : 'المنتجات')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('source_attribution')
                    ->label($isEn ? 'Source / Author' : 'المصدر / الكاتب')
                    ->getStateUsing(function (SkincareGuideArticle $record) use ($isEn): string {
                        if (!$record->user_id || !$record->user) {
                            return $isEn ? 'From Dashboard' : 'من الداشبورد';
                        }

                        $type = $record->user->type ?: 'user';
                        $typeLabel = match ($type) {
                            'blog_author' => $isEn ? 'Blog Author' : 'كاتب مقالات',
                            'admin'       => $isEn ? 'Admin' : 'أدمن الداشبورد',
                            'user'        => $isEn ? 'User' : 'مستخدم',
                            default       => $type,
                        };

                        return "{$record->user->name} ({$typeLabel})";
                    })
                    ->badge()
                    ->color(fn (SkincareGuideArticle $record): string => $record->user_id ? 'success' : 'info'),

                Tables\Columns\ToggleColumn::make('is_featured')
                    ->label($isEn ? 'Featured' : 'مميز'),

                Tables\Columns\ToggleColumn::make('is_active')
                    ->label($isEn ? 'Active' : 'مُفعل'),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label($isEn ? 'Order' : 'الترتيب')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('topic_key')
                    ->label($isEn ? 'Topic' : 'الموضوع')
                    ->options([
                        'routines'      => 'Routines / الروتين',
                        'ingredients'   => 'Ingredients / المكوّنات',
                        'skin_concerns' => 'Skin concerns / احتياجات البشرة',
                        'comparisons'   => 'Comparisons / مقارنات',
                    ]),
                Tables\Filters\SelectFilter::make('home_section')
                    ->label($isEn ? 'Home Section' : 'القسم')
                    ->options([
                        'featured'      => 'Featured',
                        'highlights'    => 'Highlights',
                        'labels'        => 'Read the Label',
                        'daily_routine' => 'Daily Routine',
                        'none'          => 'None',
                    ]),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label($isEn ? 'Active' : 'مُفعل'),
                Tables\Filters\TernaryFilter::make('user_id')
                    ->label($isEn ? 'Created By' : 'المصدر / الكاتب')
                    ->placeholder($isEn ? 'All' : 'الكل')
                    ->trueLabel($isEn ? 'Assigned User' : 'مربوط بمستخدم')
                    ->falseLabel($isEn ? 'From Dashboard' : 'من الداشبورد')
                    ->nullable(),
            ])
            ->actions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListSkincareGuideArticles::route('/'),
            'create' => Pages\CreateSkincareGuideArticle::route('/create'),
            'edit'   => Pages\EditSkincareGuideArticle::route('/{record}/edit'),
        ];
    }
}

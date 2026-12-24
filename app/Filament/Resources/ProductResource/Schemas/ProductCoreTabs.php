<?php

namespace App\Filament\Resources\ProductResource\Schemas;

use App\Models\Product;
use Filament\Actions;
use Filament\Forms;
use Filament\Schemas\Components;
use Filament\Tables;
use Filament\Tables\Table;
class ProductCoreTabs
{
    /**
     * Build core catalog, media, formulation, medical, and taxonomy tabs.
     */
    public static function make(): array
    {
        return [
        Components\Tabs\Tab::make('البيانات الأساسية')
            ->schema([
                Forms\Components\TextInput::make('sku')
                    ->label('رمز المنتج (SKU)')
                    ->required()
                    ->unique(ignoreRecord: true),

                Forms\Components\TextInput::make('name_en')
                    ->label('اسم المنتج بالإنجليزية (Product Name EN)')
                    ->required(),

                Forms\Components\TextInput::make('name_ar')
                    ->label('اسم المنتج بالعربية (Product Name AR)')
                    ->nullable(),

                Forms\Components\TextInput::make('short_name_en')
                    ->label('الاسم المختصر بالإنجليزية (Short Name EN)')
                    ->required(),

                Forms\Components\TextInput::make('short_name_ar')
                    ->label('الاسم المختصر بالعربية (Short Name AR)')
                    ->nullable(),

                Forms\Components\Select::make('category_id')
                    ->label('القسم الرئيسي')
                    ->relationship('category', 'name_ar')
                    ->searchable()
                    ->preload()
                    ->required(),

                Forms\Components\Select::make('sub_category_id')
                    ->label('القسم الفرعي')
                    ->relationship('subCategory', 'name_ar')
                    ->searchable()
                    ->preload()
                    ->required(),

                Forms\Components\Select::make('brand_id')
                    ->label('العلامة التجارية')
                    ->relationship('brand', 'name_en')
                    ->searchable()
                    ->preload()
                    ->required(),

                Forms\Components\TextInput::make('price')
                    ->label('السعر')
                    ->numeric()
                    ->prefix('OMR')
                    ->required(),

                Forms\Components\TextInput::make('stock')
                    ->label('المخزون')
                    ->numeric()
                    ->default(0)
                    ->required(),

                Forms\Components\TextInput::make('sales_count')
                    ->label('عدد المبيعات (Sales Count)')
                    ->numeric()
                    ->default(0),

                Forms\Components\Toggle::make('is_best_seller')
                    ->label('الأكثر مبيعاً')
                    ->default(false),

                Forms\Components\Select::make('status')
                    ->label('الحالة')
                    ->options([
                        'active' => 'نشط',
                        'inactive' => 'غير نشط',
                        'draft' => 'مسودة',
                    ])
                    ->default('active')
                    ->required(),
            ])->columns(2),

        Components\Tabs\Tab::make('الصور ومعرض المنتج (Images & Gallery)')
            ->schema([
                Components\Section::make('🖼️ الصورة الرئيسية للمنتج (Main Image)')
                    ->schema([
                        Forms\Components\Placeholder::make('main_image_preview')
                            ->label('الصورة الرئيسية الحالية')
                            ->content(function ($record, $get) {
                                $url = $get('image') ?: ($record?->image ?? null);
                                if (!$url) {
                                    return new \Illuminate\Support\HtmlString('<span style="color:#888;">لا توجد صورة رئيسية</span>');
                                }
                                $src = filter_var($url, FILTER_VALIDATE_URL) ? $url : \Illuminate\Support\Facades\Storage::disk('public')->url(ltrim(preg_replace('/^(storage\/)?(app\/public\/)?/', '', $url), '/'));
                                return new \Illuminate\Support\HtmlString('<div style="margin-bottom:10px;"><img src="' . e($src) . '" style="max-height: 220px; border-radius: 12px; border: 3px solid #6b2f5f; box-shadow: 0 4px 12px rgba(0,0,0,0.15); object-fit: cover;" /></div>');
                            }),

                        Forms\Components\FileUpload::make('image_file')
                            ->label('رفع صورة جديدة من جهازك (Upload File)')
                            ->image()
                            ->imageEditor()
                            ->imageCropAspectRatio('1:1')
                            ->imageResizeTargetWidth(800)
                            ->imageResizeTargetHeight(800)
                            ->directory('products')
                            ->visibility('public')
                            ->dehydrated(false)
                            ->afterStateUpdated(function ($state, callable $set) {
                                if ($state) {
                                    $set('image', $state);
                                }
                            })
                            ->nullable(),

                        Forms\Components\TextInput::make('image')
                            ->label('رابط / مسار الصورة الرئيسية (Image URL or Storage Path)')
                            ->placeholder('https://images.unsplash.com/... أو products/image.png')
                            ->reactive()
                            ->helperText('يمكنك رفع ملف صورة من أعلى أو لصق رابط مباشر هنا لتعديل الصورة فوراً')
                            ->nullable(),
                    ])->columns(2),

                Components\Section::make('📸 معرض الصور الفرعية (Product Sub-Images)')
                    ->schema([
                        Forms\Components\Repeater::make('images')
                            ->relationship('images')
                            ->label('قائمة الصور الفرعية للمعرض')
                            ->schema([
                                Forms\Components\Placeholder::make('sub_image_preview')
                                    ->label('معاينة الصورة الفرعية')
                                    ->content(function ($get, $record) {
                                        $url = $get('images') ?: ($record?->images ?? null);
                                        if (!$url) {
                                            return new \Illuminate\Support\HtmlString('<span style="color:#888;">لا توجد صورة</span>');
                                        }
                                        $src = filter_var($url, FILTER_VALIDATE_URL) ? $url : \Illuminate\Support\Facades\Storage::disk('public')->url(ltrim(preg_replace('/^(storage\/)?(app\/public\/)?/', '', $url), '/'));
                                        return new \Illuminate\Support\HtmlString('<div style="margin-bottom:8px;"><img src="' . e($src) . '" style="max-height: 160px; max-width: 220px; border-radius: 10px; border: 2px solid #93254e; box-shadow: 0 3px 8px rgba(0,0,0,0.12); object-fit: cover;" /></div>');
                                    }),

                                Forms\Components\FileUpload::make('sub_image_file')
                                    ->label('رفع صورة فرعية من الجهاز (Upload File)')
                                    ->image()
                                    ->imageEditor()
                                    ->imageCropAspectRatio('1:1')
                                    ->imageResizeTargetWidth(800)
                                    ->imageResizeTargetHeight(800)
                                    ->directory('product_images')
                                    ->visibility('public')
                                    ->dehydrated(false)
                                    ->afterStateUpdated(function ($state, callable $set) {
                                        if ($state) {
                                            $set('images', $state);
                                        }
                                    })
                                    ->nullable(),

                                Forms\Components\TextInput::make('images')
                                    ->label('رابط الصورة الفرعية (Sub-Image URL)')
                                    ->placeholder('https://images.unsplash.com/...')
                                    ->reactive()
                                    ->required(),
                            ])
                            ->columns(3)
                            ->defaultItems(0)
                            ->collapsible()
                            ->columnSpanFull(),
                    ]),
            ]),

        Components\Tabs\Tab::make('الوصف والاستخدام')
            ->schema([
                Forms\Components\Textarea::make('description_en')
                    ->label('الوصف بالإنجليزية (Description EN)')
                    ->rows(4)
                    ->required(),

                Forms\Components\Textarea::make('description_ar')
                    ->label('الوصف بالعربية (Description AR)')
                    ->rows(4)
                    ->nullable(),

                Forms\Components\Textarea::make('ingredients_en')
                    ->label('قائمة المكونات الكاملة بالإنجليزية (Full INCI Ingredients EN)')
                    ->placeholder('Water, Glycerin, Niacinamide, Tranexamic Acid...')
                    ->rows(4)
                    ->required(),

                Forms\Components\Textarea::make('ingredients_ar')
                    ->label('قائمة المكونات بالعربية (Ingredients AR)')
                    ->rows(4)
                    ->nullable(),

                Forms\Components\Textarea::make('how_to_use_en')
                    ->label('طريقة الاستخدام بالإنجليزية (How to use EN)')
                    ->rows(3)
                    ->required(),

                Forms\Components\Textarea::make('how_to_use_ar')
                    ->label('طريقة الاستخدام بالعربية (How to use AR)')
                    ->rows(3)
                    ->nullable(),
            ])->columns(2),

        Components\Tabs\Tab::make('منهجية تقييم التركيبة')
            ->schema([
                Components\Section::make('قراءة KCODE لتركيبة هذا المنتج (Formulation Insights)')
                    ->description('هنا يمكنك إضافة وتعديل كروت قراءة التركيبة الثلاثة المخصصة لهذا المنتج بالتحديد (تظهر في صفحة المنتج في قسم قراءة KCODE للتركيبة).')
                    ->schema([
                        Forms\Components\Repeater::make('ar_key_benefits')
                            ->label('كروت قراءة التركيبة (عربي)')
                            ->schema([
                                Forms\Components\TextInput::make('title')
                                    ->label('عنوان البطاقة / السؤال')
                                    ->placeholder('مثال: لماذا نرشحه للجفاف؟ أو جذب الرطوبة والاحتفاظ بها')
                                    ->required(),
                                Forms\Components\Textarea::make('text')
                                    ->label('تحليل وشرح التركيبة')
                                    ->placeholder('مثال: يجمع الغليسرين وأشكال حمض الهيالورونيك لترطيب البشرة...')
                                    ->required()
                                    ->rows(2),
                            ])
                            ->defaultItems(0)
                            ->maxItems(3)
                            ->collapsible()
                            ->columnSpanFull(),

                        Forms\Components\Repeater::make('en_key_benefits')
                            ->label('Formulation Insights Cards (EN) - اختياري')
                            ->schema([
                                Forms\Components\TextInput::make('title')
                                    ->label('Card Title')
                                    ->placeholder('e.g. Why We Recommend It For Dehydration'),
                                Forms\Components\Textarea::make('text')
                                    ->label('Insight Explanation')
                                    ->placeholder('e.g. Combines glycerin and multi-weight hyaluronic acid...')
                                    ->rows(2),
                            ])
                            ->defaultItems(0)
                            ->maxItems(3)
                            ->collapsible()
                            ->collapsed()
                            ->columnSpanFull(),
                    ]),

                Components\Section::make('سياسة KCODE العامة لتقييم التركيبة (ثابتة للمتجر كله)')
                    ->description('هذه المنهجية هي الركائز الثلاث العامة المعتمدة لدى KCODE وتُعرض كسياسة عامة في كل المنتجات. نصوصها العامة تُعدل من قسم الإعدادات العامة بالمتجر.')
                    ->collapsed()
                    ->schema([
                        Forms\Components\Placeholder::make('eval_title')
                            ->label('عنوان السياسة الحالية في المتجر:')
                            ->content(fn () => \App\Models\Setting::get('formula_eval_title', 'كيف نقيّم التركيبة في KCODE؟')),

                        Forms\Components\Placeholder::make('eval_subtitle')
                            ->label('المقدمة الحالية:')
                            ->content(fn () => \App\Models\Setting::get('formula_eval_subtitle', 'وراء كل خلاصة، مراجعة تبدأ من تركيبة المنتج نفسه.')),

                        Forms\Components\Placeholder::make('eval_step1')
                            ->label('الركيزة 1: نبدأ من العبوة')
                            ->content(fn () => \App\Models\Setting::get('formula_eval_step1_desc', 'نراجع قائمة المكونات المدوّنة على المنتج، ونقرأها كاملة لفهم ما تحتويه التركيبة فعلًا...')),

                        Forms\Components\Placeholder::make('eval_step2')
                            ->label('الركيزة 2: وجود المكوّن وحده لا يكفي')
                            ->content(fn () => \App\Models\Setting::get('formula_eval_step2_desc', 'ندرس وظيفة المكوّن وترتيبه في القائمة، ونأخذ النسب المعلنة في الحسبان...')),

                        Forms\Components\Placeholder::make('eval_step3')
                            ->label('الركيزة 3: نقرأ التركيبة ككل')
                            ->content(fn () => \App\Models\Setting::get('formula_eval_step3_desc', 'نربط المكونات ببعضها وباحتياجات البشرة، ونوازن بين ما تدعمه التركيبة...')),
                    ])->columns(2),
            ]),

        Components\Tabs\Tab::make('تفاصيل KCODE الطبية والروتين')
            ->schema([
                Forms\Components\TextInput::make('size')
                    ->label('حجم العبوة (مثال: 30ml, 150ml)'),

                Forms\Components\TextInput::make('barcode')
                    ->label('الباركود الدولي (Barcode)'),

                Forms\Components\TextInput::make('country_of_origin_ar')
                    ->label('بلد المنشأ (عربي)')
                    ->default('كوريا الجنوبية'),

                Forms\Components\TextInput::make('country_of_origin_en')
                    ->label('بلد المنشأ (إنجليزي - Country of Origin EN)')
                    ->default('South Korea')
                    ->nullable(),

                Forms\Components\Toggle::make('sensitive_eligible')
                    ->label('مؤهل للبشرة الحساسة (Eligible)')
                    ->default(true),

                Forms\Components\Select::make('usage_instructions_json.verdict.sensitive_status')
                    ->label('حالة ملاءمة البشرة الحساسة (عربي - KCODE Status AR)')
                    ->options([
                        'مناسب للبشرة الحساسة' => 'مناسب للبشرة الحساسة',
                        'مناسب بشرط' => 'مناسب بشرط',
                        'غير مناسب للبشرة الحساسة' => 'غير مناسب للبشرة الحساسة',
                        'غير مناسب كخطوة أولى للبشرة الحساسة' => 'غير مناسب كخطوة أولى للبشرة الحساسة',
                    ])
                    ->default('مناسب للبشرة الحساسة'),

                Forms\Components\Select::make('usage_instructions_json.verdict.sensitive_status_en')
                    ->label('Sensitive Skin Status (EN)')
                    ->options([
                        'Suitable for sensitive skin' => 'Suitable for sensitive skin',
                        'Conditionally suitable' => 'Conditionally suitable',
                        'Not suitable for sensitive skin' => 'Not suitable for sensitive skin',
                        'Not suitable as a first step for sensitive skin' => 'Not suitable as a first step for sensitive skin',
                    ])
                    ->nullable(),

                Forms\Components\Textarea::make('usage_instructions_json.verdict.sensitive_guidance')
                    ->label('نص الشرط / التوجيه للبشرة الحساسة (عربي)')
                    ->placeholder('مثال: مناسب بشرط ألا يكون الجلد حول العين محمراً أو متهيجاً...')
                    ->rows(2),

                Forms\Components\Textarea::make('usage_instructions_json.verdict.sensitive_guidance_en')
                    ->label('Sensitive Skin Guidance (EN)')
                    ->placeholder('e.g. Conditionally suitable: introduce gradually and patch test first...')
                    ->rows(2)
                    ->nullable(),

                Forms\Components\TextInput::make('usage_instructions_json.verdict.fragrance')
                    ->label('العطر (عربي - Fragrance AR)')
                    ->default('دون عطر مضاف'),

                Forms\Components\TextInput::make('usage_instructions_json.verdict.fragrance_en')
                    ->label('Fragrance Status (EN)')
                    ->placeholder('Fragrance-free')
                    ->nullable(),

                Forms\Components\TextInput::make('role_ar')
                    ->label('دور المنتج في الروتين (عربي - Role AR)'),

                Forms\Components\TextInput::make('role_en')
                    ->label('Product Routine Role (EN)')
                    ->placeholder('e.g. Targeted Treatment Serum')
                    ->nullable(),

                Forms\Components\TextInput::make('texture_ar')
                    ->label('الملمس / القوام (عربي)')
                    ->default('خفيف وقابل للامتصاص السريع')
                    ->nullable(),

                Forms\Components\TextInput::make('texture_en')
                    ->label('الملمس / القوام (إنجليزي)')
                    ->default('Lightweight')
                    ->nullable(),

                Forms\Components\TextInput::make('usage_frequency_ar')
                    ->label('معدل الاستخدام (عربي)')
                    ->default('استخدام يومي (صباحاً ومساءً)')
                    ->nullable(),

                Forms\Components\TextInput::make('usage_frequency_en')
                    ->label('Usage Frequency (EN)')
                    ->placeholder('Daily use (Morning & Evening)')
                    ->nullable(),

                Forms\Components\Select::make('active_strength_level')
                    ->label('مستوى كفاءة المواد الفعالة')
                    ->options([
                        'Low' => 'منخفض (Low)',
                        'Medium' => 'متوسط (Medium)',
                        'High' => 'مرتفع (High)',
                    ])
                    ->default('Medium')
                    ->nullable(),

                Forms\Components\TextInput::make('usage_instructions_json.verdict.actives_en')
                    ->label('Key Actives Summary (EN - Quick View)')
                    ->placeholder('e.g. Niacinamide · Galactomyces · Adenosine')
                    ->nullable(),

                Forms\Components\Textarea::make('brief_insight_ar')
                    ->label('نبذة مركزة عن المنتج (عربي)')
                    ->rows(2),

                Forms\Components\Textarea::make('brief_insight_en')
                    ->label('Brief Product Insight (EN)')
                    ->rows(2)
                    ->nullable(),

                Forms\Components\Textarea::make('why_kcode_ar')
                    ->label('لماذا اختار KCODE هذا المنتج؟ (عربي)')
                    ->rows(2)
                    ->nullable(),

                Forms\Components\Textarea::make('why_kcode_en')
                    ->label('Why KCODE Selected This Product (EN)')
                    ->rows(2)
                    ->nullable(),

                Forms\Components\Textarea::make('usage_instructions_json.verdict.note_en')
                    ->label('KCODE Verdict Note (EN - Optional override)')
                    ->rows(2)
                    ->nullable(),

                Forms\Components\Textarea::make('safety_notes_ar')
                    ->label('ملاحظات الأمان والتحذيرات (عربي)')
                    ->rows(2)
                    ->nullable(),

                Forms\Components\Textarea::make('safety_notes_en')
                    ->label('Safety Notes & Precautions (EN)')
                    ->rows(2)
                    ->nullable(),

                Forms\Components\Textarea::make('limitations_notes_ar')
                    ->label('قيود وتوجيهات السلامة عند الاستخدام (عربي)')
                    ->rows(2),

                Forms\Components\Textarea::make('limitations_notes_en')
                    ->label('Limitations & Usage Precautions (EN)')
                    ->rows(2)
                    ->nullable(),
            ])->columns(2),

        Components\Tabs\Tab::make('أنواع البشرة والمشاكل والأهداف')
            ->schema([
                Forms\Components\Select::make('skinTypes')
                    ->label('أنواع البشرة المناسبة')
                    ->relationship('skinTypes', 'name_ar')
                    ->multiple()
                    ->preload()
                    ->searchable(),

                Forms\Components\Select::make('concerns')
                    ->label('مشاكل البشرة المستهدفة')
                    ->relationship('concerns', 'name_ar')
                    ->multiple()
                    ->preload()
                    ->searchable(),

                Forms\Components\Select::make('goals')
                    ->label('أهداف الروتين المستهدفة')
                    ->relationship('goals', 'name_ar')
                    ->multiple()
                    ->preload()
                    ->searchable(),
            ])->columns(2),
        ];
    }
}
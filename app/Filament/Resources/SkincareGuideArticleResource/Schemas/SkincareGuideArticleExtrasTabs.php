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
class SkincareGuideArticleExtrasTabs
{
    /**
     * Build interactive calculator, linked products, scientific sources, and SEO tabs.
     */
    public static function make(): array
    {
        return [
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
        ];
    }
}
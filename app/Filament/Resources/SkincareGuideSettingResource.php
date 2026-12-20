<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SkincareGuideSettingResource\Pages;
use App\Models\SkincareGuideSetting;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class SkincareGuideSettingResource extends Resource
{
    protected static ?string $model = SkincareGuideSetting::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): ?string
    {
        return app()->getLocale() === 'en' ? 'Content & Static Pages' : 'المحتوى والصفحات التعريفية';
    }

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Skincare Guide Page Settings' : 'إعدادات صفحة دليل العناية';
    }

    public static function getPluralModelLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Skincare Guide Settings' : 'إعدادات صفحة دليل العناية';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Skincare Guide Settings' : 'إعدادات صفحة دليل العناية';
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Components\Tabs::make('guide_settings_tabs')
                ->columnSpanFull()
                ->tabs([
                    Components\Tabs\Tab::make('العناوين والوصف العام')
                        ->icon('heroicon-o-document-text')
                        ->schema([
                            Forms\Components\TextInput::make('title_ar')
                                ->label('العنوان الرئيسي (عربي)')
                                ->required()
                                ->maxLength(255),

                            Forms\Components\TextInput::make('title_en')
                                ->label('Main Title (English)')
                                ->required()
                                ->maxLength(255),

                            Forms\Components\TextInput::make('title_emphasis_ar')
                                ->label('الكلمة المميزة بالعنوان (عربي)')
                                ->maxLength(255),

                            Forms\Components\TextInput::make('title_emphasis_en')
                                ->label('Emphasized Title Word (English)')
                                ->maxLength(255),

                            Forms\Components\Textarea::make('description_ar')
                                ->label('الوصف التعريفي / Meta Description (عربي)')
                                ->rows(3)
                                ->columnSpanFull(),

                            Forms\Components\Textarea::make('description_en')
                                ->label('Description / Meta Description (English)')
                                ->rows(3)
                                ->columnSpanFull(),

                            Forms\Components\TextInput::make('seo_canonical_ar')
                                ->label('Canonical URL (عربي)')
                                ->maxLength(500),

                            Forms\Components\TextInput::make('seo_canonical_en')
                                ->label('Canonical URL (English)')
                                ->maxLength(500),

                            Forms\Components\Toggle::make('is_active')
                                ->label('صفحة دليل العناية مفعّلة')
                                ->default(true),
                        ])->columns(2),

                    Components\Tabs\Tab::make('أزرار التصفية والأقسام')
                        ->icon('heroicon-o-squares-2x2')
                        ->schema([
                            Forms\Components\Repeater::make('topics_json')
                                ->label('أزرار تصفية المواضيع (Topics Filter)')
                                ->schema([
                                    Forms\Components\TextInput::make('topic_id')
                                        ->label('رقم الموضوع')
                                        ->numeric()
                                        ->required(),
                                    Forms\Components\TextInput::make('key')
                                        ->label('المفتاح البرمجي (Key)')
                                        ->required(),
                                    Forms\Components\TextInput::make('label_ar')
                                        ->label('التسمية (عربي)')
                                        ->required(),
                                    Forms\Components\TextInput::make('label_en')
                                        ->label('Label (English)')
                                        ->required(),
                                    Forms\Components\TextInput::make('sort_order')
                                        ->label('الترتيب')
                                        ->numeric()
                                        ->default(0),
                                ])
                                ->columns(5)
                                ->collapsible()
                                ->reorderableWithButtons()
                                ->itemLabel(fn (array $state): ?string => $state['label_ar'] ?? $state['key'] ?? null)
                                ->addActionLabel('إضافة موضوع تصفية'),

                            Forms\Components\Repeater::make('home_sections_json')
                                ->label('عناوين أقسام الصفحة الرئيسية للدليل')
                                ->schema([
                                    Forms\Components\TextInput::make('key')
                                        ->label('مفتاح القسم (highlights / labels / daily_routine)')
                                        ->required(),
                                    Forms\Components\TextInput::make('title_ar')
                                        ->label('عنوان القسم (عربي)')
                                        ->required(),
                                    Forms\Components\TextInput::make('title_en')
                                        ->label('Section Title (English)')
                                        ->required(),
                                    Forms\Components\TextInput::make('sort_order')
                                        ->label('الترتيب')
                                        ->numeric()
                                        ->default(0),
                                ])
                                ->columns(4)
                                ->collapsible()
                                ->reorderableWithButtons()
                                ->itemLabel(fn (array $state): ?string => $state['title_ar'] ?? $state['key'] ?? null)
                                ->addActionLabel('إضافة عنوان قسم'),
                        ]),

                    Components\Tabs\Tab::make('المنهجية ودعوة تحليل البشرة')
                        ->icon('heroicon-o-academic-cap')
                        ->schema([
                            Forms\Components\TextInput::make('methodology_title_ar')
                                ->label('عنوان قسم المنهجية (عربي)')
                                ->maxLength(255),

                            Forms\Components\TextInput::make('methodology_title_en')
                                ->label('Methodology Heading (English)')
                                ->maxLength(255),

                            Forms\Components\Repeater::make('methodology_paragraphs_ar')
                                ->label('فقرات منهجية المراجعة (عربي)')
                                ->simple(Forms\Components\Textarea::make('text')->rows(3)->required())
                                ->reorderableWithButtons()
                                ->addActionLabel('إضافة فقرة (عربي)'),

                            Forms\Components\Repeater::make('methodology_paragraphs_en')
                                ->label('Methodology Paragraphs (English)')
                                ->simple(Forms\Components\Textarea::make('text')->rows(3)->required())
                                ->reorderableWithButtons()
                                ->addActionLabel('Add Paragraph (English)'),

                            Forms\Components\TextInput::make('outro_title_ar')
                                ->label('عنوان صندوق الخاتمة (عربي)')
                                ->maxLength(255),

                            Forms\Components\TextInput::make('outro_title_en')
                                ->label('Outro CTA Heading (English)')
                                ->maxLength(255),

                            Forms\Components\Textarea::make('outro_description_ar')
                                ->label('وصف صندوق الخاتمة (عربي)')
                                ->rows(2),

                            Forms\Components\Textarea::make('outro_description_en')
                                ->label('Outro CTA Description (English)')
                                ->rows(2),

                            Forms\Components\TextInput::make('outro_cta_text_ar')
                                ->label('نص زر الإجراء (عربي)')
                                ->maxLength(255),

                            Forms\Components\TextInput::make('outro_cta_text_en')
                                ->label('CTA Button Text (English)')
                                ->maxLength(255),

                            Forms\Components\TextInput::make('outro_cta_route')
                                ->label('مسار الزر (Route)')
                                ->default('/routine')
                                ->maxLength(255),
                        ])->columns(2),

                    Components\Tabs\Tab::make('التسميات المشتركة')
                        ->icon('heroicon-o-tag')
                        ->schema([
                            Forms\Components\TextInput::make('back_label_ar')->label('زر العودة (عربي)'),
                            Forms\Components\TextInput::make('back_label_en')->label('Back Button Label (EN)'),
                            Forms\Components\TextInput::make('read_next_label_ar')->label('تسمية اقرأ أيضًا (عربي)'),
                            Forms\Components\TextInput::make('read_next_label_en')->label('Read Next Label (EN)'),
                            Forms\Components\TextInput::make('byline_label_ar')->label('تسمية الكاتب الافتراضية (عربي)'),
                            Forms\Components\TextInput::make('byline_label_en')->label('Default Byline Label (EN)'),
                            Forms\Components\TextInput::make('sources_title_default_ar')->label('عنوان المصادر الافتراضي (عربي)'),
                            Forms\Components\TextInput::make('sources_title_default_en')->label('Default Sources Heading (EN)'),
                        ])->columns(2),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $isEn = app()->getLocale() === 'en';

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label($isEn ? 'Guide Title' : 'عنوان الدليل')
                    ->getStateUsing(fn ($record) => $isEn ? ($record->title_en ?: $record->title_ar) : ($record->title_ar ?: $record->title_en))
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('methodology_title')
                    ->label($isEn ? 'Methodology' : 'عنوان المنهجية')
                    ->getStateUsing(fn ($record) => $isEn ? $record->methodology_title_en : $record->methodology_title_ar)
                    ->limit(40),

                Tables\Columns\ToggleColumn::make('is_active')
                    ->label($isEn ? 'Active' : 'مُفعل'),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label($isEn ? 'Updated At' : 'آخر تحديث')
                    ->dateTime()
                    ->sortable(),
            ])
            ->actions([
                Actions\EditAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListSkincareGuideSettings::route('/'),
            'create' => Pages\CreateSkincareGuideSetting::route('/create'),
            'edit'   => Pages\EditSkincareGuideSetting::route('/{record}/edit'),
        ];
    }
}

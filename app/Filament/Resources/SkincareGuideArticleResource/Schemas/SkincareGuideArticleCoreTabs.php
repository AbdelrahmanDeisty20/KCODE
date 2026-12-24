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
class SkincareGuideArticleCoreTabs
{
    /**
     * Build article classification, attribution, titles, and cover media tabs.
     */
    public static function make(): array
    {
        return [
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
        ];
    }
}
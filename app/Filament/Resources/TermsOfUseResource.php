<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TermsOfUseResource\Pages;
use App\Models\TermsOfUse;
use Filament\Forms;
use Filament\Schemas\Components;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TermsOfUseResource extends Resource
{
    protected static ?string $model = TermsOfUse::class;

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-s-document-text';

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): ?string
    {
        return app()->getLocale() === 'en' ? 'Settings & Policies' : 'إدارة الإعدادات والسياسات';
    }

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Terms of Use' : 'شروط الاستخدام';
    }

    public static function getPluralModelLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Terms of Use' : 'شروط الاستخدام';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Terms of Use' : 'شروط الاستخدام';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Components\Section::make('معلومات السياسة')
                    ->schema([
                        Forms\Components\TextInput::make('title_ar')
                            ->label('عنوان السياسة (بالعربية)')
                            ->required(),

                        Forms\Components\TextInput::make('title_en')
                            ->label('عنوان السياسة (بالإنجليزية)')
                            ->required(),

                        Forms\Components\Toggle::make('is_active')
                            ->label('نشطة / مفعّلة')
                            ->default(true),
                    ])->columns(2),

                Components\Section::make('بنود شروط الاستخدام (بالعربية)')
                    ->schema([
                        Forms\Components\TextInput::make('content_ar.version')
                            ->label('إصدار الشروط (Version)')
                            ->default('2026-12-18')
                            ->maxLength(64),

                        Forms\Components\TextInput::make('content_ar.effective_version')
                            ->label('الإصدار الفعلي (Effective Version)')
                            ->default('2026-12-18')
                            ->maxLength(64),

                        Forms\Components\Toggle::make('content_ar.publish_approved')
                            ->label('معتمد للنشر (Publish Approved)')
                            ->default(false),

                        Forms\Components\TextInput::make('content_ar.operator_notice')
                            ->label('الشركة المشغلة (عربي)')
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('content_ar.intro')
                            ->label('المقدمة (عربي)')
                            ->rows(2)
                            ->columnSpanFull(),

                        Forms\Components\Repeater::make('content_ar.sections')
                            ->label('البنود والشروط')
                            ->schema([
                                Forms\Components\TextInput::make('id')->label('المعرف (ID)'),
                                Forms\Components\TextInput::make('section_id')->label('معرف المجموعة (section_id)'),
                                Forms\Components\TextInput::make('group_title')->label('عنوان المجموعة (عربي)'),
                                Forms\Components\TextInput::make('title')
                                    ->label('عنوان البند')
                                    ->required(),
                                Forms\Components\Textarea::make('paragraph')
                                    ->label('تفاصيل البند')
                                    ->rows(3)
                                    ->required(),
                            ])
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                            ->addActionLabel('إضافة بند جديد (بالعربية)'),
                    ]),

                Components\Section::make('Terms of Use Sections (English)')
                    ->schema([
                        Forms\Components\TextInput::make('content_en.version')
                            ->label('Terms Version (EN)')
                            ->default('2026-12-18')
                            ->maxLength(64),

                        Forms\Components\TextInput::make('content_en.effective_version')
                            ->label('Effective Version (EN)')
                            ->default('2026-12-18')
                            ->maxLength(64),

                        Forms\Components\Toggle::make('content_en.publish_approved')
                            ->label('Publish Approved (EN)')
                            ->default(false),

                        Forms\Components\TextInput::make('content_en.operator_notice')
                            ->label('Operator Notice (EN)')
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('content_en.intro')
                            ->label('Intro (English)')
                            ->rows(2)
                            ->columnSpanFull(),

                        Forms\Components\Repeater::make('content_en.sections')
                            ->label('Terms & Conditions Sections')
                            ->schema([
                                Forms\Components\TextInput::make('id')->label('ID'),
                                Forms\Components\TextInput::make('section_id')->label('Group ID (section_id)'),
                                Forms\Components\TextInput::make('group_title')->label('Group Title (EN)'),
                                Forms\Components\TextInput::make('title')
                                    ->label('Section Title')
                                    ->required(),
                                Forms\Components\Textarea::make('paragraph')
                                    ->label('Section Details')
                                    ->rows(3)
                                    ->required(),
                            ])
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                            ->addActionLabel('Add New Section (English)'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('ID')->sortable(),
                Tables\Columns\TextColumn::make('title_ar')->label('العنوان (عربي)')->searchable(),
                Tables\Columns\TextColumn::make('title_en')->label('العنوان (إنجليزي)')->searchable(),
                Tables\Columns\IconColumn::make('is_active')->label('مفعّلة')->boolean(),
                Tables\Columns\TextColumn::make('updated_at')->label('آخر تحديث')->dateTime()->sortable(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTermsOfUses::route('/'),
            'create' => Pages\CreateTermsOfUse::route('/create'),
            'edit' => Pages\EditTermsOfUse::route('/{record}/edit'),
        ];
    }
}

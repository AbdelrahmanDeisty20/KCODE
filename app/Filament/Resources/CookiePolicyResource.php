<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CookiePolicyResource\Pages;
use App\Models\CookiePolicy;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class CookiePolicyResource extends Resource
{
    protected static ?string $model = CookiePolicy::class;

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-s-finger-print';

    protected static ?int $navigationSort = 7;

    public static function getNavigationGroup(): ?string
    {
        return app()->getLocale() === 'en' ? 'Settings & Policies' : 'إدارة الإعدادات والسياسات';
    }

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Cookie Policy' : 'سياسة ملفات الارتباط';
    }

    public static function getPluralModelLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Cookie Policy' : 'سياسة ملفات الارتباط';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Cookie Policy' : 'سياسة ملفات الارتباط';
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

                Components\Section::make('محتوى سياسة ملفات الارتباط (بالعربية)')
                    ->schema([
                        Forms\Components\Toggle::make('content_ar.publish_approved')
                            ->label('معتمد للنشر (Publish Approved)')
                            ->default(false),

                        Forms\Components\Textarea::make('content_ar.intro')
                            ->label('المقدمة (عربي)')
                            ->rows(2)
                            ->columnSpanFull(),

                        Forms\Components\Repeater::make('content_ar.optional_purposes')
                            ->label('الأغراض الاختيارية (Optional Purposes)')
                            ->schema([
                                Forms\Components\TextInput::make('id')->label('المعرّف (id)')->required(),
                                Forms\Components\TextInput::make('input')->label('Input Key')->required(),
                                Forms\Components\TextInput::make('ar')->label('الاسم (عربي)')->required(),
                                Forms\Components\TextInput::make('en')->label('Name (EN)')->required(),
                                Forms\Components\Toggle::make('default')->label('مفعّل افتراضيًا')->default(false),
                            ])
                            ->columns(3)
                            ->defaultItems(0)
                            ->collapsible(),

                        Forms\Components\Repeater::make('content_ar.sections')
                            ->label('بنود سياسة ملفات الارتباط')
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

                Components\Section::make('Cookie Policy Content (English)')
                    ->schema([
                        Forms\Components\Toggle::make('content_en.publish_approved')
                            ->label('Publish Approved (EN)')
                            ->default(false),

                        Forms\Components\Textarea::make('content_en.intro')
                            ->label('Intro (English)')
                            ->rows(2)
                            ->columnSpanFull(),

                        Forms\Components\Repeater::make('content_en.optional_purposes')
                            ->label('Optional Purposes')
                            ->schema([
                                Forms\Components\TextInput::make('id')->label('ID')->required(),
                                Forms\Components\TextInput::make('input')->label('Input Key')->required(),
                                Forms\Components\TextInput::make('en')->label('Name (EN)')->required(),
                                Forms\Components\TextInput::make('ar')->label('Name (AR)')->required(),
                                Forms\Components\Toggle::make('default')->label('Default On')->default(false),
                            ])
                            ->columns(3)
                            ->defaultItems(0)
                            ->collapsible(),

                        Forms\Components\Repeater::make('content_en.sections')
                            ->label('Cookie Policy Sections')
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
            'index' => Pages\ListCookiePolicies::route('/'),
            'create' => Pages\CreateCookiePolicy::route('/create'),
            'edit' => Pages\EditCookiePolicy::route('/{record}/edit'),
        ];
    }
}

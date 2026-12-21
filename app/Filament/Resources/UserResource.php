<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Schemas\Components;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-s-users';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return app()->getLocale() === 'en' ? 'Users & Permissions' : 'إدارة المستخدمين والصلاحيات';
    }

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Users & Customers' : 'المستخدمون والعملاء';
    }

    public static function getPluralModelLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Users & Customers' : 'المستخدمون والعملاء';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'en' ? 'User' : 'مستخدم';
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Components\Section::make('👤 بيانات الملف الشخصي والحساب')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('الاسم بالكامل (عربي / افتراضي)')
                            ->required(),

                        Forms\Components\TextInput::make('name_en')
                            ->label('Full Name (English)')
                            ->nullable(),

                        Forms\Components\TextInput::make('email')
                            ->label('البريد الإلكتروني')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true),

                        Forms\Components\TextInput::make('phone')
                            ->label('رقم الهاتف')
                            ->unique(ignoreRecord: true)
                            ->validationMessages([
                                'unique' => 'رقم الهاتف موجود بالفعل',
                            ]),

                        Forms\Components\DatePicker::make('birth_date')
                            ->label('تاريخ الميلاد'),

                        Forms\Components\TextInput::make('city')
                            ->label('المدينة (عربي)')
                            ->nullable(),

                        Forms\Components\TextInput::make('city_en')
                            ->label('City (English)')
                            ->nullable(),

                        Forms\Components\Select::make('skin_type_id')
                            ->label('نوع البشرة (Skin Type)')
                            ->relationship('skin_type', 'name_ar')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Forms\Components\TextInput::make('quote')
                            ->label('نبذة العميل (Customer Quote / Bio)')
                            ->nullable(),

                        Forms\Components\FileUpload::make('image')
                            ->label('الصورة الشخصية')
                            ->image()
                            ->directory('users')
                            ->nullable(),
                    ])->columns(2),

                Components\Section::make('🔐 الصلاحيات والأدوار والنظام')
                    ->schema([
                        Forms\Components\Select::make('type')
                            ->label('نوع الحساب / الصلاحية')
                            ->options([
                                'admin'       => 'مدير النظام (Admin)',
                                'user'        => 'عميل (Customer)',
                                'blog_author' => 'كاتب مقالات (Blog Author)',
                            ])
                            ->default('user')
                            ->required(),

                        Forms\Components\Select::make('status')
                            ->label('حالة الحساب')
                            ->options([
                                'active'   => 'نشط (Active)',
                                'inactive' => 'غير نشط (Inactive)',
                                'blocked'  => 'محظور (Blocked)',
                            ])
                            ->default('active')
                            ->required(),

                        Forms\Components\Select::make('roles')
                            ->label('أدوار المستخدم (Roles)')
                            ->multiple()
                            ->relationship('roles', 'name')
                            ->preload()
                            ->searchable(),

                        Forms\Components\TextInput::make('password')
                            ->label('كلمة السر')
                            ->password()
                            ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                            ->dehydrated(fn ($state) => filled($state))
                            ->required(fn (string $context): bool => $context === 'create'),
                    ])->columns(2),

                Components\Section::make('🎁 بيانات برنامج الولاء والنقاط')
                    ->schema([
                        Forms\Components\Placeholder::make('loyalty_points_balance')
                            ->label('رصيد النقاط الحالي')
                            ->content(fn ($record) => $record ? ($record->loyalty_points_balance . ' نقطة') : '0 نقطة'),

                        Forms\Components\Placeholder::make('loyalty_level')
                            ->label('المستوى الحالي في برنامج الولاء')
                            ->content(fn ($record) => $record && $record->loyalty_level ? ($record->loyalty_level->name_ar ?: $record->loyalty_level->name_en) : 'لا يوجد مستوى'),
                    ])->columns(2)->visible(fn ($record) => $record !== null),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('الصورة')
                    ->state(fn ($record) => $record->image_path)
                    ->circular(),

                Tables\Columns\TextColumn::make('name')
                    ->label('الاسم')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('email')
                    ->label('البريد الإلكتروني')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('phone')
                    ->label('رقم الهاتف')
                    ->searchable(),

                Tables\Columns\TextColumn::make('city')
                    ->label('المدينة')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('skin_type.name_ar')
                    ->label('نوع البشرة')
                    ->badge()
                    ->color('info')
                    ->sortable(),

                Tables\Columns\TextColumn::make('loyalty_points_balance')
                    ->label('نقاط الولاء')
                    ->badge()
                    ->color('warning')
                    ->icon('heroicon-s-star')
                    ->sortable(false),

                Tables\Columns\TextColumn::make('type')
                    ->label('النوع')
                    ->badge()
                    ->colors([
                        'danger' => 'admin',
                        'primary' => 'user',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'admin' => 'مدير',
                        'user' => 'عميل',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->colors([
                        'success' => 'active',
                        'warning' => 'inactive',
                        'danger'  => 'blocked',
                    ])
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'active'   => 'نشط',
                        'inactive' => 'غير نشط',
                        'blocked'  => 'محظور',
                        default    => $state ?? '—',
                    }),

                Tables\Columns\TextColumn::make('roles.name')
                    ->label('الأدوار')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ التسجيل')
                    ->dateTime('Y-m-d')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('نوع الحساب')
                    ->options([
                        'admin' => 'مدير',
                        'user' => 'عميل',
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->label('حالة الحساب')
                    ->options([
                        'active'   => 'نشط',
                        'inactive' => 'غير نشط',
                        'blocked'  => 'محظور',
                    ]),

                Tables\Filters\SelectFilter::make('skin_type_id')
                    ->label('نوع البشرة')
                    ->relationship('skin_type', 'name_ar'),
            ])
            ->actions([
                Actions\ViewAction::make(),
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
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'view' => Pages\ViewUser::route('/{record}'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Schemas\Components;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-s-shopping-cart';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return app()->getLocale() === 'en' ? 'Sales & Orders' : 'إدارة المبيعات والطلبات';
    }

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Orders' : 'الطلبات والمبيعات';
    }

    public static function getPluralModelLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Orders' : 'الطلبات';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Order' : 'طلب';
    }

    public static function getNavigationBadge(): ?string
    {
        $pendingCount = static::getModel()::whereIn('order_status', ['pending', 'processing'])->count();
        return $pendingCount > 0 ? (string) $pendingCount : (string) static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        $pendingCount = static::getModel()::whereIn('order_status', ['pending', 'processing'])->count();
        return $pendingCount > 0 ? 'warning' : 'primary';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Components\Tabs::make('تفاصيل الطلب')
                    ->tabs([
                        Components\Tabs\Tab::make('البيانات الأساسية والعميل')
                            ->schema([
                                Forms\Components\TextInput::make('order_number')
                                    ->label('رقم الطلب')
                                    ->disabled(),

                                Forms\Components\TextInput::make('created_at')
                                    ->label('تاريخ إنشاء الطلب')
                                    ->formatStateUsing(fn ($record) => $record?->created_at?->format('Y-m-d H:i') ?? '—')
                                    ->disabled(),

                                Forms\Components\Select::make('order_status')
                                    ->label('حالة الطلب')
                                    ->options([
                                        'pending'   => 'قيد الانتظار',
                                        'accepted'  => 'مقبول',
                                        'delivered' => 'تم التسليم',
                                        'cancelled' => 'ملغي',
                                    ])
                                    ->required(),

                                Forms\Components\Select::make('payment_status')
                                    ->label('حالة الدفع')
                                    ->options([
                                        'pending'  => 'معلق',
                                        'paid'     => 'مدفوع',
                                        'failed'   => 'فشل الدفع',
                                        'refunded' => 'مسترجع',
                                    ])
                                    ->required(),

                                Forms\Components\TextInput::make('user_name')
                                    ->label('اسم صاحب الطلب')
                                    ->disabled(),

                                Forms\Components\TextInput::make('user_email')
                                    ->label('البريد الإلكتروني للتواصل')
                                    ->email(),

                                Forms\Components\TextInput::make('user_phone')
                                    ->label('رقم الهاتف للتواصل'),

                                Forms\Components\TextInput::make('payment_method')
                                    ->label('طريقة الدفع'),
                            ])
                            ->columns(2),

                        Components\Tabs\Tab::make('المنتجات المطلوبة والكميات (Order Items)')
                            ->badge(fn ($record) => $record?->items?->count())
                            ->schema([
                                Forms\Components\Repeater::make('items')
                                    ->label('عناصر الطلب')
                                    ->relationship('items')
                                    ->schema([
                                        Forms\Components\Placeholder::make('product_image')
                                            ->label('صورة المنتج')
                                            ->content(function ($record, $get) {
                                                $img = $record?->product_image ?? $record?->product?->image_path;
                                                $productId = $record?->product_id ?? $get('product_id');

                                                if (!$img && $productId) {
                                                    $img = \App\Models\Product::find($productId)?->image_path;
                                                }

                                                if (!$img && ($productName = $record?->product_name ?? $get('product_name'))) {
                                                    $img = \App\Models\Product::where('name_ar', $productName)
                                                        ->orWhere('name_en', $productName)
                                                        ->first()?->image_path;
                                                }

                                                if (!$img) {
                                                    return new \Illuminate\Support\HtmlString('
                                                        <div style="width: 56px; height: 56px; background: #faf5f8; border: 1.5px dashed #c08497; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 10px; color: #93254e; text-align: center; font-weight: 600;">
                                                            بدون صورة
                                                        </div>
                                                    ');
                                                }

                                                $productUrl = $productId ? url('/admin/products/' . $productId) : '#';

                                                return new \Illuminate\Support\HtmlString('
                                                    <a href="' . e($productUrl) . '" target="_blank" title="عرض صفحة المنتج" style="display: inline-block; text-decoration: none;">
                                                        <img src="' . e($img) . '" 
                                                             alt="' . e($record?->product_name ?? 'Product') . '" 
                                                             style="width: 56px; height: 56px; object-fit: cover; border-radius: 10px; border: 2px solid rgba(147, 37, 78, 0.25); box-shadow: 0 2px 6px rgba(0,0,0,0.08); display: block;" 
                                                             onerror="this.onerror=null; this.src=\'/images/default-product.png\';" />
                                                    </a>
                                                ');
                                            })
                                            ->columnSpan(1),

                                        Forms\Components\TextInput::make('product_name')
                                            ->label('اسم المنتج')
                                            ->disabled()
                                            ->columnSpan(2),

                                        Forms\Components\TextInput::make('quantity')
                                            ->label('الكمية')
                                            ->disabled()
                                            ->columnSpan(1),

                                        Forms\Components\TextInput::make('unit_price')
                                            ->label('سعر القطعة')
                                            ->prefix('OMR')
                                            ->disabled()
                                            ->columnSpan(1),

                                        Forms\Components\TextInput::make('total_price')
                                            ->label('الإجمالي')
                                            ->prefix('OMR')
                                            ->disabled()
                                            ->columnSpan(1),
                                    ])
                                    ->columns(6)
                                    ->addable(false)
                                    ->deletable(false)
                                    ->reorderable(false)
                                    ->columnSpanFull(),
                            ]),

                        Components\Tabs\Tab::make('بيانات التوصيل والعنوان التفصيلي')
                            ->schema([
                                Forms\Components\TextInput::make('recipient_name')
                                    ->label('اسم المستلم')
                                    ->default(fn ($record) => $record?->shipping_address['user_name'] ?? $record?->address?->user?->name ?? $record?->user_name ?? '—')
                                    ->formatStateUsing(fn ($state, $record) => $record?->shipping_address['user_name'] ?? $record?->address?->user?->name ?? $record?->user_name ?? '—')
                                    ->disabled(),

                                Forms\Components\TextInput::make('recipient_phone')
                                    ->label('هاتف المستلم')
                                    ->default(fn ($record) => $record?->shipping_address['user_phone'] ?? $record?->address?->phone ?? $record?->user_phone ?? '—')
                                    ->formatStateUsing(fn ($state, $record) => $record?->shipping_address['user_phone'] ?? $record?->address?->phone ?? $record?->user_phone ?? '—')
                                    ->disabled(),

                                Forms\Components\TextInput::make('recipient_country')
                                    ->label('الدولة')
                                    ->default(function ($record) {
                                        return $record?->shipping_address['country'] 
                                            ?? $record?->address?->country?->name_ar 
                                            ?? $record?->address?->country?->name_en 
                                            ?? 'سلطنة عمان (Oman)';
                                    })
                                    ->formatStateUsing(function ($state, $record) {
                                        return $record?->shipping_address['country'] 
                                            ?? $record?->address?->country?->name_ar 
                                            ?? $record?->address?->country?->name_en 
                                            ?? 'سلطنة عمان (Oman)';
                                    })
                                    ->disabled(),

                                Forms\Components\TextInput::make('recipient_state')
                                    ->label('المحافظة')
                                    ->default(function ($record) {
                                        return $record?->shipping_address['state'] 
                                            ?? $record?->address?->state?->name_ar 
                                            ?? $record?->address?->state?->name_en 
                                            ?? '—';
                                    })
                                    ->formatStateUsing(function ($state, $record) {
                                        return $record?->shipping_address['state'] 
                                            ?? $record?->address?->state?->name_ar 
                                            ?? $record?->address?->state?->name_en 
                                            ?? '—';
                                    })
                                    ->disabled(),

                                Forms\Components\TextInput::make('recipient_city')
                                    ->label('المدينة')
                                    ->default(function ($record) {
                                        return $record?->shipping_address['city'] 
                                            ?? $record?->address?->city?->name_ar 
                                            ?? $record?->address?->city?->name_en 
                                            ?? '—';
                                    })
                                    ->formatStateUsing(function ($state, $record) {
                                        return $record?->shipping_address['city'] 
                                            ?? $record?->address?->city?->name_ar 
                                            ?? $record?->address?->city?->name_en 
                                            ?? '—';
                                    })
                                    ->disabled(),

                                Forms\Components\TextInput::make('recipient_address')
                                    ->label('العنوان التفصيلي')
                                    ->default(function ($record) {
                                        return $record?->shipping_address['address'] ?? $record?->address?->address ?? '—';
                                    })
                                    ->formatStateUsing(function ($state, $record) {
                                        return $record?->shipping_address['address'] ?? $record?->address?->address ?? '—';
                                    })
                                    ->disabled()
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),

                        Components\Tabs\Tab::make('الملخص المالي والإجماليات')
                            ->schema([
                                Forms\Components\TextInput::make('subtotal')
                                    ->label('المجموع الفرعي')
                                    ->numeric()
                                    ->prefix('OMR'),

                                Forms\Components\TextInput::make('shipping_fee')
                                    ->label('مبلغ الشحن')
                                    ->numeric()
                                    ->prefix('OMR'),

                                Forms\Components\Toggle::make('free_shipping_locked')
                                    ->label('حماية الشحن المجاني (عند تأهّل الطلب >= 25 ر.ع)')
                                    ->helperText('يُبقي الشحن مجانيًا حتى لو انخفضت قيمة الطلب بعد نفاد منتج قبل الشحن.'),

                                Forms\Components\TextInput::make('estimated_delivery_ar')
                                    ->label('مدة التوصيل المتوقعة (عربي)')
                                    ->placeholder(fn () => Order::estimatedDeliveryLabel('ar'))
                                    ->maxLength(255),

                                Forms\Components\TextInput::make('estimated_delivery_en')
                                    ->label('مدة التوصيل المتوقعة (إنجليزي)')
                                    ->placeholder(fn () => Order::estimatedDeliveryLabel('en'))
                                    ->maxLength(255),

                                Forms\Components\Select::make('stockout_resolution')
                                    ->label('معالجة نفاد منتج قبل الشحن')
                                    ->options([
                                        'ship_available_refund_missing'            => 'شحن المتاح ورد قيمة الناقص',
                                        'customer_approved_replacement'            => 'بديل بموافقة العميل',
                                        'cancel_entire_order_and_refund_full_amount' => 'إلغاء كامل الطلب ورد المبلغ',
                                    ])
                                    ->nullable(),

                                Forms\Components\TextInput::make('terms_version')
                                    ->label('إصدار الشروط الموافق عليه')
                                    ->disabled(),

                                Forms\Components\TextInput::make('coupon_code')
                                    ->label('كود الكوبون المستخدم')
                                    ->disabled(),

                                Forms\Components\TextInput::make('discount_amount')
                                    ->label('خصم الكوبون')
                                    ->numeric()
                                    ->prefix('OMR'),

                                Forms\Components\TextInput::make('total')
                                    ->label('الإجمالي النهائي')
                                    ->numeric()
                                    ->prefix('OMR')
                                    ->required()
                                    ->columnSpanFull(),

                                Forms\Components\Textarea::make('notes')
                                    ->label('ملاحظات الطلب')
                                    ->rows(3)
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        $exportHeaders = ['رقم الطلب', 'اسم العميل', 'البريد الإلكتروني', 'رقم الهاتف', 'حالة الطلب', 'حالة الدفع', 'الإجمالي', 'تاريخ الطلب'];
        $exportRowCallback = fn ($record) => [
            $record->order_number ?? $record->id,
            $record->user_name ?: ($record->user?->name ?: 'عميل'),
            $record->user_email ?: ($record->user?->email ?: ''),
            $record->user_phone ?: ($record->user?->phone ?: ''),
            $record->order_status,
            $record->payment_status,
            $record->total,
            $record->created_at?->format('Y-m-d H:i') ?? '',
        ];

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order_number')
                    ->label('رقم الطلب')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('العميل')
                    ->searchable()
                    ->default(fn ($record) => $record->user_name ?? 'زائر'),

                Tables\Columns\TextColumn::make('user_phone')
                    ->label('الهاتف')
                    ->searchable(),

                Tables\Columns\TextColumn::make('order_status')
                    ->label('حالة الطلب')
                    ->badge()
                    ->colors([
                        'warning' => 'pending',
                        'info'    => 'accepted',
                        'success' => 'delivered',
                        'danger'  => 'cancelled',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending'   => 'قيد الانتظار',
                        'accepted'  => 'مقبول',
                        'delivered' => 'تم التسليم',
                        'cancelled' => 'ملغي',
                        default     => $state,
                    }),

                Tables\Columns\TextColumn::make('payment_status')
                    ->label('حالة الدفع')
                    ->badge()
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'paid',
                        'danger' => 'failed',
                        'secondary' => 'refunded',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'معلق',
                        'paid' => 'مدفوع',
                        'failed' => 'فشل الدفع',
                        'refunded' => 'مسترجع',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('total')
                    ->label('الإجمالي')
                    ->money('OMR')
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ الطلب')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('order_status')
                    ->label('حالة الطلب')
                    ->options([
                        'pending'   => 'قيد الانتظار',
                        'accepted'  => 'مقبول',
                        'delivered' => 'تم التسليم',
                        'cancelled' => 'ملغي',
                    ]),

                Tables\Filters\SelectFilter::make('payment_status')
                    ->label('حالة الدفع')
                    ->options([
                        'pending' => 'معلق',
                        'paid' => 'مدفوع',
                        'failed' => 'فشل الدفع',
                        'refunded' => 'مسترجع',
                    ]),
            ])
            ->headerActions([
                \App\Helpers\FilamentExportHelper::makeExportHeaderAction(
                    'orders',
                    $exportHeaders,
                    $exportRowCallback,
                    \App\Models\Order::class
                ),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                    \App\Helpers\FilamentExportHelper::makeExportBulkAction(
                        'selected_orders',
                        $exportHeaders,
                        $exportRowCallback
                    ),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'view' => Pages\ViewOrder::route('/{record}'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}

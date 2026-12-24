<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Filament\Resources\ProductResource\Schemas\ProductCoreTabs;
use App\Filament\Resources\ProductResource\Schemas\ProductPdpTab;
use App\Filament\Resources\ProductResource\Schemas\ProductQuizAndSeoTabs;
use App\Filament\Resources\ProductResource\Schemas\ProductTableSchema;
use App\Models\Product;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Components;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-s-shopping-bag';

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): ?string
    {
        return app()->getLocale() === 'en' ? 'Products & Catalog' : 'إدارة المنتجات والكتالوج';
    }

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Products' : 'المنتجات';
    }

    public static function getPluralModelLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Products' : 'المنتجات';
    }

    public static function getModelLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Product' : 'منتج';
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
        return $schema->components([
            Components\Tabs::make('تفاصيل المنتج')
                ->tabs([
                    ...ProductCoreTabs::make(),
                    ProductPdpTab::make(),
                    ...ProductQuizAndSeoTabs::make(),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return ProductTableSchema::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'view'   => Pages\ViewProduct::route('/{record}'),
            'edit'   => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}

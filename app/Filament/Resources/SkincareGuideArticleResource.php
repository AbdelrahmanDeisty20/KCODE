<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SkincareGuideArticleResource\Pages;
use App\Filament\Resources\SkincareGuideArticleResource\Schemas\SkincareGuideArticleCoreTabs;
use App\Filament\Resources\SkincareGuideArticleResource\Schemas\SkincareGuideArticleExtrasTabs;
use App\Filament\Resources\SkincareGuideArticleResource\Schemas\SkincareGuideArticleSectionsTab;
use App\Filament\Resources\SkincareGuideArticleResource\Schemas\SkincareGuideArticleTableSchema;
use App\Models\SkincareGuideArticle;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Components;
use Filament\Schemas\Schema;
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
                    ...SkincareGuideArticleCoreTabs::make(),
                    SkincareGuideArticleSectionsTab::make(),
                    ...SkincareGuideArticleExtrasTabs::make(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return SkincareGuideArticleTableSchema::configure($table);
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

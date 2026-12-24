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
class SkincareGuideArticleTableSchema
{
    /**
     * Configure the Skincare Guide Articles Filament table and filters.
     */
    public static function configure(Table $table): Table
    {
        $isEn = app()->getLocale() === 'en';

        return $table
            ->defaultSort('sort_order', 'asc')
            ->columns([
                Tables\Columns\ImageColumn::make('cover_image')
                    ->label($isEn ? 'Cover' : 'الغلاف')
                    ->disk('public')
                    ->circular(),

                Tables\Columns\TextColumn::make('guide_id')
                    ->label('ID')
                    ->badge()
                    ->color('gray')
                    ->sortable(),

                Tables\Columns\TextColumn::make('title')
                    ->label($isEn ? 'Title & Slug' : 'العنوان والمعرّف')
                    ->getStateUsing(fn (SkincareGuideArticle $record): string => $isEn
                        ? ($record->title_en ?: $record->title_ar)
                        : ($record->title_ar ?: $record->title_en))
                    ->description(fn (SkincareGuideArticle $record): string => $record->slug)
                    ->searchable(['title_ar', 'title_en', 'slug'])
                    ->limit(55)
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('topic_key')
                    ->label($isEn ? 'Topic' : 'الموضوع')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'comparisons'   => 'warning',
                        'routines'      => 'info',
                        'skin_concerns' => 'success',
                        default         => 'primary',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('home_section')
                    ->label($isEn ? 'Section' : 'القسم بالرئيسية')
                    ->badge()
                    ->color('gray')
                    ->sortable(),

                Tables\Columns\TextColumn::make('article_products_count')
                    ->counts('articleProducts')
                    ->label($isEn ? 'Products' : 'المنتجات')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('source_attribution')
                    ->label($isEn ? 'Source / Author' : 'المصدر / الكاتب')
                    ->getStateUsing(function (SkincareGuideArticle $record) use ($isEn): string {
                        if (!$record->user_id || !$record->user) {
                            return $isEn ? 'From Dashboard' : 'من الداشبورد';
                        }

                        $type = $record->user->type ?: 'user';
                        $typeLabel = match ($type) {
                            'blog_author' => $isEn ? 'Blog Author' : 'كاتب مقالات',
                            'admin'       => $isEn ? 'Admin' : 'أدمن الداشبورد',
                            'user'        => $isEn ? 'User' : 'مستخدم',
                            default       => $type,
                        };

                        return "{$record->user->name} ({$typeLabel})";
                    })
                    ->badge()
                    ->color(fn (SkincareGuideArticle $record): string => $record->user_id ? 'success' : 'info'),

                Tables\Columns\ToggleColumn::make('is_featured')
                    ->label($isEn ? 'Featured' : 'مميز'),

                Tables\Columns\ToggleColumn::make('is_active')
                    ->label($isEn ? 'Active' : 'مُفعل'),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label($isEn ? 'Order' : 'الترتيب')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('topic_key')
                    ->label($isEn ? 'Topic' : 'الموضوع')
                    ->options([
                        'routines'      => 'Routines / الروتين',
                        'ingredients'   => 'Ingredients / المكوّنات',
                        'skin_concerns' => 'Skin concerns / احتياجات البشرة',
                        'comparisons'   => 'Comparisons / مقارنات',
                    ]),
                Tables\Filters\SelectFilter::make('home_section')
                    ->label($isEn ? 'Home Section' : 'القسم')
                    ->options([
                        'featured'      => 'Featured',
                        'highlights'    => 'Highlights',
                        'labels'        => 'Read the Label',
                        'daily_routine' => 'Daily Routine',
                        'none'          => 'None',
                    ]),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label($isEn ? 'Active' : 'مُفعل'),
                Tables\Filters\TernaryFilter::make('user_id')
                    ->label($isEn ? 'Created By' : 'المصدر / الكاتب')
                    ->placeholder($isEn ? 'All' : 'الكل')
                    ->trueLabel($isEn ? 'Assigned User' : 'مربوط بمستخدم')
                    ->falseLabel($isEn ? 'From Dashboard' : 'من الداشبورد')
                    ->nullable(),
            ])
            ->actions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
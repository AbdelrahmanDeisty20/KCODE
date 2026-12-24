<?php

namespace App\Filament\Resources\ProductResource\Schemas;

use App\Models\Product;
use Filament\Actions;
use Filament\Forms;
use Filament\Schemas\Components;
use Filament\Tables;
use Filament\Tables\Table;
class ProductTableSchema
{
    /**
     * Configure the Products Filament listing table, filters, and import/export actions.
     */
    public static function configure(Table $table): Table
    {
        $isEn = app()->getLocale() === 'en';

        $exportHeaders = $isEn ? [
            'SKU', 'Name (AR)', 'Name (EN)', 'Category', 'Brand', 'Price', 'Stock', 'Status'
        ] : [
            'رمز SKU', 'الاسم بالعربية', 'الاسم بالإنجليزية', 'القسم', 'العلامة التجارية', 'السعر', 'المخزون', 'الحالة'
        ];

        $exportRowCallback = fn ($record) => [
            $record->sku,
            $record->name_ar,
            $record->name_en,
            $record->category?->name_ar ?? '',
            $record->brand?->name_ar ?? '',
            $record->price,
            $record->stock,
            $record->status,
        ];

        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label($isEn ? 'Main Image' : 'الصورة الرئيسية')
                    ->square()
                    ->size(50),

                Tables\Columns\ImageColumn::make('images.images')
                    ->label($isEn ? 'Sub Images' : 'الصور الفرعية')
                    ->circular()
                    ->stacked()
                    ->limit(4),

                Tables\Columns\TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->label($isEn ? 'Product Name' : 'اسم المنتج')
                    ->getStateUsing(fn ($record) => $isEn ? ($record->name_en ?: $record->name_ar) : ($record->name_ar ?: $record->name_en))
                    ->searchable(query: function ($query, string $search) {
                        $query->where(function ($q) use ($search) {
                            $q->where('name_ar', 'LIKE', "%{$search}%")
                              ->orWhere('name_en', 'LIKE', "%{$search}%")
                              ->orWhere('sku', 'LIKE', "%{$search}%");
                        });
                    })
                    ->sortable(),

                \App\Helpers\FilamentImageHelper::makeImageFilenameColumn('image', 'اسم ملف الصورة', 'Image Filename'),

                Tables\Columns\TextColumn::make('category')
                    ->label($isEn ? 'Category' : 'القسم')
                    ->getStateUsing(fn ($record) => $isEn ? ($record->category?->name_en ?: $record->category?->name_ar) : ($record->category?->name_ar ?: $record->category?->name_en))
                    ->sortable(),

                Tables\Columns\TextColumn::make('brand')
                    ->label($isEn ? 'Brand' : 'العلامة التجارية')
                    ->getStateUsing(fn ($record) => $isEn ? ($record->brand?->name_en ?: $record->brand?->name_ar) : ($record->brand?->name_ar ?: $record->brand?->name_en))
                    ->sortable(),

                Tables\Columns\TextColumn::make('price')
                    ->label($isEn ? 'Price' : 'السعر')
                    ->money('OMR')
                    ->sortable(),

                Tables\Columns\TextColumn::make('stock')
                    ->label($isEn ? 'Stock' : 'المخزون')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_best_seller')
                    ->label($isEn ? 'Best Seller' : 'الأكثر مبيعاً')
                    ->boolean(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label($isEn ? 'Created At' : 'تاريخ الإضافة')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category_id')
                    ->label($isEn ? 'Category' : 'القسم')
                    ->relationship('category', $isEn ? 'name_en' : 'name_ar'),

                Tables\Filters\TernaryFilter::make('is_best_seller')
                    ->label('الأكثر مبيعاً'),
            ])
            ->actions([
                \App\Helpers\FilamentImageHelper::makeUpdateImageAction('products', 'image'),
                \App\Helpers\FilamentImageHelper::makeRemoveBackgroundAction('image'),
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->headerActions([
                \App\Helpers\FilamentImageHelper::makeBulkRemoveBackgroundHeaderAction(Product::class, 'image'),
                \App\Helpers\FilamentImageHelper::makeBulkUploadHeaderAction('products', Product::class),
                \App\Helpers\FilamentExportHelper::makeImportHeaderAction(
                    'products',
                    function (array $row) {
                        $catName = $row['category_name'] ?? ($row['category'] ?? '');
                        $category = $catName ? \App\Models\Category::firstOrCreate(['name_ar' => $catName], ['name_en' => $catName]) : null;
                        
                        $brandName = $row['brand_name'] ?? ($row['brand'] ?? '');
                        $brand = $brandName ? \App\Models\Brand::firstOrCreate(['name_ar' => $brandName], ['name_en' => $brandName]) : null;

                        $updateData = array_filter([
                            'name_ar'               => $row['name_ar'] ?? ($row['name'] ?? null),
                            'name_en'               => $row['name_en'] ?? null,
                            'price'                 => isset($row['price']) && $row['price'] !== '' ? (float) $row['price'] : null,
                            'stock'                 => isset($row['stock']) && $row['stock'] !== '' ? (int) $row['stock'] : null,
                            'image'                 => $row['image'] ?? null,
                            'category_id'           => $category?->id,
                            'brand_id'              => $brand?->id,
                            'description_ar'        => $row['description_ar'] ?? null,
                            'description_en'        => $row['description_en'] ?? null,
                            'short_name_ar'         => $row['short_name_ar'] ?? null,
                            'short_name_en'         => $row['short_name_en'] ?? null,
                            'ingredients_ar'        => $row['ingredients_ar'] ?? null,
                            'ingredients_en'        => $row['ingredients_en'] ?? null,
                            'how_to_use_ar'         => $row['how_to_use_ar'] ?? null,
                            'how_to_use_en'         => $row['how_to_use_en'] ?? null,
                            'brief_insight_ar'      => $row['brief_insight_ar'] ?? null,
                            'brief_insight_en'      => $row['brief_insight_en'] ?? null,
                            'country_of_origin_ar'  => $row['country_of_origin_ar'] ?? null,
                            'country_of_origin_en'  => $row['country_of_origin_en'] ?? null,
                            'role_ar'               => $row['role_ar'] ?? null,
                            'role_en'               => $row['role_en'] ?? null,
                            'usage_frequency_ar'    => $row['usage_frequency_ar'] ?? null,
                            'usage_frequency_en'    => $row['usage_frequency_en'] ?? null,
                            'limitations_notes_ar'  => $row['limitations_notes_ar'] ?? null,
                            'limitations_notes_en'  => $row['limitations_notes_en'] ?? null,
                            'routine_step_title_ar' => $row['routine_step_title_ar'] ?? null,
                            'routine_step_title_en' => $row['routine_step_title_en'] ?? null,
                            'final_url_slug'        => $row['final_url_slug'] ?? null,
                            'seo_meta_title_ar'     => $row['seo_meta_title_ar'] ?? null,
                            'seo_meta_title_en'     => $row['seo_meta_title_en'] ?? null,
                            'og_title_ar'           => $row['og_title_ar'] ?? null,
                            'og_title_en'           => $row['og_title_en'] ?? null,
                            'meta_description_ar'   => $row['meta_description_ar'] ?? null,
                            'meta_description_en'   => $row['meta_description_en'] ?? null,
                            'primary_keyword_ar'    => $row['primary_keyword_ar'] ?? null,
                            'secondary_keywords_ar' => $row['secondary_keywords_ar'] ?? null,
                            'image_alt_ar'          => $row['image_alt_ar'] ?? null,
                            'keywords'              => $row['keywords'] ?? null,
                        ], fn($val) => !is_null($val));

                        if (!isset($updateData['name_ar']) || empty($updateData['name_ar'])) {
                            $updateData['name_ar'] = 'منتج جديد';
                        }
                        if (!isset($updateData['name_en']) || empty($updateData['name_en'])) {
                            $updateData['name_en'] = $updateData['name_ar'];
                        }
                        if (!isset($updateData['price'])) {
                            $updateData['price'] = 0;
                        }

                        \App\Models\Product::updateOrCreate(
                            ['sku' => !empty($row['sku']) ? $row['sku'] : ('SKU-' . uniqid())],
                            $updateData
                        );
                    }
                ),
                \App\Helpers\FilamentExportHelper::makeExportHeaderAction(
                    'products',
                    $exportHeaders,
                    $exportRowCallback,
                    \App\Models\Product::class
                ),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                    \App\Helpers\FilamentImageHelper::makeRemoveBackgroundBulkAction('image'),
                    \App\Helpers\FilamentExportHelper::makeExportBulkAction(
                        'selected_products',
                        $exportHeaders,
                        $exportRowCallback
                    ),
                ]),
            ]);
    }
}
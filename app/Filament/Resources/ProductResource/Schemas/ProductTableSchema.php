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
                    fn (array $row) => self::importProductRow($row)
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

    /**
     * Create or partially update a product row imported from CSV/XLSX without overwriting omitted columns.
     */
    public static function importProductRow(array $row): Product
    {
        $sku = trim((string) ($row['sku'] ?? ''));
        $existing = $sku !== '' ? Product::where('sku', $sku)->first() : null;

        $catName = trim((string) ($row['category_name'] ?? ($row['category'] ?? '')));
        $category = null;
        if ($catName !== '') {
            $category = \App\Models\Category::where('name_ar', $catName)
                ->orWhere('name_en', $catName)
                ->first()
                ?? \App\Models\Category::create(['name_ar' => $catName, 'name_en' => $catName]);
        }

        $brandName = trim((string) ($row['brand_name'] ?? ($row['brand'] ?? '')));
        $brand = null;
        if ($brandName !== '') {
            $brand = \App\Models\Brand::where('name_ar', $brandName)
                ->orWhere('name_en', $brandName)
                ->first()
                ?? \App\Models\Brand::create(['name_ar' => $brandName, 'name_en' => $brandName]);
        }

        $subCategory = null;
        $subCatName = trim((string) ($row['sub_category_name'] ?? ($row['sub_category'] ?? '')));
        if ($subCatName !== '') {
            $parentCatId = $category?->id ?? $existing?->category_id;
            if (!$parentCatId) {
                $fallbackCat = \App\Models\Category::firstOrCreate(['name_en' => 'Skincare'], ['name_ar' => 'العناية بالبشرة']);
                $parentCatId = $fallbackCat->id;
                $category = $fallbackCat;
            }
            $subCategory = \App\Models\SubCategory::where('category_id', $parentCatId)
                ->where(fn ($q) => $q->where('name_ar', $subCatName)->orWhere('name_en', $subCatName))
                ->first()
                ?? \App\Models\SubCategory::create([
                    'category_id' => $parentCatId,
                    'name_ar'     => $subCatName,
                    'name_en'     => $subCatName,
                ]);
        }

        $sensitiveRaw = $row['sensitive_eligible'] ?? null;
        $sensitiveVal = null;
        if ($sensitiveRaw !== null && $sensitiveRaw !== '') {
            $norm = mb_strtolower(trim((string) $sensitiveRaw));
            $sensitiveVal = in_array($norm, ['1', 'true', 'yes', 'نعم'], true);
        }

        $statusRaw = isset($row['status']) && trim((string) $row['status']) !== ''
            ? strtolower(trim((string) $row['status']))
            : null;

        $updateData = array_filter([
            'name_ar'               => $row['name_ar'] ?? ($row['name'] ?? null),
            'name_en'               => $row['name_en'] ?? null,
            'price'                 => isset($row['price']) && $row['price'] !== '' ? (float) $row['price'] : null,
            'stock'                 => isset($row['stock']) && $row['stock'] !== '' ? (int) $row['stock'] : null,
            'size'                  => isset($row['size']) && $row['size'] !== '' ? trim((string) $row['size']) : null,
            'image'                 => $row['image'] ?? null,
            'category_id'           => $category?->id,
            'sub_category_id'       => $subCategory?->id,
            'brand_id'              => $brand?->id,
            'sensitive_eligible'    => $sensitiveVal,
            'status'                => in_array($statusRaw, ['active', 'inactive'], true) ? $statusRaw : null,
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
        ], static fn ($val): bool => $val !== null && $val !== '');

        if ($existing) {
            if ($updateData !== []) {
                $existing->update($updateData);
            }

            return $existing->fresh();
        }

        // Creating a brand-new product: safely populate required non-null columns
        $nameAr = $updateData['name_ar'] ?? ($updateData['name_en'] ?? 'منتج جديد');
        $nameEn = $updateData['name_en'] ?? $nameAr;

        if (empty($updateData['category_id'])) {
            $defaultCategory = \App\Models\Category::firstOrCreate(
                ['name_en' => 'Skincare'],
                ['name_ar' => 'العناية بالبشرة']
            );
            $updateData['category_id'] = $defaultCategory->id;
        }

        if (empty($updateData['brand_id'])) {
            $defaultBrand = \App\Models\Brand::firstOrCreate(
                ['name_en' => 'KCODE'],
                ['name_ar' => 'KCODE']
            );
            $updateData['brand_id'] = $defaultBrand->id;
        }

        $createPayload = array_merge([
            'sku'            => $sku !== '' ? $sku : ('SKU-' . strtoupper(substr(md5(uniqid('', true)), 0, 8))),
            'name_ar'        => $nameAr,
            'name_en'        => $nameEn,
            'short_name_ar'  => $updateData['short_name_ar'] ?? $nameAr,
            'short_name_en'  => $updateData['short_name_en'] ?? $nameEn,
            'description_ar' => $updateData['description_ar'] ?? $nameAr,
            'description_en' => $updateData['description_en'] ?? $nameEn,
            'ingredients_ar' => $updateData['ingredients_ar'] ?? 'غير محدد',
            'ingredients_en' => $updateData['ingredients_en'] ?? 'Not specified',
            'how_to_use_ar'  => $updateData['how_to_use_ar'] ?? 'يُستخدم حسب التعليمات.',
            'how_to_use_en'  => $updateData['how_to_use_en'] ?? 'Use as directed.',
            'price'          => $updateData['price'] ?? 0,
            'stock'          => $updateData['stock'] ?? 0,
            'status'         => $updateData['status'] ?? 'active',
        ], $updateData);

        return Product::create($createPayload);
    }
}
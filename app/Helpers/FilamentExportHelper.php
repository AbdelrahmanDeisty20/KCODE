<?php

namespace App\Helpers;

use Filament\Actions\BulkAction;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FilamentExportHelper
{
    /**
     * Define known field schemas per resource for database fields mapping.
     */
    public static function getResourceFields(string $resourceName): array
    {
        return match ($resourceName) {
            'products' => [
                'sku'                   => ['label_ar' => 'رمز المنتج (SKU)', 'label_en' => 'Product SKU', 'required' => false, 'aliases' => ['sku', 'كود', 'الرمز', 'code', 'barcode', 'رمز_المنتج']],
                'name_ar'               => ['label_ar' => 'الاسم بالعربي', 'label_en' => 'Arabic Name', 'required' => true, 'aliases' => ['name_ar', 'namear', 'arabic_name', 'الاسم_بالعربي', 'الاسم', 'اسم_المنتج', 'name']],
                'name_en'               => ['label_ar' => 'الاسم بالإنجليزي', 'label_en' => 'English Name', 'required' => false, 'aliases' => ['name_en', 'nameen', 'english_name', 'الاسم_بالإنجليزي', 'title_en']],
                'price'                 => ['label_ar' => 'السعر (OMR)', 'label_en' => 'Price (OMR)', 'required' => true, 'aliases' => ['price', 'السعر', 'سعر', 'cost', 'unit_price', 'amount']],
                'stock'                 => ['label_ar' => 'المخزون / الكمية', 'label_en' => 'Stock Quantity', 'required' => false, 'aliases' => ['stock', 'qty', 'quantity', 'المخزون', 'الكمية', 'count']],
                'size'                  => ['label_ar' => 'الحجم / السعة (مثل 50ml)', 'label_en' => 'Size / Volume (e.g. 50ml)', 'required' => false, 'aliases' => ['size', 'الحجم', 'السعة', 'المقاس', 'volume']],
                'image'                 => ['label_ar' => 'رابط/مسار الصورة الرئيسية', 'label_en' => 'Main Image URL/Path', 'required' => false, 'aliases' => ['image', 'img', 'picture', 'photo', 'الصورة', 'رابط_الصورة', 'image_url']],
                'category_name'         => ['label_ar' => 'القسم الرئيسي', 'label_en' => 'Category Name', 'required' => false, 'aliases' => ['category_name', 'category', 'cat', 'القسم', 'التصنيف', 'قسم', 'القسم_الرئيسي']],
                'sub_category_name'     => ['label_ar' => 'القسم الفرعي', 'label_en' => 'Sub-Category Name', 'required' => false, 'aliases' => ['sub_category_name', 'sub_category', 'subcategory', 'القسم_الفرعي', 'التصنيف_الفرعي']],
                'brand_name'            => ['label_ar' => 'اسم الماركة / البراند', 'label_en' => 'Brand Name', 'required' => false, 'aliases' => ['brand_name', 'brand', 'الماركة', 'البراند', 'العلامة_التجارية']],
                'sensitive_eligible'    => ['label_ar' => 'مناسب للبشرة الحساسة (1 أو 0)', 'label_en' => 'Sensitive Skin Suitable (1 or 0)', 'required' => false, 'aliases' => ['sensitive_eligible', 'sensitive', 'مناسب_للحساسة', 'حساس']],
                'status'                => ['label_ar' => 'الحالة (active / inactive)', 'label_en' => 'Status (active / inactive)', 'required' => false, 'aliases' => ['status', 'الحالة', 'state']],
                'description_ar'        => ['label_ar' => 'الوصف بالعربي', 'label_en' => 'Arabic Description', 'required' => false, 'aliases' => ['description_ar', 'description', 'desc', 'الوصف', 'تفاصيل', 'الوصف_بالعربي']],
                'description_en'        => ['label_ar' => 'الوصف بالإنجليزي', 'label_en' => 'English Description', 'required' => false, 'aliases' => ['description_en', 'desc_en', 'الوصف_بالإنجليزي']],
                'short_name_ar'         => ['label_ar' => 'الاسم القصير بالعربي', 'label_en' => 'Short Name (AR)', 'required' => false, 'aliases' => ['short_name_ar', 'short_name', 'الاسم_القصير']],
                'short_name_en'         => ['label_ar' => 'الاسم القصير بالإنجليزي', 'label_en' => 'Short Name (EN)', 'required' => false, 'aliases' => ['short_name_en']],
                'ingredients_ar'        => ['label_ar' => 'المكونات بالعربي', 'label_en' => 'Ingredients (AR)', 'required' => false, 'aliases' => ['ingredients_ar', 'ingredients', 'المكونات', 'المكونات_بالعربي']],
                'ingredients_en'        => ['label_ar' => 'المكونات بالإنجليزي', 'label_en' => 'Ingredients (EN)', 'required' => false, 'aliases' => ['ingredients_en', 'المكونات_بالإنجليزي']],
                'how_to_use_ar'         => ['label_ar' => 'طريقة الاستخدام بالعربي', 'label_en' => 'How to Use (AR)', 'required' => false, 'aliases' => ['how_to_use_ar', 'how_to_use', 'طريقة_الاستخدام']],
                'how_to_use_en'         => ['label_ar' => 'طريقة الاستخدام بالإنجليزي', 'label_en' => 'How to Use (EN)', 'required' => false, 'aliases' => ['how_to_use_en']],
                'brief_insight_ar'      => ['label_ar' => 'ملخص المنتج (عربي)', 'label_en' => 'Brief Insight (AR)', 'required' => false, 'aliases' => ['brief_insight_ar', 'brief', 'الملخص']],
                'brief_insight_en'      => ['label_ar' => 'ملخص المنتج (إنجليزي)', 'label_en' => 'Brief Insight (EN)', 'required' => false, 'aliases' => ['brief_insight_en']],
                'country_of_origin_ar'  => ['label_ar' => 'بلد المنشأ (عربي)', 'label_en' => 'Country of Origin (AR)', 'required' => false, 'aliases' => ['country_of_origin_ar', 'بلد_المنشأ']],
                'country_of_origin_en'  => ['label_ar' => 'بلد المنشأ (إنجليزي)', 'label_en' => 'Country of Origin (EN)', 'required' => false, 'aliases' => ['country_of_origin_en']],
                'role_ar'               => ['label_ar' => 'الدور في الروتين (عربي)', 'label_en' => 'Role (AR)', 'required' => false, 'aliases' => ['role_ar', 'الدور']],
                'role_en'               => ['label_ar' => 'الدور في الروتين (إنجليزي)', 'label_en' => 'Role (EN)', 'required' => false, 'aliases' => ['role_en']],
                'final_url_slug'        => ['label_ar' => 'رابط المنتج (SEO Slug)', 'label_en' => 'URL Slug', 'required' => false, 'aliases' => ['final_url_slug', 'slug', 'url_slug', 'الرابط']],
                'seo_meta_title_ar'     => ['label_ar' => 'عنوان Meta Title (SEO)', 'label_en' => 'Meta Title (AR)', 'required' => false, 'aliases' => ['seo_meta_title_ar', 'meta_title', 'ar_product_title_seo', 'عنوان_السيو']],
                'seo_meta_title_en'     => ['label_ar' => 'عنوان Meta Title (EN)', 'label_en' => 'Meta Title (EN)', 'required' => false, 'aliases' => ['seo_meta_title_en']],
                'meta_description_ar'   => ['label_ar' => 'وصف Meta Description بالعربي', 'label_en' => 'Meta Description (AR)', 'required' => false, 'aliases' => ['meta_description_ar', 'meta_desc_ar', 'وصف_السيو']],
                'meta_description_en'   => ['label_ar' => 'وصف Meta Description بالإنجليزي', 'label_en' => 'Meta Description (EN)', 'required' => false, 'aliases' => ['meta_description_en', 'meta_desc_en']],
                'primary_keyword_ar'    => ['label_ar' => 'الكلمة المفتاحية الرئيسية', 'label_en' => 'Primary Keyword (AR)', 'required' => false, 'aliases' => ['primary_keyword_ar', 'primary_keyword', 'الكلمة_الرئيسية']],
                'secondary_keywords_ar' => ['label_ar' => 'الكلمات المفتاحية الفرعية', 'label_en' => 'Secondary Keywords (AR)', 'required' => false, 'aliases' => ['secondary_keywords_ar', 'secondary_keywords', 'الكلمات_الفرعية']],
                'image_alt_ar'          => ['label_ar' => 'النص البديل للصورة Alt (AR)', 'label_en' => 'Image Alt (AR)', 'required' => false, 'aliases' => ['image_alt_ar', 'image_alt', 'نص_الصورة']],
                'keywords'              => ['label_ar' => 'الكلمات الدلالية (Keywords)', 'label_en' => 'Keywords', 'required' => false, 'aliases' => ['keywords', 'tags', 'الكلمات_الدلالية']],
            ],
            'categories' => [
                'name_ar' => ['label_ar' => 'الاسم بالعربي', 'label_en' => 'Arabic Name', 'required' => true, 'aliases' => ['name_ar', 'namear', 'arabic_name', 'الاسم_بالعربي', 'الاسم', 'اسم_القسم', 'name']],
                'name_en' => ['label_ar' => 'الاسم بالإنجليزي', 'label_en' => 'English Name', 'required' => false, 'aliases' => ['name_en', 'nameen', 'english_name', 'الاسم_بالإنجليزي']],
            ],
            'brands' => [
                'name_ar' => ['label_ar' => 'الاسم بالعربي', 'label_en' => 'Arabic Name', 'required' => true, 'aliases' => ['name_ar', 'namear', 'arabic_name', 'الاسم_بالعربي', 'الاسم', 'اسم_البراند', 'name']],
                'name_en' => ['label_ar' => 'الاسم بالإنجليزي', 'label_en' => 'English Name', 'required' => false, 'aliases' => ['name_en', 'nameen', 'english_name', 'الاسم_بالإنجليزي']],
            ],
            'blog_authors' => [
                'name'     => ['label_ar' => 'الاسم الكامل', 'label_en' => 'Full Name', 'required' => true, 'aliases' => ['name', 'full_name', 'الاسم', 'الاسم_الكامل', 'اسم_الكاتب']],
                'email'    => ['label_ar' => 'البريد الإلكتروني', 'label_en' => 'Email Address', 'required' => true, 'aliases' => ['email', 'mail', 'البريد', 'البريد_الإلكتروني', 'البريد_الالكتروني']],
                'phone'    => ['label_ar' => 'رقم الهاتف', 'label_en' => 'Phone Number', 'required' => false, 'aliases' => ['phone', 'mobile', 'الهاتف', 'الجوال', 'رقم_الهاتف']],
                'password' => ['label_ar' => 'كلمة المرور', 'label_en' => 'Password', 'required' => false, 'aliases' => ['password', 'pass', 'كلمة_المرور', 'الباسورد']],
            ],
            'product_reviews' => [
                'product_id' => ['label_ar' => 'معرف المنتج (Product ID)', 'label_en' => 'Product ID', 'required' => true, 'aliases' => ['product_id', 'product', 'المنتج', 'رقم_المنتج']],
                'user_id'    => ['label_ar' => 'معرف المستخدم (User ID)', 'label_en' => 'User ID', 'required' => false, 'aliases' => ['user_id', 'user', 'المستخدم', 'رقم_المستخدم']],
                'rating'     => ['label_ar' => 'التقييم (1-5)', 'label_en' => 'Rating (1-5)', 'required' => true, 'aliases' => ['rating', 'rate', 'التقييم', 'النجوم']],
                'comment'    => ['label_ar' => 'التعليق / الملاحظة', 'label_en' => 'Comment', 'required' => false, 'aliases' => ['comment', 'review', 'التعليق', 'الرأي']],
            ],
            'coupons' => [
                'code'     => ['label_ar' => 'كود الكوبون', 'label_en' => 'Coupon Code', 'required' => true, 'aliases' => ['code', 'coupon', 'الكود', 'كود_الكوبون']],
                'type'     => ['label_ar' => 'النوع (fixed/percentage)', 'label_en' => 'Type', 'required' => true, 'aliases' => ['type', 'النوع']],
                'value'    => ['label_ar' => 'القيمة', 'label_en' => 'Value', 'required' => true, 'aliases' => ['value', 'amount', 'القيمة', 'خصم']],
                'max_uses' => ['label_ar' => 'أقصى عدد للاستخدام', 'label_en' => 'Max Uses', 'required' => false, 'aliases' => ['max_uses', 'max', 'عدد_المرات']],
            ],
            default => [
                'name_ar' => ['label_ar' => 'الاسم بالعربي', 'label_en' => 'Arabic Name', 'required' => true, 'aliases' => ['name_ar', 'name', 'الاسم']],
                'name_en' => ['label_ar' => 'الاسم بالإنجليزي', 'label_en' => 'English Name', 'required' => false, 'aliases' => ['name_en', 'nameen']],
            ],
        };
    }

    /**
     * Smart auto-match algorithm to find matching Excel header for a database field.
     */
    public static function findBestMatch(string $fieldKey, array $fieldDef, array $rawHeaders): ?string
    {
        // Direct match
        foreach ($rawHeaders as $header) {
            $cleanHeader = strtolower(trim(str_replace(['_', ' '], '', $header)));
            $cleanKey = strtolower(trim(str_replace(['_', ' '], '', $fieldKey)));
            if ($cleanHeader === $cleanKey) {
                return $header;
            }
        }

        // Alias match
        $aliases = $fieldDef['aliases'] ?? [];
        foreach ($aliases as $alias) {
            $cleanAlias = strtolower(trim(str_replace(['_', ' '], '', $alias)));
            foreach ($rawHeaders as $header) {
                $cleanHeader = strtolower(trim(str_replace(['_', ' '], '', $header)));
                if ($cleanHeader === $cleanAlias) {
                    return $header;
                }
            }
        }

        // Substring match
        foreach ($rawHeaders as $header) {
            $cleanHeader = strtolower(trim($header));
            if (str_contains($cleanHeader, strtolower($fieldKey))) {
                return $header;
            }
        }

        return null;
    }

    /**
     * Extract header column names from CSV or XLSX file.
     */
    public static function extractFileHeaders(string $filePath): array
    {
        return FilamentSpreadsheetReader::extractHeaders($filePath);
    }

    /**
     * Read CSV or XLSX rows dynamically mapped to database field keys.
     */
    public static function readRowsWithMapping(string $filePath, array $mapping, array $resourceFields): array
    {
        $rawRows = FilamentSpreadsheetReader::readRawRows($filePath);
        if (count($rawRows) < 2) {
            return [];
        }

        $cleanHeaders = array_map(static function ($h): string {
            return trim(str_replace(['"', "'", "\xEF\xBB\xBF"], '', (string) $h));
        }, $rawRows[0]);

        // Build lower-case lookup map for exact/clean headers
        $headerIndexMap = [];
        foreach ($cleanHeaders as $idx => $headerName) {
            $keyClean = strtolower(trim(str_replace(['_', ' '], '', $headerName)));
            if ($keyClean !== '') {
                $headerIndexMap[$keyClean] = $idx;
            }
        }

        // Match target fields to column indices
        $finalMapping = [];
        foreach ($resourceFields as $fieldKey => $fieldDef) {
            $userSpecifiedHeader = trim($mapping[$fieldKey] ?? '');

            // 1. Try user specified header name
            if ($userSpecifiedHeader !== '') {
                $userClean = strtolower(trim(str_replace(['_', ' '], '', $userSpecifiedHeader)));
                if (isset($headerIndexMap[$userClean])) {
                    $finalMapping[$fieldKey] = $headerIndexMap[$userClean];
                    continue;
                }
            }

            // 2. Try default fieldKey name
            $defaultClean = strtolower(trim(str_replace(['_', ' '], '', $fieldKey)));
            if (isset($headerIndexMap[$defaultClean])) {
                $finalMapping[$fieldKey] = $headerIndexMap[$defaultClean];
                continue;
            }

            // 3. Try smart auto-match (aliases, Arabic terms, etc.)
            $bestMatchedHeader = self::findBestMatch($fieldKey, $fieldDef, $cleanHeaders);
            if ($bestMatchedHeader !== null) {
                $bestClean = strtolower(trim(str_replace(['_', ' '], '', $bestMatchedHeader)));
                if (isset($headerIndexMap[$bestClean])) {
                    $finalMapping[$fieldKey] = $headerIndexMap[$bestClean];
                    continue;
                }
            }

            $finalMapping[$fieldKey] = null;
        }

        $rows = [];
        foreach (array_slice($rawRows, 1) as $row) {
            $mappedRow = [];
            foreach ($finalMapping as $targetFieldKey => $colIdx) {
                if ($colIdx === null || !isset($row[$colIdx])) {
                    $mappedRow[$targetFieldKey] = null;
                    continue;
                }

                $val = $row[$colIdx];
                $mappedRow[$targetFieldKey] = is_string($val) ? trim($val) : $val;
            }

            if (array_filter($mappedRow, static fn ($v): bool => !is_null($v) && $v !== '')) {
                $rows[] = $mappedRow;
            }
        }

        return $rows;
    }

    /**
     * Reusable bulk action to export selected table records to CSV.
     */
    public static function makeExportBulkAction(string $fileName, array $headers, callable $rowCallback): BulkAction
    {
        $labelAr = 'تصدير المحددة إلى إكسيل';
        $labelEn = 'Export Selected to Excel';
        $label = app()->getLocale() == 'ar' ? $labelAr : $labelEn;

        return BulkAction::make('export_excel')
            ->label($label)
            ->icon('heroicon-o-document-arrow-down')
            ->color('success')
            ->action(function (Collection $records) use ($fileName, $headers, $rowCallback): StreamedResponse {
                $response = new StreamedResponse(function () use ($records, $headers, $rowCallback) {
                    $handle = fopen('php://output', 'w');
                    fwrite($handle, "\xEF\xBB\xBF");
                    fputcsv($handle, $headers);
                    foreach ($records as $record) {
                        $row = $rowCallback($record);
                        fputcsv($handle, $row);
                    }
                    fclose($handle);
                });

                $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
                $response->headers->set('Content-Disposition', 'attachment; filename="' . $fileName . '_' . date('Y-m-d_H-i-s') . '.csv"');
                
                return $response;
            });
    }

    /**
     * Reusable header action to export ALL table records directly to CSV.
     */
    public static function makeExportHeaderAction(string $fileName, array $headers, callable $rowCallback, string $modelClass): Action
    {
        $labelAr = 'تصدير الكل إلى إكسيل';
        $labelEn = 'Export All to Excel';
        $label = app()->getLocale() == 'ar' ? $labelAr : $labelEn;

        return Action::make('export_excel_all')
            ->label($label)
            ->icon('heroicon-o-document-arrow-down')
            ->color('success')
            ->action(function () use ($fileName, $headers, $rowCallback, $modelClass): StreamedResponse {
                $records = $modelClass::all();

                $response = new StreamedResponse(function () use ($records, $headers, $rowCallback) {
                    $handle = fopen('php://output', 'w');
                    fwrite($handle, "\xEF\xBB\xBF");
                    fputcsv($handle, $headers);
                    foreach ($records as $record) {
                        $row = $rowCallback($record);
                        fputcsv($handle, $row);
                    }
                    fclose($handle);
                });

                $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
                $response->headers->set('Content-Disposition', 'attachment; filename="' . $fileName . '_all_' . date('Y-m-d_H-i-s') . '.csv"');
                
                return $response;
            });
    }

    /**
     * Reusable header action to import records from Excel/CSV with DB Fields View & Custom Header Mapping.
     */
    public static function makeImportHeaderAction(string $resourceName, callable $importCallback): Action
    {
        $isAr = app()->getLocale() == 'ar';
        $label = $isAr ? 'استيراد من إكسيل / CSV' : 'Import from Excel / CSV';
        $fields = self::getResourceFields($resourceName);
        $instructionsHtml = self::buildImportGuideHtml($resourceName, $fields, $isAr);

        return Action::make('import_excel')
            ->label($label)
            ->icon('heroicon-o-document-arrow-up')
            ->color('info')
            ->modalWidth('4xl')
            ->form([
                Placeholder::make('import_instructions')
                    ->label('')
                    ->content(new HtmlString($instructionsHtml)),

                FileUpload::make('file')
                    ->label($isAr ? 'ملف Excel / CSV' : 'Excel / CSV File')
                    ->acceptedFileTypes([
                        'text/csv',
                        'text/plain',
                        'application/csv',
                        'application/vnd.ms-excel',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                    ])
                    ->required()
                    ->disk('public')
                    ->directory('imports'),

                Section::make($isAr ? 'عرض وتحديد المفاتيح/الأعمدة في الإكسيل (Excel Header Keys)' : 'Excel Header Keys Mapping')
                    ->description($isAr 
                        ? 'تظهر هنا حقول قاعدة البيانات مع مفاتيحها الافتراضية. اتركها كما هي لاستخدام المفتاح الافتراضي، أو اكتب اسم العمود الموجود في ملفك:' 
                        : 'Database fields with default header keys are shown below. Leave as default or type custom column headers from your file:')
                    ->schema(function () use ($fields, $isAr) {
                        $schema = [];

                        foreach ($fields as $fieldKey => $fieldDef) {
                            $labelName = $isAr ? $fieldDef['label_ar'] : $fieldDef['label_en'];
                            if (!empty($fieldDef['required'])) {
                                $labelName .= ' *';
                            }

                            $schema[] = TextInput::make("mapping.{$fieldKey}")
                                ->label($labelName)
                                ->default($fieldKey)
                                ->placeholder($fieldKey)
                                ->helperText($isAr 
                                    ? "اسم العمود في شيت الإكسيل (افتراضي: {$fieldKey})"
                                    : "Header name in row 1 of Excel sheet (default: {$fieldKey})");
                        }

                        return $schema;
                    })
                    ->columns(2)
                    ->collapsible(),
            ])
            ->action(function (array $data) use ($resourceName, $importCallback, $fields) {
                $isAr = app()->getLocale() == 'ar';
                $filePath = Storage::disk('public')->path($data['file']);
                $mapping = $data['mapping'] ?? [];

                if (FilamentSpreadsheetReader::isLegacyBinaryXls($filePath)) {
                    Notification::make()
                        ->title($isAr ? 'صيغة .xls القديمة غير مدعومة' : 'Legacy .xls format is not supported')
                        ->body($isAr ? 'يرجى حفظ الملف من Excel بصيغة .xlsx أو .csv ثم إعادة المحاولة.' : 'Please save the workbook as .xlsx or .csv and try again.')
                        ->danger()
                        ->send();
                    @unlink($filePath);
                    return;
                }

                $rows = self::readRowsWithMapping($filePath, $mapping, $fields);

                if (empty($rows)) {
                    Notification::make()
                        ->title($isAr ? 'ملف فارغ أو لم يتم مطابقة أي بيانات' : 'Empty File or No Data Mapped')
                        ->danger()
                        ->send();
                    @unlink($filePath);
                    return;
                }

                $successCount = 0;
                $errorCount = 0;

                foreach ($rows as $rowData) {
                    try {
                        $importCallback($rowData);
                        $successCount++;
                    } catch (\Exception $e) {
                        Log::error('Import error: ' . $e->getMessage());
                        $errorCount++;
                    }
                }

                @unlink($filePath);

                Notification::make()
                    ->title($isAr ? 'اكتمل الاستيراد' : 'Import Completed')
                    ->body($isAr 
                        ? "تم استيراد {$successCount} سجل بنجاح. (فشل: {$errorCount})." 
                        : "Successfully imported {$successCount} records. (Failed: {$errorCount}).")
                    ->success()
                    ->send();
            });
    }

    /**
     * Build a clear, resource-specific Excel column guide + downloadable CSV template link for Dashboard users.
     */
    public static function buildImportGuideHtml(string $resourceName, array $fields, bool $isAr): string
    {
        $templateKeys = $resourceName === 'products'
            ? ['sku', 'name_ar', 'name_en', 'price', 'stock', 'size', 'category_name', 'sub_category_name', 'brand_name', 'sensitive_eligible', 'status', 'description_ar', 'description_en', 'ingredients_ar', 'how_to_use_ar']
            : array_keys($fields);

        $sampleValues = [
            'sku'                => 'KC0999',
            'name_ar'            => 'كريم مرطب تجريبي',
            'name_en'            => 'Sample Hydrating Cream',
            'price'              => '9.500',
            'stock'              => '25',
            'size'               => '50ml',
            'category_name'      => 'Moisturizers',
            'sub_category_name'  => 'Gel Cream',
            'brand_name'         => 'COSRX',
            'sensitive_eligible' => '1',
            'status'             => 'active',
            'description_ar'     => 'وصف تجريبي للمنتج',
            'description_en'     => 'Sample product description',
            'ingredients_ar'     => 'ماء، غليسرين، بانثينول',
            'how_to_use_ar'      => 'يوضع صباحًا ومساءً على بشرة نظيفة.',
        ];

        $csvEscape = static fn (string $v): string => '"' . str_replace('"', '""', $v) . '"';
        $csvHeaderLine = implode(',', array_map($csvEscape, $templateKeys));
        $csvSampleLine = implode(',', array_map(static fn (string $k): string => $csvEscape($sampleValues[$k] ?? ''), $templateKeys));
        $csvPayload = "\xEF\xBB\xBF" . $csvHeaderLine . "\r\n" . $csvSampleLine . "\r\n";
        $dataUri = 'data:text/csv;charset=utf-8;base64,' . base64_encode($csvPayload);
        $downloadName = "kcode_{$resourceName}_template.csv";

        $rowsHtml = '';
        foreach ($fields as $key => $def) {
            $label = htmlspecialchars($isAr ? ($def['label_ar'] ?? $key) : ($def['label_en'] ?? $key), ENT_QUOTES, 'UTF-8');
            $aliases = array_slice($def['aliases'] ?? [], 0, 4);
            $aliasText = htmlspecialchars(implode('، ', $aliases), ENT_QUOTES, 'UTF-8');
            $reqBadge = !empty($def['required'])
                ? '<span style="color:#f59e0b;font-weight:700;">' . ($isAr ? 'مطلوب للإضافة' : 'Required') . '</span>'
                : '<span style="color:#9ca3af;">' . ($isAr ? 'اختياري' : 'Optional') . '</span>';

            $rowsHtml .= '<tr style="border-bottom:1px solid rgba(255,255,255,0.08);">'
                . '<td style="padding:6px 8px;font-family:monospace;color:#34d399;white-space:nowrap;direction:ltr;">' . htmlspecialchars($key, ENT_QUOTES, 'UTF-8') . '</td>'
                . '<td style="padding:6px 8px;">' . $label . '</td>'
                . '<td style="padding:6px 8px;font-size:12px;color:#cbd5e1;">' . $aliasText . '</td>'
                . '<td style="padding:6px 8px;font-size:12px;white-space:nowrap;">' . $reqBadge . '</td>'
                . '</tr>';
        }

        $intro = $isAr
            ? '<strong>دليل تجهيز ملف الإكسيل (يدعم .xlsx و .csv):</strong><br>'
                . '• اكتب اسم العمود في <strong>الصف الأول</strong> كما هو موضح بالجدول (أو بأي اسم بديل مثل <code>كود</code> = <code>sku</code>، <code>الاسم</code> = <code>name_ar</code>، <code>السعر</code> = <code>price</code>).<br>'
                . '• <strong>إضافة منتج جديد:</strong> يكفي على الأقل <code>name_ar</code> و<code>price</code> (و<code>sku</code> لو متوفر)، والباقي اختياري.<br>'
                . '• <strong>تحديث سعر أو كمية منتج موجود:</strong> ارفع شيت فيه <code>sku</code> + الأعمدة التي تغيرها فقط بدون حذف باقي البيانات.'
            : '<strong>Excel Setup Guide (supports .xlsx &amp; .csv):</strong><br>'
                . '• Put column headers in <strong>Row 1</strong> using the key names below (or recognized aliases).<br>'
                . '• <strong>New items:</strong> Only <code>name_ar</code> and <code>price</code> are required.<br>'
                . '• <strong>Partial update:</strong> Provide <code>sku</code> + only the fields you want to update.';

        $btnLabel = $isAr ? '⬇ تنزيل ملف نموذجي جاهز (.csv يفتح في Excel)' : '⬇ Download Ready Excel Template (.csv)';
        $colHeaderKey = $isAr ? 'اسم العمود (الصف 1)' : 'Header Key (Row 1)';
        $colHeaderMeaning = $isAr ? 'المعنى / الشرح' : 'Meaning';
        $colHeaderAliases = $isAr ? 'أسماء بديلة مقبولة تلقائياً' : 'Auto-Matched Aliases';
        $colHeaderReq = $isAr ? 'الحالة' : 'Rule';

        return '<div style="background:#1e1e2e;padding:14px;border-radius:10px;border-left:4px solid #10b981;color:#e2e8f0;font-size:13px;line-height:1.7;">'
            . '<div style="margin-bottom:10px;">' . $intro . '</div>'
            . '<div style="margin-bottom:12px;">'
            . '<a href="' . $dataUri . '" download="' . $downloadName . '" style="display:inline-block;background:#10b981;color:#0f172a;font-weight:700;padding:6px 12px;border-radius:6px;text-decoration:none;font-size:12.5px;">' . $btnLabel . '</a>'
            . '</div>'
            . '<div style="max-height:220px;overflow-y:auto;border:1px solid rgba(255,255,255,0.1);border-radius:8px;background:rgba(15,23,42,0.55);">'
            . '<table style="width:100%;border-collapse:collapse;text-align:' . ($isAr ? 'right' : 'left') . ';font-size:12.5px;">'
            . '<thead style="position:sticky;top:0;background:#0f172a;color:#94a3b8;"><tr>'
            . '<th style="padding:7px 8px;">' . $colHeaderKey . '</th>'
            . '<th style="padding:7px 8px;">' . $colHeaderMeaning . '</th>'
            . '<th style="padding:7px 8px;">' . $colHeaderAliases . '</th>'
            . '<th style="padding:7px 8px;">' . $colHeaderReq . '</th>'
            . '</tr></thead>'
            . '<tbody>' . $rowsHtml . '</tbody>'
            . '</table></div></div>';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkincareGuideArticleProduct extends Model
{
    protected $table = 'skincare_guide_article_products';

    protected $fillable = [
        'article_id',
        'product_id',
        'sku',
        'display_role',
        'section_anchor',
        'sort_order',
        'is_active',
        'hide_when_out_of_stock',
        'badge_ar',
        'badge_en',
        'title_override_ar',
        'title_override_en',
        'size_override',
        'pick_for_ar',
        'pick_for_en',
        'reason_ar',
        'reason_en',
        'caution_ar',
        'caution_en',
        'cta_label_ar',
        'cta_label_en',
    ];

    protected $casts = [
        'sort_order'             => 'integer',
        'is_active'              => 'boolean',
        'hide_when_out_of_stock' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $item): void {
            if (!empty($item->product_id) && empty($item->sku)) {
                $sku = Product::whereKey($item->product_id)->value('sku');
                if ($sku) {
                    $item->sku = strtoupper(trim($sku));
                }
            } elseif (empty($item->product_id) && !empty($item->sku)) {
                $productId = Product::where('sku', trim($item->sku))->value('id');
                if ($productId) {
                    $item->product_id = $productId;
                }
            }
        });
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(SkincareGuideArticle::class, 'article_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function localized(string $baseField, ?string $locale = null): ?string
    {
        $lang = $locale ?: app()->getLocale();
        $isAr = str_starts_with(strtolower($lang), 'ar');

        $primary = $this->{$baseField . ($isAr ? '_ar' : '_en')} ?? null;
        $fallback = $this->{$baseField . ($isAr ? '_en' : '_ar')} ?? null;

        if (is_string($primary) && trim($primary) !== '') {
            return $primary;
        }

        return is_string($fallback) && trim($fallback) !== '' ? $fallback : null;
    }
}

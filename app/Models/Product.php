<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use \App\Traits\HasProductLocalization;
    use \App\Traits\HasProductPresentation;
    use \App\Traits\HasProductUsagePresentation;

    protected $fillable = [
        'name_ar',
        'name_en',
        'description_ar',
        'description_en',
        'category_id',
        'sub_category_id',
        'brand_id',
        'price',
        'size',
        'stock',
        'is_best_seller',
        'sales_count',
        'short_name_ar',
        'short_name_en',
        'brief_insight_ar',
        'brief_insight_en',
        'image',
        'sku',
        'barcode',
        'country_of_origin_ar',
        'country_of_origin_en',
        'ingredients_ar',
        'ingredients_en',
        'how_to_use_ar',
        'how_to_use_en',
        'status',
        'sensitive_eligible',
        // Product Details
        'texture_ar',
        'texture_en',
        'why_kcode_ar',
        'why_kcode_en',
        'role_ar',
        'role_en',
        'usage_frequency_ar',
        'usage_frequency_en',
        'active_strength_level',
        'safety_notes_ar',
        'safety_notes_en',
        'limitations_notes_ar',
        'limitations_notes_en',
        'ar_key_benefits',
        'en_key_benefits',
        // Dynamic PDP Fields
        'routine_step_number',
        'routine_step_title_ar',
        'routine_step_title_en',
        'routine_steps_json',
        'usage_instructions_json',
        'complementary_routine_json',
        'product_faqs_json',
        // SEO Fields
        'ar_product_title_seo',
        'en_product_title_seo',
        'en_short_hook',
        'seo_meta_title_ar',
        'seo_meta_title_en',
        'meta_description_en',
        'meta_description_ar',
        'primary_keyword_en',
        'primary_keyword_ar',
        'secondary_keywords_en',
        'secondary_keywords_ar',
        'final_url_slug',
        'image_alt_en',
        'image_alt_ar',
        'og_title_ar',
        'og_title_en',
        'og_description_en',
        'og_description_ar',
        'pdp_headline_en',
        'above_fold_hook_en',
        'keywords',
    ];

    protected $casts = [
        'sensitive_eligible' => 'boolean',
        'is_best_seller' => 'boolean',
        'price' => 'float',
        'stock' => 'integer',
        'routine_step_number' => 'integer',
        'routine_steps_json' => 'array',
        'usage_instructions_json' => 'array',
        'complementary_routine_json' => 'array',
        'product_faqs_json' => 'array',
        'ar_key_benefits' => 'array',
        'en_key_benefits' => 'array',
    ];

    public function marketingDetail()
    {
        return $this->hasOne(ProductMarketingDetail::class);
    }

    public function recommendationRule()
    {
        return $this->hasOne(ProductRecommendationRule::class);
    }

    public function audit()
    {
        return $this->hasOne(ProductAudit::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function subCategory()
    {
        return $this->belongsTo(SubCategory::class, 'sub_category_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function getImagePathAttribute()
    {
        if (!$this->image)
            return null;
        if (filter_var($this->image, FILTER_VALIDATE_URL))
            return $this->image;

        $path = ltrim(preg_replace('/^(storage\/)?(app\/public\/)?/', '', $this->image), '/');
        $path = ltrim(preg_replace('/^products\//i', '', $path), '/');
        $path = 'products/' . $path;

        return \Illuminate\Support\Facades\Storage::disk('public')->url($path);
    }

    /**
     * Check if the authenticated Sanctum user has favorited this product (cached per HTTP request).
     */
    public function isFavoritedByCurrentUser(): bool
    {
        $userId = auth('sanctum')->id();
        if (!$userId) {
            return false;
        }

        if ($this->relationLoaded('favorites')) {
            return $this->favorites
                ->where('user_id', $userId)
                ->where('is_active', true)
                ->isNotEmpty();
        }

        $attrKey = "kcode_user_fav_ids_{$userId}";
        $request = request();
        $favMap = $request->attributes->get($attrKey);

        if (!is_array($favMap)) {
            $favMap = Favourite::where('user_id', $userId)
                ->where('is_active', true)
                ->pluck('product_id')
                ->flip()
                ->all();
            $request->attributes->set($attrKey, $favMap);
        }

        return isset($favMap[$this->id]);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class);
    }

    public function favorites()
    {
        return $this->hasMany(Favourite::class);
    }

    public function concerns()
    {
        return $this->belongsToMany(Concern::class, 'product_concerns');
    }

    public function skinTypes()
    {
        return $this->belongsToMany(SkinType::class, 'product_skin_types');
    }

    public function goals()
    {
        return $this->belongsToMany(RoutineGoal::class, 'product_goals', 'product_id', 'goal_id');
    }

    public function productSkinTypes()
    {
        return $this->hasMany(ProductSkinType::class, 'product_id');
    }

    public function productConcerns()
    {
        return $this->hasMany(ProductConcern::class);
    }

    public function productGoals()
    {
        return $this->hasMany(ProductGoal::class);
    }

    public function routines()
    {
        return $this->hasMany(ProductRoutine::class);
    }

    public function alternatives()
    {
        return $this->hasMany(ProductAlternative::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function getAverageRatingAttribute()
    {
        if (array_key_exists('reviews_avg_rating', $this->attributes) && $this->attributes['reviews_avg_rating'] !== null) {
            return round((float) $this->attributes['reviews_avg_rating'], 1);
        }

        if ($this->relationLoaded('reviews')) {
            $avg = $this->reviews->avg('rating');
            return $avg !== null ? round((float) $avg, 1) : 0.0;
        }

        return round((float) ($this->reviews()->avg('rating') ?? 0.0), 1);
    }

    public function getNumReviewsAttribute()
    {
        if (array_key_exists('reviews_count', $this->attributes)) {
            return (int) $this->attributes['reviews_count'];
        }

        if ($this->relationLoaded('reviews')) {
            return $this->reviews->count();
        }

        return (int) $this->reviews()->count();
    }

    public function scopeBestSeller($query)
    {
        return $query->where(function ($q) {
            $q->where('sales_count', '>=', 100)
              ->orWhere('is_best_seller', true);
        });
    }

    public function offers()
    {
        return $this->hasMany(Offer::class);
    }
}
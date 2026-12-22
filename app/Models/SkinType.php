<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class SkinType extends Model
{
    protected $fillable = [
        'name_ar',
        'name_en',
        'description_ar',
        'description_en',
        'image',
        'recommended_skus_json',
        'sensitive_recommended_skus_json',
        'status',
    ];

    protected $casts = [
        'recommended_skus_json'           => 'array',
        'sensitive_recommended_skus_json' => 'array',
    ];

    public function getNameAttribute($value)
    {
        return app()->getLocale() == 'ar' ? $this->name_ar : $this->name_en;
    }

    public function getDescriptionAttribute()
    {
        return app()->getLocale() == 'ar' ? $this->description_ar : $this->description_en;
    }

    public function getImagePathAttribute()
    {
        $value = $this->image;
        if (!$value)
            return null;
        if (filter_var($value, FILTER_VALIDATE_URL))
            return $value;

        $path = ltrim(preg_replace('/^(storage\/)?(app\/public\/)?/', '', $value), '/');
        $path = ltrim(preg_replace('/^skin_types\//i', '', $path), '/');
        $path = 'skin_types/' . $path;

        return asset('storage/' . $path);
    }

    public function assessments()
    {
        return $this->hasMany(Assessment::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'product_skin_types');
    }
}

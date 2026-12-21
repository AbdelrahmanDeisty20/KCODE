<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = [
        'product_id',
        'user_id',
        'rating',
        'comment',
        'comment_en',
        'tag_ar',
        'tag_en',
        'featured',
    ];

    protected $casts = [
        'featured' => 'boolean',
    ];

    public function getTagAttribute(): ?string
    {
        return app()->getLocale() === 'ar'
            ? ($this->tag_ar ?: $this->tag_en)
            : ($this->tag_en ?: $this->tag_ar);
    }

    public function getLocalizedCommentAttribute(): ?string
    {
        return app()->getLocale() === 'ar'
            ? ($this->comment ?: $this->comment_en)
            : ($this->comment_en ?: $this->comment);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}

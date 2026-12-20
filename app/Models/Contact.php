<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contact extends Model
{
    use HasFactory;

    protected $fillable = [
        'topic',
        'title',
        'message',
        'phone',
        'email',
        'products_json',
        'routine_json',
        'order_reference',
        'user_id',
        'status',
    ];

    protected $casts = [
        'products_json' => 'array',
        'routine_json'  => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

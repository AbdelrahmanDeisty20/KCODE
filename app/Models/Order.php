<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'user_id',
        'user_name',
        'user_phone',
        'user_email',
        'address_id',
        'shipping_address',
        'payment_method',
        'payment_status',
        'order_status',
        'subtotal',
        'discount_amount',
        'shipping_fee',
        'free_shipping_locked',
        'stockout_resolution',
        'total',
        'coupon_code',
        'notes',
        'terms_version',
        'terms_accepted_at',
    ];

    protected $casts = [
        'shipping_address'     => 'array',
        'subtotal'             => 'float',
        'discount_amount'      => 'float',
        'shipping_fee'         => 'float',
        'free_shipping_locked' => 'boolean',
        'total'                => 'float',
        'terms_accepted_at'    => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function address()
    {
        return $this->belongsTo(Address::class, 'address_id');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getEmailAttribute(): ?string
    {
        return $this->user_email ?: $this->user?->email;
    }

    /**
     * Recalculate subtotal and final total after a pre-dispatch store stockout,
     * preserving zero outbound shipping if the order originally qualified for free shipping.
     */
    public function recalculateTotalsPreservingShippingProtection(): void
    {
        $subtotal = (float) $this->items()->sum('total_price');
        $this->subtotal = round($subtotal, 3);

        if ($this->free_shipping_locked) {
            $this->shipping_fee = 0.000;
        }

        $this->total = max(0.000, round($this->subtotal - (float) $this->discount_amount + (float) $this->shipping_fee, 3));
    }

    /**
     * Localized estimated delivery window for order confirmation and invoice responses.
     */
    public static function estimatedDeliveryLabel(?string $locale = null): string
    {
        $isAr = str_starts_with(strtolower($locale ?: app()->getLocale()), 'ar');

        return $isAr
            ? '24–48 ساعة بعد تأكيد الطلب'
            : '24–48 hours after order confirmation';
    }
}

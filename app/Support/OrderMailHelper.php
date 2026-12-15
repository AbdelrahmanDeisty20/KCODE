<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Setting;

class OrderMailHelper
{
    private const STATUS_LABELS = [
        'pending'   => ['ar' => 'قيد الانتظار', 'en' => 'Pending'],
        'accepted'  => ['ar' => 'مقبول', 'en' => 'Accepted'],
        'delivered' => ['ar' => 'تم التسليم', 'en' => 'Delivered'],
        'cancelled' => ['ar' => 'ملغي', 'en' => 'Cancelled'],
    ];

    private const STATUS_DESCRIPTIONS = [
        'pending'   => [
            'ar' => 'طلبك قيد المراجعة والانتظار وسيتم إشعارك فور قبوله.',
            'en' => 'Your order is pending review and we will notify you once it is accepted.',
        ],
        'accepted'  => [
            'ar' => 'تم قبول طلبك بنجاح وجارٍ تجهيزه للشحن والتوصيل.',
            'en' => 'Your order has been accepted and is being prepared for shipping.',
        ],
        'delivered' => [
            'ar' => 'تم تسليم طلبك بنجاح. نتمنى لك تجربة رائعة مع منتجات KCODE!',
            'en' => 'Your order has been delivered. Thank you for shopping with KCODE!',
        ],
        'cancelled' => [
            'ar' => 'تم إلغاء طلبك. في حال وجود أي استفسار يرجى التواصل معنا.',
            'en' => 'Your order has been cancelled. Please contact support if you have any questions.',
        ],
    ];

    public static function resolveLocale(?string $preferred = null): string
    {
        $raw = $preferred
            ?: request()->query('lang')
            ?? request()->header('lang')
            ?? request()->header('X-Language')
            ?? app()->getLocale()
            ?? 'ar';

        return str_starts_with(strtolower(trim((string) $raw)), 'en') ? 'en' : 'ar';
    }

    public static function statusLabel(string $status, string $locale = 'ar'): string
    {
        $lang = $locale === 'en' ? 'en' : 'ar';

        return self::STATUS_LABELS[$status][$lang] ?? $status;
    }

    public static function statusDescription(string $status, string $locale = 'ar'): string
    {
        $lang = $locale === 'en' ? 'en' : 'ar';

        if (isset(self::STATUS_DESCRIPTIONS[$status][$lang])) {
            return self::STATUS_DESCRIPTIONS[$status][$lang];
        }

        $label = self::statusLabel($status, $lang);

        return $lang === 'en'
            ? "Your order status has been updated to: {$label}."
            : "تم تحديث حالة طلبك إلى: {$label}.";
    }

    public static function paymentMethodLabel(?string $method, string $locale = 'ar'): string
    {
        $lang = $locale === 'en' ? 'en' : 'ar';

        return match (strtolower((string) $method)) {
            'cash'  => $lang === 'en' ? 'Cash on Delivery' : 'الدفع عند الاستلام',
            default => $method ? ucfirst((string) $method) : ($lang === 'en' ? 'Standard' : 'قياسي'),
        };
    }

    public static function currencySymbol(string $locale = 'ar'): string
    {
        return (string) Setting::getForLocale('currency_symbol', $locale, $locale === 'en' ? 'OMR' : 'ر.ع');
    }

    public static function customerName(Order $order, string $locale = 'ar'): string
    {
        $fallback = $locale === 'en' ? 'Valued Customer' : 'عميلنا العزيز';

        return trim((string) ($order->user_name ?: ($order->user?->name ?: ''))) ?: $fallback;
    }

    public static function formatShippingAddress(Order $order, string $locale = 'ar'): string
    {
        $addr = is_array($order->shipping_address) ? $order->shipping_address : [];
        $parts = array_filter([
            $addr['country'] ?? $order->address?->country?->name ?? null,
            $addr['state'] ?? $order->address?->state?->name ?? null,
            $addr['city'] ?? $order->address?->city?->name ?? null,
            $addr['address'] ?? $order->address?->address ?? null,
        ], fn ($v) => is_string($v) && trim($v) !== '');

        return implode($locale === 'en' ? ', ' : '، ', $parts);
    }
}

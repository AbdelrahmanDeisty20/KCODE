@extends('emails.layouts.kcode')

@section('title')
    {{ $lang === 'en' ? "Order Confirmation #{$orderNumber}" : "تأكيد الطلب #{$orderNumber}" }}
@endsection

@section('content')
    <div class="badge">
        {{ $lang === 'en' ? 'Order Confirmed' : 'تم استلام طلبك بنجاح' }}
    </div>

    <h1>
        {{ $lang === 'en' ? "Thank you, {$customerName}!" : "شكراً لك، {$customerName}!" }}
    </h1>

    <p class="lead">
        @if($lang === 'en')
            We have received your order <strong>#{{ $orderNumber }}</strong> and it is currently <strong>{{ $statusLabel }}</strong>.
        @else
            تم تسجيل طلبك رقم <strong>#{{ $orderNumber }}</strong> بنجاح وحالته الحالية هي: <strong>{{ $statusLabel }}</strong>.
        @endif
    </p>

    <div class="card-box">
        <table class="meta-table">
            <tr>
                <td class="meta-label">{{ $lang === 'en' ? 'Order Number' : 'رقم الطلب' }}</td>
                <td class="meta-value">#{{ $orderNumber }}</td>
            </tr>
            <tr>
                <td class="meta-label">{{ $lang === 'en' ? 'Order Status' : 'حالة الطلب' }}</td>
                <td class="meta-value">{{ $statusLabel }}</td>
            </tr>
            <tr>
                <td class="meta-label">{{ $lang === 'en' ? 'Payment Method' : 'طريقة الدفع' }}</td>
                <td class="meta-value">{{ $paymentMethodLabel }}</td>
            </tr>
            @if(!empty($shippingAddress))
                <tr>
                    <td class="meta-label">{{ $lang === 'en' ? 'Delivery Address' : 'عنوان التوصيل' }}</td>
                    <td class="meta-value">{{ $shippingAddress }}</td>
                </tr>
            @endif
        </table>
    </div>

    @if($order->items->isNotEmpty())
        <div class="card-box">
            <table class="items-table">
                <thead>
                    <tr>
                        <th>{{ $lang === 'en' ? 'Product' : 'المنتج' }}</th>
                        <th>{{ $lang === 'en' ? 'Qty' : 'الكمية' }}</th>
                        <th style="text-align: {{ $isRtl ? 'left' : 'right' }};">{{ $lang === 'en' ? 'Total' : 'الإجمالي' }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $item)
                        @php
                            $itemName = $item->product_name
                                ?: ($lang === 'en' ? ($item->product?->name_en ?? $item->product?->name_ar) : ($item->product?->name_ar ?? $item->product?->name_en))
                                ?? ($lang === 'en' ? 'Product' : 'منتج');
                        @endphp
                        <tr>
                            <td>{{ $itemName }}</td>
                            <td>&times;{{ (int) $item->quantity }}</td>
                            <td style="text-align: {{ $isRtl ? 'left' : 'right' }};">
                                {{ number_format((float) $item->total_price, 2) }} {{ $currency }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="card-box">
        <table class="meta-table">
            <tr>
                <td class="meta-label">{{ $lang === 'en' ? 'Subtotal' : 'المجموع الفرعي' }}</td>
                <td class="meta-value">{{ number_format((float) $order->subtotal, 2) }} {{ $currency }}</td>
            </tr>
            @if((float) $order->discount_amount > 0)
                <tr>
                    <td class="meta-label">
                        {{ $lang === 'en' ? 'Discount' : 'الخصم' }}
                        @if(!empty($order->coupon_code))
                            ({{ $order->coupon_code }})
                        @endif
                    </td>
                    <td class="meta-value">-{{ number_format((float) $order->discount_amount, 2) }} {{ $currency }}</td>
                </tr>
            @endif
            <tr>
                <td class="meta-label">{{ $lang === 'en' ? 'Shipping Fee' : 'رسوم الشحن' }}</td>
                <td class="meta-value">{{ number_format((float) $order->shipping_fee, 2) }} {{ $currency }}</td>
            </tr>
            <tr class="total-row">
                <td>{{ $lang === 'en' ? 'Total' : 'الإجمالي النهائي' }}</td>
                <td style="text-align: {{ $isRtl ? 'left' : 'right' }};">
                    {{ number_format((float) $order->total, 2) }} {{ $currency }}
                </td>
            </tr>
        </table>
    </div>
@endsection

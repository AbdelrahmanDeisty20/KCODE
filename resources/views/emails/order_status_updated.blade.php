@extends('emails.layouts.kcode')

@section('title')
    {{ $lang === 'en' ? "Order #{$orderNumber} Status Update" : "تحديث حالة الطلب #{$orderNumber}" }}
@endsection

@section('content')
    <div class="badge">
        {{ $lang === 'en' ? 'Order Status Update' : 'تحديث حالة الطلب' }}
    </div>

    <h1>
        {{ $lang === 'en' ? "Hello {$customerName}," : "مرحباً {$customerName}،" }}
    </h1>

    <p class="lead">
        {{ $statusDescription }}
    </p>

    <div class="card-box">
        <table class="meta-table">
            <tr>
                <td class="meta-label">{{ $lang === 'en' ? 'Order Number' : 'رقم الطلب' }}</td>
                <td class="meta-value">#{{ $orderNumber }}</td>
            </tr>
            @if(!empty($previousStatusLabel))
                <tr>
                    <td class="meta-label">{{ $lang === 'en' ? 'Previous Status' : 'الحالة السابقة' }}</td>
                    <td class="meta-value">{{ $previousStatusLabel }}</td>
                </tr>
            @endif
            <tr>
                <td class="meta-label">{{ $lang === 'en' ? 'Current Status' : 'الحالة الحالية' }}</td>
                <td class="meta-value" style="color: #93254E;">{{ $newStatusLabel }}</td>
            </tr>
            <tr>
                <td class="meta-label">{{ $lang === 'en' ? 'Order Total' : 'إجمالي الطلب' }}</td>
                <td class="meta-value">{{ number_format((float) $order->total, 2) }} {{ $currency }}</td>
            </tr>
        </table>
    </div>
@endsection

<?php

namespace App\Mail;

use App\Models\Order;
use App\Support\OrderMailHelper;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;

    /**
     * Create a new order confirmation email instance.
     */
    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $lang = OrderMailHelper::resolveLocale($this->locale ?: app()->getLocale());
        $orderNumber = $this->order->order_number ?? $this->order->id;

        $subject = $lang === 'en'
            ? "Order Confirmation #{$orderNumber} - KCODE"
            : "تأكيد طلبك رقم #{$orderNumber} - KCODE";

        return new Envelope(subject: $subject);
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $lang = OrderMailHelper::resolveLocale($this->locale ?: app()->getLocale());
        $this->order->loadMissing(['items.product', 'user', 'address']);

        return new Content(
            view: 'emails.order_confirmation',
            with: [
                'lang'               => $lang,
                'isRtl'              => $lang !== 'en',
                'order'              => $this->order,
                'orderNumber'        => $this->order->order_number ?? $this->order->id,
                'customerName'       => OrderMailHelper::customerName($this->order, $lang),
                'currency'           => OrderMailHelper::currencySymbol($lang),
                'statusLabel'        => OrderMailHelper::statusLabel((string) $this->order->order_status, $lang),
                'paymentMethodLabel' => OrderMailHelper::paymentMethodLabel($this->order->payment_method, $lang),
                'shippingAddress'    => OrderMailHelper::formatShippingAddress($this->order, $lang),
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}

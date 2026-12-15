<?php

namespace App\Mail;

use App\Models\Order;
use App\Support\OrderMailHelper;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderStatusUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;
    public ?string $previousStatus;
    public string $newStatus;

    /**
     * Create a new order status update email instance.
     */
    public function __construct(Order $order, ?string $previousStatus = null, ?string $newStatus = null)
    {
        $this->order = $order;
        $this->previousStatus = $previousStatus;
        $this->newStatus = $newStatus ?: (string) $order->order_status;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $lang = OrderMailHelper::resolveLocale($this->locale ?: app()->getLocale());
        $orderNumber = $this->order->order_number ?? $this->order->id;
        $statusLabel = OrderMailHelper::statusLabel($this->newStatus, $lang);

        $subject = $lang === 'en'
            ? "Order #{$orderNumber} Status Update ({$statusLabel}) - KCODE"
            : "تحديث حالة طلبك رقم #{$orderNumber} ({$statusLabel}) - KCODE";

        return new Envelope(subject: $subject);
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $lang = OrderMailHelper::resolveLocale($this->locale ?: app()->getLocale());
        $this->order->loadMissing(['user']);

        return new Content(
            view: 'emails.order_status_updated',
            with: [
                'lang'                => $lang,
                'isRtl'               => $lang !== 'en',
                'order'               => $this->order,
                'orderNumber'         => $this->order->order_number ?? $this->order->id,
                'customerName'        => OrderMailHelper::customerName($this->order, $lang),
                'currency'            => OrderMailHelper::currencySymbol($lang),
                'previousStatus'      => $this->previousStatus,
                'previousStatusLabel' => $this->previousStatus ? OrderMailHelper::statusLabel($this->previousStatus, $lang) : null,
                'newStatus'           => $this->newStatus,
                'newStatusLabel'      => OrderMailHelper::statusLabel($this->newStatus, $lang),
                'statusDescription'   => OrderMailHelper::statusDescription($this->newStatus, $lang),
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

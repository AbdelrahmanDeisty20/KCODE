<?php

namespace App\Http\Resources\API\CHECKOUTS;

use App\Http\Resources\API\ADDRESS\AddressResource;
use App\Http\Resources\API\ORDER\OrderItemResource;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CheckoutResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'order_number'     => $this->order_number,
            'user_name'        => $this->user_name,
            'user_phone'       => $this->user_phone,
            'user_email'       => $this->user_email,
            'email'            => $this->user_email,
            'payment_method'   => $this->payment_method,
            'payment_status'   => $this->payment_status,
            'order_status'     => $this->order_status,
            'subtotal'             => (float) $this->subtotal,
            'discount_amount'      => (float) $this->discount_amount,
            'shipping_fee'         => (float) $this->shipping_fee,
            'free_shipping_locked' => (bool) $this->free_shipping_locked,
            'estimated_delivery'   => \App\Models\Order::estimatedDeliveryLabel(),
            'stockout_resolution'  => $this->stockout_resolution,
            'total'                => (float) $this->total,
            'coupon_code'          => $this->coupon_code,
            'notes'                => $this->notes,
            'terms_version'        => $this->terms_version,
            'terms_accepted_at'    => $this->terms_accepted_at?->toIso8601String(),
            'shipping_address'     => $this->shipping_address,
            'items'            => OrderItemResource::collection($this->whenLoaded('items')),
            'created_at'       => $this->created_at,
        ];
    }
}

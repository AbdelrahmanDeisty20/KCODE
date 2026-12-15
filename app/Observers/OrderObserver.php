<?php

namespace App\Observers;

use App\Mail\OrderConfirmationMail;
use App\Mail\OrderStatusUpdatedMail;
use App\Models\Order;
use App\Models\User;
use App\Models\AppNotification;
use App\Services\ActivityLogger;
use App\Services\FirebaseNotificationService;
use App\Support\OrderMailHelper;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrderObserver
{
    /**
     * Handle the Order "created" event.
     */
    public function created(Order $order): void
    {
        try {
            $orderNumber  = $order->order_number ?? $order->id;
            $customerName = $order->user_name ?: ($order->user?->name ?: 'عميل جديد');
            $contact      = $order->user_phone ?: ($order->user_email ?: ($order->user?->phone ?: $order->user?->email));

            ActivityLogger::log(
                event: 'created',
                description: "قام العميل [{$customerName}] (" . ($contact ? $contact : 'بدون تفاصيل تواصل') . ") بطلب جديد رقم #{$orderNumber} إجمالي {$order->total} ج.م",
                subjectType: 'Order',
                subjectId: $order->id,
                newValues: [
                    'order_number'  => $orderNumber,
                    'total'         => $order->total,
                    'status'        => $order->order_status,
                    'customer_name' => $customerName,
                    'contact'       => $contact,
                ]
            );
        } catch (\Exception $e) {
            Log::error("OrderObserver ActivityLogger created error: " . $e->getMessage());
        }

        $this->notifyAdminsNewOrder($order);
        $this->dispatchOrderEmailAfterCommit(
            $order->id,
            fn (Order $freshOrder) => new OrderConfirmationMail($freshOrder),
            'confirmation'
        );
    }

    /**
     * Handle the Order "updated" event.
     */
    public function updated(Order $order): void
    {
        if ($order->wasChanged('order_status')) {
            $orderNumber = $order->order_number ?? $order->id;
            $previousStatus = $order->getOriginal('order_status');
            $newStatus = $order->order_status;

            ActivityLogger::log(
                event: 'updated',
                description: "تم تحديث حالة الطلب رقم #{$orderNumber} إلى ({$newStatus})",
                subjectType: 'Order',
                subjectId: $order->id,
                oldValues: ['order_status' => $previousStatus],
                newValues: ['order_status' => $newStatus]
            );

            $this->notifyUserOrderStatusChange(
                $order,
                $previousStatus !== null ? (string) $previousStatus : null,
                (string) $newStatus
            );
        }
    }

    /**
     * Handle the Order "deleted" event.
     */
    public function deleted(Order $order): void
    {
        $orderNumber = $order->order_number ?? $order->id;
        ActivityLogger::log(
            event: 'deleted',
            description: "تم حذف الطلب رقم #{$orderNumber}",
            subjectType: 'Order',
            subjectId: $order->id
        );
    }

    /**
     * Notify admin users about a new order.
     */
    protected function notifyAdminsNewOrder(Order $order): void
    {
        try {
            // Get all admin users
            $adminUsers = User::where('type', 'admin')
                ->orWhereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'super_admin']))
                ->get();

            if ($adminUsers->isEmpty()) {
                $adminUsers = User::where('email', 'admin@admin.com')->orWhere('id', 1)->get();
            }

            if ($adminUsers->isEmpty()) {
                Log::warning("OrderObserver: No admin users found to notify for Order ID {$order->id}");
                return;
            }

            $orderNumber  = $order->order_number ?? $order->id;
            $customerName = $order->user_name ?: ($order->user?->name ?: 'عميل');
            $totalAmount  = (float) $order->total;

            $currencySymbolAr = \App\Models\Setting::get('currency_symbol', 'ر.ع');
            $currencySymbolEn = \App\Models\Setting::get('currency_symbol', 'OMR');

            $titleAr   = "طلب جديد برقم #{$orderNumber} 🛒";
            $titleEn   = "New Order #{$orderNumber} 🛒";
            $messageAr = "وصلك طلب جديد برقم #{$orderNumber} بقيمة {$totalAmount} {$currencySymbolAr} من العميل ({$customerName})، يرجى التجهيز والمراجعة.";
            $messageEn = "New order #{$orderNumber} received for {$totalAmount} {$currencySymbolEn} from {$customerName}.";

            $orderUrl = \App\Filament\Resources\OrderResource::getUrl('edit', ['record' => $order->id]);
            $firebaseService = app(FirebaseNotificationService::class);

            foreach ($adminUsers as $admin) {
                // 1. Send Filament Dashboard Notification (bell icon in admin panel)
                try {
                    FilamentNotification::make()
                        ->title("طلب جديد برقم: #{$orderNumber} 🛒")
                        ->body("تم استلام طلب جديد بمبلغ {$totalAmount} {$currencySymbolAr} من العميل ({$customerName})")
                        ->icon('heroicon-o-shopping-bag')
                        ->iconColor('success')
                        ->actions([
                            \Filament\Actions\Action::make('view_order')
                                ->label('عرض تفاصيل الطلب 📦')
                                ->url($orderUrl)
                                ->button()
                                ->color('success')
                                ->markAsRead(),
                        ])
                        ->sendToDatabase($admin);
                } catch (\Exception $e) {
                    Log::error("Filament Notification Error for Admin {$admin->id}: " . $e->getMessage());
                }

                // 2. Create AppNotification in database
                try {
                    AppNotification::create([
                        'user_id'    => $admin->id,
                        'title_ar'   => $titleAr,
                        'title_en'   => $titleEn,
                        'message_ar' => $messageAr,
                        'message_en' => $messageEn,
                        'type'       => 'new_order',
                        'data'       => [
                            'order_id'     => (string) $order->id,
                            'order_number' => (string) $orderNumber,
                            'total'        => (string) $totalAmount,
                        ],
                        'is_read'    => false,
                    ]);
                } catch (\Exception $e) {
                    Log::error("AppNotification create error for Admin {$admin->id}: " . $e->getMessage());
                }

                // 3. Send Real-Time Firebase FCM Push Notification to Admin
                try {
                    $firebaseService->sendToUser(
                        $admin->id,
                        $titleAr,
                        $messageAr,
                        [
                            'type'         => 'new_order',
                            'order_id'     => (string) $order->id,
                            'order_number' => (string) $orderNumber,
                            'total'        => (string) $totalAmount,
                        ]
                    );
                } catch (\Exception $e) {
                    Log::error("Firebase push error for Admin {$admin->id}: " . $e->getMessage());
                }
            }

            Log::info("OrderObserver notified admins for Order #{$orderNumber}");

        } catch (\Exception $e) {
            Log::error("OrderObserver Error: " . $e->getMessage());
        }
    }

    /**
     * Notify customer via email about order status change (browser push disabled per client decision #28).
     */
    protected function notifyUserOrderStatusChange(Order $order, ?string $previousStatus = null, ?string $newStatus = null): void
    {
        $resolvedNewStatus = $newStatus ?? (string) $order->order_status;

        $this->dispatchOrderEmailAfterCommit(
            $order->id,
            fn (Order $freshOrder) => new OrderStatusUpdatedMail($freshOrder, $previousStatus, $resolvedNewStatus),
            'status-update'
        );
    }

    /**
     * Send an order-related email after database commit so items and relations are fully persisted.
     */
    private function dispatchOrderEmailAfterCommit(int $orderId, \Closure $mailableFactory, string $logContext): void
    {
        DB::afterCommit(function () use ($orderId, $mailableFactory, $logContext): void {
            try {
                $freshOrder = Order::with(['items.product', 'user', 'address'])->find($orderId);
                $email = $freshOrder?->email;
                if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    return;
                }

                $locale = OrderMailHelper::resolveLocale();
                Mail::to($email)->locale($locale)->send($mailableFactory($freshOrder));
            } catch (\Throwable $e) {
                Log::error("OrderObserver {$logContext} email error for Order {$orderId}: " . $e->getMessage());
            }
        });
    }
}

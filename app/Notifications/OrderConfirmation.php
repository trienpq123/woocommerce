<?php

namespace App\Notifications;

use App\Models\Orders;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderConfirmation extends Notification
{
    use Queueable;

    public $order;

    /**
     * Create a new notification instance.
     */
    public function __construct(Orders $order)
    {
        $this->order = $order;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $orderUrl = route('order.show', $this->order->id);

        return (new MailMessage)
            ->subject('Xác nhận đơn hàng #HSN-'.date('Ymd', strtotime($this->order->created_at)).'-'.str_pad($this->order->id, 4, '0', STR_PAD_LEFT))
            ->view('users.mails.order-confirmation', [
                'order' => $this->order,
                'orderUrl' => $orderUrl,
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'order_number' => 'HSN-'.date('Ymd', strtotime($this->order->created_at)).'-'.str_pad($this->order->id, 4, '0', STR_PAD_LEFT),
        ];
    }
}

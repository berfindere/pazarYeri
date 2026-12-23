<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;

/**
 * Sipariş onayı. Kuyruktan gönderilir; e-posta yavaşlasa da ödeme sayfası beklemez.
 */
class OrderPlaced extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Order $order)
    {
        // Sipariş transaction'ı tamamlanmadan kuyruğa girmez.
        $this->afterCommit();
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->order->loadMissing('items');

        $message = (new MailMessage)
            ->subject("Siparişiniz alındı: {$this->order->order_number}")
            ->greeting('Teşekkürler!')
            ->line('Ödemeniz alındı, satıcılar siparişinizi hazırlamaya başlayacak.');

        foreach ($this->order->items as $item) {
            $message->line("• {$item->product_name} x {$item->quantity}");
        }

        return $message
            ->line('Toplam: '.Number::format((float) $this->order->total, precision: 2, locale: 'tr').' TL')
            ->action('Siparişimi gör', route('account.orders.show', $this->order));
    }
}

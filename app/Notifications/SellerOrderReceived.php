<?php

namespace App\Notifications;

use App\Models\SubOrder;
use App\Notifications\Concerns\SendsMailAndSiteNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Yeni sipariş gelince satıcıya gider.
 */
class SellerOrderReceived extends Notification implements ShouldQueue
{
    use SendsMailAndSiteNotification;

    public function __construct(
        public readonly SubOrder $subOrder,
    ) {
        $this->afterCommit();
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Yeni siparişiniz var')
            ->line($this->text())
            ->action('Siparişi aç', $this->url());
    }

    /**
     * @return array{title: string, body: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return ['title' => 'Yeni siparişiniz var', 'body' => $this->text(), 'url' => $this->url()];
    }

    private function text(): string
    {
        return "{$this->subOrder->order->order_number} numaralı siparişte {$this->subOrder->items()->sum('quantity')} ürününüz satıldı. Onaylayıp hazırlamaya başlayabilirsiniz.";
    }

    private function url(): string
    {
        return route('seller.orders.show', $this->subOrder);
    }
}

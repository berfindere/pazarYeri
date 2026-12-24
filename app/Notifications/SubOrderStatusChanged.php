<?php

namespace App\Notifications;

use App\Enums\SubOrderStatus;
use App\Models\SubOrder;
use App\Notifications\Concerns\SendsMailAndSiteNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Alt siparişin durumu değişince müşteriye gider.
 */
class SubOrderStatusChanged extends Notification implements ShouldQueue
{
    use SendsMailAndSiteNotification;

    public function __construct(
        public readonly SubOrder $subOrder,
        // Kuyruktaki e-posta gönderilene kadar durum yine değişebilir; bu yüzden ayrıca saklanır.
        public readonly SubOrderStatus $status,
    ) {
        $this->afterCommit();
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Siparişiniz: {$this->status->label()}")
            ->line($this->text())
            ->action('Siparişimi gör', $this->url());
    }

    /**
     * @return array{title: string, body: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return ['title' => "Siparişiniz: {$this->status->label()}", 'body' => $this->text(), 'url' => $this->url()];
    }

    private function text(): string
    {
        return match ($this->status) {
            SubOrderStatus::Preparing => "{$this->subOrder->seller->store_name} siparişinizi hazırlıyor.",
            SubOrderStatus::Shipped => "{$this->subOrder->seller->store_name} siparişinizi kargoya verdi. {$this->subOrder->cargo_company}, takip no: {$this->subOrder->tracking_number}",
            SubOrderStatus::Delivered => "{$this->subOrder->seller->store_name} siparişiniz teslim edildi. Ürünleri değerlendirebilir, 14 gün içinde iade talebi açabilirsiniz.",
            SubOrderStatus::Cancelled => "{$this->subOrder->seller->store_name} siparişinizi iptal etti. Ödemeniz kartınıza iade edildi.",
            default => "{$this->subOrder->seller->store_name} siparişinizin durumu: {$this->status->label()}",
        };
    }

    private function url(): string
    {
        return route('account.orders.show', $this->subOrder->order);
    }
}

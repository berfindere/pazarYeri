<?php

namespace App\Notifications;

use App\Enums\SellerStatus;
use App\Models\Seller;
use App\Notifications\Concerns\SendsMailAndSiteNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Mağaza başvurusu sonuçlanınca başvurana gider.
 */
class SellerApplicationReviewed extends Notification implements ShouldQueue
{
    use SendsMailAndSiteNotification;

    public function __construct(
        public readonly Seller $seller,
        public readonly SellerStatus $status,
    ) {
        $this->afterCommit();
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title())
            ->line($this->text())
            ->action($this->isApproved() ? 'Satıcı panelini aç' : 'Başvurumu aç', $this->url());
    }

    /**
     * @return array{title: string, body: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title(), 'body' => $this->text(), 'url' => $this->url()];
    }

    private function isApproved(): bool
    {
        return $this->status === SellerStatus::Approved;
    }

    private function title(): string
    {
        return $this->isApproved() ? 'Mağazanız onaylandı' : 'Mağaza başvurunuz reddedildi';
    }

    private function text(): string
    {
        return $this->isApproved()
            ? "\"{$this->seller->store_name}\" mağazası açıldı. Ürünlerinizi ekleyip satışa başlayabilirsiniz."
            : "\"{$this->seller->store_name}\" başvurusu onaylanmadı. Bilgilerinizi düzeltip yeniden gönderebilirsiniz.";
    }

    private function url(): string
    {
        return $this->isApproved() ? route('seller.dashboard') : route('seller.apply');
    }
}

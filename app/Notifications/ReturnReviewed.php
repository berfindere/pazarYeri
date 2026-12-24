<?php

namespace App\Notifications;

use App\Enums\ReturnStatus;
use App\Models\ReturnRequest;
use App\Notifications\Concerns\SendsMailAndSiteNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;

/**
 * Satıcı iadeyi sonuçlandırınca müşteriye gider.
 */
class ReturnReviewed extends Notification implements ShouldQueue
{
    use SendsMailAndSiteNotification;

    public function __construct(
        public readonly ReturnRequest $returnRequest,
    ) {
        $this->afterCommit();
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->isApproved() ? 'İade talebiniz onaylandı' : 'İade talebiniz reddedildi')
            ->line($this->text())
            ->action('Siparişimi gör', $this->url());
    }

    /**
     * @return array{title: string, body: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return ['title' => $this->isApproved() ? 'İade talebiniz onaylandı' : 'İade talebiniz reddedildi', 'body' => $this->text(), 'url' => $this->url()];
    }

    private function isApproved(): bool
    {
        return $this->returnRequest->status === ReturnStatus::Approved;
    }

    private function text(): string
    {
        return $this->isApproved()
            ? "{$this->returnRequest->orderItem->product_name} için ".Number::format((float) $this->returnRequest->refund_amount, precision: 2, locale: 'tr').' TL kartınıza iade edildi.'
            : "{$this->returnRequest->orderItem->product_name} için açtığınız iade talebi satıcı tarafından reddedildi.";
    }

    private function url(): string
    {
        return route('account.orders.show', $this->returnRequest->orderItem->subOrder->order);
    }
}

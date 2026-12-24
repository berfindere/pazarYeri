<?php

namespace App\Notifications;

use App\Models\ReturnRequest;
use App\Notifications\Concerns\SendsMailAndSiteNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Müşteri iade talebi açınca satıcıya gider.
 */
class ReturnRequested extends Notification implements ShouldQueue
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
            ->subject('Yeni iade talebi')
            ->line($this->text())
            ->action('Talebi incele', $this->url());
    }

    /**
     * @return array{title: string, body: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return ['title' => 'Yeni iade talebi', 'body' => $this->text(), 'url' => $this->url()];
    }

    private function text(): string
    {
        return "{$this->returnRequest->orderItem->product_name} için iade talebi açıldı.";
    }

    private function url(): string
    {
        return route('seller.returns');
    }
}

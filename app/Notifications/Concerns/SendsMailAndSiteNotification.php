<?php

namespace App\Notifications\Concerns;

use Illuminate\Bus\Queueable;

/**
 * E-posta kuyruktan gider, site içi bildirim ise hemen yazılır; kuyruk
 * çalışmasa da müşteri bildirimi sitede görür.
 */
trait SendsMailAndSiteNotification
{
    use Queueable;

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }
}

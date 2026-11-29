<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NotifikasiBinaro extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $jenis,
        private readonly string $judul,
        private readonly string $pesan,
        private readonly string $url,
        private readonly array $metadata = [],
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'jenis' => $this->jenis,
            'judul' => $this->judul,
            'pesan' => $this->pesan,
            'url' => $this->url,
            'metadata' => $this->metadata,
        ];
    }
}

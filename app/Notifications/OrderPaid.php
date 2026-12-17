<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPaid extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Order $order)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $orderCode = $this->order->order_code ?? ('#' . $this->order->id);
        $totalFormatted = 'Rp ' . number_format((float) $this->order->total, 0, ',', '.');

        return (new MailMessage)
            ->subject("Pembayaran Berhasil — Pesanan {$orderCode}")
            ->greeting("Halo {$notifiable->name},")
            ->line("Pembayaran untuk pesanan {$orderCode} sebesar {$totalFormatted} telah kami terima.")
            ->line('Pesanan kamu sedang diproses lebih lanjut.')
            ->action('Lihat Detail Pesanan', url("/orders/{$this->order->order_code}"))
            ->line('Terima kasih telah berbelanja di TokoKu.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'order_code' => $this->order->order_code,
            'total' => $this->order->total,
        ];
    }
}

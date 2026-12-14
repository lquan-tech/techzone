<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

class OrderUpdate extends Mailable implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(
        public string $code,
        public string $status,
        public string $payment,
        public int $total,
        public ?string $tracking,
        public string $link,
    ) {}

    public static function sendAfterCommit(Order $order): void
    {
        if (blank($order->email)) {
            return;
        }
        DB::afterCommit(function () use ($order) {
            try {
                $path = $order->user_id
                    ? route('checkout.success', $order->code, false)
                    : URL::temporarySignedRoute('checkout.success', now()->addDays(7), ['code' => $order->code], false);
                Mail::to($order->email)->queue(new self(
                    $order->code, $order->statusLabel(), $order->paymentLabel(), (int) $order->total,
                    $order->tracking_number, rtrim(config('app.url'), '/').$path,
                ));
            } catch (Throwable $exception) {
                // The order is committed. A transport outage must not send the buyer back to checkout.
                report($exception);
            }
        });
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "TECHZONE · {$this->code} · {$this->status} · {$this->payment}");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.order-update');
    }
}

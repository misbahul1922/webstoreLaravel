<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderInvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $trackingUrl;
    public string $statusLabel;
    public string $headingText;
    public string $introText;

    public function __construct(
        public Order $order,
        public bool $isStatusUpdate = false,
        ?string $trackingUrl = null,
    ) {
        $this->order->loadMissing('items');
        $this->trackingUrl = $trackingUrl ?: self::buildTrackingUrl($this->order);

        $status = $this->order->status ?? 'pending';

        $this->statusLabel = match ($status) {
            'pending' => 'Menunggu Pembayaran / Konfirmasi',
            'progressed' => 'Sedang Diproses & Dikemas',
            'delivery' => 'Barang Sedang Dikirim',
            'completed' => 'Pesanan Selesai & Diterima',
            'cancelled' => 'Pesanan Dibatalkan',
            default => ucfirst($status),
        };

        if ($this->isStatusUpdate) {
            $this->headingText = match ($status) {
                'progressed' => 'Pesanan Anda Sedang Diproses',
                'delivery' => 'Pesanan Anda Sedang Dikirim',
                'completed' => 'Pesanan Anda Telah Selesai',
                'cancelled' => 'Pesanan Anda Dibatalkan',
                default => 'Pembaruan Status Pesanan',
            };

            $this->introText = match ($status) {
                'progressed' => "Halo {$this->order->customer_name}, pesanan **{$this->order->invoice_number}** sedang kami siapkan dan kemas.",
                'delivery' => "Halo {$this->order->customer_name}, pesanan **{$this->order->invoice_number}** sudah diserahkan ke kurir dan sedang dalam perjalanan ke alamat Anda.",
                'completed' => "Halo {$this->order->customer_name}, pesanan **{$this->order->invoice_number}** telah selesai. Terima kasih telah berbelanja!",
                'cancelled' => "Halo {$this->order->customer_name}, pesanan **{$this->order->invoice_number}** telah dibatalkan.",
                default => "Halo {$this->order->customer_name}, status pesanan **{$this->order->invoice_number}** telah diperbarui menjadi **{$this->statusLabel}**.",
            };
        } else {
            $this->headingText = "Invoice Pesanan #{$this->order->invoice_number}";
            $this->introText = "Halo **{$this->order->customer_name}**, terima kasih telah berbelanja! Simpan email ini sebagai bukti invoice dan gunakan nomor invoice di bawah untuk melacak status pengiriman pesanan Anda.";
        }
    }

    public static function buildTrackingUrl(Order $order): string
    {
        $payload = [
            'invoice_number' => $order->invoice_number,
            'customer_name' => $order->customer_name,
            'shipping_address' => $order->shipping_address,
            'shipping_method' => $order->shipping_method,
            'tracking_number' => $order->tracking_number,
            'shipping_cost' => (float) $order->shipping_cost,
            'payment_method' => $order->payment_method,
            'coupon_code' => $order->coupon_code,
            'discount_amount' => (float) ($order->discount_amount ?? 0),
            'subtotal' => (float) $order->subtotal,
            'total' => (float) $order->total,
            'status' => $order->status ?? 'pending',
            'created_at' => $order->created_at?->toIso8601String() ?? now()->toIso8601String(),
            'items' => $order->items->map(fn ($item) => [
                'product_sku' => $item->product_sku,
                'product_name' => $item->product_name,
                'price' => (float) $item->price,
                'quantity' => (int) $item->quantity,
            ])->values()->all(),
        ];

        $encoded = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $encoded, (string) config('app.key'));

        return route('order-tracking', [
            'invoice' => $order->invoice_number,
            'ref' => $encoded.'.'.$sig,
        ]);
    }

    public function envelope(): Envelope
    {
        $subject = $this->isStatusUpdate
            ? "[{$this->statusLabel}] Update Pesanan #{$this->order->invoice_number}"
            : "Invoice Pesanan #{$this->order->invoice_number} - ".config('app.name');

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.orders.invoice',
        );
    }
}

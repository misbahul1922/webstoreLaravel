<?php

namespace App\Livewire;

use App\Mail\OrderInvoiceMail;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Title;
use Livewire\Component;

class OrderConfirmed extends Component
{
    public ?Order $order = null;
    public ?string $customerEmail = null;
    public bool $mailSent = false;
    public ?string $trackingUrl = null;

    /**
     * Mount component and load last order from database or serverless session snapshot.
     */
    public function mount()
    {
        $orderId = session('last_order_id');
        if ($orderId) {
            $this->order = Order::with('items.product.media')->find($orderId);
        }

        if (! $this->order && is_array($snapshot = session('last_order_snapshot'))) {
            $order = new Order([
                'invoice_number' => $snapshot['invoice_number'] ?? '',
                'customer_name' => $snapshot['customer_name'] ?? '',
                'shipping_address' => $snapshot['shipping_address'] ?? '',
                'shipping_method' => $snapshot['shipping_method'] ?? '',
                'tracking_number' => $snapshot['tracking_number'] ?? null,
                'shipping_cost' => $snapshot['shipping_cost'] ?? 0,
                'payment_method' => $snapshot['payment_method'] ?? '',
                'coupon_code' => $snapshot['coupon_code'] ?? null,
                'discount_amount' => $snapshot['discount_amount'] ?? 0,
                'subtotal' => $snapshot['subtotal'] ?? ($snapshot['total'] ?? 0),
                'total' => $snapshot['total'] ?? 0,
                'status' => $snapshot['status'] ?? 'pending',
            ]);
            $order->created_at = Carbon::parse($snapshot['created_at'] ?? now());

            $items = collect($snapshot['items'] ?? [])->map(fn (array $item) => new OrderItem($item));
            $order->setRelation('items', $items);

            $this->order = $order;
        }

        $this->customerEmail = session('last_order_email') ?: $this->order?->customer_email;
        $this->mailSent = (bool) session('last_order_mail_sent', false);
        $this->trackingUrl = session('last_order_tracking_url')
            ?: ($this->order ? OrderInvoiceMail::buildTrackingUrl($this->order) : null);
    }

    #[Title('Order Confirmed')]
    public function render()
    {
        return view('livewire.order-confirmed', [
            'order' => $this->order,
            'customerEmail' => $this->customerEmail,
            'mailSent' => $this->mailSent,
            'trackingUrl' => $this->trackingUrl,
        ]);
    }
}

<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

class OrderTracking extends Component
{
    #[Url(as: 'invoice')]
    public string $invoiceNumber = '';

    public ?Order $order = null;
    public bool $searched = false;

    public function mount(): void
    {
        if (trim($this->invoiceNumber) !== '') {
            $this->searchOrder();
        }
    }

    public function searchOrder(): void
    {
        $code = strtoupper(trim($this->invoiceNumber));
        $this->invoiceNumber = $code;

        if ($code === '') {
            $this->order = null;
            $this->searched = false;
            return;
        }

        $this->searched = true;

        $found = Order::with('items.product.media')
            ->whereRaw('UPPER(invoice_number) = ?', [$code])
            ->first();

        if ($found) {
            $this->order = $found;
            return;
        }

        // Fallback to recent checkout session snapshot on stateless serverless hosts
        $snapshot = session('last_order_snapshot');
        if (is_array($snapshot) && strtoupper((string) ($snapshot['invoice_number'] ?? '')) === $code) {
            $order = new Order([
                'invoice_number' => $snapshot['invoice_number'] ?? $code,
                'customer_name' => $snapshot['customer_name'] ?? 'Customer',
                'shipping_address' => $snapshot['shipping_address'] ?? '-',
                'shipping_method' => $snapshot['shipping_method'] ?? '-',
                'tracking_number' => $snapshot['tracking_number'] ?? null,
                'shipping_cost' => $snapshot['shipping_cost'] ?? 0,
                'payment_method' => $snapshot['payment_method'] ?? '-',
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
            return;
        }

        $this->order = null;
    }

    public function selectDemo(string $invoice): void
    {
        $this->invoiceNumber = $invoice;
        $this->searchOrder();
    }

    #[Title('Lacak Pesanan')]
    public function render()
    {
        return view('livewire.order-tracking');
    }
}

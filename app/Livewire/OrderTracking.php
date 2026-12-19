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

    #[Url(as: 'ref')]
    public string $refToken = '';

    public ?Order $order = null;
    public bool $searched = false;

    public function mount(): void
    {
        if (trim($this->invoiceNumber) !== '' || trim($this->refToken) !== '') {
            $this->searchOrder();
        }
    }

    public function searchOrder(): void
    {
        $code = strtoupper(trim($this->invoiceNumber));
        $this->invoiceNumber = $code;

        if ($code === '' && trim($this->refToken) === '') {
            $this->order = null;
            $this->searched = false;
            return;
        }

        $this->searched = true;

        if ($code !== '') {
            $found = Order::with('items.product.media')
                ->whereRaw('UPPER(invoice_number) = ?', [$code])
                ->first();

            if ($found) {
                $this->order = $found;
                return;
            }
        }

        // Fallback 1: signed ref token from email/confirmation link (works across stateless serverless containers)
        if ($snapshot = $this->decodeSignedRef($this->refToken)) {
            $snapCode = strtoupper((string) ($snapshot['invoice_number'] ?? ''));
            if ($code === '' || $snapCode === $code) {
                $this->invoiceNumber = $snapCode;
                $this->order = $this->hydrateOrderFromSnapshot($snapshot, $snapCode);
                return;
            }
        }

        // Fallback 2: recent checkout session snapshot
        $snapshot = session('last_order_snapshot');
        if (is_array($snapshot) && strtoupper((string) ($snapshot['invoice_number'] ?? '')) === $code) {
            $this->order = $this->hydrateOrderFromSnapshot($snapshot, $code);
            return;
        }

        $this->order = null;
    }

    public function selectDemo(string $invoice): void
    {
        $this->refToken = '';
        $this->invoiceNumber = $invoice;
        $this->searchOrder();
    }

    protected function decodeSignedRef(string $token): ?array
    {
        $token = trim($token);
        if ($token === '' || ! str_contains($token, '.')) {
            return null;
        }

        [$encoded, $sig] = explode('.', $token, 2);
        $expected = hash_hmac('sha256', $encoded, (string) config('app.key'));
        if (! hash_equals($expected, $sig)) {
            return null;
        }

        $padded = strtr($encoded, '-_', '+/').str_repeat('=', (4 - strlen($encoded) % 4) % 4);
        $json = base64_decode($padded, true);
        if ($json === false) {
            return null;
        }

        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : null;
    }

    protected function hydrateOrderFromSnapshot(array $snapshot, string $code): Order
    {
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

        return $order;
    }

    #[Title('Lacak Pesanan')]
    public function render()
    {
        return view('livewire.order-tracking');
    }
}

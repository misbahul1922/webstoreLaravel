<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Title;
use Livewire\Component;

class OrderConfirmed extends Component
{
    public ?Order $order = null;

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
                'total' => $snapshot['total'] ?? 0,
                'payment_method' => $snapshot['payment_method'] ?? '',
            ]);
            $order->created_at = Carbon::parse($snapshot['created_at'] ?? now());

            $items = collect($snapshot['items'] ?? [])->map(fn (array $item) => new OrderItem($item));
            $order->setRelation('items', $items);

            $this->order = $order;
        }
    }

    #[Title('Order Confirmed')]
    public function render()
    {
        return view('livewire.order-confirmed', [
            'order' => $this->order,
        ]);
    }
}

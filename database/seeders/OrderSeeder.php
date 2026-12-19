<?php

namespace Database\Seeders;

use App\Models\Order;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $demoOrders = [
            [
                'invoice_number' => 'INV-DEMO-PROGRESSED',
                'customer_name' => 'Andi Pratama',
                'customer_email' => 'andi@example.com',
                'customer_phone' => '081234567801',
                'shipping_address' => 'Jl. Sudirman No. 45, Surabaya, 60271',
                'shipping_method' => 'JNT - REG (2-3 Day)',
                'tracking_number' => null,
                'shipping_cost' => 15000,
                'payment_method' => 'QRIS',
                'coupon_code' => null,
                'discount_amount' => 0,
                'subtotal' => 275000,
                'total' => 290000,
                'status' => 'progressed',
                'items' => [
                    [
                        'product_sku' => 'BAG-003',
                        'product_name' => 'Mini Backpack Premium',
                        'price' => 275000,
                        'quantity' => 1,
                    ],
                ],
            ],
            [
                'invoice_number' => 'INV-DEMO-DELIVERY',
                'customer_name' => 'Siti Rahmawati',
                'customer_email' => 'siti@example.com',
                'customer_phone' => '081234567802',
                'shipping_address' => 'Jl. Diponegoro No. 18, Bandung, 40115',
                'shipping_method' => 'JNT - YES (1-2 Day)',
                'tracking_number' => 'JP8829104421',
                'shipping_cost' => 25000,
                'payment_method' => 'Bank Transfer - BCA',
                'coupon_code' => 'WELCOME10',
                'discount_amount' => 35000,
                'subtotal' => 350000,
                'total' => 340000,
                'status' => 'delivery',
                'items' => [
                    [
                        'product_sku' => 'BAG-001',
                        'product_name' => 'Leather Crossbody Bag',
                        'price' => 350000,
                        'quantity' => 1,
                    ],
                ],
            ],
            [
                'invoice_number' => 'INV-DEMO-COMPLETED',
                'customer_name' => 'Budi Santoso',
                'customer_email' => 'budi@example.com',
                'customer_phone' => '081234567803',
                'shipping_address' => 'Jl. Malioboro No. 99, Yogyakarta, 55271',
                'shipping_method' => 'JNT - REG (2-3 Day)',
                'tracking_number' => 'JP7710293845',
                'shipping_cost' => 15000,
                'payment_method' => 'Virtual Account BCA',
                'coupon_code' => 'HEMAT25K',
                'discount_amount' => 25000,
                'subtotal' => 310000,
                'total' => 300000,
                'status' => 'completed',
                'items' => [
                    [
                        'product_sku' => 'WLT-001',
                        'product_name' => 'Slim Bifold Wallet',
                        'price' => 185000,
                        'quantity' => 1,
                    ],
                    [
                        'product_sku' => 'BAG-002',
                        'product_name' => 'Canvas Tote Bag',
                        'price' => 125000,
                        'quantity' => 1,
                    ],
                ],
            ],
        ];

        foreach ($demoOrders as $data) {
            $items = $data['items'];
            unset($data['items']);

            $order = Order::firstOrCreate(
                ['invoice_number' => $data['invoice_number']],
                $data
            );

            if ($order->items()->count() === 0) {
                foreach ($items as $item) {
                    $order->items()->create($item);
                }
            }
        }
    }
}

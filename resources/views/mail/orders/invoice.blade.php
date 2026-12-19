@component('mail::message')
# {{ $headingText }}

{!! $introText !!}

@component('mail::panel')
**Nomor Invoice:** `{{ $order->invoice_number }}`  
**Status Pesanan:** {{ $statusLabel }}  
**Tanggal:** {{ $order->created_at?->format('d M Y, H:i') ?? now()->format('d M Y, H:i') }}  
**Kurir:** {{ $order->shipping_method }}  
@if($order->tracking_number)
**Nomor Resi:** `{{ $order->tracking_number }}`
@endif
@endcomponent

## Detail Produk

@component('mail::table')
| Produk | Qty | Harga | Subtotal |
| :--- | :---: | ---: | ---: |
@foreach ($order->items as $item)
| {{ $item->product_name }} (`{{ $item->product_sku }}`) | {{ $item->quantity }} | {{ \Illuminate\Support\Number::currency((float) $item->price, 'IDR') }} | {{ \Illuminate\Support\Number::currency((float) $item->price * (int) $item->quantity, 'IDR') }} |
@endforeach
@endcomponent

## Ringkasan Pembayaran

- **Metode Pembayaran:** {{ $order->payment_method }}
- **Subtotal:** {{ \Illuminate\Support\Number::currency((float) $order->subtotal, 'IDR') }}
@if((float) ($order->discount_amount ?? 0) > 0)
- **Diskon{{ $order->coupon_code ? ' (' . $order->coupon_code . ')' : '' }}:** -{{ \Illuminate\Support\Number::currency((float) $order->discount_amount, 'IDR') }}
@endif
- **Ongkos Kirim:** {{ \Illuminate\Support\Number::currency((float) $order->shipping_cost, 'IDR') }}
- **Total Pembayaran:** **{{ \Illuminate\Support\Number::currency((float) $order->total, 'IDR') }}**

@if (! $isStatusUpdate && str_contains(strtolower((string) $order->payment_method), 'bank transfer'))
## Instruksi Transfer Bank

- **Bank:** {{ str_contains(strtolower($order->payment_method), 'bca') ? 'Bank Central Asia (BCA)' : 'Bank Negara Indonesia (BNI)' }}
- **Atas Nama:** Rezza Kurniawan
- **No. Rekening:** {{ str_contains(strtolower($order->payment_method), 'bca') ? '7145-0982-11' : '0238-9911-22' }}
- **Nominal Transfer:** **{{ \Illuminate\Support\Number::currency((float) $order->total, 'IDR') }}**
@endif

## Alamat Pengiriman

{{ $order->customer_name }} ({{ $order->customer_phone }})  
{{ $order->shipping_address }}

@component('mail::button', ['url' => $trackingUrl, 'color' => 'primary'])
Lacak Status Pesanan
@endcomponent

Atau kunjungi halaman lacak paket secara manual di {{ route('order-tracking') }} dan masukkan nomor invoice **`{{ $order->invoice_number }}`**.

Terima kasih telah berbelanja di **{{ config('app.name') }}**!
@endcomponent

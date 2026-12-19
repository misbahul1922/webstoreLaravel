<div class="container mx-auto max-w-[65rem] w-full px-4 sm:px-6 lg:px-8 py-10">
    <!-- Header & Search Card -->
    <div class="bg-white dark:bg-neutral-900 rounded-2xl shadow-xs border border-gray-200 dark:border-neutral-800 p-6 sm:p-8">
        <div class="text-center max-w-xl mx-auto">
            <span class="inline-flex items-center gap-1.5 py-1 px-3 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400 mb-3">
                Lacak Pengiriman Real-Time
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 dark:text-white">
                Lacak Status Pesanan Anda
            </h1>
            <p class="mt-2 text-sm text-gray-600 dark:text-neutral-400">
                Masukkan nomor invoice untuk melihat apakah pesanan sedang diproses, sudah dikirim oleh kurir, atau sudah selesai diterima.
            </p>
        </div>

        <form wire:submit.prevent="searchOrder" class="mt-6 max-w-xl mx-auto">
            <div class="flex flex-col sm:flex-row gap-2.5">
                <input
                    type="text"
                    wire:model="invoiceNumber"
                    placeholder="Contoh: INV-DEMO-DELIVERY"
                    class="flex-1 py-2.5 px-4 text-sm bg-white border border-gray-300 rounded-lg text-gray-900 focus:border-blue-500 focus:ring-blue-500 dark:bg-neutral-800 dark:border-neutral-700 dark:text-white uppercase font-mono"
                >
                <button
                    type="submit"
                    class="py-2.5 px-6 inline-flex justify-center items-center gap-x-2 text-sm font-semibold rounded-lg bg-blue-600 text-white hover:bg-blue-700 cursor-pointer transition whitespace-nowrap"
                >
                    <span>Lacak Pesanan</span>
                    <div wire:loading wire:target="searchOrder,selectDemo" class="animate-spin inline-block size-4 border-2 border-current border-t-transparent text-white rounded-full" role="status"></div>
                </button>
            </div>
        </form>

        <!-- Quick Demo Invoice Chips -->
        <div class="mt-5 flex flex-wrap items-center justify-center gap-2 text-xs text-gray-500 dark:text-neutral-400">
            <span>Coba nomor invoice demo:</span>
            <button type="button" wire:click="selectDemo('INV-DEMO-PROGRESSED')" class="px-2.5 py-1 rounded-md bg-sky-50 text-sky-700 hover:bg-sky-100 dark:bg-sky-900/30 dark:text-sky-300 font-mono font-medium cursor-pointer transition">
                INV-DEMO-PROGRESSED (Diproses)
            </button>
            <button type="button" wire:click="selectDemo('INV-DEMO-DELIVERY')" class="px-2.5 py-1 rounded-md bg-indigo-50 text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-900/30 dark:text-indigo-300 font-mono font-medium cursor-pointer transition">
                INV-DEMO-DELIVERY (Dikirim)
            </button>
            <button type="button" wire:click="selectDemo('INV-DEMO-COMPLETED')" class="px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-900/30 dark:text-emerald-300 font-mono font-medium cursor-pointer transition">
                INV-DEMO-COMPLETED (Selesai)
            </button>
        </div>
    </div>

    <!-- Result Section -->
    @if ($order)
        @php
            $status = $order->status ?? 'pending';
            $isCancelled = $status === 'cancelled';

            $stepIndex = match ($status) {
                'pending' => 1,
                'progressed' => 2,
                'delivery' => 3,
                'completed' => 4,
                default => 0,
            };

            $statusMeta = match ($status) {
                'pending' => ['label' => 'Menunggu Konfirmasi / Pembayaran', 'badge' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300', 'desc' => 'Pesanan Anda telah tercatat dan sedang menunggu konfirmasi pembayaran sebelum dikemas.'],
                'progressed' => ['label' => 'Sedang Diproses & Dikemas', 'badge' => 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300', 'desc' => 'Pembayaran diterima! Penjual sedang menyiapkan dan mengemas barang pesanan Anda.'],
                'delivery' => ['label' => 'Barang Sedang Dikirim', 'badge' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300', 'desc' => 'Paket Anda sudah diserahkan ke kurir dan sedang dalam perjalanan menuju alamat tujuan.'],
                'completed' => ['label' => 'Pesanan Selesai & Diterima', 'badge' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300', 'desc' => 'Barang telah diterima dengan baik. Terima kasih telah berbelanja!'],
                'cancelled' => ['label' => 'Pesanan Dibatalkan', 'badge' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300', 'desc' => 'Pesanan ini telah dibatalkan. Silakan hubungi admin jika Anda membutuhkan bantuan.'],
                default => ['label' => ucfirst($status), 'badge' => 'bg-gray-100 text-gray-800', 'desc' => 'Status pesanan diperbarui oleh admin.'],
            };

            $steps = [
                1 => ['title' => 'Pesanan Dibuat', 'subtitle' => 'Menunggu pembayaran'],
                2 => ['title' => 'Sedang Diproses', 'subtitle' => 'Barang sedang dikemas'],
                3 => ['title' => 'Sedang Dikirim', 'subtitle' => 'Dalam perjalanan kurir'],
                4 => ['title' => 'Pesanan Selesai', 'subtitle' => 'Barang telah diterima'],
            ];
        @endphp

        <div class="mt-6 bg-white dark:bg-neutral-900 rounded-2xl shadow-xs border border-gray-200 dark:border-neutral-800 overflow-hidden">
            <!-- Top Order Status Banner -->
            <div class="p-6 sm:p-8 border-b border-gray-200 dark:border-neutral-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-neutral-400">Nomor Invoice</p>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white font-mono mt-0.5">{{ $order->invoice_number }}</h2>
                    <p class="text-xs text-gray-500 dark:text-neutral-400 mt-1">
                        Dipesan pada {{ $order->created_at?->format('d M Y, H:i') ?? '-' }}
                    </p>
                </div>
                <div class="sm:text-right">
                    <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-semibold {{ $statusMeta['badge'] }}">
                        {{ $statusMeta['label'] }}
                    </span>
                </div>
            </div>

            <!-- Shipping Progress Stepper -->
            <div class="p-6 sm:p-8 border-b border-gray-200 dark:border-neutral-800 bg-gray-50/60 dark:bg-neutral-950/40">
                <p class="text-sm text-gray-700 dark:text-neutral-300 mb-6">{{ $statusMeta['desc'] }}</p>

                @if ($isCancelled)
                    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 dark:bg-red-900/20 dark:border-red-800 dark:text-red-300 text-sm font-medium">
                        Pengiriman dihentikan karena pesanan berstatus Dibatalkan.
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                        @foreach ($steps as $num => $step)
                            @php
                                $done = $stepIndex >= $num;
                                $current = $stepIndex === $num;
                            @endphp
                            <div class="relative flex sm:flex-col items-start sm:items-center gap-3 sm:gap-2 p-3.5 rounded-xl border {{ $current ? 'border-blue-500 bg-blue-50/70 dark:bg-blue-950/40 dark:border-blue-500' : ($done ? 'border-emerald-200 bg-white dark:bg-neutral-900 dark:border-emerald-800/70' : 'border-gray-200 bg-white/70 dark:bg-neutral-900/60 dark:border-neutral-800 opacity-60') }}">
                                <div class="flex items-center justify-center size-8 rounded-full text-xs font-bold shrink-0 {{ $done ? ($current ? 'bg-blue-600 text-white' : 'bg-emerald-600 text-white') : 'bg-gray-200 text-gray-600 dark:bg-neutral-700 dark:text-neutral-300' }}">
                                    @if ($done && ! $current)
                                        <svg class="size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                    @else
                                        {{ $num }}
                                    @endif
                                </div>
                                <div class="sm:text-center">
                                    <p class="text-sm font-semibold {{ $done ? 'text-gray-900 dark:text-white' : 'text-gray-500 dark:text-neutral-400' }}">
                                        {{ $step['title'] }}
                                    </p>
                                    <p class="text-xs text-gray-500 dark:text-neutral-400 mt-0.5">
                                        {{ $step['subtitle'] }}
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- Tracking Number Box -->
                <div class="mt-6 p-4 rounded-xl bg-white dark:bg-neutral-900 border border-gray-200 dark:border-neutral-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <p class="text-xs uppercase font-semibold text-gray-500 dark:text-neutral-400">Kurir & Nomor Resi</p>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white mt-0.5">
                            {{ $order->shipping_method ?: '-' }}
                        </p>
                    </div>
                    <div class="sm:text-right">
                        @if ($order->tracking_number)
                            <span class="text-xs text-gray-500 dark:text-neutral-400 block">Nomor Resi:</span>
                            <span class="inline-block mt-0.5 px-3 py-1 rounded-md bg-blue-50 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300 font-mono font-bold text-sm select-all">
                                {{ $order->tracking_number }}
                            </span>
                        @else
                            <span class="text-xs font-medium text-gray-500 dark:text-neutral-400">
                                Nomor resi akan tampil setelah paket diserahkan ke kurir.
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Order Info & Items -->
            <div class="p-6 sm:p-8 grid gap-8 md:grid-cols-2">
                <div>
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-neutral-400 mb-3">
                        Detail Pengiriman & Pembayaran
                    </h3>
                    <dl class="space-y-2.5 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-gray-500 dark:text-neutral-400">Penerima</dt>
                            <dd class="font-medium text-gray-900 dark:text-white text-right">{{ $order->customer_name ?: '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-gray-500 dark:text-neutral-400">Alamat</dt>
                            <dd class="font-medium text-gray-900 dark:text-white text-right max-w-xs">{{ $order->shipping_address ?: '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-gray-500 dark:text-neutral-400">Pembayaran</dt>
                            <dd class="font-medium text-gray-900 dark:text-white text-right">{{ $order->payment_method ?: '-' }}</dd>
                        </div>
                        <div class="pt-3 mt-3 border-t border-gray-200 dark:border-neutral-800 space-y-1.5">
                            <div class="flex justify-between">
                                <span class="text-gray-500 dark:text-neutral-400">Subtotal</span>
                                <span class="font-medium text-gray-900 dark:text-white">{{ Number::currency((float) $order->subtotal, 'IDR') }}</span>
                            </div>
                            @if ((float) ($order->discount_amount ?? 0) > 0)
                                <div class="flex justify-between text-emerald-600 dark:text-emerald-400">
                                    <span>Diskon {{ $order->coupon_code ? '(' . $order->coupon_code . ')' : '' }}</span>
                                    <span class="font-medium">-{{ Number::currency((float) $order->discount_amount, 'IDR') }}</span>
                                </div>
                            @endif
                            <div class="flex justify-between">
                                <span class="text-gray-500 dark:text-neutral-400">Ongkos Kirim</span>
                                <span class="font-medium text-gray-900 dark:text-white">{{ Number::currency((float) $order->shipping_cost, 'IDR') }}</span>
                            </div>
                            <div class="flex justify-between pt-2 border-t border-gray-200 dark:border-neutral-800 text-base font-bold">
                                <span class="text-gray-900 dark:text-white">Total</span>
                                <span class="text-blue-600 dark:text-blue-400">{{ Number::currency((float) $order->total, 'IDR') }}</span>
                            </div>
                        </div>
                    </dl>
                </div>

                <div>
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-neutral-400 mb-3">
                        Produk Dipesan ({{ $order->items->count() }})
                    </h3>
                    <div class="space-y-3 max-h-[320px] overflow-y-auto pr-1">
                        @foreach ($order->items as $item)
                            <x-single-product-list :item="$item" />
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @elseif ($searched)
        <div class="mt-6 bg-white dark:bg-neutral-900 rounded-2xl shadow-xs border border-gray-200 dark:border-neutral-800 p-8 text-center">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white">Pesanan Tidak Ditemukan</h3>
            <p class="mt-1 text-sm text-gray-600 dark:text-neutral-400">
                Nomor invoice <span class="font-mono font-semibold text-gray-800 dark:text-neutral-200">{{ $invoiceNumber }}</span> tidak ditemukan. Periksa kembali nomor invoice Anda atau coba salah satu invoice demo di atas.
            </p>
        </div>
    @endif
</div>

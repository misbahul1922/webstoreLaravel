<div>
    <div class="container mx-auto max-w-[85rem] w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
        <div class="grid grid-cols-1 gap-6 lg:gap-10 lg:grid-cols-12 items-start">
            <!-- Cart Items Column -->
            <div class="lg:col-span-7 xl:col-span-8">
                <div class="flex items-center justify-between mb-4 sm:mb-5">
                    <h1 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white">Shopping Bag</h1>
                    <span class="text-xs sm:text-sm text-gray-500 dark:text-neutral-400">
                        {{ count($cart_items) }} produk
                    </span>
                </div>

                <div class="space-y-3 sm:space-y-4">
                    @forelse ($cart_items as $item)
                        <x-single-product-cart :item="$item" />
                    @empty
                        <div class="p-8 sm:p-12 text-center bg-white dark:bg-neutral-900 rounded-2xl border border-gray-200 dark:border-neutral-800">
                            <svg class="mx-auto size-12 text-gray-300 dark:text-neutral-600 mb-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <circle cx="8" cy="21" r="1" />
                                <circle cx="19" cy="21" r="1" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12" />
                            </svg>
                            <p class="text-base font-semibold text-gray-800 dark:text-white">Keranjang belanja masih kosong</p>
                            <p class="mt-1 text-sm text-gray-500 dark:text-neutral-400">Yuk pilih produk favorit Anda dari koleksi kami.</p>
                            <a href="{{ route('product-catalog') }}" wire:navigate
                                class="mt-5 inline-flex items-center justify-center px-5 py-2.5 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                                Lihat Koleksi Produk
                            </a>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Order Summary Column -->
            <div class="lg:col-span-5 xl:col-span-4 lg:sticky lg:top-24">
                <div class="p-5 sm:p-6 bg-white dark:bg-neutral-900 rounded-2xl border border-gray-200 dark:border-neutral-800 shadow-2xs">
                    <h2 class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white mb-4">Order Summary</h2>

                    <div class="space-y-4">
                        <ul class="flex flex-col">
                            <li class="inline-flex items-center px-3.5 py-3 -mt-px text-sm text-gray-800 border border-gray-200 gap-x-2 first:rounded-t-lg first:mt-0 last:rounded-b-lg dark:border-neutral-700 dark:text-neutral-200">
                                <div class="flex items-center justify-between w-full gap-2">
                                    <span class="text-gray-500 dark:text-neutral-400">Sub Total</span>
                                    <span class="font-medium">{{ $cart_subtotal_formated }}</span>
                                </div>
                            </li>
                            @if($coupon)
                                <li class="inline-flex items-center px-3.5 py-3 -mt-px text-sm text-emerald-600 border border-gray-200 gap-x-2 first:rounded-t-lg first:mt-0 last:rounded-b-lg dark:border-neutral-700 dark:text-emerald-400">
                                    <div class="flex items-center justify-between w-full gap-2">
                                        <span>Discount ({{ $coupon->code }})</span>
                                        <span class="font-semibold">-{{ $cart_discount_formated }}</span>
                                    </div>
                                </li>
                            @endif
                            <li class="inline-flex items-center px-3.5 py-3 -mt-px text-sm text-gray-800 border border-gray-200 gap-x-2 first:rounded-t-lg first:mt-0 last:rounded-b-lg dark:border-neutral-700 dark:text-neutral-200">
                                <div class="flex items-center justify-between w-full gap-2">
                                    <span class="text-gray-500 dark:text-neutral-400">Shipping</span>
                                    <span class="text-xs text-gray-500 dark:text-neutral-400">Dihitung saat checkout</span>
                                </div>
                            </li>
                            <li class="inline-flex items-center px-3.5 py-3.5 -mt-px text-base font-bold text-gray-900 bg-gray-50 border border-gray-200 gap-x-2 first:rounded-t-lg first:mt-0 last:rounded-b-lg dark:bg-neutral-800 dark:border-neutral-700 dark:text-white">
                                <div class="flex items-center justify-between w-full gap-2">
                                    <span>Total</span>
                                    <span class="text-blue-600 dark:text-blue-400">{{ $cart_total_formated }}</span>
                                </div>
                            </li>
                        </ul>

                        <!-- Coupon Input -->
                        <div>
                            @if(!$coupon)
                                <div class="flex items-center gap-2">
                                    <input type="text" wire:model="couponCode" placeholder="Kode promo (mis. WELCOME10)"
                                        class="w-full min-w-0 px-3 py-2.5 text-sm bg-white border border-gray-300 rounded-lg text-gray-900 dark:bg-neutral-800 dark:border-neutral-700 dark:text-white focus:outline-hidden focus:ring-1 focus:ring-blue-600">
                                    <button type="button" wire:click="applyCoupon"
                                        class="shrink-0 px-4 py-2.5 text-sm font-semibold text-white bg-gray-900 dark:bg-neutral-700 rounded-lg hover:bg-gray-800 dark:hover:bg-neutral-600 cursor-pointer transition whitespace-nowrap">
                                        Apply
                                    </button>
                                </div>
                                @if($couponMessage)
                                    <p class="mt-2 text-xs font-medium {{ str_contains($couponMessage, 'Invalid') ? 'text-red-500' : 'text-emerald-600 dark:text-emerald-400' }}">{{ $couponMessage }}</p>
                                @endif
                            @else
                                <div class="flex items-center justify-between gap-2 p-3 text-sm bg-emerald-50 border border-emerald-200 rounded-lg dark:bg-emerald-900/30 dark:border-emerald-800">
                                    <span class="text-emerald-800 dark:text-emerald-300 font-medium truncate">Kupon <strong>{{ $coupon->code }}</strong> aktif!</span>
                                    <button type="button" wire:click="removeCoupon" class="shrink-0 text-xs font-semibold text-red-600 dark:text-red-400 hover:underline cursor-pointer">Hapus</button>
                                </div>
                            @endif
                        </div>

                        <a href="{{ route('checkout') }}" wire:navigate
                            class="inline-flex items-center justify-center w-full px-4 py-3 text-sm font-semibold text-white bg-blue-600 border border-transparent rounded-xl cursor-pointer gap-x-2 hover:bg-blue-700 focus:outline-hidden focus:bg-blue-700 transition">
                            Checkout Now
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

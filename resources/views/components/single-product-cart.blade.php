@props(['item'])
<div class="flex items-start gap-3.5 sm:gap-5 p-3.5 sm:p-4 bg-white dark:bg-neutral-900 rounded-xl border border-gray-200 dark:border-neutral-800 shadow-2xs">
    <!-- Product Image -->
    <div class="relative size-20 sm:size-28 shrink-0 overflow-hidden rounded-lg bg-gray-100 dark:bg-neutral-800 border border-gray-100 dark:border-neutral-700">
        <img class="object-cover size-full"
            src="{{ $item->product?->cover_url ?: 'https://images.unsplash.com/photo-1546087513-2a2bc7fb6fa9?q=80&w=2487&auto=format&fit=crop&ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D' }}"
            alt="{{ $item->product?->name ?? 'Product' }}">
    </div>

    <!-- Product Info & Controls -->
    <div class="flex-1 min-w-0 flex flex-col justify-between gap-2.5">
        <!-- Top Row: Title + Delete Button -->
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <h3 class="text-sm sm:text-base font-semibold text-gray-900 dark:text-white leading-snug line-clamp-2">
                    {{ $item->product?->name ?? 'Product Name' }}
                </h3>
                <p class="mt-0.5 text-xs font-mono text-gray-500 dark:text-neutral-400">
                    {{ $item->sku }}
                </p>
            </div>

            <button type="button"
                wire:click="removeItem('{{ $item->sku }}')"
                class="shrink-0 p-1.5 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 dark:text-neutral-500 dark:hover:text-red-400 dark:hover:bg-red-950/40 focus:outline-hidden cursor-pointer transition"
                title="Hapus dari keranjang"
                aria-label="Hapus {{ $item->product?->name ?? $item->sku }}">
                <svg xmlns="http://www.w3.org/2000/svg" class="size-4 sm:size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </button>
        </div>

        <!-- Bottom Row: Price + Quantity Stepper -->
        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
            <p class="text-sm sm:text-base font-bold text-blue-600 dark:text-blue-400">
                {{ Number::currency($item->price * $item->quantity, 'IDR') }}
                @if ($item->quantity > 1)
                    <span class="block text-[11px] font-normal text-gray-500 dark:text-neutral-400">
                        {{ Number::currency($item->price, 'IDR') }} / item
                    </span>
                @endif
            </p>

            <div class="inline-flex items-center p-1 bg-gray-50 border border-gray-200 rounded-lg dark:bg-neutral-800 dark:border-neutral-700">
                <button type="button"
                    wire:click="decreaseQuantity('{{ $item->sku }}')"
                    aria-label="Kurangi jumlah"
                    class="inline-flex items-center justify-center size-7 text-gray-800 bg-white border border-gray-200 rounded-md cursor-pointer shadow-2xs hover:bg-gray-100 active:bg-gray-200 focus:outline-hidden dark:bg-neutral-900 dark:border-neutral-700 dark:text-white dark:hover:bg-neutral-700 transition">
                    <svg class="shrink-0 size-3.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14"></path>
                    </svg>
                </button>

                <input
                    class="p-0 w-8 bg-transparent border-0 text-sm font-semibold text-gray-900 text-center focus:ring-0 [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none dark:text-white"
                    style="-moz-appearance: textfield;" type="number" value="{{ $item->quantity }}" readonly>

                <button type="button"
                    wire:click="increaseQuantity('{{ $item->sku }}')"
                    aria-label="Tambah jumlah"
                    class="inline-flex items-center justify-center size-7 text-gray-800 bg-white border border-gray-200 rounded-md cursor-pointer shadow-2xs hover:bg-gray-100 active:bg-gray-200 focus:outline-hidden dark:bg-neutral-900 dark:border-neutral-700 dark:text-white dark:hover:bg-neutral-700 transition">
                    <svg class="shrink-0 size-3.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14"></path>
                        <path d="M12 5v14"></path>
                    </svg>
                </button>
            </div>
        </div>
    </div>
</div>

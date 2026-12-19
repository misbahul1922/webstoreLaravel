@props(['product'])

<a class="flex flex-col bg-white p-3 group rounded-xl border border-gray-200 hover:shadow-md dark:bg-neutral-900 dark:border-neutral-800 dark:hover:border-neutral-700 transition"
    href="{{ route('product', $product->slug) }}" wire:navigate>
    <img class="object-cover rounded-lg aspect-square bg-gray-100 dark:bg-neutral-800"
        src="{{ $product->cover_url }}"
        alt="{{ $product->name }}">
    <div class="pt-4 pb-1 px-1">
        <h3 class="text-base sm:text-lg font-bold text-gray-800 group-hover:text-blue-600 dark:text-white dark:group-hover:text-blue-400 transition">
            {{ $product->name }}
        </h3>
        <span class="text-sm text-gray-500 dark:text-neutral-400">
            {{ $product->short_desc }}
        </span>
        <p class="mt-1 font-semibold text-gray-900 dark:text-neutral-100">
            {{ $product->price_formated }}
        </p>
    </div>
</a>

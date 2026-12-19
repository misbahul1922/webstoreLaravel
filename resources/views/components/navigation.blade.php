<!-- ========== HEADER ========== -->
<header
    x-data="{
        mobileOpen: false,
        dark: document.documentElement.classList.contains('dark'),
        toggleDark() {
            this.dark = window.toggleMisbahTheme ? window.toggleMisbahTheme() : !this.dark;
        }
    }"
    @theme-changed.window="dark = $event.detail.dark"
    @keydown.escape.window="mobileOpen = false"
    class="sticky top-0 z-50 w-full bg-white/95 backdrop-blur border-b border-gray-200 dark:bg-neutral-900/95 dark:border-neutral-800">
    <nav class="relative max-w-[85rem] w-full mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16 gap-3">
            <!-- Brand -->
            <a class="flex-none text-lg sm:text-xl font-bold tracking-tight text-gray-900 focus:outline-hidden focus:opacity-80 dark:text-white"
                href="{{ route('home') }}" wire:navigate aria-label="Misbah Webstore">
                {{ config('app.name') }}
            </a>

            <!-- Desktop Navigation -->
            <div class="hidden md:flex md:items-center md:justify-end md:gap-2">
                <a class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('home') ? 'text-blue-600 bg-blue-50 dark:text-blue-400 dark:bg-blue-950/50' : 'text-gray-700 hover:text-gray-900 hover:bg-gray-100 dark:text-neutral-200 dark:hover:text-white dark:hover:bg-neutral-800' }}"
                    href="{{ route('home') }}" wire:navigate>
                    Home
                </a>

                <a class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('product-catalog', 'product') ? 'text-blue-600 bg-blue-50 dark:text-blue-400 dark:bg-blue-950/50' : 'text-gray-700 hover:text-gray-900 hover:bg-gray-100 dark:text-neutral-200 dark:hover:text-white dark:hover:bg-neutral-800' }}"
                    href="{{ route('product-catalog') }}" wire:navigate>
                    Collection
                </a>

                <a class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('order-tracking') ? 'text-blue-600 bg-blue-50 dark:text-blue-400 dark:bg-blue-950/50' : 'text-gray-700 hover:text-gray-900 hover:bg-gray-100 dark:text-neutral-200 dark:hover:text-white dark:hover:bg-neutral-800' }}"
                    href="{{ route('order-tracking') }}" wire:navigate>
                    Track Order
                </a>

                <button
                    type="button"
                    @click="toggleDark()"
                    :aria-label="dark ? 'Switch to light mode' : 'Switch to dark mode'"
                    :title="dark ? 'Mode Terang' : 'Mode Gelap'"
                    class="inline-flex items-center justify-center size-9 rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-100 dark:border-neutral-700 dark:text-amber-300 dark:hover:bg-neutral-800 cursor-pointer transition ms-1">
                    <svg x-show="!dark" class="size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
                    </svg>
                    <svg x-show="dark" x-cloak class="size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="4" />
                        <path d="M12 2v2" /><path d="M12 20v2" />
                        <path d="m4.93 4.93 1.41 1.41" /><path d="m17.66 17.66 1.41 1.41" />
                        <path d="M2 12h2" /><path d="M20 12h2" />
                        <path d="m6.34 17.66-1.41 1.41" /><path d="m19.07 4.93-1.41 1.41" />
                    </svg>
                </button>

                <div class="ms-1">
                    <livewire:cart-count />
                </div>
            </div>

            <!-- Mobile Right Actions (Theme Toggle + Cart + Hamburger Button) -->
            <div class="flex items-center gap-2 md:hidden">
                <button
                    type="button"
                    @click="toggleDark()"
                    :aria-label="dark ? 'Switch to light mode' : 'Switch to dark mode'"
                    class="inline-flex items-center justify-center size-9 rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-100 dark:border-neutral-700 dark:text-amber-300 dark:hover:bg-neutral-800 cursor-pointer transition">
                    <svg x-show="!dark" class="size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
                    </svg>
                    <svg x-show="dark" x-cloak class="size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="4" />
                        <path d="M12 2v2" /><path d="M12 20v2" />
                        <path d="m4.93 4.93 1.41 1.41" /><path d="m17.66 17.66 1.41 1.41" />
                        <path d="M2 12h2" /><path d="M20 12h2" />
                        <path d="m6.34 17.66-1.41 1.41" /><path d="m19.07 4.93-1.41 1.41" />
                    </svg>
                </button>

                <livewire:cart-count />

                <button
                    type="button"
                    @click="mobileOpen = !mobileOpen"
                    :aria-expanded="mobileOpen.toString()"
                    aria-controls="mobile-nav-menu"
                    aria-label="Toggle navigation"
                    class="inline-flex items-center justify-center size-10 rounded-lg border border-gray-200 text-gray-800 hover:bg-gray-100 active:bg-gray-200 focus:outline-hidden focus:ring-2 focus:ring-blue-500 dark:text-white dark:border-neutral-700 dark:hover:bg-neutral-800 cursor-pointer transition">
                    <svg x-show="!mobileOpen" class="size-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" x2="21" y1="6" y2="6" />
                        <line x1="3" x2="21" y1="12" y2="12" />
                        <line x1="3" x2="21" y1="18" y2="18" />
                    </svg>
                    <svg x-show="mobileOpen" x-cloak class="size-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18" />
                        <path d="m6 6 12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Dropdown Navigation -->
        <div
            id="mobile-nav-menu"
            x-show="mobileOpen"
            x-cloak
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
            @click.outside="mobileOpen = false"
            class="md:hidden border-t border-gray-200 dark:border-neutral-800 py-3">
            <div class="flex flex-col space-y-1">
                <a @click="mobileOpen = false"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('home') ? 'text-blue-600 bg-blue-50 dark:text-blue-400 dark:bg-blue-950/50' : 'text-gray-800 hover:bg-gray-100 dark:text-neutral-200 dark:hover:bg-neutral-800' }}"
                    href="{{ route('home') }}" wire:navigate>
                    <svg class="shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8" />
                        <path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                    </svg>
                    Home
                </a>

                <a @click="mobileOpen = false"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('product-catalog', 'product') ? 'text-blue-600 bg-blue-50 dark:text-blue-400 dark:bg-blue-950/50' : 'text-gray-800 hover:bg-gray-100 dark:text-neutral-200 dark:hover:bg-neutral-800' }}"
                    href="{{ route('product-catalog') }}" wire:navigate>
                    <svg class="shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z" />
                        <path d="M3 6h18" />
                        <path d="M16 10a4 4 0 0 1-8 0" />
                    </svg>
                    Collection
                </a>

                <a @click="mobileOpen = false"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('order-tracking') ? 'text-blue-600 bg-blue-50 dark:text-blue-400 dark:bg-blue-950/50' : 'text-gray-800 hover:bg-gray-100 dark:text-neutral-200 dark:hover:bg-neutral-800' }}"
                    href="{{ route('order-tracking') }}" wire:navigate>
                    <svg class="shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2" />
                        <path d="M15 18H9" />
                        <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14" />
                        <circle cx="17" cy="18" r="2" />
                        <circle cx="7" cy="18" r="2" />
                    </svg>
                    Track Order
                </a>
            </div>
        </div>
    </nav>
</header>
<!-- ========== END HEADER ========== -->

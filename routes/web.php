<?php

use App\Http\Controllers\ProductController;
use App\Livewire\Cart;
use App\Livewire\ProductCatalog;
use App\Livewire\Homepage;
use App\Livewire\ProductDetail;
use App\Livewire\Checkout;
use App\Livewire\Page;
use App\Livewire\OrderConfirmed;
use App\Livewire\OrderTracking;
use Illuminate\Support\Facades\Route;

Route::get('/', Homepage::class)->name('home');
Route::get('/product', ProductCatalog::class)->name('product-catalog');
Route::get('/product/{product:slug}', ProductDetail::class)->name('product');
Route::get('/cart', Cart::class)->name('cart');
Route::get('/checkout', Checkout::class)->name('checkout');
Route::get('/order-confirmed', OrderConfirmed::class)->name('order-confirmed');
Route::get('/track-order', OrderTracking::class)->name('order-tracking');
Route::get('/page', Page::class)->name('page');

Route::get('/up-db', function () {
    try {
        return response()->json([
            'ok' => true,
            'driver' => config('database.default'),
            'pdo_pgsql' => extension_loaded('pdo_pgsql'),
            'products' => \App\Models\Product::count(),
            'stored_files' => \Illuminate\Support\Facades\Schema::hasTable('stored_files')
                ? \Illuminate\Support\Facades\DB::table('stored_files')->count()
                : 0,
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'ok' => false,
            'driver' => config('database.default'),
            'pdo_pgsql' => extension_loaded('pdo_pgsql'),
            'error_class' => get_class($e),
            'error_code' => $e->getCode(),
            'error_hint' => preg_replace('/(password|pass)=[^\s;&]+/i', '$1=***', $e->getMessage()),
        ], 500);
    }
});

// Serve product media from local static files, ephemeral /tmp, or persistent database storage
Route::get('/demo-media/{path}', function (string $path) {
    $safePath = ltrim(str_replace('..', '', $path), '/');

    foreach ([
        storage_path('app/public/'.$safePath),
        public_path('demo-media/'.$safePath),
    ] as $candidate) {
        if (is_file($candidate)) {
            return response()->file($candidate, [
                'Cache-Control' => 'public, max-age=31536000, immutable',
            ]);
        }
    }

    if (\Illuminate\Support\Facades\Schema::hasTable('stored_files')) {
        $row = \Illuminate\Support\Facades\DB::table('stored_files')
            ->select('contents', 'mime_type')
            ->where('path', $safePath)
            ->first();

        if ($row) {
            $binary = base64_decode((string) $row->contents, true);
            if ($binary !== false) {
                return response($binary, 200, [
                    'Content-Type' => $row->mime_type ?: 'application/octet-stream',
                    'Cache-Control' => 'public, max-age=31536000, immutable',
                ]);
            }
        }
    }

    abort(404);
})->where('path', '.*');

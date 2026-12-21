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

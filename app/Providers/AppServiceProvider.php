<?php

namespace App\Providers;

use App\Contract\CartServiceInterface;
use App\Filesystem\DatabaseFilesystemAdapter;
use App\Models\User;
use App\Service\SessionCartService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Number;
use Illuminate\Support\ServiceProvider;
use League\Flysystem\Filesystem;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(CartServiceInterface::class, SessionCartService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::unguard();
        Number::useCurrency('IDR');

        Storage::extend('database', function ($app, array $config) {
            $adapter = new DatabaseFilesystemAdapter($config['url'] ?? '/demo-media');
            $flysystem = new Filesystem($adapter, $config);

            return new FilesystemAdapter($flysystem, $adapter, $config);
        });

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Auto-migrate & seed Neon PostgreSQL once on Vercel cold boot if tables aren't initialized yet
        if ((isset($_ENV['VERCEL']) || getenv('VERCEL')) && config('database.default') === 'pgsql' && ! file_exists('/tmp/.pg_ready')) {
            $this->bootstrapPostgresDatabase();
        }
    }

    protected function bootstrapPostgresDatabase(): void
    {
        try {
            if (! Schema::hasTable('stored_files') || ! Schema::hasTable('users')) {
                Artisan::call('migrate', ['--force' => true, '--no-interaction' => true]);
            }

            if (Schema::hasTable('users') && User::count() === 0) {
                Artisan::call('db:seed', ['--class' => 'UserSeeder', '--force' => true, '--no-interaction' => true]);
            }

            if (Schema::hasTable('coupons') && \App\Models\Coupon::count() === 0) {
                Artisan::call('db:seed', ['--class' => 'CouponSeeder', '--force' => true, '--no-interaction' => true]);
            }

            if (Schema::hasTable('products') && \App\Models\Product::count() === 0) {
                Artisan::call('db:seed', ['--class' => 'ProductSeeder', '--force' => true, '--no-interaction' => true]);
            }

            @file_put_contents('/tmp/.pg_ready', (string) time());
        } catch (\Throwable $e) {
            Log::error('Postgres auto-bootstrap failed: '.$e->getMessage());
        }
    }
}

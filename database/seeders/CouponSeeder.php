<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        Coupon::firstOrCreate(
            ['code' => 'WELCOME10'],
            [
                'type' => 'percentage',
                'value' => 10,
                'min_purchase' => 50000,
                'usage_limit' => null,
                'used_count' => 0,
                'is_active' => true,
                'valid_from' => now()->subDay(),
                'valid_until' => now()->addYears(5),
            ]
        );

        Coupon::firstOrCreate(
            ['code' => 'HEMAT25K'],
            [
                'type' => 'fixed',
                'value' => 25000,
                'min_purchase' => 100000,
                'usage_limit' => null,
                'used_count' => 0,
                'is_active' => true,
                'valid_from' => now()->subDay(),
                'valid_until' => now()->addYears(5),
            ]
        );
    }
}

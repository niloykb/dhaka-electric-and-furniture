<?php

namespace Database\Seeders;

use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Role::findOrCreate('owner', 'web');
        Role::findOrCreate('employee', 'web');

        User::updateOrCreate(['email' => 'owner@dhaka.test'], [
            'name' => 'Owner',
            'password' => 'password',
            'discount_limit' => 0,
        ])->syncRoles('owner');

        foreach (['Shop 1', 'Shop 2', 'Shop 3'] as $i => $shopName) {
            $shop = Shop::firstOrCreate(['name' => $shopName], ['address' => 'Dhaka']);

            foreach ([1, 2] as $n) {
                $no = $i * 2 + $n;
                User::updateOrCreate(['email' => "employee{$no}@dhaka.test"], [
                    'name' => "Employee {$no}",
                    'password' => 'password',
                    'shop_id' => $shop->id,
                    'discount_limit' => 500,
                ])->syncRoles('employee');
            }
        }
    }
}

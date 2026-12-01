<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\EmiPlan;
use App\Models\Product;
use App\Models\Shop;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    // Default permissions every employee gets. The owner can add more per employee or per role.
    public const EMPLOYEE_PERMISSIONS = [
        'ViewAny:Product', 'View:Product',
        'ViewAny:Stock', 'View:Stock', 'Create:Stock', 'Update:Stock',
        'ViewAny:Sale', 'View:Sale', 'Create:Sale',
        'ViewAny:Customer', 'View:Customer', 'Create:Customer', 'Update:Customer',
        'ViewAny:Payment', 'View:Payment', 'Create:Payment', // record EMI payments
        'ViewAny:SaleReturn', 'View:SaleReturn', 'Create:SaleReturn', // request only — the owner approves
        // Not given by default: 'ManageDue:Sale' (partial/due payments) — the owner grants it per employee.
    ];

    public function run(): void
    {
        Role::findOrCreate('owner', 'web');
        $employeeRole = Role::findOrCreate('employee', 'web');
        foreach (self::EMPLOYEE_PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
        $employeeRole->givePermissionTo(self::EMPLOYEE_PERMISSIONS);

        User::updateOrCreate(['email' => 'owner@dhaka.test'], [
            'name' => 'Owner',
            'password' => 'password',
            'discount_limit' => 0,
        ])->syncRoles('owner');

        Permission::findOrCreate('ManageDue:Sale', 'web');

        foreach ([
            ['name' => '3 Months EMI', 'months' => 3, 'interest_rate' => 0, 'min_down_payment_percent' => 30],
            ['name' => '6 Months EMI', 'months' => 6, 'interest_rate' => 5, 'min_down_payment_percent' => 20],
            ['name' => '12 Months EMI', 'months' => 12, 'interest_rate' => 10, 'min_down_payment_percent' => 20],
        ] as $plan) {
            EmiPlan::updateOrCreate(['name' => $plan['name']], $plan);
        }

        Coupon::updateOrCreate(['code' => 'WELCOME500'], ['type' => 'fixed', 'value' => 500, 'min_purchase' => 5000]);
        Coupon::updateOrCreate(['code' => 'EID10'], ['type' => 'percent', 'value' => 10, 'max_discount' => 3000, 'min_purchase' => 10000, 'max_uses' => 50]);

        $products = collect([
            ['name' => 'Walton Refrigerator 252L', 'sku' => 'EL-001', 'category' => 'electric', 'brand' => 'Walton', 'price' => 42000],
            ['name' => 'Samsung 43" LED TV', 'sku' => 'EL-002', 'category' => 'electric', 'brand' => 'Samsung', 'price' => 48500],
            ['name' => 'Vision Ceiling Fan 56"', 'sku' => 'EL-003', 'category' => 'electric', 'brand' => 'Vision', 'price' => 4200],
            ['name' => 'Gree 1.5 Ton AC', 'sku' => 'EL-004', 'category' => 'electric', 'brand' => 'Gree', 'price' => 68000],
            ['name' => 'Segun Wood Bed (King)', 'sku' => 'FU-001', 'category' => 'furniture', 'brand' => 'Hatil', 'price' => 55000],
            ['name' => '3-Door Almirah', 'sku' => 'FU-002', 'category' => 'furniture', 'brand' => 'Otobi', 'price' => 32000],
            ['name' => 'Dining Table (6 chairs)', 'sku' => 'FU-003', 'category' => 'furniture', 'brand' => 'Regal', 'price' => 38000],
            ['name' => 'Office Chair', 'sku' => 'FU-004', 'category' => 'furniture', 'brand' => 'Otobi', 'price' => 7500],
        ])->map(fn ($p) => Product::updateOrCreate(['sku' => $p['sku']], $p));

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

            foreach ($products as $product) {
                Stock::firstOrCreate(
                    ['shop_id' => $shop->id, 'product_id' => $product->id],
                    ['quantity' => rand(0, 15)],
                );
            }
        }
    }
}

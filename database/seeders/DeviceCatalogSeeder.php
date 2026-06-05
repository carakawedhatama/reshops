<?php

namespace Database\Seeders;

use App\Models\DeviceCatalog;
use Illuminate\Database\Seeder;

class DeviceCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $devices = [
            ['Apple', 'iPhone 15 Pro Max', 'phone', 800.00],
            ['Apple', 'iPhone 15 Pro', 'phone', 700.00],
            ['Apple', 'iPhone 15', 'phone', 600.00],
            ['Apple', 'iPhone 14 Pro', 'phone', 550.00],
            ['Apple', 'iPhone 14', 'phone', 500.00],
            ['Apple', 'iPhone 13', 'phone', 400.00],
            ['Apple', 'iPhone SE (3rd gen)', 'phone', 250.00],
            ['Samsung', 'Galaxy S24 Ultra', 'phone', 750.00],
            ['Samsung', 'Galaxy S24', 'phone', 550.00],
            ['Samsung', 'Galaxy S23', 'phone', 450.00],
            ['Samsung', 'Galaxy Z Fold 5', 'phone', 900.00],
            ['Samsung', 'Galaxy Z Flip 5', 'phone', 500.00],
            ['Google', 'Pixel 8 Pro', 'phone', 450.00],
            ['Google', 'Pixel 8', 'phone', 380.00],
            ['Google', 'Pixel 7a', 'phone', 280.00],
            ['OnePlus', '12', 'phone', 500.00],

            ['Apple', 'MacBook Pro 16" M3 Max', 'laptop', 1800.00],
            ['Apple', 'MacBook Pro 14" M3', 'laptop', 1200.00],
            ['Apple', 'MacBook Air 15" M2', 'laptop', 950.00],
            ['Apple', 'MacBook Air 13" M2', 'laptop', 800.00],
            ['Lenovo', 'ThinkPad X1 Carbon Gen 11', 'laptop', 600.00],
            ['Lenovo', 'ThinkPad T14 Gen 4', 'laptop', 450.00],
            ['Dell', 'XPS 15 (9530)', 'laptop', 850.00],
            ['Dell', 'XPS 13 Plus', 'laptop', 650.00],
            ['Microsoft', 'Surface Laptop 5', 'laptop', 550.00],

            ['Apple', 'iPad Pro 12.9" M2', 'tablet', 700.00],
            ['Apple', 'iPad Air M2', 'tablet', 400.00],
            ['Apple', 'iPad (10th gen)', 'tablet', 250.00],
            ['Samsung', 'Galaxy Tab S9 Ultra', 'tablet', 600.00],
            ['Samsung', 'Galaxy Tab S9', 'tablet', 350.00],
            ['Microsoft', 'Surface Pro 9', 'tablet', 500.00],
        ];

        foreach ($devices as [$brand, $model, $category, $basePrice]) {
            DeviceCatalog::updateOrCreate(
                ['brand' => $brand, 'model' => $model],
                ['category' => $category, 'base_price' => $basePrice],
            );
        }
    }
}

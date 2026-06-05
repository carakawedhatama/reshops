<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(DeviceCatalogSeeder::class);

        Customer::factory()->create([
            'name' => 'Test Customer',
            'email' => 'test@example.com',
        ]);
    }
}

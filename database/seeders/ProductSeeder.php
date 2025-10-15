<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $suppliers = Supplier::where('is_active', true)->get();

        foreach ($suppliers as $supplier) {
            $this->createProductsForSupplier($supplier);
        }
    }

    private function createProductsForSupplier(Supplier $supplier): void
    {
        $products = $this->getProductsData($supplier);

        foreach ($products as $productData) {
            Product::create($productData);
        }
    }

    private function getProductsData(Supplier $supplier): array
    {
        $baseProducts = [
            [
                'name' => 'Wireless Bluetooth Headphones',
                'description' => 'High-quality wireless headphones with noise cancellation',
                'price' => 199.99,
                'cost_price' => 120.00,
                'category' => 'Audio',
                'brand' => 'AudioTech',
                'current_stock' => 50,
                'incoming_stock' => 25,
                'attributes' => [
                    'color' => 'Black',
                    'battery_life' => '30 hours',
                    'wireless' => true,
                    'noise_cancellation' => true,
                ],
            ],
            [
                'name' => 'USB-C Fast Charging Cable',
                'description' => '3-meter USB-C cable with fast charging support',
                'price' => 24.99,
                'cost_price' => 8.50,
                'category' => 'Accessories',
                'brand' => 'ChargeTech',
                'current_stock' => 200,
                'incoming_stock' => 100,
                'attributes' => [
                    'length' => '3 meters',
                    'fast_charging' => true,
                    'data_transfer' => true,
                ],
            ],
            [
                'name' => 'Smartphone Case',
                'description' => 'Protective smartphone case with shock absorption',
                'price' => 34.99,
                'cost_price' => 15.00,
                'category' => 'Accessories',
                'brand' => 'ProtectCase',
                'current_stock' => 75,
                'incoming_stock' => 50,
                'attributes' => [
                    'material' => 'Silicone',
                    'drop_protection' => '6 feet',
                    'color' => 'Clear',
                ],
            ],
            [
                'name' => 'Portable Power Bank',
                'description' => '20000mAh portable power bank with multiple ports',
                'price' => 79.99,
                'cost_price' => 35.00,
                'category' => 'Power',
                'brand' => 'PowerMax',
                'current_stock' => 30,
                'incoming_stock' => 20,
                'attributes' => [
                    'capacity' => '20000mAh',
                    'ports' => 3,
                    'fast_charging' => true,
                    'led_display' => true,
                ],
            ],
            [
                'name' => 'Gaming Mouse',
                'description' => 'High-precision gaming mouse with RGB lighting',
                'price' => 89.99,
                'cost_price' => 40.00,
                'category' => 'Gaming',
                'brand' => 'GameTech',
                'current_stock' => 40,
                'incoming_stock' => 15,
                'attributes' => [
                    'dpi' => 12000,
                    'rgb_lighting' => true,
                    'programmable_buttons' => 8,
                    'wireless' => false,
                ],
            ],
        ];

        $products = [];
        foreach ($baseProducts as $index => $product) {
            $products[] = array_merge($product, [
                'sku' => $supplier->code . '-' . str_pad($index + 1, 3, '0', STR_PAD_LEFT),
                'supplier_id' => $supplier->id,
                'is_active' => true,
                'last_synced_at' => now()->subDays(rand(1, 30)),
            ]);
        }

        return $products;
    }
}

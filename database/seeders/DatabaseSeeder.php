<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Clear existing data
        OrderItem::truncate();
        Order::truncate();
        Product::truncate();
        Category::truncate();
        Customer::truncate();

        // Create Categories
        $categoryNames = ['Electronics', 'Clothing', 'Books', 'Home & Garden', 'Sports'];
        $categories = collect();
        foreach ($categoryNames as $name) {
            $categories->push(Category::create(['name' => $name]));
        }

        // Create Customers
        $customers = Customer::factory(20)->create();

        // Create Products
        $products = collect();
        foreach ($categories as $category) {
            $categoryProducts = Product::factory(10)->create([
                'category_id' => $category->id,
                'price' => fake()->randomFloat(2, 10, 1000),
            ]);
            $products = $products->merge($categoryProducts);
        }

        // Create Orders with Order Items
        $startDate = now()->subMonths(3);
        $endDate = now();

        for ($i = 0; $i < 50; $i++) {
            $customer = $customers->random();
            $orderDate = fake()->dateTimeBetween($startDate, $endDate);

            $order = Order::create([
                'customer_id' => $customer->id,
                'order_date' => $orderDate,
                'total_amount' => 0, // Will be calculated
            ]);

            $orderTotal = 0;
            $itemCount = fake()->numberBetween(1, 5);

            for ($j = 0; $j < $itemCount; $j++) {
                $product = $products->random();
                $quantity = fake()->numberBetween(1, 10);
                $unitPrice = $product->price;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                ]);

                $orderTotal += $quantity * $unitPrice;
            }

            $order->update(['total_amount' => $orderTotal]);
        }
    }
}

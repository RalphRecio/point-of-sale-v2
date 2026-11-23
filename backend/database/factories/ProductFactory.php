<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Product;
use App\Models\Classification;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->word(),
            'description' => $this->faker->sentence(),
            'expiration_date' => $this->faker->dateTimeBetween(
                'first day of this month',  // Start from the first day of the current month
                'last day of next month'  // End within the next year (you can adjust the range if you want a shorter time)
            )->format('Y-m-d'),
            'classification_id' => Classification::inRandomOrder()->first()->id, // If classification exist
            'cost_price' => $this->faker->randomFloat(2, 10, 100),
            'actual_quantity' => $this->faker->numberBetween(0, 500),
            'selling_price' => $this->faker->randomFloat(2, 20, 200),
            'stock_quantity' => $this->faker->numberBetween(0, 500),
            'generic_name' => $this->faker->word(),
            'barcode' => $this->faker->unique()->ean13(),
        ];
    }
}

<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $categories = [
            ['name' => 'Work', 'color' => '#dc3545', 'description' => 'Work related tasks'],
            ['name' => 'Personal', 'color' => '#007bff', 'description' => 'Personal tasks and goals'],
            ['name' => 'Health', 'color' => '#28a745', 'description' => 'Health and fitness tasks'],
            ['name' => 'Learning', 'color' => '#ffc107', 'description' => 'Learning and development'],
            ['name' => 'Shopping', 'color' => '#17a2b8', 'description' => 'Shopping lists and errands'],
        ];

        $category = $this->faker->randomElement($categories);

        return [
            'name' => $category['name'],
            'description' => $category['description'],
            'color' => $category['color'],
        ];
    }
}

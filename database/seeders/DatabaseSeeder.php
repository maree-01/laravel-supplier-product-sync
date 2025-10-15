<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create categories first
        $categories = [
            ['name' => 'Work', 'color' => '#dc3545', 'description' => 'Work related tasks'],
            ['name' => 'Personal', 'color' => '#007bff', 'description' => 'Personal tasks and goals'],
            ['name' => 'Health', 'color' => '#28a745', 'description' => 'Health and fitness tasks'],
            ['name' => 'Learning', 'color' => '#ffc107', 'description' => 'Learning and development'],
            ['name' => 'Shopping', 'color' => '#17a2b8', 'description' => 'Shopping lists and errands'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }

        // Create test user
        $user = User::factory()->create([
            'name' => 'Demo User',
            'email' => 'demo@example.com',
            'password' => bcrypt('password')
        ]);

        // Create additional users
        $additionalUsers = User::factory(4)->create();

        // Create tasks for demo user
        Task::factory(15)->create([
            'user_id' => $user->id,
            'category_id' => fn() => Category::inRandomOrder()->first()->id,
        ]);

        // Create tasks for other users
        foreach ($additionalUsers as $additionalUser) {
            Task::factory(rand(5, 10))->create([
                'user_id' => $additionalUser->id,
                'category_id' => fn() => Category::inRandomOrder()->first()->id,
            ]);
        }
    }
}

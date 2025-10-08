<?php

namespace Database\Factories;

use App\Models\ForumPost;
use Illuminate\Database\Eloquent\Factories\Factory;

class ForumPostFactory extends Factory
{
    protected $model = ForumPost::class;

    public function definition()
    {
        return [
            'title'   => $this->faker->sentence(6),
            'content' => $this->faker->paragraph(3),
            'status'  => 'active',
            'user_id' => 1, // ќе го менуваме во seeder
        ];
    }
}

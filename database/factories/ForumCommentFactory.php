<?php

namespace Database\Factories;

use App\Models\ForumComment;
use Illuminate\Database\Eloquent\Factories\Factory;

class ForumCommentFactory extends Factory
{
    protected $model = ForumComment::class;

    public function definition()
    {
        return [
            'content' => $this->faker->sentence(10),
            'user_id' => 1,
            'post_id' => 1,
        ];
    }
}

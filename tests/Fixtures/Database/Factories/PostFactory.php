<?php

namespace Noquierouser\Compa\Tests\Fixtures\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Noquierouser\Compa\Tests\Fixtures\Models\Author;
use Noquierouser\Compa\Tests\Fixtures\Models\Post;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    protected $model = Post::class;

    public function definition(): array
    {
        return [
            'author_id' => Author::factory(),
            'number' => $this->faker->unique()->numberBetween(1, 100000),
            'published_at' => $this->faker->dateTimeBetween('-1 year'),
        ];
    }
}

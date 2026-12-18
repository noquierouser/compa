<?php

namespace Noquierouser\Compa\Tests\Fixtures\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Noquierouser\Compa\Tests\Fixtures\Models\Author;

/**
 * @extends Factory<Author>
 */
class AuthorFactory extends Factory
{
    protected $model = Author::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'code' => (string) $this->faker->numberBetween(1000, 9999),
        ];
    }
}

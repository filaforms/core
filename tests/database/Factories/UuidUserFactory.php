<?php

declare(strict_types=1);

namespace FilaForms\Core\Tests\Database\Factories;

use FilaForms\Core\Tests\Fixtures\Models\UuidUser;
use Illuminate\Database\Eloquent\Factories\Factory;

class UuidUserFactory extends Factory
{
    protected $model = UuidUser::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => bcrypt('password'),
        ];
    }
}

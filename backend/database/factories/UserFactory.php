<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * A student with a Firebase account (Firebase owns the password, so we store none).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'firebase_uid' => Str::random(28),
            'role' => 'student',
        ];
    }

    public function instructor(): static
    {
        return $this->state(['role' => 'instructor']);
    }
}

<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
final class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    private static ?string $password = null;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => self::$password ??= Hash::make('password'),
            'password_verified_at' => now(),
            'remember_token' => Str::random(10),
            'last_visited_url' => null,
            'role' => UserRole::USER,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn(array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has no password.
     */
    public function withoutPassword(): static
    {
        return $this->state(fn(array $attributes): array => [
            'password' => null,
            'password_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model's password is unverified.
     */
    public function unverifiedPassword(): static
    {
        return $this->state(fn(array $attributes): array => [
            'password_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model is an admin.
     */
    public function admin(): static
    {
        return $this->state(fn(array $attributes): array => [
            'role' => UserRole::ADMIN,
        ]);
    }

    /**
     * Indicate that the model is a demo account.
     */
    public function demo(): static
    {
        return $this->state(fn(array $attributes): array => [
            'email' => fake()->unique()->regexify('[a-z0-9]{8}') . '@demo.invalid',
        ]);
    }

    /**
     * Indicate that the model is a super admin.
     */
    public function superAdmin(): static
    {
        return $this->state(fn(array $attributes): array => [
            'role' => UserRole::SUPER_ADMIN,
        ]);
    }
}

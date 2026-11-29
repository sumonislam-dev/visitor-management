<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role_id' => fn () => static::roleId('author', 'Author'),
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'phone' => fake()->numerify('01#########'),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * A user with the Admin role (full access).
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role_id' => static::roleId('admin', 'Admin'),
        ]);
    }

    /**
     * A disabled account (cannot sign in).
     */
    public function disabled(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }

    /**
     * Find or create a role by slug and return its id.
     */
    protected static function roleId(string $slug, string $name): int
    {
        return Role::where('slug', $slug)->value('id')
            ?? Role::forceCreate(['name' => $name, 'slug' => $slug])->id;
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}

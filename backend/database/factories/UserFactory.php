<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        $username = fake()->unique()->userName();

        return [
            'nama' => fake()->name(),
            'username' => substr($username, 0, 50),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('Password#2026'),
            'peran' => User::ROLE_OPERATOR,
            'perangkat_daerah_id' => null,
            'remember_token' => Str::random(10),
        ];
    }
}

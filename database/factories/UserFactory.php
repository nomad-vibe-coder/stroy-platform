<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * Статический пароль по умолчанию для тестов/сидеров.
     *
     * Хэшируется bcrypt (каст 'hashed' дополнительно защищает
     * от повторного хэширования).
     */
    protected static ?string $password;

    /**
     * Свяжанный класс модели.
     *
     * @var class-string<User>
     */
    protected $model = User::class;

    /**
     * Определение состояния фабрики.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('+79#########'),
            'password' => static::$password ??= Hash::make('password'),
            'email_verified_at' => now(),
            'role' => Role::Client,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Роль: администратор.
     */
    public function admin(): static
    {
        return $this->state(fn () => ['role' => Role::Admin]);
    }

    /**
     * Роль: партнёр (требует partner_id в create()).
     */
    public function partner(): static
    {
        return $this->state(fn () => ['role' => Role::Partner]);
    }

    /**
     * Роль: менеджер партнёра (требует partner_id в create()).
     */
    public function partnerManager(): static
    {
        return $this->state(fn () => ['role' => Role::PartnerManager]);
    }

    /**
     * Роль: бухгалтер.
     */
    public function accountant(): static
    {
        return $this->state(fn () => ['role' => Role::Accountant]);
    }

    /**
     * Заблокированная учётная запись.
     */
    public function blocked(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}

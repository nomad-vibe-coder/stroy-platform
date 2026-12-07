<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Client>
 */
class ClientFactory extends Factory
{
    /**
     * Свяжанный класс модели.
     *
     * @var class-string<Client>
     */
    protected $model = Client::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('+79#########'),
            'source' => fake()->randomElement(['website', 'import', 'partner', 'manual']),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Клиент, закреплённый за партнёром.
     */
    public function forPartner(int $partnerId): static
    {
        return $this->state(fn () => ['assigned_partner_id' => $partnerId]);
    }

    /**
     * Клиент, назначенный менеджеру партнёра.
     */
    public function forManager(int $managerId): static
    {
        return $this->state(fn () => ['assigned_manager_id' => $managerId]);
    }
}

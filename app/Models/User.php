<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PhpOpenSourceSaver\JwtAuth\Contracts\JwtSubject;

class User extends Authenticatable implements JwtSubject
{
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Таблица в БД.
     *
     * @var string
     */
    protected $table = 'users';

    /**
     * Атрибуты, доступные для массового присвоения.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'partner_id',
        'wp_user_id',
        'is_active',
        'last_login_at',
    ];

    /**
     * Атрибуты, которые должны быть скрыты.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Список атрибутов для преобразований типов.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'password' => 'hashed',
        'role' => Role::class,
        'is_active' => 'boolean',
    ];

    /*
    |--------------------------------------------------------------------------
    | Связи
    |--------------------------------------------------------------------------
    */

    /**
     * Партнёрская компания (для ролей partner и partner_manager).
     */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /**
     * Клиенты, закреплённые за партнёром.
     */
    public function assignedClients(): HasMany
    {
        return $this->hasMany(Client::class, 'assigned_partner_id');
    }

    /**
     * Клиенты, закреплённые за менеджером партнёра.
     */
    public function managedClients(): HasMany
    {
        return $this->hasMany(Client::class, 'assigned_manager_id');
    }

    /**
     * Сделки, введённые пользователем.
     */
    public function createdDeals(): HasMany
    {
        return $this->hasMany(Deal::class, 'created_by');
    }

    /**
     * Задачи, назначенные пользователю.
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }

    /*
    |--------------------------------------------------------------------------
    | Хелперы ролей (матрица прав, раздел 4 ТЗ)
    |--------------------------------------------------------------------------
    */

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isPartner(): bool
    {
        return $this->role === Role::Partner;
    }

    public function isPartnerManager(): bool
    {
        return $this->role === Role::PartnerManager;
    }

    public function isAccountant(): bool
    {
        return $this->role === Role::Accountant;
    }

    public function isClient(): bool
    {
        return $this->role === Role::Client;
    }

    /**
     * Пользователь активен (не заблокирован).
     */
    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    /*
    |--------------------------------------------------------------------------
    | JWT (аутентификация API, п. 6.1 ТЗ)
    |--------------------------------------------------------------------------
    */

    /**
     * Идентификатор пользователя для JWT.
     */
    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    /**
     * Кастомные claims JWT.
     *
     * @return array<string, mixed>
     */
    public function getJWTCustomClaims(): array
    {
        return [
            'role' => $this->role?->value,
            'partner_id' => $this->partner_id,
        ];
    }

    /**
     * Фабрика для тестов и сидеров.
     *
     * @return class-string<UserFactory>
     */
    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }
}

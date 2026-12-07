# Строительная платформа — Этап 1 (каркас)

Веб-платформа строительного проекта: **CRM партнёров + партнёрская
система + личные кабинеты клиентов** (ТЗ v1.0 от 07.12.2026).

**Статус: Этап 1 выполнен** — работающий каркас, схема БД, вход по ролям.

| Слой | Технология |
|---|---|
| Бэкенд | Laravel 10+ (PHP 8.2) |
| БД | PostgreSQL 15 |
| Кэш / очереди | Redis, Laravel Queue (database) |
| Аутентификация | JWT (`php-open-source-saver/jwt-auth`) |
| Инфраструктура | Docker Compose: nginx, php-fpm, postgres, redis, queue-worker |
| Фронтенд | Этап 2: Vue 3 + Inertia.js (сейчас — API + приветственная страница) |

## Что входит в Этап 1 (п. 8 ТЗ)

- [x] Проектирование БД: 16 таблиц (см. [docs/database-schema.md](docs/database-schema.md))
- [x] Авторизация по JWT: вход, регистрация клиента, refresh, logout
- [x] 5 ролей и матрица прав: middleware `role:*` + policies + SQL-скоупы
- [x] Каркас приложения: маршруты, контроллеры, ресурсы, аудит-логгер
- [x] Docker-инфраструктура: `docker-compose.yml` + образ PHP 8.2
- [x] Health-check `/api/health` (БД, Redis, очередь)
- [x] Смоук-тесты: авторизация, права доступа, статусы сделок, health
- [x] Демо-данные (сидер) и инструкция по развёртыванию

## Быстрый старт

**Требования:** Docker Desktop (Windows/macOS) или Docker Engine + Compose (Linux).

### Windows (PowerShell)

```powershell
.\scripts\setup.ps1
```

### Linux / вручную

```bash
cp .env.example .env
docker compose build
docker compose up -d db redis
docker compose run --rm app composer install --no-interaction --prefer-dist
docker compose run --rm app php artisan key:generate --force
docker compose run --rm app php artisan migrate --seed --force
docker compose up -d
```

Скрипт дополнительно сгенерирует `JWT_SECRET` в `.env`.
Если он не заполнен вручную:

```bash
docker compose run --rm app php artisan jwt:secret --force
```

### Проверка

| URL | Назначение |
|---|---|
| http://localhost:8080 | Приветственная страница |
| http://localhost:8080/api/health | Состояние сервисов |
| http://localhost:8080/api/auth/login | Вход (POST) |

## Демонстрационные учётные записи

Пароль у всех: **`password`** (после `migrate --seed`).

| Роль | Email |
|---|---|
| Администратор | `admin@platform.local` |
| Партнёр | `partner@platform.local` |
| Менеджер партнёра | `manager@platform.local` |
| Бухгалтер | `accountant@platform.local` |
| Клиент | `client@platform.local` |

```bash
# Вход и запрос списка клиентов
TOKEN=$(curl -s -X POST http://localhost:8080/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@platform.local","password":"password"}' | grep -o '"token":"[^"]*"' | cut -d'"' -f4)

curl http://localhost:8080/api/clients -H "Authorization: Bearer $TOKEN"
```

## Тесты (smoke, раздел 10 ТЗ)

```bash
docker compose run --rm app php artisan test
```

Набор: `EnumsTest` (статусы сделок, роли), `LoginTest` (вход по ролям,
блокировки, лимит попыток, регистрация), `RoleAccessTest` (матрица прав:
админ/партнёр/менеджер/бухгалтер/клиент), `HealthTest`.

## Структура проекта

```
├── app/
│   ├── Console/            # Ядро консоли, задачи
│   ├── Enums/              # Role, DealStatus, DealSource, TaskStatus
│   ├── Exceptions/         # Обработчик (JSON-ошибки API)
│   ├── Http/
│   │   ├── Controllers/Api # Auth, Health, Clients, Admin/Users
│   │   ├── Middleware/      # EnsureRole (role:admin,...)
│   │   ├── Requests/       # Login, Register
│   │   └── Resources/      # JSON-ресурсы
│   ├── Models/             # 16 моделей (User, Client, Deal, ...)
│   ├── Policies/           # ClientPolicy, DealPolicy
│   ├── Providers/          # App, Auth (политики), Route (лимиты)
│   └── Services/Audit/     # Аудит ключевых операций
├── config/                 # Конфигурация Laravel + CORS + WordPress
├── database/
│   ├── factories/          # UserFactory, ClientFactory
│   ├── migrations/         # 16 миграций (схема БД)
│   └── seeders/            # Демо-данные и пользователи всех ролей
├── docker/
│   ├── nginx/default.conf  # Статика + прокси на php-fpm
│   └── php/                # Dockerfile PHP 8.2-fpm + расширения
├── docs/
│   ├── database-schema.md  # Схема БД, ER-диаграмма, правила комиссий
│   └── api-and-roles.md    # Эндпоинты, матрица прав, примеры curl
├── routes/                 # api.php, web.php, console.php
├── scripts/setup.ps1       # Быстрый старт (Windows)
├── tests/                  # Unit + Feature (smoke)
├── docker-compose.yml
└── .env.example            # Шаблон окружения
```

## Полезные команды

```bash
docker compose run --rm app php artisan migrate        # миграции
docker compose run --rm app php artisan migrate:rollback
docker compose run --rm app php artisan test           # тесты
docker compose run --rm app php artisan tinker         # REPL
docker compose logs -f app queue                       # логи
docker compose down                                    # остановить
docker compose down -v                                 # остановить + удалить данные БД
```

## Типовые проблемы

| Симптом | Решение |
|---|---|
| `MissingAppKeyException` | `docker compose run --rm app php artisan key:generate --force` |
| Ошибка «JWT secret not set» | `docker compose run --rm app php artisan jwt:secret --force` |
| Порт 8080 занят | Задайте `NGINX_PORT=8090` в `.env` |
| Изменения в коде не видны | Файлы примонтированы; при смене composer.json повторите `composer install` |
| Тесты падают на Redis | Запускайте тесты через compose: там поднят Redis |

## Дальше (по ТЗ)

- **Этап 2** — CRM партнёра: клиенты, сделки, задачи, дашборд, рассылки
- **Этап 3** — ЛК клиента: бонусы, история, акции, QR-идентификация, PWA
- **Этап 4** — Биллинг и комиссии, отчёты Excel/PDF, админ-панель,
  аналитика, CSV-импорт, интеграция с WordPress

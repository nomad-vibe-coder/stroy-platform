# Строительная платформа — Этапы 1–2 (каркас + CRM партнёра)

Веб-платформа строительного проекта: **CRM партнёров + партнёрская
система + личные кабинеты клиентов** (ТЗ v1.0 от 07.12.2026).

**Статус: Этапы 1–2 выполнены** — каркас с ролями + работающая CRM
партнёра: клиенты, сделки, задачи, канбан, дашборд, e-mail-рассылки
на Vue 3 + Inertia.

**Репозиторий:** https://github.com/oskar2023god-hue/stroy-platform
**Демо-витрина (GitHub Pages):** https://oskar2023god-hue.github.io/stroy-platform/
**Демо-пакет для заказчика:** [Klentu/README.md](Klentu/README.md)

| Слой | Технология |
|---|---|
| Бэкенд | Laravel 10+ (PHP 8.2) |
| БД | PostgreSQL 15 |
| Кэш / очереди | Redis, Laravel Queue (database) + queue-worker |
| Аутентификация | JWT для API (`php-open-source-saver/jwt-auth`), session для веба |
| Инфраструктура | Docker Compose: nginx, php-fpm, postgres, redis, queue-worker, mailpit |
| Фронтенд | Vue 3 + Inertia.js + Tailwind CSS (Vite, mobile-first) |

## Что входит в Этап 1 (п. 8 ТЗ)

- [x] Проектирование БД: 16 таблиц (см. [docs/database-schema.md](docs/database-schema.md))
- [x] Авторизация по JWT: вход, регистрация клиента, refresh, logout
- [x] 5 ролей и матрица прав: middleware `role:*` + policies + SQL-скоупы
- [x] Каркас приложения: маршруты, контроллеры, ресурсы, аудит-логгер
- [x] Docker-инфраструктура: `docker-compose.yml` + образ PHP 8.2
- [x] Health-check `/api/health` (БД, Redis, очередь)
- [x] Смоук-тесты: авторизация, права доступа, статусы сделок, health
- [x] Демо-данные (сидер) и инструкция по развёртыванию

## Что входит в Этап 2 (п. 5.1–5.5, 6.1 ТЗ)

- [x] Клиенты: список с фильтрами (этап, дата последней покупки, сумма
      покупок, источник) и поиском по имени/телефону/email
- [x] Карточка клиента: контакты, назначения, история покупок, задачи,
      заметки, редактирование
- [x] Сделки: ручной ввод + конечный автомат статусов
      «новая → подтверждена → оплачена → закрыта/отменена» (422 на
      недопустимый переход)
- [x] Задачи и напоминания: привязка к клиенту, фильтры включая
      просроченные, статусы, `completed_at`
- [x] Канбан по этапам строительства: drag & drop карточек →
      `PATCH /clients/{id}/stage` с историей (кто/когда/откуда→куда)
- [x] Дашборд партнёра: метрики за 7/30/90 дней, сделки по статусам,
      задачи, начисления; для бухгалтера/клиента — restricted-страница
- [x] E-mail-рассылки через очередь (`SendMailingJob` → SMTP → mailpit):
      статусы в очереди/отправляется/отправлена/ошибка, фильтры
      получателей (этап, источник), `scope=all` — только админ
- [x] Веб-вход по session + 12 Vue-страниц (Inertia), меню по ролям
- [x] Общая логика API и веба: скоупы `visibleTo`/`applyFilters`,
      сервисы `DashboardMetrics`/`KanbanBoard`
- [x] Тесты `Stage2Test` (16 сценариев) — всего 44 теста зелёные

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
npm install && npm run build   # фронтенд (Node.js 18+)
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
| http://localhost:8080/login | Веб-вход в CRM (Inertia) |
| http://localhost:8080/dashboard | Дашборд партнёра |
| http://localhost:8080/clients | Клиенты (фильтры, поиск) |
| http://localhost:8080/kanban | Канбан по этапам |
| http://localhost:8080/api/health | Состояние сервисов |
| http://localhost:8080/api/auth/login | Вход (POST, JWT) |
| http://localhost:8025 | Mailpit — письма рассылок |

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

### Сценарий демонстрации Этапа 2

1. Войдите на `http://localhost:8080/login` как `partner@platform.local` /
   `password` → откроется дашборд с метриками за 30 дней.
2. **Клиенты** — отфильтруйте по источнику/сумме, найдите клиента поиском,
   откройте карточку, добавьте сделку и задачу.
3. **Канбан** — перетащите карточку клиента в другой этап; история
   сохранится (видна в карточке: «История этапов»).
4. **Сделки** — переведите сделку «Новая → Подтверждена → Оплачена →
   Закрыта»; недопустимый переход сервер отклонит (422).
5. **Задачи** — отметьте задачу «Выполнена» или включите фильтр
   «Только просроченные».
6. **Рассылки** — создайте рассылку (получатели «Мои клиенты»), статус
   сменится «В очереди → Отправлена», письмо придёт в mailpit
   `http://localhost:8025`.
7. Для сравнения — вход `accountant@platform.local`: дашборд
   restricted, разделы CRM недоступны (403).

## Тесты (smoke, раздел 10 ТЗ)

```bash
docker compose run --rm app php artisan test
```

Набор: `EnumsTest` (статусы сделок, роли), `LoginTest` (вход по ролям,
блокировки, лимит попыток, регистрация), `RoleAccessTest` (матрица прав:
админ/партнёр/менеджер/бухгалтер/клиент), `HealthTest`,
`Stage2Test` (Этап 2: веб-вход и сессия, restricted-дашборд, фильтры
клиентов, конечный автомат сделок, scoping, просроченные задачи, канбан
и история этапов, метрики дашборда, очередь рассылок, 403 для
недоступных ролей). Итого: **44 теста, 241 утверждение**.

Тесты идут на sqlite in-memory (`phpunit.xml`), БД контейнера не
затрагиваются.

## Структура проекта

```
├── app/
│   ├── Console/            # Ядро консоли, задачи
│   ├── Enums/              # Role, DealStatus, DealSource, TaskStatus
│   ├── Exceptions/         # Обработчик (JSON-ошибки API)
│   ├── Http/
│   │   ├── Controllers/Api # Auth, Health, Clients, Deals, Tasks, Kanban,
│   │   │                   # Dashboard, Mailings, Admin/Users
│   │   ├── Controllers/Web # Auth, Dashboard, Client, Kanban, Deal, Task, Mailing
│   │   ├── Middleware/      # EnsureRole (role:admin,...), HandleInertiaRequests
│   │   ├── Requests/       # Login, Register, Store/Update*, Change*Status
│   │   └── Resources/      # JSON-ресурсы (Client, Deal, Task, Mailing, ...)
│   ├── Jobs/               # SendMailingJob — рассылки через очередь
│   ├── Mail/               # MailingMessage + шаблон emails/mailing.blade.php
│   ├── Models/             # 17 моделей (User, Client, Deal, Mailing, ...)
│   ├── Policies/           # Client, Deal, Task, Mailing политики
│   ├── Providers/          # App, Auth (политики), Route (лимиты)
│   └── Services/
│       ├── Audit/          # Аудит ключевых операций
│       └── Crm/            # DashboardMetrics, KanbanBoard
├── config/                 # Конфигурация Laravel + CORS + WordPress
├── database/
│   ├── factories/          # UserFactory, ClientFactory
│   ├── migrations/         # 17 миграций (схема БД)
│   └── seeders/            # Демо-данные и пользователи всех ролей
├── docker/
│   ├── nginx/default.conf  # Статика + прокси на php-fpm
│   └── php/                # Dockerfile PHP 8.2-fpm + расширения
├── docs/
│   ├── database-schema.md  # Схема БД, ER-диаграмма, правила комиссий
│   └── api-and-roles.md    # Эндпоинты, матрица прав, примеры curl
├── resources/
│   ├── css/app.css         # Tailwind + базовые классы (btn, input, card)
│   ├── js/
│   │   ├── Layouts/        # AppLayout — меню по ролям, flash, mobile
│   │   ├── Components/     # Modal, Pagination
│   │   └── Pages/          # 12 страниц: Auth, Dashboard, Clients, Kanban,
│   │                       # Deals, Tasks, Mailings
│   └── views/              # app.blade.php, emails/, errors/
├── routes/                 # api.php, web.php, console.php
├── scripts/setup.ps1       # Быстрый старт (Windows)
├── tests/                  # Unit + Feature (Этап 1 + Этап 2)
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
| `Vite manifest not found` | Соберите фронтенд: `npm install && npm run build` |
| Изменения в коде не видны | Файлы примонтированы; при смене composer.json повторите `composer install` |
| Тесты падают на Redis | Запускайте тесты через compose: там поднят Redis |

## Дальше (по ТЗ)

- [x] **Этап 1** — каркас: БД, авторизация, роли, Docker *(выполнен)*
- [x] **Этап 2** — CRM партнёра: клиенты, сделки, задачи, дашборд,
      рассылки, канбан *(выполнен)*
- **Этап 3** — ЛК клиента: регистрация, бонусы, история покупок, акции,
  QR-идентификация
- **Этап 4** — Биллинг и комиссии, отчёты Excel/PDF, админ-панель,
  аналитика, CSV-импорт/экспорт, интеграция с WordPress, финальная приёмка

# API и матрица прав — Этапы 1–2

Аутентификация **API**: JWT (`Authorization: Bearer <token>`).
Аутентификация **веба** (Этап 2): session — стандартный вход Inertia.
Лимиты: API — 60 запросов/мин, вход — 5 попыток/мин на email (п. 6.2 ТЗ).

## Эндпоинты

| Метод | Путь | Доступ | Описание |
|---|---|---|---|
| GET | `/api/health` | публично | Проверка БД / Redis / очереди |
| POST | `/api/auth/login` | публично | Вход → JWT (throttle 5/мин) |
| POST | `/api/auth/register` | публично | Регистрация клиента + карточка CRM |
| GET | `/api/auth/me` | любой вошедший | Текущий пользователь |
| POST | `/api/auth/refresh` | любой вошедший | Продление JWT |
| POST | `/api/auth/logout` | любой вошедший | Инвалидация токена |
| GET | `/api/clients` | admin, partner, partner_manager | Список с фильтрами/поиском |
| POST | `/api/clients` | admin, partner | Создание клиента |
| GET | `/api/clients/{id}` | по политике (свои) | Карточка: контакты, этап, сделки, задачи |
| PATCH | `/api/clients/{id}` | по политике | Обновление карточки |
| PATCH | `/api/clients/{id}/stage` | `changeStage` | Смена этапа + запись в историю |
| GET | `/api/deals` | admin, partner, partner_manager | Сделки с фильтрами |
| POST | `/api/deals` | `DealPolicy::create` | Ручной ввод сделки |
| PATCH | `/api/deals/{id}/status` | по политике | Конечный автомат статусов |
| GET | `/api/tasks` | admin, partner, partner_manager | Задачи (+ `overdue=1`) |
| POST | `/api/tasks` | `TaskPolicy::create` | Новая задача/напоминание |
| PATCH | `/api/tasks/{id}/status` | по политике | Смена статуса (done → `completed_at`) |
| GET | `/api/kanban` | CRM-роли | Доска: этапы → клиенты |
| GET | `/api/dashboard` | CRM-роли (403 для бухгалтера/клиента) | Метрики за 7/30/90 дней |
| GET | `/api/mailings` | CRM-роли | История рассылок (только свои) |
| POST | `/api/mailings` | CRM-роли (`scope=all` — админ) | Рассылка → очередь |
| GET | `/api/mailings/{id}` | по политике | Детали рассылки |
| GET | `/api/admin/users` | **только admin** | Пользователи и роли |

### Фильтры `GET /api/clients`

| Параметр | Описание |
|---|---|
| `q` | Поиск по имени / телефону / email (в PG — регистронезависимый `ilike`) |
| `stage_id` | Этап строительства |
| `source` | Источник (website / qr / import / manual / referral) |
| `min_amount` | Сумма подтверждённых+оплаченных+закрытых сделок от |
| `partner_id` | Партнёр (только для админа) |
| `purchased_since` | Клиенты с покупками после даты |
| `per_page` | 1–100, по умолчанию 15 |

Фильтры сделок: `status`, `client_id`, `category_id`, `date_from`,
`date_to`, `q`. Задач: `status`, `overdue=1`, `due_before`.

### Конечный автомат статусов сделки

```
new ──→ confirmed ──→ paid ──→ closed
  │         │
  └──→ cancelled ←──┘
```

Недопустимый переход → **422** с `errors.status`.

## Веб-маршруты (Этап 2, Inertia + session)

| Группа | Маршруты |
|---|---|
| guest | `GET/POST /login`, `GET/POST /register` |
| auth | `POST /logout`, `GET /dashboard`, `GET /clients`, `GET /clients/{id}`, `POST /clients`, `PATCH /clients/{id}`, `PATCH /clients/{id}/stage`, `GET /kanban`, `GET /deals`, `POST /deals`, `PATCH /deals/{id}/status`, `GET /tasks`, `POST /tasks`, `PATCH /tasks/{id}/status`, `GET /mailings`, `POST /mailings` |

Экраны (Vue): `Auth/Login`, `Auth/Register`, `Dashboard`,
`Clients/Index`, `Clients/Show`, `Kanban/Index`, `Deals/Index`,
`Tasks/Index`, `Mailings/Index`.

## Матрица прав (раздел 4 ТЗ) → реализация

| Функция | Админ | Партнёр | Менеджер | Бухгалтер | Клиент | Реализация |
|---|---|---|---|---|---|---|
| Управление пользователями и ролями | ✅ | — | — | — | — | `role:admin` middleware |
| Настройка комиссий, категорий, тарифов | ✅ | — | — | — | — | этап 4 (admin-роуты) |
| Просмотр всех клиентов | ✅ все | свои | назначенные | — | — | `ClientPolicy` + скоуп в `ClientController` |
| Ввод сделок | ✅ | ✅ | ✅ | — | — | `DealPolicy::create` |
| Просмотр начислений/выплат | ✅ | свои | — | ✅ | — | политики этапа 4 |
| Выгрузка финансовых отчётов | ✅ | свои | — | ✅ | — | этап 4 (Excel/PDF) |
| Аналитика по платформе | ✅ | по своим | — | — | — | этап 4 |
| ЛК клиента, бонусы, история | — | — | — | — | ✅ | этап 3 |
| Генерация QR-кода | — | — | — | — | ✅ | этап 3 |

### Уровни контроля

1. **Middleware** `role:admin,...` — грубая проверка роли на маршруте.
2. **Policies** (`ClientPolicy`, `DealPolicy`) — объектный доступ («свой/чужой»).
3. **Скоупы в контроллерах** — `where assigned_partner_id = ...` для партнёра,
   `where assigned_manager_id = ...` для менеджера (списки всегда фильтруются
   на уровне SQL, а не в представлении).

## Примеры (curl)

```bash
# Вход
curl -X POST http://localhost:8080/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@platform.local","password":"password"}'

# Список клиентов (замените TOKEN)
curl http://localhost:8080/api/clients \
  -H "Authorization: Bearer TOKEN"

# Пользователи — только админ
curl http://localhost:8080/api/admin/users \
  -H "Authorization: Bearer TOKEN"
```

## Коды ответов

| Код | Значение |
|---|---|
| 200 / 201 | Успех |
| 401 | Нет токена / неверные учётные данные / истёк JWT |
| 403 | Роль или владение объектом запрещают доступ; аккаунт заблокирован |
| 422 | Ошибки валидации (поля + сообщения) |
| 429 | Превышен лимит попыток |
| 503 | Health-check: недоступен один из сервисов |

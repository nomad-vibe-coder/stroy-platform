# Схема базы данных — Этап 1

Платформа: **CRM партнёров + партнёрская система + ЛК клиента** (ТЗ v1.0).
СУБД: **PostgreSQL 15** (тесты — SQLite in-memory).

## ER-диаграмма (Mermaid)

```mermaid
erDiagram
    users ||--o{ clients : "partner_id / manager_id"
    partners ||--o{ users : "состав партнёра"
    partners ||--o{ clients : "assigned_partner_id"
    construction_stages ||--o{ clients : "stage_id"
    clients ||--o{ client_stage_history : "история этапов"
    construction_stages ||--o{ client_stage_history : "from/to"
    clients ||--o{ deals : "история покупок"
    partners ||--o{ deals : "сделки партнёра"
    product_categories ||--o{ deals : "категория"
    users ||--o{ deals : "created_by / manager_id"
    deals ||--o| commission_calculations : "1 к 1"
    partners ||--o{ commission_calculations : "начисления"
    commission_rules ||--o{ commission_calculations : "rule_id"
    partners ||--o{ commission_rules : "индивидуальные правила"
    product_categories ||--o{ commission_rules : "ставки по категориям"
    partners ||--o{ payouts : "выплаты"
    payouts ||--o{ commission_calculations : "payout_id"
    clients ||--o{ tasks : "задачи"
    clients ||--o{ bonuses : "бонусы"
    clients ||--o{ qr_tokens : "QR-идентификация"
    qr_tokens ||--o| deals : "used_deal_id"
    deals ||--o{ bonuses : "источник начисления"
    construction_stages ||--o{ promotions : "целевой этап"
    users ||--o{ audit_logs : "аудит"
    users ||--o{ import_logs : "импорт CSV"
```

## Таблицы

| Таблица | Назначение | Раздел ТЗ |
|---|---|---|
| `users` | Пользователи всех 5 ролей, JWT, блокировка (`is_active`), `wp_user_id` для SSO | 4, 5.6, 6.2 |
| `partners` | Партнёрские компании: контакты, статус, группа комиссий | 3, 5.1 |
| `construction_stages` | Этапы строительства (фундамент → стены → кровля → отделка) | 3, 5.1 |
| `product_categories` | Категории товаров/услуг для сделок и комиссий | 5.1, 5.3 |
| `clients` | Карточки клиентов CRM: контакты, этап, закрепления, заметки | 5.1 |
| `client_stage_history` | Кто и когда менял этап клиента | 5.1 |
| `deals` | Сделки: сумма, категория, дата, источник (qr/manual/import), статус | 5.1, 5.3 |
| `commission_rules` | Правила комиссий: фикс. %, прогрессивная шкала, категория, партнёр/группа | 5.3 |
| `commission_calculations` | Начисления по сделкам (1 сделка = 1 начисление) | 5.3 |
| `payouts` | Выплаты партнёрам за период | 5.3 |
| `tasks` | Задачи/напоминания CRM, сроки, просроченные | 5.1 |
| `bonuses` | Движения бонусов клиента (начисление/списание/корректировка) | 5.2 |
| `promotions` | Персональные акции и предложения | 5.2 |
| `qr_tokens` | Краткоживущие подписанные QR-токены (TTL 5 мин, одноразовые) | 5.2 |
| `audit_logs` | Аудит ключевых операций (сделки, выплаты, смена прав, входы) | 6.2 |
| `import_logs` | Импорт CSV: счётчики и лог ошибок строк | 5.4 |
| `jobs`, `failed_jobs` | Очередь задач (уведомления через SMTP) | 5.5 |
| `cache`, `cache_locks` | Кэш (при CACHE_DRIVER=database) | 6.1 |
| `password_reset_tokens` | Восстановление пароля по email | 5.2 |
| `migrations` | Журнал миграций | — |

## Статусы сделки (автомат)

```
new (новая) ──► confirmed (подтверждена) ──► paid (оплачена) ──► closed (закрыта)
     │                    │
     └────────────────────┴──────────► cancelled (отменена)
```

- Комиссия считается по статусам `confirmed`, `paid`, `closed`.
- Сделки **не удаляются** — только меняют статус (`DealPolicy::delete = false`).

## Правила комиссий (`commission_rules`)

| Поле | Смысл |
|---|---|
| `partner_id` | Индивидуальное правило партнёра (NULL — глобальное) |
| `partner_group` | Правило для группы партнёров |
| `category_id` | Ставка для категории (NULL — все категории) |
| `min_amount` / `max_amount` | Диапазон суммы сделки (прогрессивная шкала) |
| `rate_percent` | Ставка, % |
| `priority` | Приоритет применения (меньше = выше) |
| `valid_from` / `valid_to` | Срок действия |

Пример прогрессивной шкалы: `0–100 000 → 3%`, `100 000–500 000 → 4%`,
`500 000+ → 5%` — три строки с одним `partner_id/category_id`.

## Миграции и сидер

```bash
docker compose run --rm app php artisan migrate          # схема
docker compose run --rm app php artisan migrate --seed   # демо-данные + пользователи
```

Сидер создаёт: 4 этапа, 4 категории, партнёра «ООО СтройДом»,
пользователей всех ролей (пароль `password`), карточку клиента,
демо-сделку, правило комиссии 5% и задачу.

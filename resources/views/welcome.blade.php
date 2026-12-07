<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Строительная платформа') }} — Этап 1</title>
    <style>
        :root { color-scheme: light dark; }
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            margin: 0; padding: 2rem 1rem; line-height: 1.6;
            background: #0f172a; color: #e2e8f0;
        }
        .container { max-width: 860px; margin: 0 auto; }
        h1 { font-size: 1.6rem; margin-bottom: .25rem; }
        .subtitle { color: #94a3b8; margin-top: 0; }
        .badge {
            display: inline-block; background: #16a34a; color: #fff;
            font-size: .75rem; font-weight: 600; padding: .2rem .6rem;
            border-radius: 999px; text-transform: uppercase; letter-spacing: .04em;
        }
        .card {
            background: #1e293b; border: 1px solid #334155;
            border-radius: 12px; padding: 1.25rem 1.5rem; margin: 1.25rem 0;
        }
        .card h2 { font-size: 1.05rem; margin-top: 0; }
        a { color: #38bdf8; }
        code {
            background: #0f172a; border: 1px solid #334155;
            padding: .1rem .4rem; border-radius: 6px; font-size: .9em;
        }
        ul { padding-left: 1.2rem; }
        table { width: 100%; border-collapse: collapse; font-size: .92rem; }
        th, td { text-align: left; padding: .5rem .6rem; border-bottom: 1px solid #334155; }
        th { color: #94a3b8; font-weight: 600; }
        .muted { color: #94a3b8; font-size: .9rem; }
    </style>
</head>
<body>
<div class="container">
    <p><span class="badge">Этап 1 выполнен</span></p>
    <h1>{{ config('app.name', 'Строительная платформа') }}</h1>
    <p class="subtitle">CRM партнёров + партнёрская система + личные кабинеты клиентов</p>

    <div class="card">
        <h2>Статус проекта</h2>
        <p>Работающий каркас: схема БД, JWT-аутентификация, роли и права, Docker-инфраструктура.</p>
        <ul>
            <li><a href="/api/health">GET /api/health</a> — проверка состояния (БД, Redis, очередь)</li>
            <li><code>POST /api/auth/login</code> — вход по email + пароль → JWT</li>
            <li><code>GET /api/clients</code> — список клиентов (доступ по роли)</li>
            <li><code>GET /api/admin/users</code> — пользователи (только админ)</li>
        </ul>
    </div>

    <div class="card">
        <h2>Демонстрационные учётные записи</h2>
        <table>
            <thead>
                <tr><th>Роль</th><th>Email</th><th>Пароль</th></tr>
            </thead>
            <tbody>
                <tr><td>Администратор</td><td>admin@platform.local</td><td>password</td></tr>
                <tr><td>Партнёр</td><td>partner@platform.local</td><td>password</td></tr>
                <tr><td>Менеджер партнёра</td><td>manager@platform.local</td><td>password</td></tr>
                <tr><td>Бухгалтер</td><td>accountant@platform.local</td><td>password</td></tr>
                <tr><td>Клиент</td><td>client@platform.local</td><td>password</td></tr>
            </tbody>
        </table>
        <p class="muted">Пример: <code>curl -X POST /api/auth/login -H "Content-Type: application/json" -d '{"email":"admin@platform.local","password":"password"}'</code></p>
    </div>

    <p class="muted">Документация: README.md · docs/database-schema.md · docs/api-and-roles.md</p>
</div>
</body>
</html>

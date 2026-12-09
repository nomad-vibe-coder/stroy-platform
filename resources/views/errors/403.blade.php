<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Доступ запрещён — {{ config('app.name') }}</title>
    <style>
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; background: #f3f4f6; color: #111827;
               display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .card { background: #fff; border-radius: 8px; padding: 40px; max-width: 420px; text-align: center;
                box-shadow: 0 1px 3px rgba(0, 0, 0, .1); }
        .code { font-size: 48px; font-weight: 700; color: #dc2626; margin: 0; }
        h1 { font-size: 20px; margin: 8px 0; }
        p { color: #6b7280; font-size: 14px; line-height: 1.6; }
        a { display: inline-block; margin-top: 16px; padding: 10px 20px; background: #2563eb; color: #fff;
            border-radius: 6px; text-decoration: none; font-size: 14px; }
        a:hover { background: #1d4ed8; }
    </style>
</head>
<body>
    <div class="card">
        <p class="code">403</p>
        <h1>Доступ запрещён</h1>
        <p>У вашей роли нет прав на этот раздел.<br>Обратитесь к администратору.</p>
        <a href="{{ url('/dashboard') }}">На главную</a>
    </div>
</body>
</html>

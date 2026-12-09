# =====================================================================
# Быстрый старт — Этапы 1–2 (Windows / PowerShell)
# Разворачивает: nginx + php-fpm + PostgreSQL 15 + Redis + queue-worker
# + фронтенд Vue 3 / Inertia (Vite)
# =====================================================================

$ErrorActionPreference = "Stop"
$Host.UI.RawUI.WindowTitle = "Строительная платформа — setup"

function Step($n, $total, $text) {
    Write-Host ""
    Write-Host "==> [$n/$total] $text" -ForegroundColor Cyan
}

$total = 8

# --- 1. .env ---
Step 1 $total "Создание .env из .env.example"
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
    Write-Host "    .env создан" -ForegroundColor Green
} else {
    Write-Host "    .env уже существует — пропускаем" -ForegroundColor Yellow
}

# --- 2. Сборка образов ---
Step 2 $total "Сборка Docker-образов (PHP 8.2, расширения, Composer)"
docker compose build
if ($LASTEXITCODE -ne 0) { throw "Ошибка сборки образов" }

# --- 3. БД и Redis ---
Step 3 $total "Запуск PostgreSQL и Redis"
docker compose up -d db redis
if ($LASTEXITCODE -ne 0) { throw "Ошибка запуска БД/Redis" }

# --- 4. Composer install ---
Step 4 $total "Установка зависимостей PHP (composer install)"
docker compose run --rm app composer install --no-interaction --prefer-dist
if ($LASTEXITCODE -ne 0) { throw "Ошибка composer install" }

# --- 5. Фронтенд (npm) ---
Step 5 $total "Сборка фронтенда (npm install + npm run build)"
if (Get-Command npm -ErrorAction SilentlyContinue) {
    npm install
    if ($LASTEXITCODE -ne 0) { throw "Ошибка npm install (нужен Node.js 18+)" }
    npm run build
    if ($LASTEXITCODE -ne 0) { throw "Ошибка npm run build" }
    Write-Host "    public/build создан" -ForegroundColor Green
} else {
    Write-Host "    npm не найден — соберите фронтенд вручную:" -ForegroundColor Yellow
    Write-Host "    npm install && npm run build" -ForegroundColor Yellow
}

# --- 6. Ключи приложения ---
Step 6 $total "Генерация APP_KEY и JWT_SECRET"

docker compose run --rm app php artisan key:generate --force
if ($LASTEXITCODE -ne 0) { throw "Ошибка key:generate" }

# JWT_SECRET — заполняем в .env напрямую (не зависит от artisan-команд)
$envContent = Get-Content .env -Raw
if ($envContent -match '(?m)^JWT_SECRET=\s*$') {
    $bytes = New-Object byte[] 32
    [System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    $secret = ($bytes | ForEach-Object { $_.ToString('x2') }) -join ''
    $envContent = $envContent -replace '(?m)^JWT_SECRET=.*$', "JWT_SECRET=$secret"
    Set-Content -Path .env -Value $envContent -NoNewline
    Write-Host "    JWT_SECRET сгенерирован и записан в .env" -ForegroundColor Green
} else {
    Write-Host "    JWT_SECRET уже задан — пропускаем" -ForegroundColor Yellow
}

# --- 7. Миграции + демо-данные ---
Step 7 $total "Миграции БД и демонстрационные данные (роли, клиенты, сделки)"
docker compose run --rm app php artisan migrate --seed --force
if ($LASTEXITCODE -ne 0) { throw "Ошибка миграций" }

# --- 8. Полный стек ---
Step 8 $total "Запуск полного стека (nginx, app, queue, db, redis)"
docker compose up -d
if ($LASTEXITCODE -ne 0) { throw "Ошибка запуска стека" }

Write-Host ""
Write-Host "Готово! Этапы 1–2 развёрнуты." -ForegroundColor Green
Write-Host "---------------------------------------------------"
Write-Host "Сайт:     http://localhost:8080 (вход: /login)"
Write-Host "API:      http://localhost:8080/api/health"
Write-Host "Mailpit:  http://localhost:8025 (рассылки)"
Write-Host "Вход:     admin@platform.local / password"
Write-Host ""
Write-Host "Тесты:  docker compose run --rm app php artisan test"
Write-Host "Логи:   docker compose logs -f app queue"
Write-Host "---------------------------------------------------"

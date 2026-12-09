<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        // Laravel (Dotenv) читает $_SERVER первым, а контейнер экспортирует
        // туда APP_ENV=local / DB_CONNECTION=pgsql из .env. PHPUnit <env force>
        // перекрывает только $_ENV/putenv — выравниваем $_SERVER с $_ENV,
        // иначе тесты уходят в окружение контейнера (и CSRF-обход не работает).
        foreach ($_ENV as $key => $value) {
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        // Тесты не требуют собранного Vite-манифеста (public/build)
        $this->withoutVite();
    }
}

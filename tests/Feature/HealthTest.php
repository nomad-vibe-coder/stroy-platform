<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Health-check эндпоинт (п. 7 ТЗ: мониторинг, базовый).
 */
class HealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_reports_checks(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertJsonStructure([
            'status',
            'app',
            'environment',
            'checks' => ['database', 'redis', 'queue'],
            'time',
        ]);

        // БД (sqlite в тестах) обязана быть доступна
        $this->assertSame('ok', $response->json('checks.database'));

        // Итоговый статус и HTTP-код согласованы:
        // 200/ok — все сервисы доступны, 503/degraded — есть сбои
        $this->assertContains($response->json('status'), ['ok', 'degraded']);
        $this->assertContains($response->status(), [200, 503]);

        if ($response->json('status') === 'ok') {
            $this->assertSame(200, $response->status());
        }
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

/**
 * Health-check эндпоинт (п. 7 ТЗ: мониторинг, базовый).
 *
 * GET /api/health → 200 {status: ok} | 503 {status: degraded}
 */
class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [];
        $healthy = true;

        // PostgreSQL
        try {
            DB::select('select 1');
            $checks['database'] = 'ok';
        } catch (\Throwable $e) {
            $checks['database'] = 'fail';
            $healthy = false;
        }

        // Redis (кэш / брокер сообщений)
        try {
            Redis::ping();
            $checks['redis'] = 'ok';
        } catch (\Throwable $e) {
            $checks['redis'] = 'fail';
            $healthy = false;
        }

        // Очередь (воркер queue должен быть запущен)
        try {
            $jobs = DB::table('jobs')->count();
            $checks['queue'] = $jobs > 100 ? 'backlog' : 'ok';
        } catch (\Throwable $e) {
            $checks['queue'] = 'fail';
            $healthy = false;
        }

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'app' => config('app.name'),
            'environment' => config('app.env'),
            'checks' => $checks,
            'time' => now()->toIso8601String(),
        ], $healthy ? 200 : 503);
    }
}

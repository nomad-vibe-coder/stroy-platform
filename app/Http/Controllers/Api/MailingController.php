<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMailingRequest;
use App\Http\Resources\MailingResource;
use App\Jobs\SendMailingJob;
use App\Models\Mailing;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

/**
 * E-mail-рассылки клиентам (п. 5.1 → 5.5 ТЗ).
 *
 * Рассылка ставится в очередь (SendMailingJob), воркер
 * отправляет письма через SMTP (mailpit в демо-окружении).
 */
class MailingController extends Controller
{
    /**
     * Список рассылок: админ — все, автор — свои.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Mailing::class);

        $query = Mailing::query()
            ->visibleTo($request->user())
            ->with('creator:id,name');

        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        return MailingResource::collection(
            $query->latest()->paginate($perPage)
        );
    }

    /**
     * Создание рассылки и постановка в очередь отправки.
     */
    public function store(StoreMailingRequest $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $data = $request->validated();
        $scope = $data['scope'] ?? 'my';

        // Рассылка «всем клиентам» — только администратор
        if ($scope === 'all' && ! $user->isAdmin()) {
            throw ValidationException::withMessages([
                'scope' => 'Рассылка всем клиентам доступна только администратору.',
            ]);
        }

        $mailing = Mailing::create([
            'created_by' => $user->id,
            'title' => $data['title'],
            'subject' => $data['subject'],
            'body' => $data['body'],
            'filter' => array_filter([
                'scope' => $scope,
                'stage_id' => $data['stage_id'] ?? null,
                'source' => $data['source'] ?? null,
            ], static fn ($value) => $value !== null),
            'status' => Mailing::STATUS_QUEUED,
        ]);

        // Отправка через очередь (п. 5.5 ТЗ)
        SendMailingJob::dispatch($mailing->id);

        AuditLogger::log('mailing.create', $mailing, null, ['scope' => $scope]);

        return (new MailingResource($mailing->load('creator:id,name')))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Карточка рассылки (история и статистика отправки).
     */
    public function show(Request $request, Mailing $mailing): MailingResource
    {
        $this->authorize('view', $mailing);

        return new MailingResource($mailing->load('creator:id,name'));
    }
}

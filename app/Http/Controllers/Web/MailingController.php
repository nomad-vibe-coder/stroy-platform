<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMailingRequest;
use App\Jobs\SendMailingJob;
use App\Models\ConstructionStage;
use App\Models\Mailing;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * E-mail-рассылки в веб-интерфейсе (п. 5.1 → 5.5 ТЗ):
 * создание уходит в очередь SendMailingJob, история — в списке.
 */
class MailingController extends Controller
{
    /**
     * Список рассылок: админ — все, автор — свои.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Mailing::class);

        $user = $request->user();

        $mailings = Mailing::query()
            ->visibleTo($user)
            ->with('creator:id,name')
            ->latest()
            ->paginate(min(max($request->integer('per_page', 15), 1), 100))
            ->withQueryString();

        return Inertia::render('Mailings/Index', [
            'mailings' => $mailings,
            'stages' => ConstructionStage::query()->orderBy('sort_order')->get(['id', 'name', 'sort_order']),
            'isAdmin' => $user->isAdmin(),
            'can' => ['create' => $user->can('create', Mailing::class)],
        ]);
    }

    /**
     * Создание рассылки и постановка в очередь отправки.
     */
    public function store(StoreMailingRequest $request): RedirectResponse
    {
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

        return back()->with('success', 'Рассылка поставлена в очередь отправки.');
    }
}

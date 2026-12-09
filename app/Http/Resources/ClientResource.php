<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'source' => $this->source,
            'notes' => $this->notes,
            'stage' => new StageResource($this->whenLoaded('stage')),
            'partner' => new PartnerResource($this->whenLoaded('partner')),
            'manager' => new UserResource($this->whenLoaded('manager')),
            'assigned_partner_id' => $this->assigned_partner_id,
            'assigned_manager_id' => $this->assigned_manager_id,
            'last_purchase_at' => $this->last_purchase_at?->toDateString(),
            'user_id' => $this->user_id,
            'created_at' => $this->created_at?->toIso8601String(),
            'deals' => DealResource::collection($this->whenLoaded('deals')),
            'tasks' => TaskResource::collection($this->whenLoaded('tasks')),
            'stage_history' => $this->whenLoaded('stageHistory', fn () => $this->stageHistory
                ->map(fn ($entry) => [
                    'id' => $entry->id,
                    'from_stage' => $entry->fromStage
                        ? ['id' => $entry->fromStage->id, 'name' => $entry->fromStage->name]
                        : null,
                    'to_stage' => $entry->toStage
                        ? ['id' => $entry->toStage->id, 'name' => $entry->toStage->name]
                        : null,
                    'changed_by' => $entry->changedBy?->name,
                    'comment' => $entry->comment,
                    'created_at' => $entry->created_at?->toIso8601String(),
                ])
                ->values()),
        ];
    }
}

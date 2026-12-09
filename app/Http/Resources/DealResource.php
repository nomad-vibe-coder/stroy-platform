<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DealResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_id' => $this->client_id,
            'partner_id' => $this->partner_id,
            'amount' => $this->amount,
            'deal_date' => $this->deal_date?->toDateString(),
            'source' => $this->source?->value,
            'source_label' => $this->source?->label(),
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'comment' => $this->comment,
            'client' => new ClientResource($this->whenLoaded('client')),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'partner' => new PartnerResource($this->whenLoaded('partner')),
            'manager' => new UserResource($this->whenLoaded('manager')),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

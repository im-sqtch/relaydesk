<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\TicketMessage
 */
class TicketMessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'type' => $this->type->value,
            'body' => $this->body,
            'author' => $this->isFromCustomer()
                ? ['type' => 'contact', 'name' => $this->contact?->name]
                : ['type' => 'user', 'id' => $this->user_id, 'name' => $this->user?->name],
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

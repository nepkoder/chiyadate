<?php

namespace App\Http\Resources;

use App\Notifications\AppNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            ...AppNotification::text($this->type, $this->data['params'] ?? []),
            'target' => $this->data['target'] ?? null,
            'target_id' => $this->data['target_id'] ?? null,
            'is_read' => $this->read_at !== null,
            'created_at' => $this->created_at->toIso8601ZuluString(),
        ];
    }
}

<?php

namespace App\Http\Resources;

use App\Models\Email;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Email
 */
class EmailListItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sender' => $this->senderLabel(),
            'subject' => $this->subject ?: '(no subject)',
            'summary' => $this->summary ?: $this->snippet,
            'priority' => $this->priorityLevel()?->value,
            'received_at_label' => $this->received_at->format('d M Y'),
            'is_replied' => $this->isReplied(),
            'detail_url' => route('emails.show', $this->resource),
        ];
    }
}

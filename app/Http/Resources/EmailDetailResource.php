<?php

namespace App\Http\Resources;

use App\Models\Email;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Email
 */
class EmailDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subject' => $this->subject ?: '(no subject)',
            'sender_name' => $this->sender_name,
            'sender_email' => $this->sender_email,
            'reply_to_email' => $this->reply_to_email,
            'to' => $this->to_recipients,
            'received_at' => $this->received_at->toIso8601String(),
            'received_at_label' => $this->received_at->format('D, d M Y H:i'),
            'category' => $this->category->label(),
            'summary' => $this->summary,
            'priority_score' => $this->priority_score,
            'priority' => $this->priorityLevel()?->value,
            'analysis_status' => $this->analysis_status->value,
            'replied_at' => $this->replied_at?->toIso8601String(),
            'body_text' => $this->body?->body_text,
            'html_url' => filled($this->body?->body_html) ? route('emails.html', $this) : null,
            'reply_to' => $this->replyRecipient(),
            'reply_draft_url' => route('emails.reply.draft', $this),
            'reply_send_url' => route('emails.reply.send', $this),
            'replies' => $this->replies->map(fn ($reply) => [
                'id' => $reply->id,
                'body' => $reply->body,
                'sent_at_label' => $reply->sent_at->format('d M Y H:i'),
            ])->all(),
        ];
    }
}

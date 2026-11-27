<?php

namespace App\Http\Requests\Mail;

use App\Enums\MailboxTab;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MailboxRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'tab' => ['nullable', Rule::enum(MailboxTab::class)],
            'sort' => ['nullable', Rule::in(['newest', 'priority'])],
        ];
    }

    public function tab(): MailboxTab
    {
        return MailboxTab::tryFrom((string) $this->validated('tab')) ?? MailboxTab::All;
    }

    public function sortsByPriority(): bool
    {
        return $this->validated('sort') === 'priority';
    }
}

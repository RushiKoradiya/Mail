<?php

namespace App\Http\Requests\Mail;

use Illuminate\Foundation\Http\FormRequest;

class DeleteEmailsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:'.config('mailmind.delete_limit')],
            'ids.*' => ['integer', 'distinct'],
        ];
    }

    public function messages(): array
    {
        return [
            'ids.max' => 'You can delete up to :max mails at a time.',
        ];
    }

    /**
     * @return array<int, int>
     */
    public function emailIds(): array
    {
        return array_map('intval', $this->validated('ids'));
    }
}

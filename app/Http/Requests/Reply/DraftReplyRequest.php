<?php

namespace App\Http\Requests\Reply;

use Illuminate\Foundation\Http\FormRequest;

class DraftReplyRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'draft' => ['nullable', 'string', 'max:5000'],
        ];
    }
}

<?php

namespace App\Http\Requests\Mail;

use App\Enums\SyncRange;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncMailRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'range' => ['required', Rule::enum(SyncRange::class)],
        ];
    }

    public function range(): SyncRange
    {
        return SyncRange::from($this->validated('range'));
    }
}

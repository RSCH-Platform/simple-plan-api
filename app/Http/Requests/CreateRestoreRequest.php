<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateRestoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('super-admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'backup_history_id' => ['required', 'integer', 'min:1'],
            'confirmation' => ['required', Rule::in(['RESTORE'])],
        ];
    }
}

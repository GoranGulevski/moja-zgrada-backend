<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Администраторот е автентициран преку middleware -> нема потреба од дополнителна логика
        return true;
    }

    public function rules(): array
    {
        return [
            'title'   => ['required', 'string', 'max:255'],
            'body'    => ['required', 'string', 'max:2000'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'type'    => ['nullable', 'string', 'in:info,warning,alert,general'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Насловот е задолжителен.',
            'body.required'  => 'Описот на известувањето е задолжителен.',
            'body.max'       => 'Описот е предолг (максимум 2000 карактери).',
        ];
    }
}

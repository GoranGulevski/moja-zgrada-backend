<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreNotificationRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'body'  => ['nullable', 'string'],
            'type'  => ['required', 'in:info,alert,reminder'],
            'data'  => ['nullable', 'array'],
            'status'=> ['nullable', 'in:draft,sent'],
            'send_now' => ['nullable', 'boolean'],
        ];
    }
}

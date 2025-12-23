<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Корисникот мора да е најавен (веќе е покриено со auth:sanctum middleware)
        return true;
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:2', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'body.required' => 'Полето за коментар е задолжително.',
            'body.min'      => 'Коментарот е прекраток.',
            'body.max'      => 'Коментарот е предолг.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PoolVoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        // ✅ Секој автентициран корисник смее да гласа (Auth middleware веќе се грижи за тоа)
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            // pool_id ќе се земе од route параметар, тука само валидација за option_id
            'option_id' => [
                'required',
                'integer',
                Rule::exists('pool_options', 'id'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'option_id.required' => 'Мора да изберете опција за гласање.',
            'option_id.exists'   => 'Избраната опција не е валидна.',
        ];
    }
}

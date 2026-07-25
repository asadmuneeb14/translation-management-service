<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchTranslationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'key' => ['sometimes', 'string', 'max:191'],
            'content' => ['sometimes', 'string', 'max:255'],
            'locale' => ['sometimes', 'string', 'max:16'],
            'tags' => ['sometimes', 'array'],
            'tags.*' => ['string', 'max:64'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Locale;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTranslationRequest extends FormRequest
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
        $localeId = Locale::query()
            ->where('code', $this->input('locale'))
            ->value('id');

        return [
            'key' => [
                'required',
                'string',
                'max:191',
                Rule::unique('translations', 'key')->where(
                    fn ($query) => $query->where('locale_id', $localeId)
                ),
            ],
            'locale' => ['required', 'string', 'max:16', 'exists:locales,code'],
            'content' => ['required', 'string'],
            'tags' => ['sometimes', 'array'],
            'tags.*' => ['string', 'max:64'],
        ];
    }
}

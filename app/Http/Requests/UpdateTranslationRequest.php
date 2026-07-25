<?php

namespace App\Http\Requests;

use App\Models\Locale;
use App\Models\Translation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTranslationRequest extends FormRequest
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
        $translationId = (int) $this->route('translation');
        $localeCode = $this->input('locale');

        if ($localeCode === null) {
            $localeId = Translation::query()->whereKey($translationId)->value('locale_id');
        } else {
            $localeId = Locale::query()->where('code', $localeCode)->value('id');
        }

        return [
            'key' => [
                'sometimes',
                'string',
                'max:191',
                Rule::unique('translations', 'key')
                    ->ignore($translationId)
                    ->where(fn ($query) => $query->where('locale_id', $localeId)),
            ],
            'locale' => ['sometimes', 'string', 'max:16', 'exists:locales,code'],
            'content' => ['sometimes', 'string'],
            'tags' => ['sometimes', 'array'],
            'tags.*' => ['string', 'max:64'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Enums\Vocabulary;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * One term of a vocabulary, for store and update alike: a name, unique within its language's
 * list — checked on the slug the name becomes, so "Excel" and "excel" are one term. The language
 * is the form's on store, and the term's own on update (ADR 0027).
 */
class VocabularyTermRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => Str::slug((string) $this->input('name'))]);
    }

    public function rules(): array
    {
        $vocabulary = Vocabulary::from($this->route('vocabulary'));
        $ignore = $this->route('term');
        $locale = $ignore === null
            ? (string) $this->input('locale')
            : $vocabulary->model()::query()->whereKey($ignore)->value('locale');

        return [
            'locale' => [Rule::requiredIf($ignore === null), Rule::in(config('site.locales'))],
            'name' => ['required', 'string', 'max:160'],
            'slug' => [
                Rule::unique($vocabulary->table(), 'slug')
                    ->where('locale', $locale)
                    ->ignore($ignore),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('editor.vocabulary.errors.name'),
            'slug.unique' => __('editor.vocabulary.errors.taken'),
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Every language's settings at once (ADR 0027), as `settings.{locale}.{field}`: the price a guide is
 * offered at, in dollars and cents, and its note; and the length of a step, in whole minutes, the
 * shortest first. A language left out is left as it is.
 *
 * A new field joins `FIELDS` and the form, with a column on `guide_settings`.
 */
class SettingsRequest extends FormRequest
{
    /** @var list<string> the fields a language's row is filled from */
    public const FIELDS = ['price', 'price_note', 'step_min_minutes', 'step_max_minutes'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Keyed by the site's languages only.
            'settings' => ['required', 'array', 'min:1'],
            'settings.*' => ['array:'.implode(',', self::FIELDS)],
            // Blank or 0: no price — the landing page then states none.
            'settings.*.price' => ['nullable', 'numeric', 'min:0', 'max:999', 'decimal:0,2'],
            'settings.*.price_note' => ['nullable', 'string', 'max:24'],
            // Both or neither: a range is saved whole.
            'settings.*.step_min_minutes' => ['required_with:settings.*.step_max_minutes', 'integer', 'min:1', 'max:60'],
            'settings.*.step_max_minutes' => ['required_with:settings.*.step_min_minutes', 'integer', 'gt:settings.*.step_min_minutes', 'max:120'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                foreach (array_diff(array_keys((array) $this->input('settings')), config('site.locales')) as $locale) {
                    $validator->errors()->add("settings.{$locale}", __('validation.in', ['attribute' => $locale]));
                }
            },
        ];
    }

    /**
     * Each language's fields, as sent.
     *
     * @return array<string, array<string, mixed>>
     */
    public function perLocale(): array
    {
        return $this->validated('settings');
    }
}

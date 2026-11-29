<?php

namespace App\Http\Requests;

use App\Models\Category;
use App\Models\Guide;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Guides of the category's own language to file under it, from the categorizer. A guide already in
 * another category moves only when `move` says so: the screen asks first, and this refuses a
 * request that did not, so a stale screen cannot silently re-file a guide.
 */
class CategoryGuidesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $locale = Category::query()->whereKey($this->route('term'))->value('locale');

        return [
            'guide_ids' => ['required', 'array', 'min:1'],
            'guide_ids.*' => ['integer', 'distinct', Rule::exists('guides', 'id')->where('locale', $locale)],
            'move' => ['boolean'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty() || $this->boolean('move')) {
                    return;
                }

                $filedElsewhere = Guide::query()
                    ->whereKey($this->input('guide_ids'))
                    ->whereNotNull('category_id')
                    ->where('category_id', '!=', (int) $this->route('term'))
                    ->count();

                if ($filedElsewhere > 0) {
                    $validator->errors()->add('guide_ids', trans_choice('editor.vocabulary.categorizer.errors.filed_elsewhere', $filedElsewhere, ['count' => $filedElsewhere]));
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'guide_ids.required' => __('editor.vocabulary.categorizer.errors.none'),
            'guide_ids.*.exists' => __('editor.guides.errors.vocabulary'),
        ];
    }
}

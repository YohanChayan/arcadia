<?php

namespace App\Http\Controllers\Editor;

use App\Enums\PhraseMoment;
use App\Enums\Vocabulary;
use App\Http\Requests\VocabularyTermRequest;
use App\Models\Guide;
use App\Models\Phrase;
use App\Services\ContentLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The owner's vocabularies for one language — categories and topics — on one screen: the language
 * asked for, else the screen's (`ContentLocale::single()`, ADR 0027). Never both at once, as a
 * guide is filed only under its own language's terms. One controller because they differ only in
 * what `Vocabulary` answers. A term opens by id whatever its language.
 *
 * The motivation phrases share the screen as a third tab, the other list guides choose from, but
 * are not a vocabulary: they are written and changed through `PhraseController`.
 */
class VocabularyController
{
    public function index(Request $request): Response
    {
        $locale = ContentLocale::fromRequest($request)->single();
        $lists = [];

        foreach (Vocabulary::cases() as $vocabulary) {
            $lists[$vocabulary->value] = $vocabulary->model()::query()
                ->where('locale', $locale)
                ->withCount('guides')
                ->orderBy('name')
                ->get();
        }

        return Inertia::render('editor/vocabulary/Index', [
            'contentLocale' => $locale,
            'lists' => $lists,
            // Every guide of this language, for the categorizer to search: few enough to send
            // whole and filter on the page.
            'guides' => Guide::query()
                ->where('locale', $locale)
                ->orderBy('title')
                ->get(['id', 'title', 'status', 'category_id']),
            'phrases' => Phrase::query()->where('locale', $locale)->withCount('guides')->oldest('id')->get()
                ->map(fn (Phrase $phrase) => [
                    'id' => $phrase->id,
                    'moment' => $phrase->moment->value,
                    'text' => $phrase->text,
                    'guides_count' => $phrase->guides_count,
                ]),
            'moments' => PhraseMoment::options(),
            'maxLength' => Phrase::MAX_LENGTH,
        ]);
    }

    public function store(VocabularyTermRequest $request, string $vocabulary): RedirectResponse
    {
        Vocabulary::from($vocabulary)->model()::create([
            ...$request->safe()->only(['locale', 'name']),
        ]);

        return back()->with('success', __('editor.vocabulary.flash.saved'));
    }

    public function update(VocabularyTermRequest $request, string $vocabulary, int $term): RedirectResponse
    {
        $this->find($vocabulary, $term)->update($request->safe()->only(['name']));

        return back()->with('success', __('editor.vocabulary.flash.saved'));
    }

    /**
     * A category in use leaves its guides uncategorised; a topic is unfiled from them.
     * The screen says how many guides use a term before it is deleted.
     */
    public function destroy(string $vocabulary, int $term): RedirectResponse
    {
        $this->find($vocabulary, $term)->delete();

        return back()->with('success', __('editor.vocabulary.flash.deleted'));
    }

    private function find(string $vocabulary, int $term)
    {
        return Vocabulary::from($vocabulary)->model()::query()->findOrFail($term);
    }
}

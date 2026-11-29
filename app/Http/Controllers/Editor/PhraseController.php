<?php

namespace App\Http\Controllers\Editor;

use App\Http\Requests\PhraseRequest;
use App\Models\Phrase;
use Illuminate\Http\RedirectResponse;

/**
 * The motivation phrases, added, changed and deleted here. They are listed in the vocabulary
 * screen's phrases tab, one language at a time; a guide chooses its own in its form.
 *
 * A phrase opens by id whatever its language; a new one is in the language its form chose.
 */
class PhraseController
{
    /** The phrases are a tab of the vocabulary screen; this address opens it. */
    public function index(): RedirectResponse
    {
        return to_route('editor.vocabulary.index', ['tab' => 'phrases']);
    }

    public function store(PhraseRequest $request): RedirectResponse
    {
        Phrase::create($request->validated());

        return back()->with('success', __('editor.phrases.flash.saved'));
    }

    public function update(PhraseRequest $request, Phrase $phrase): RedirectResponse
    {
        // Its language is fixed once it exists.
        $phrase->update($request->safe()->except('locale'));

        return back()->with('success', __('editor.phrases.flash.saved'));
    }

    /** Taken from every guide that chose it; the guides stay. */
    public function destroy(Phrase $phrase): RedirectResponse
    {
        $phrase->delete();

        return back()->with('success', __('editor.phrases.flash.deleted'));
    }
}

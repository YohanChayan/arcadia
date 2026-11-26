<?php

use App\Enums\ContentNode;
use App\Enums\Vocabulary;
use App\Http\Controllers\Editor\ActivityController;
use App\Http\Controllers\Editor\ActivityImportController;
use App\Http\Controllers\Editor\AppearanceController;
use App\Http\Controllers\Editor\AssistantController;
use App\Http\Controllers\Editor\AssistantMessageController;
use App\Http\Controllers\Editor\BulkGuideController;
use App\Http\Controllers\Editor\CategoryGuideController;
use App\Http\Controllers\Editor\CompareController;
use App\Http\Controllers\Editor\ContentController;
use App\Http\Controllers\Editor\DeviceController;
use App\Http\Controllers\Editor\EditorHomeController;
use App\Http\Controllers\Editor\GuideController;
use App\Http\Controllers\Editor\GuidePromptController;
use App\Http\Controllers\Editor\ImageController;
use App\Http\Controllers\Editor\ImportController;
use App\Http\Controllers\Editor\InquiryController;
use App\Http\Controllers\Editor\InquiryGuideController;
use App\Http\Controllers\Editor\PhraseController;
use App\Http\Controllers\Editor\PresentationController;
use App\Http\Controllers\Editor\PreviewController;
use App\Http\Controllers\Editor\PromptFillController;
use App\Http\Controllers\Editor\PromptSectionController;
use App\Http\Controllers\Editor\PromptTemplateController;
use App\Http\Controllers\Editor\PromptVariableController;
use App\Http\Controllers\Editor\PromptVersionController;
use App\Http\Controllers\Editor\ReaderController;
use App\Http\Controllers\Editor\ReaderDirectoryController;
use App\Http\Controllers\Editor\ReaderViewController;
use App\Http\Controllers\Editor\SettingsController;
use App\Http\Controllers\Editor\SiteAgentsController;
use App\Http\Controllers\Editor\SiteHealthController;
use App\Http\Controllers\Editor\SiteLogController;
use App\Http\Controllers\Editor\SiteMailController;
use App\Http\Controllers\Editor\VersionController;
use App\Http\Controllers\Editor\VocabularyController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| The editor
|--------------------------------------------------------------------------
|
| The owner's signed-in surface, once: `/editor`, named `editor.*`. The UI language decides both
| the words and what is shown and filed — guides, requests, terms, settings; a guide's own
| screens work in the guide's language.
|
| The signed-in floor — verified, approved, a recognised role — then `role:admin`; and a user the
| site did not admit at sign-in could not reach it anyway.
|
| Guides are addressed by id here, not by their link token: the token is the public way in,
| and rotating it must not break the editor's own URLs.
|
| Every id in a path is a number, said once on the group; `{node}` per route, as content and
| activities take different nodes.
|
*/

Route::middleware(['disable-ssr', 'auth', 'approved', 'verified', 'has-role', 'role:admin'])
    ->prefix('editor')
    ->name('editor.')
    ->where([
        ...array_fill_keys([
            'accessRequest', 'change', 'device', 'id', 'image', 'inquiry', 'phrase', 'reader',
            'section', 'term', 'user', 'variable', 'version',
        ], '[0-9]+'),
        'direction' => 'up|down',
        'vocabulary' => implode('|', array_column(Vocabulary::cases(), 'value')),
    ])
    ->group(function () {
        Route::get('/', EditorHomeController::class)->name('home');

        Route::controller(GuideController::class)->prefix('guides')->name('guides.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{guide:id}/edit', 'edit')->name('edit');
            Route::put('/{guide:id}', 'update')->name('update');
            Route::delete('/{guide:id}', 'destroy')->name('destroy');
            Route::post('/{guide:id}/rotate-link', 'rotateLink')->name('rotate-link');
        });

        // One action on many guides from the list: what it would reach first, then done.
        Route::post('/guides/bulk/preview', [BulkGuideController::class, 'preview'])->name('guides.bulk.preview');
        Route::post('/guides/bulk', [BulkGuideController::class, 'apply'])->name('guides.bulk');

        // Everything on one guide's own screens.
        Route::prefix('guides/{guide:id}')->group(function () {
            // Who a guide is for, by email, and what it calls each; enrollment — whether it takes
            // requests, and the requests, each with the owner's own note (ADR 0022) — and whether,
            // while open, it is in the catalogue or taken only by its link (ADR 0024).
            Route::controller(ReaderController::class)->group(function () {
                Route::get('/readers', 'index')->name('readers.index');
                Route::post('/readers', 'store')->name('readers.store');
                Route::delete('/readers/{reader}', 'destroy')->name('readers.destroy');
                Route::put('/readers/{reader}/name', 'rename')->name('readers.rename');
                // Tell a reader again, by email, that the guide is theirs.
                Route::post('/readers/{reader}/notify', 'notify')->middleware('throttle:20,10')->name('readers.notify');
                Route::put('/enrollment', 'enrollment')->name('enrollment.update');
                Route::put('/catalogue', 'catalogue')->name('catalogue.update');
                Route::put('/access-requests/{accessRequest}/note', 'note')->name('access-requests.note');
                Route::post('/access-requests/{accessRequest}', 'accept')->name('access-requests.accept');
                Route::delete('/access-requests/{accessRequest}', 'dismiss')->name('access-requests.dismiss');
            });
            // The guide as one reader sees it, their ticks included — read only.
            Route::get('/readers/{reader}/view', ReaderViewController::class)->name('readers.view');

            // Colours: the guide's default for new readers, and one reader's own.
            Route::put('/appearance', [AppearanceController::class, 'guide'])->name('appearance.guide');
            Route::put('/readers/{reader}/appearance', [AppearanceController::class, 'reader'])->name('appearance.reader');

            // Its images, by slot (`ImageSlot`): the upload and the crops cut from it. One is
            // removed by its id, as a slot may hold several.
            Route::controller(ImageController::class)->prefix('images')->name('images.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/{slot}', 'store')->name('store');
                Route::delete('/{image}', 'destroy')->scopeBindings()->name('destroy');
            });

            // What its link shows someone who may not read it: the pitch, and the page previewed.
            Route::put('/pitch', [PresentationController::class, 'update'])->name('presentation.update');
            Route::get('/presentation', [PresentationController::class, 'preview'])->name('presentation.preview');

            // The content tree of its draft version: sections, stages, cards, items.
            Route::controller(ContentController::class)->prefix('content')->name('content.')->group(function () {
                $nodes = implode('|', array_column(ContentNode::cases(), 'value'));

                Route::get('/', 'show')->name('show');
                Route::post('/{node}', 'store')->where('node', $nodes)->name('store');
                Route::put('/{node}/{id}', 'update')->where('node', $nodes)->name('update');
                Route::delete('/{node}/{id}', 'destroy')->where('node', $nodes)->name('destroy');
                Route::post('/{node}/{id}/move/{direction}', 'move')->where('node', $nodes)->name('move');
            });

            // Versions: release the draft, draft the next or discard it, its change log, and
            // fix-everywhere — the one edit that reaches released versions.
            Route::controller(VersionController::class)->group(function () {
                Route::post('/versions/release', 'release')->name('versions.release');
                Route::post('/versions', 'store')->name('versions.store');
                Route::delete('/versions/draft', 'destroy')->name('versions.destroy');
                Route::post('/versions/changes', 'storeChange')->name('versions.changes.store');
                Route::delete('/versions/changes/{change}', 'destroyChange')->name('versions.changes.destroy');
                Route::put('/items/{key}/fix', 'fix')->where('key', '[a-z0-9]+')->name('items.fix');
            });

            // An AI's answer into the draft: checked and summarised first, then written.
            Route::post('/import/preview', [ImportController::class, 'preview'])->name('import.preview');
            Route::post('/import', [ImportController::class, 'store'])->name('import.store');

            // An AI's answer to an activity prompt, attached to the draft's nodes by their keys —
            // checked first, then attached — and the owner's review of each: reworded, or removed.
            Route::post('/activities/import/preview', [ActivityImportController::class, 'preview'])->name('activities.import.preview');
            Route::post('/activities/import', [ActivityImportController::class, 'store'])->name('activities.import.store');
            Route::put('/activities/{node}/{id}', [ActivityController::class, 'update'])->where('node', 'items|stages|sections')->name('activities.update');
            Route::delete('/activities/{node}/{id}', [ActivityController::class, 'destroy'])->where('node', 'items|stages|sections')->name('activities.destroy');

            // The research prompt copied from its content screen: recorded on the guide, and its
            // version frozen.
            Route::post('/prompt', GuidePromptController::class)->name('guides.prompt');
            // The reader's page, on any version, for the owner: `?version=2`.
            Route::get('/preview', PreviewController::class)->name('preview');
            // Two versions compared, node by node: `?from=1&to=3`.
            Route::get('/compare', CompareController::class)->name('compare');
        });

        // A reader's devices — per account, whichever guide's screen they are managed from.
        Route::delete('/accounts/{user}/devices/{device}', [DeviceController::class, 'destroy'])->name('devices.destroy');
        Route::put('/accounts/{user}/device-limit', [DeviceController::class, 'limit'])->name('devices.limit');

        // AI research prompts: templates, their versions, and the latest version's sections and
        // variables. Shared by both languages — the language is one of a prompt's variables.
        Route::controller(PromptTemplateController::class)->prefix('prompts')->name('prompts.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/{template:id}', 'show')->name('show');
            Route::put('/{template:id}', 'update')->name('update');
            Route::delete('/{template:id}', 'destroy')->name('destroy');
        });
        Route::prefix('prompts/{template:id}')->name('prompts.')->group(function () {
            Route::post('/versions', [PromptVersionController::class, 'store'])->name('versions.store');
            Route::put('/versions/{version}', [PromptVersionController::class, 'update'])->name('versions.update');
            Route::controller(PromptSectionController::class)->prefix('sections')->name('sections.')->group(function () {
                Route::post('/', 'store')->name('store');
                Route::put('/{section}', 'update')->name('update');
                Route::delete('/{section}', 'destroy')->name('destroy');
                Route::post('/{section}/move/{direction}', 'move')->name('move');
            });
            Route::controller(PromptVariableController::class)->prefix('variables')->name('variables.')->group(function () {
                Route::post('/', 'store')->name('store');
                Route::put('/{variable}', 'update')->name('update');
                Route::delete('/{variable}', 'destroy')->name('destroy');
                Route::post('/{variable}/move/{direction}', 'move')->name('move');
            });
            // The live preview: a version filled with the values typed so far. Changes nothing.
            Route::post('/fill', PromptFillController::class)->name('fill');
        });

        // Everyone this language's guides are for, across guides; each guide's own screen assigns them.
        Route::get('/readers', ReaderDirectoryController::class)->name('readers.directory');

        // What visitors asked for, from the landing page's popup — and one the owner writes, to
        // make a guide of their own through the same steps.
        Route::controller(InquiryController::class)->prefix('requests')->name('inquiries.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::delete('/{inquiry}', 'destroy')->name('destroy');
        });
        // The draft guide answering it, started from what the request says.
        Route::post('/requests/{inquiry}/guide', InquiryGuideController::class)->name('inquiries.guide');

        // This language's settings: the price a guide is offered at; then the site's monitoring
        // tabs, the same in both languages.
        Route::prefix('settings')->name('settings.')->group(function () {
            Route::get('/', [SettingsController::class, 'edit'])->name('edit');
            Route::put('/', [SettingsController::class, 'update'])->name('update');
            Route::controller(SiteHealthController::class)->prefix('health')->name('health')->group(function () {
                Route::get('/', 'index');
                Route::post('/failed-jobs/{uuid}/retry', 'retry')->whereUuid('uuid')->name('.retry');
                Route::delete('/failed-jobs/{uuid}', 'forget')->whereUuid('uuid')->name('.forget');
                Route::delete('/failed-jobs', 'flush')->name('.flush');
                Route::post('/test-mail', 'testMail')->name('.test-mail');
            });
            Route::get('/logs', SiteLogController::class)->name('logs');
            Route::get('/agents', SiteAgentsController::class)->name('agents');
            Route::get('/mail', SiteMailController::class)->name('mail');
        });

        // The sales assistant's test chat: one message in, the reply streamed back.
        Route::get('/assistant', AssistantController::class)->name('assistant.index');
        Route::post('/assistant/messages', AssistantMessageController::class)->name('assistant.messages');

        // Short motivation phrases, by the moment they are shown at.
        Route::controller(PhraseController::class)->prefix('phrases')->name('phrases.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{phrase}', 'update')->name('update');
            Route::delete('/{phrase}', 'destroy')->name('destroy');
        });

        Route::controller(VocabularyController::class)->prefix('vocabulary')->name('vocabulary.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/{vocabulary}', 'store')->name('store');
            Route::put('/{vocabulary}/{term}', 'update')->name('update');
            Route::delete('/{vocabulary}/{term}', 'destroy')->name('destroy');
        });
        // The categorizer: a category's guides, filed several at once or unfiled one by one.
        Route::post('/vocabulary/categories/{term}/guides', [CategoryGuideController::class, 'store'])->name('vocabulary.categories.guides.store');
        Route::delete('/vocabulary/categories/{term}/guides/{guide}', [CategoryGuideController::class, 'destroy'])
            ->whereNumber('guide')->name('vocabulary.categories.guides.destroy');
    });

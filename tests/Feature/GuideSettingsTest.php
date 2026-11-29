<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\GuideSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The price a guide is offered at: $3 until the owner says otherwise, set per language in the
 * editor's settings — every language on one screen (ADR 0027) — and shown on that language's
 * landing page.
 */
class GuideSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function signInAsOwner(): void
    {
        $this->actingAs(User::factory()->admin()->create([
            'email_verified_at' => now(),
        ]));
    }

    public function test_a_guide_is_offered_at_three_dollars_by_default(): void
    {
        $this->get('/')->assertInertia(fn ($page) => $page->where('price', '$3'));
    }

    /** A put of one language's fields — Spanish unless another is named. */
    private function save(array $fields, string $locale = 'es')
    {
        return $this->put('/editor/settings', ['settings' => [$locale => $fields]]);
    }

    public function test_the_owner_sees_and_sets_every_languages_price_whatever_the_screens_language(): void
    {
        $this->signInAsOwner();

        $this->get('/editor/settings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('editor/settings/Edit')
                ->where('settings.es.price', '3.00')
                ->where('settings.en.price', '3.00'));

        // Both at once, from a Spanish screen.
        $this->put('/editor/settings', ['settings' => ['es' => ['price' => '2.5'], 'en' => ['price' => '4']]])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->get('/')->assertInertia(fn ($page) => $page->where('price', '$2.50'));
        $this->withSession(['locale' => 'en'])->get('/')->assertInertia(fn ($page) => $page->where('price', '$4'));

        // The switch does not change what the screen edits.
        $this->put('/language', ['locale' => 'en']);
        $this->get('/editor/settings')->assertInertia(fn ($page) => $page->where('settings.es.price', '2.50')->where('settings.en.price', '4.00'));

        // A language left out is left as it is.
        $this->save(['price' => '1'], 'en')->assertSessionHasNoErrors();
        $this->assertSame(['2.50', '1.00'], [Setting::forLocale('es')->price, Setting::forLocale('en')->price]);
    }

    public function test_only_the_sites_languages_and_fields_are_saved(): void
    {
        $this->signInAsOwner();

        $this->save(['price' => '1'], 'fr')->assertSessionHasErrors('settings.fr');
        $this->save(['price' => '1', 'locale' => 'en'])->assertSessionHasErrors('settings.es');
        $this->put('/editor/settings', [])->assertSessionHasErrors('settings');

        $this->assertSame(0, Setting::count());
    }

    public function test_a_short_note_shows_beside_the_price_and_blank_clears_it(): void
    {
        $this->signInAsOwner();

        $this->get('/')->assertInertia(fn ($page) => $page->where('priceNote', null));

        $this->save(['price' => '3', 'price_note' => ' BCV '])->assertSessionHasNoErrors();

        $this->get('/editor/settings')->assertInertia(fn ($page) => $page->where('settings.es.price_note', 'BCV'));
        $this->get('/')->assertInertia(fn ($page) => $page->where('price', '$3')->where('priceNote', 'BCV'));

        $this->save(['price' => '3', 'price_note' => '']);
        $this->assertNull(Setting::forLocale('es')->price_note);

        // Per language, like the price.
        $this->save(['price' => '3', 'price_note' => 'BCV']);
        $this->withSession(['locale' => 'en'])->get('/')->assertInertia(fn ($page) => $page->where('priceNote', null));

        $this->save(['price' => '3', 'price_note' => str_repeat('x', 25)])
            ->assertSessionHasErrors('settings.es.price_note');
    }

    public function test_the_owner_sets_how_long_a_step_takes_and_a_prompt_starts_at_it(): void
    {
        $this->signInAsOwner();

        $this->get('/editor/settings')->assertInertia(fn ($page) => $page->where('settings.es.step_min_minutes', 4)->where('settings.es.step_max_minutes', 8));
        $this->assertSame('4 a 8', Setting::forLocale('es')->stepLengthLabel());

        $this->save(['price' => '3', 'step_min_minutes' => 3, 'step_max_minutes' => 6])->assertSessionHasNoErrors();
        $this->assertSame('3 a 6', Setting::forLocale('es')->fresh()->stepLengthLabel());

        // A range runs forwards, and is saved whole.
        $this->save(['price' => '3', 'step_min_minutes' => 8, 'step_max_minutes' => 4])->assertSessionHasErrors('settings.es.step_max_minutes');
        $this->save(['price' => '3', 'step_min_minutes' => 5])->assertSessionHasErrors('settings.es.step_max_minutes');
        $this->save(['price' => '3', 'step_min_minutes' => 0, 'step_max_minutes' => 4])->assertSessionHasErrors('settings.es.step_min_minutes');
        // Each language's range is checked against its own.
        $this->put('/editor/settings', ['settings' => [
            'es' => ['price' => '3', 'step_min_minutes' => 2, 'step_max_minutes' => 3],
            'en' => ['price' => '3', 'step_min_minutes' => 5, 'step_max_minutes' => 4],
        ]])->assertSessionHasErrors('settings.en.step_max_minutes')->assertSessionDoesntHaveErrors('settings.es.step_max_minutes');

        // Saving the price alone keeps it.
        $this->save(['price' => '4'])->assertSessionHasNoErrors();
        $this->assertSame('3 a 6', Setting::forLocale('es')->fresh()->stepLengthLabel());
    }

    public function test_a_price_is_a_dollar_amount(): void
    {
        $this->signInAsOwner();

        foreach (['tres', '-1', '1000', '2.555'] as $price) {
            $this->save(['price' => $price])->assertSessionHasErrors('settings.es.price');
        }

        $this->assertSame(0, Setting::count());
    }

    public function test_blank_or_zero_is_no_price_and_the_landing_page_states_none(): void
    {
        $this->signInAsOwner();

        foreach (['', '0'] as $price) {
            $this->save(['price' => $price, 'price_note' => 'BCV'])->assertSessionHasNoErrors();

            $this->assertSame('0.00', Setting::forLocale('es')->price);
            $this->get('/')->assertInertia(fn ($page) => $page->where('price', null)->where('priceNote', null));
        }
    }

    public function test_only_the_owner_sets_the_price(): void
    {
        $this->save(['price' => '1'])->assertRedirect();

        $this->actingAs(User::factory()->create(['email_verified_at' => now()]));
        $this->save(['price' => '1'])->assertForbidden();

        $this->assertSame(0, Setting::count());
    }

    public function test_seeding_never_overwrites_a_price_the_owner_set(): void
    {
        Setting::create(['locale' => 'es', 'price' => '5']);

        $this->seed(GuideSettingsSeeder::class);
        $this->seed(GuideSettingsSeeder::class);

        $this->assertSame('5.00', Setting::forLocale('es')->price);
        $this->assertSame('3.00', Setting::forLocale('en')->price);
        $this->assertSame(2, Setting::count());
    }
}

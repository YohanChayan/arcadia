<?php

namespace Tests\Feature;

use App\Enums\GuideStatus;
use App\Enums\Level;
use App\Models\Category;
use App\Models\Guide;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Arcadia's language: no URL carries one. The screens speak the language this browser chose here
 * (`language`), else Spanish — never the browser's. A guide's link opens in the guide's own
 * language. The same language decides what the editor lists, which shows both languages' totals;
 * a guide's own screens work in the guide's language. The old language-carrying addresses are 301s.
 */
class LanguageTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->withRole(Role::ALIAS_ADMIN)->create([
            'approved_at' => now(),
            'email_verified_at' => now(),
        ]);
    }

    private function publishedGuide(string $locale): Guide
    {
        $guide = Guide::create(['locale' => $locale, 'title' => 'Excel', 'level' => Level::BASIC, 'status' => GuideStatus::PUBLISHED]);
        $guide->latestVersion()->release();

        return $guide->fresh();
    }

    public function test_the_screens_are_spanish_whatever_the_browser_speaks(): void
    {
        foreach (['es-VE', 'en-US', 'fr-FR'] as $language) {
            $this->flushSession();

            $this->withHeader('Accept-Language', $language)
                ->get('/')
                ->assertOk()
                ->assertInertia(fn ($page) => $page->component('Landing')->where('locale', 'es'));
        }
    }

    public function test_the_language_chosen_here_is_every_pages_after(): void
    {
        $this->from('/guides')->put('/language', ['locale' => 'en'])->assertRedirect('/guides');

        $this->get('/')->assertInertia(fn ($page) => $page->where('locale', 'en'));
        $this->actingAs($this->owner())
            ->get('/settings/profile')->assertInertia(fn ($page) => $page->where('locale', 'en'));
        $this->get('/login')->assertRedirect();

        $this->put('/language', ['locale' => 'fr'])->assertSessionHasErrors('locale');
        $this->get('/')->assertInertia(fn ($page) => $page->where('locale', 'en'));
    }

    public function test_a_guide_opens_in_its_own_language_whatever_was_chosen(): void
    {
        $spanish = $this->publishedGuide('es');
        $english = $this->publishedGuide('en');

        // The owner reads any guide; a reader needs an assignment (`ReaderDashboardTest`).
        $this->actingAs($this->owner());

        $this->get('/guide/'.$english->link_token)->assertOk()->assertInertia(fn ($page) => $page->where('locale', 'en'));

        $this->put('/language', ['locale' => 'en']);
        $this->get('/guide/'.$spanish->link_token)->assertOk()->assertInertia(fn ($page) => $page->where('locale', 'es'));
    }

    public function test_the_language_decides_the_editors_guides_and_both_totals_show(): void
    {
        Guide::create(['locale' => 'es', 'title' => 'Excel para el trabajo', 'level' => Level::BASIC]);
        Guide::create(['locale' => 'en', 'title' => 'Excel for work', 'level' => Level::BASIC]);
        Guide::create(['locale' => 'en', 'title' => 'Word for work', 'level' => Level::BASIC]);

        $this->actingAs($this->owner())
            ->get('/editor/guides')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('locale', 'es')
                ->where('guides.total', 1)
                ->where('guides.data.0.title', 'Excel para el trabajo')
                ->where('localeTotals.es', 1)->where('localeTotals.en', 2));

        $this->from('/editor/guides')->put('/language', ['locale' => 'en'])->assertRedirect('/editor/guides');

        $this->get('/editor/guides')
            ->assertInertia(fn ($page) => $page
                ->where('locale', 'en')
                ->where('guides.total', 2)
                ->where('localeTotals.es', 1)->where('localeTotals.en', 2));
    }

    public function test_a_guide_of_the_other_language_is_edited_in_its_language(): void
    {
        Category::create(['locale' => 'es', 'name' => 'Ofimática']);
        Category::create(['locale' => 'en', 'name' => 'Office']);
        $english = Guide::create(['locale' => 'en', 'title' => 'Excel for work', 'level' => Level::BASIC]);

        $this->actingAs($this->owner())
            ->get("/editor/guides/{$english->id}/edit")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('locale', 'es')
                ->has('categories', 1)
                ->where('categories.0.name', 'Office'));
    }

    public function test_every_old_address_is_one_301_away_with_its_language_applied(): void
    {
        $guide = $this->publishedGuide('es');

        $this->get('/en')->assertRedirect('/')->assertStatus(301);
        $this->get('/')->assertInertia(fn ($page) => $page->where('locale', 'en'));

        $this->get('/es/guias')->assertStatus(301)->assertRedirect('/guides');
        $this->get('/')->assertInertia(fn ($page) => $page->where('locale', 'es'));

        $this->get('/en/my-guides')->assertStatus(301)->assertRedirect('/my-guides');
        $this->get('/es/mis-guias')->assertStatus(301)->assertRedirect('/my-guides');
        $this->get('/es/ayuda')->assertStatus(301)->assertRedirect('/help');
        $this->get('/es/dispositivos')->assertStatus(301)->assertRedirect('/devices');
        $this->get('/guia/'.$guide->link_token)->assertStatus(301)->assertRedirect('/guide/'.$guide->link_token);
        $this->get('/privacidad')->assertStatus(301)->assertRedirect('/privacy');

        // An editor path brings its language too, and keeps its query.
        $this->get('/en/editor/guides?status=draft')->assertStatus(301)->assertRedirect('/editor/guides?status=draft');
        $this->assertSame('en', session('locale'));
        $this->get("/es/editor/guides/{$guide->id}/readers")->assertStatus(301)->assertRedirect("/editor/guides/{$guide->id}/readers");

        $this->get('/es/no-such-page')->assertNotFound();
    }

    public function test_the_sign_in_speaks_the_language_chosen_here_not_the_browsers(): void
    {
        $this->withHeader('Accept-Language', 'en-US')
            ->get('/login')
            ->assertInertia(fn ($page) => $page->component('auth/Login')->where('locale', 'es'));

        $this->put('/language', ['locale' => 'en']);
        $this->get('/login')->assertInertia(fn ($page) => $page->where('locale', 'en'));
    }

    public function test_a_sign_in_lands_in_the_editor(): void
    {
        $owner = $this->owner();

        $this->post('/login', ['email' => $owner->email, 'password' => 'password'])
            ->assertRedirect('/editor');
    }
}

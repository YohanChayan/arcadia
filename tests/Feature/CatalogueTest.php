<?php

namespace Tests\Feature;

use App\Enums\GuideStatus;
use App\Enums\Level;
use App\Models\Category;
use App\Models\Guide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The catalogue lists only the guides anyone may ask for (ADR 0023): published, released and open
 * for enrollment, in the language of its URL — unless the owner keeps one to its link (ADR 0024).
 * A guide made for one person is never open, so it is never listed. A card carries what the
 * presentation shows and nothing of the content.
 */
class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    private function guide(string $title, string $locale = 'es', bool $open = true, bool $released = true, GuideStatus $status = GuideStatus::PUBLISHED, ?Category $category = null, bool $inCatalogue = true): Guide
    {
        $guide = Guide::create(['locale' => $locale, 'title' => $title, 'level' => Level::BASIC, 'category_id' => $category?->id]);
        $guide->update(['status' => $status, 'open_for_enrollment' => $open, 'in_catalogue' => $inCatalogue, 'pitch' => "Sobre {$title}", 'goals' => ['Una meta']]);

        if ($released) {
            $guide->latestVersion()->release();
        }

        return $guide;
    }

    public function test_it_lists_only_published_released_guides_open_for_enrollment(): void
    {
        $listed = $this->guide('Excel para el trabajo');
        $this->guide('Hecha para una persona', open: false);
        $this->guide('Vendida solo por enlace', inCatalogue: false);
        $this->guide('Sin versión liberada', released: false);
        $this->guide('En borrador', status: GuideStatus::DRAFT);
        $this->guide('English guide', locale: 'en');

        $this->get('/guides')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Catalogue')
                ->has('guides', 1)
                ->where('guides.0.title', 'Excel para el trabajo')
                ->where('guides.0.url', '/guide/'.$listed->link_token)
                ->where('guides.0.pitch', 'Sobre Excel para el trabajo')
                ->where('guides.0.goals', ['Una meta'])
                ->missing('guides.0.greeting')
                ->where('noIndex', true));
    }

    public function test_the_english_catalogue_lists_the_english_guides(): void
    {
        $this->guide('Excel para el trabajo');
        $this->guide('English for interviews', locale: 'en');

        $this->withSession(['locale' => 'en'])->get('/guides')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('guides', 1)
                ->where('guides.0.title', 'English for interviews')
                ->where('locale', 'en'));
    }

    public function test_the_visitor_may_ask_for_the_other_language_or_both(): void
    {
        $this->guide('Excel para el trabajo');
        $this->guide('English for interviews', locale: 'en');
        $this->guide('Sin liberar', released: false);

        $titles = fn (string $query = '') => collect($this->get('/guides'.$query)->viewData('page')['props']['guides'])->pluck('title')->all();

        // The screen's language preselected, the other on request, both together.
        $this->assertSame(['Excel para el trabajo'], $titles());
        $this->assertSame(['English for interviews'], $titles('?locale=en'));
        $this->assertCount(2, $titles('?locale=all'));

        $this->get('/guides?locale=all')->assertInertia(fn ($page) => $page
            ->where('contentLocale', 'all')
            // The screen stays in Spanish.
            ->where('locale', 'es')
            ->where('localeTotals', ['en' => 1, 'es' => 1])
            ->where('guides', fn ($guides) => collect($guides)->pluck('locale')->sort()->values()->all() === ['en', 'es']));
    }

    public function test_only_categories_a_listed_guide_is_in_are_offered(): void
    {
        $office = Category::create(['locale' => 'es', 'name' => 'Ofimática']);
        $unused = Category::create(['locale' => 'es', 'name' => 'Diseño']);
        $this->guide('Excel para el trabajo', category: $office);
        $this->guide('Canva privado', open: false, category: $unused);

        $this->get('/guides')
            ->assertInertia(fn ($page) => $page
                ->where('categories', [['id' => $office->id, 'name' => 'Ofimática']])
                ->where('guides.0.category', $office->id));
    }

    public function test_the_landing_page_explores_the_catalogue(): void
    {
        $this->get('/')
            ->assertInertia(fn ($page) => $page->where('catalogueUrl', '/guides'));
    }
}

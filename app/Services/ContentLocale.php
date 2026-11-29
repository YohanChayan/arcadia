<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Which language's content a list shows (ADR 0027): `?locale=es|en`, or `all` for every language.
 * Asked for nothing, or for a language the site has not got, it is the screen's language: the
 * switch preselects, it never puts a record out of reach.
 */
final readonly class ContentLocale
{
    public const ALL = 'all';

    /** @param  string|null  $locale  one of `site.locales`, or null for every language */
    private function __construct(public ?string $locale) {}

    public static function fromRequest(Request $request): self
    {
        // `input()`: a list's GET query, or the filter a bulk action posts back.
        $asked = (string) $request->input('locale');

        if ($asked === self::ALL) {
            return new self(null);
        }

        return new self(in_array($asked, config('site.locales'), true) ? $asked : app()->getLocale());
    }

    /**
     * One language, for a screen that cannot mix them — a form, or a vocabulary guides are filed
     * under: `all` is the screen's language there.
     */
    public function single(): string
    {
        return $this->locale ?? app()->getLocale();
    }

    /** What the screen's filter shows as chosen: a language, or `all`. */
    public function value(): string
    {
        return $this->locale ?? self::ALL;
    }

    /**
     * Narrows a query to this language's rows, or leaves it whole for every language.
     *
     * @template TBuilder of Builder
     *
     * @param  TBuilder  $query
     * @return TBuilder
     */
    public function scope(Builder $query, string $column = 'locale'): Builder
    {
        return $query->when($this->locale, fn (Builder $query, string $locale) => $query->where($column, $locale));
    }
}

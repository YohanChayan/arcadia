/** A language the site is written in (`config('site.locales')`). */
export type Locale = 'es' | 'en';

/**
 * Who a language's price is for. Only `default` exists today. A country audience, such as
 * Spanish for Venezuela or for Mexico, would join here and in the server's settings at once.
 */
export type AudienceKey = 'default';

/** What one audience is offered: the price and the short note beside it (`BCV`). */
export type AudienceSettings = {
    price: string;
    price_note: string;
};

/**
 * One language's settings. The price is per audience; the step length is per language, since
 * it feeds that language's research prompt whoever reads the guide.
 */
export type LocaleSettings = {
    audiences: Record<AudienceKey, AudienceSettings>;
    step_min_minutes: number;
    step_max_minutes: number;
};

/** The settings screen's form: every language at once. */
export type SettingsForm = Record<Locale, LocaleSettings>;

/** One language's settings as the server keeps them: one `guide_settings` row, the note null when blank. */
export type LocaleSettingsRow = {
    price: string;
    price_note: string | null;
    step_min_minutes: number;
    step_max_minutes: number;
};

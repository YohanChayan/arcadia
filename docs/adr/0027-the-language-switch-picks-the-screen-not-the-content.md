# 0027 · The language switch picks the screen, not the content

**Decided** 2026-11-26. **Status** accepted. **Supersedes** ADR 0025's "It decides **the words on
screen and the content listed**" and its rejection of "an editing language apart from the
screens'".

## Context

ADR 0025 made `session('locale')` do two jobs: the words on screen and which guides, requests,
terms, phrases and settings the editor and the catalogue list, create and accept. The consequences:

- **Switching the screen moves the work.** Editing the English price or answering an English
  request means turning the whole editor to English.
- **A record of the other language is a 404.** `Editor\InquiryController` and its siblings look a
  record up through `where('locale', app()->getLocale())`, so an open link stops working after a
  switch.
- **Creating files under the screen's language.** A new guide or term takes `app()->getLocale()`,
  and the form cannot say otherwise.
- **The catalogue hides the other language entirely.** A visitor reading in Spanish cannot see
  that an English guide exists.

The rejected "editing language apart from the screens'" was a **second switch**. It is not
needed: the content's language can be a filter or a field.

## Decision

### The session language is the screen's language and a default, nothing more

The switch (`PUT /language`) still writes `session('locale')`, and `ResolveLocale` still applies
it. It decides the words on screen, the language a link preview is in, and **which language a
list preselects** when none is asked for. It never puts a record out of reach.

### Content language is explicit

- **Lists filter by `?locale=`.** It takes `es`, `en` or `all`; with none, it is the screen's.
  This applies to the editor's guides, requests, vocabulary and readers, the editor's dashboard,
  and the public catalogue (`/guides`).
- **A record speaks its own language.** A guide, request, term or phrase opens by id whatever the
  screen's language. Its related choices, such as categories, topics and phrases, are its
  `locale`'s.
- **Creating asks.** The guide, term and phrase forms carry a `locale` field, preselected to the
  screen's language. Validation (`exists`, `unique`) checks against that value, or against the
  record's locale on an update.

### Settings edit every language at once

`/editor/settings` shows and saves one `guide_settings` row per language in
`config('site.locales')`, whatever the switch says. The screen is laid out **language →
audience**, with one audience, `default`, per language today. The audience is structure in the
frontend only: the backend keeps one row per language until audiences are needed. An example of an
audience is Spanish for Venezuela, priced in `$ BCV`, or for Mexico, priced in MXN.

## Rejected

- **A second switch for the editing language.** This is what ADR 0025 rejected, and it is still
  rejected. Two values for one person to keep in mind.
- **Lists always showing both languages, with no filter.** Most of the work is in one language
  at a time, and the preselection keeps that the default.
- **A `locale` per account.** Still nothing in the schema needs it (ADR 0025).
- **Audiences in the schema now.** No price or text differs per country yet, and the price is
  hidden. The frontend shape leaves room without a migration that would sit unused.

## Consequences

- Switching the screen's language keeps the work where it was, unless the list was showing the
  preselected default.
- An editor link opens whatever the screen's language. A wrong `?locale=` value falls back to the
  screen's language.
- `?locale=all` is the only way to see both languages together. The guides list already shows
  each language's total.
- ADR 0025's address and session decisions stand unchanged.

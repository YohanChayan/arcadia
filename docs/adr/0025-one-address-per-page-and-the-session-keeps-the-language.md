# 0025 · One address per page, and the session keeps the language

**Decided** 2026-11-25. **Status** accepted; "the content listed" superseded by ADR 0027. **Supersedes** ADR 0017's "the language in the URL",
its "one editor per language" and its rejection of "one URL per page, the language from the
session".

## Context

ADR 0017 registered every page once per language — `/es/guias` and `/en/guides`, `/guia/{token}`
and `/guide/{token}`, `/es/editor` and `/en/editor` — and let the URL decide the language. Arcadia
is one product on one host, and the duplication cost more than it gave:

- **Two routes per page**, and a name with the language in it (`es.editor.guides.index`), built
  by hand on both sides: `Site`'s path builders on the server and `useEditorRoute()` in the
  frontend.
- **One value doing two jobs.** `app()->getLocale()` was both the screens' words and which
  guides, terms and settings were listed, and many editor controllers checked that a guide's
  language matched the URL's only to answer 404.
- **ADR 0017's objection has another answer.** It rejected session-kept languages because a
  shared link "would open in the receiver's language". A guide's link now opens in the guide's
  own language, so a shared link still says what it is.

## Decision

### Each page has one address, in English like the code

`/`, `/guides`, `/guide/{token}`, `/privacy`, `/ask`, `/my-guides`, `/help`, `/devices` and
`/editor/…`, each registered once, with a name that carries no language (`guide`,
`reader.home`, `editor.guides.index`). Every route file is loaded on its own from
`bootstrap/app.php`, each with its middleware written once. The frontend calls Ziggy's `route()`
with those names directly.

### One language, kept in the session

The visitor chooses it with the switch (`PUT /language`, `LanguageController`): on the public
pages' bar, the reader's bar and the editor's profile menu. The session keeps it, and
`ResolveLocale` applies it on every request. With no choice it is Spanish, never the browser's
or the account's. It decides **the words on screen and the content listed**: the landing page,
the catalogue and the editor all list that language's guides, terms, phrases and settings.

### A guide speaks its own language

A guide's link opens in the guide's `locale`, whatever the session holds: the token alone finds
it. Its own editor screens (`/editor/guides/{id}/…`) offer its language's categories, topics
and phrases. The editor's guides list shows how many guides each language has, so the other
language's are visible as a number.

### Old addresses keep working

`LegacyPathController` answers every old GET path — `/es/…`, `/en/…`, `/guia/{token}`,
`/privacidad` — with a 301 to its page, applying the language it carried first. `/es` and `/en`
set the language and lead to `/`.

## Rejected

- **Keep `/es` · `/en` as a prefix, drop it from the names only.** The URL would still claim a
  language it no longer decides.
- **Translated slugs at fixed names** (`/guia` and `/guide` both live). Two addresses per page is
  what is being removed.
- **An editing language apart from the screens'.** Built and retired the same week: two switches
  and two values for a one-person editor.
- **A language on the account** (`users.locale`). Nothing in the schema needs it: a reader's
  mail follows the guide's language.
- **`Route::resource()` for the editor.** A guide's editor routes bind `{guide:id}` while its
  route key is the `link_token`, and most controllers would need renamed names or parameters.

## Consequences

- One route table, half the size, and no route name to build by hand.
- `Site` is gone. Its pieces live where a reader looks for them: roles, admission and where a
  sign-in lands on `User`, the account screens in `FortifyServiceProvider`, the brand in
  `MailBrand::arcadia()`, and the link preview in `HandleInertiaRequests`.
- Links, canonicals and the Google callback are built with `route()`, so they follow the
  request's host. Queued mail resolves on `APP_URL`.
- A browser caches a 301, so an old URL's language is applied only on its first visit.
- Only GET paths redirect. A form posted to an old address is a 404.

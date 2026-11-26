# 0026 · The role is the account's own

**Decided** 2026-11-25 to 2026-11-26. **Status** accepted. **Supersedes** one bullet of ADR 0021:
"A role is per site, through memberships (`site_memberships`): Studia's `reader` and `admin` are
not the studio's `users.role_id`, and a reader is never approved." — and its rejection of "one site
key on the user".

## Context

Memberships let one person hold a different role on each of two sites, a studio client who was
also a reader. Arcadia became one product on its own (ADR 0025), and the second site went with the
studio. Every account had exactly one membership, `user_id` unique, so a membership was a row per
user with nothing of its own: the role through a `roles` lookup of two rows, a device limit and
the date of the last device swap. Approval (`users.approved_at`) was set only by the seeder, and
every sign-in path asked `isAdmitted()` before letting anyone in, which three ways in had to repeat.

## Decision

- **The role is a column on the account**, `users.role`, cast to `App\Enums\Role`: `admin` or
  `reader`. Every account is a `reader` unless set otherwise, by the column's default, and it is
  never mass-assignable. `UserSeeder` makes the owner the `admin`, on an account that already
  exists as well as a new one.
- **The device settings are the account's too**: `users.device_limit` (NULL keeps the site's,
  `config('site.device_limit')`) and `users.devices_replaced_at`.
- **No approval and no admission check.** Every verified account may sign in. What it reaches is
  decided at the route, `role:admin` for the editor and `role:reader` for a reader's pages, and a
  guide opens only for its assigned readers (ADR 0021).
- **`memberships`, `roles` and `approved_at` are dropped**, with nothing carried across. Every
  account came back a reader, and the seeder set the owner again.

## Rejected

- **Keep memberships for a second site later.** No second site is planned, and the table would
  carry the cost until one came.
- **Keep `roles` as a lookup table.** Two fixed values the code branches on are an enum. A table
  of them means a seeder that must run before any account works, and an id where the name says it.
- **Keep approval as a lock**, so the owner can shut out an account. Nothing ever set it but the
  seeder. Taking a reader off a guide already closes it to them.
- **Copy each membership's role and device settings onto `users` in a seeder before the drop.**
  Only the owner's role differed from the default, and the one setting it would have kept was
  one reader's last swap date. The schema migration and `UserSeeder` alone were simpler to deploy.

## Consequences

- Sign-in is Fortify's and Laravel's own. `authenticateUsing` and `Passkeys::authorizeLoginUsing`
  are no longer overridden, and a Google sign-in refuses only an unverified email.
- A new account is a reader the moment it exists. Its pages show the guides assigned to its
  email, if any.
- Making another admin is setting `users.role` by hand. No screen does it.
- The deploy runs `db:seed --class=UserSeeder` right after `migrate`. Until it does, the owner is a
  reader and `/editor` refuses them.

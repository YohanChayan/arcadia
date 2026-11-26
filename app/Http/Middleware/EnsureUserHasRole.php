<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a request through only when the account holds one of the named roles — `role:admin`,
 * `role:reader` — the values of `App\Enums\Role`, so the route reads as the rule it states.
 *
 * A route middleware and not four policies, because every rule so far is the same "admin
 * only" — a policy per model would be four files whose every method returns `isAdmin()`. Reach
 * for a policy when a rule first needs the target record, not just the actor.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role->value, $roles, true)) {
            abort(403);
        }

        return $next($request);
    }
}

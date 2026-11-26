<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\RegisterResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Where a sign-in lands — and a registration, by the same rule (a verified email:
 * `VerifiedEmailResponse`).
 *
 * Fortify's own sends everyone to `fortify.home`, one path for every user — Arcadia's land in two
 * places. The intended URL still wins.
 */
class SignedInResponse implements LoginResponse, RegisterResponse, TwoFactorLoginResponse
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false]);
        }

        return redirect()->intended($request->user()->homeAfterSignIn());
    }
}

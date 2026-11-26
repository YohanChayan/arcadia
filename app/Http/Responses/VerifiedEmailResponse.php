<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\VerifyEmailResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Where a just-verified email lands: where they were going — on Arcadia, the guide they tapped —
 * else Arcadia's home for them, with Fortify's `?verified=1`. Fortify's own sends everyone
 * to `fortify.home`, one path for every user.
 */
class VerifiedEmailResponse implements VerifyEmailResponse
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 204);
        }

        return redirect()->intended($request->user()->homeAfterSignIn().'?verified=1');
    }
}

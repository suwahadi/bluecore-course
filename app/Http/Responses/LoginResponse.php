<?php

namespace App\Http\Responses;

use App\Support\Tracking;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    use RedirectsAfterAuth;

    public function toResponse($request)
    {
        Tracking::push('login', ['method' => 'email']);

        return $this->redirectAfterAuth($request);
    }
}

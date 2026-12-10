<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticationController extends Controller
{
    public function __construct(private readonly AuthController $authentication) {}

    public function createAuthLoginRequestOtp(Request $request): Response
    {
        return $this->authentication->execute($request, 12);
    }

    public function createAuthLoginVerifyOtp(Request $request): Response
    {
        return $this->authentication->execute($request, 13);
    }

    public function createAuthTokenRefresh(Request $request): Response
    {
        return $this->authentication->execute($request, 14);
    }

    public function createAuthLogout(Request $request): Response
    {
        return $this->authentication->execute($request, 15);
    }

    public function createAuthLogoutAll(Request $request): Response
    {
        return $this->authentication->execute($request, 16);
    }

    public function getAuthAccessHelp(Request $request): Response
    {
        return $this->authentication->execute($request, 17);
    }

    public function createAuthAccessHelp(Request $request): Response
    {
        return $this->authentication->execute($request, 18);
    }
}

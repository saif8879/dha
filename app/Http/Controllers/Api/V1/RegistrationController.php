<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RegistrationController extends Controller
{
    public function __construct(private readonly AuthController $authentication) {}

    public function createAuthRegisterStart(Request $request): Response
    {
        return $this->authentication->execute($request, 2);
    }

    public function createAuthRegisterResendOtp(Request $request): Response
    {
        return $this->authentication->execute($request, 3);
    }

    public function createAuthRegisterVerifyEmail(Request $request): Response
    {
        return $this->authentication->execute($request, 4);
    }

    public function createAuthRegisterVerifyMobile(Request $request): Response
    {
        return $this->authentication->execute($request, 5);
    }

    public function updateAuthRegisterAccount(Request $request): Response
    {
        return $this->authentication->execute($request, 220);
    }
    public function updateAuthRegisterOrganization(Request $request): Response
    {
        return $this->authentication->execute($request, 6);
    }

    public function updateAuthRegisterCustomerSources(Request $request): Response
    {
        return $this->authentication->execute($request, 7);
    }

    public function updateAuthRegisterTools(Request $request): Response
    {
        return $this->authentication->execute($request, 8);
    }

    public function updateAuthRegisterDiscovery(Request $request): Response
    {
        return $this->authentication->execute($request, 9);
    }

    public function updateAuthRegisterRole(Request $request): Response
    {
        return $this->authentication->execute($request, 10);
    }

    public function createAuthRegisterComplete(Request $request): Response
    {
        return $this->authentication->execute($request, 11);
    }
}

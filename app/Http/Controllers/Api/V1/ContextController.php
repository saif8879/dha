<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ContextController extends Controller
{
    public function __construct(private readonly AuthController $authentication) {}

    public function createContextSwitch(Request $request): Response
    {
        return $this->authentication->execute($request, 42);
    }

    public function getContext(Request $request): Response
    {
        return $this->authentication->execute($request, 43);
    }
}

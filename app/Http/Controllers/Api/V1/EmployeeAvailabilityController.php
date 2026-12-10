<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiEndpointService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EmployeeAvailabilityController extends Controller
{
    public function __construct(private readonly ApiEndpointService $endpoints) {}

    public function getBusinessesEmployeesAvailability(Request $request): Response
    {
        return $this->endpoints->execute($request, 56);
    }

    public function updateBusinessesEmployeesAvailability(Request $request): Response
    {
        return $this->endpoints->execute($request, 57);
    }

    public function updateBusinessesEmployeesSchedule(Request $request): Response
    {
        return $this->endpoints->execute($request, 58);
    }

    public function getBusinessesEmployeesPerformance(Request $request): Response
    {
        return $this->endpoints->execute($request, 59);
    }
}

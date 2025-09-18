<?php

declare(strict_types=1);

namespace ApiMocker\Http\Controllers;

use ApiMocker\Services\Routes\RouteScanner;
use Illuminate\Http\JsonResponse;

class RouteDiscoveryController extends Controller
{
    public function __construct(
        private readonly RouteScanner $routes,
    ) {
    }

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => $this->routes->discover(),
        ]);
    }
}

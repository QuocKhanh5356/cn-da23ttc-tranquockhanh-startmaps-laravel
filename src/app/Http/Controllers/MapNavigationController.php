<?php

namespace App\Http\Controllers;

use App\Services\MapNavigationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MapNavigationController extends Controller
{
    public function search(Request $request, MapNavigationService $service): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'max:200'],
        ]);

        return response()->json(['data' => $service->search($validated['q'])]);
    }

    public function address(Request $request, MapNavigationService $service): JsonResponse
    {
        return response()->json(['data' => $service->address($request->validate($this->coordinateRules()))]);
    }

    public function route(Request $request, MapNavigationService $service): JsonResponse
    {
        return response()->json(['data' => $service->route($request->validate(array_merge($this->coordinateRules('from_'), $this->coordinateRules('to_'))))]);
    }

    private function coordinateRules(string $prefix = ''): array
    {
        return [$prefix.'lat' => ['required', 'numeric', 'between:-90,90'], $prefix.'lng' => ['required', 'numeric', 'between:-180,180']];
    }
}

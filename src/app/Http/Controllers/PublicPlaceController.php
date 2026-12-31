<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicPlacesRequest;
use App\Http\Resources\PublicPlaceResource;
use App\Repositories\PlaceRepository;
use Illuminate\Http\JsonResponse;

class PublicPlaceController extends Controller
{
    public function __construct(private PlaceRepository $places) {}

    public function index(PublicPlacesRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $places = $this->places->searchPublic($filters);

        return PublicPlaceResource::collection($places)->response()->header('Cache-Control', 'no-store');
    }

    public function show(string $place): JsonResponse
    {
        // Không dùng binding không giới hạn: cả admin cũng chỉ thấy bản ghi công khai tại API này.
        $record = $this->places->publicDetail($place);

        return (new PublicPlaceResource($record))->response()->header('Cache-Control', 'no-store');
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePlaceReviewRequest;
use App\Repositories\PlaceReviewRepository;
use App\Services\PlaceReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlaceReviewController extends Controller
{
    public function index(Request $request, string $place, PlaceReviewRepository $reviews): JsonResponse
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1', 'max:100000']]);

        return response()->json($reviews->listing($place, $request->user('web')))->header('Cache-Control', 'private, no-store');
    }

    public function store(StorePlaceReviewRequest $request, string $place, PlaceReviewService $service): JsonResponse
    {
        $service->save($place, $request->user('web')->id, $request->validated());

        return response()->json(['message' => 'Đã lưu đánh giá của bạn.']);
    }
}

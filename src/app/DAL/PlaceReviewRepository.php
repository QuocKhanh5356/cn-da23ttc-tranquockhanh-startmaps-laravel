<?php

namespace App\DAL;

use App\Models\Category;
use App\Models\Place;
use App\Models\PlaceReview;
use App\Models\User;

class PlaceReviewRepository
{
    public function listing(string $place, ?User $user): array
    {
        Place::publiclyVisible()->whereHas('category', fn ($query) => $query->where('is_active', true))->findOrFail($place);
        $query = PlaceReview::where('place_id', $place);
        $histogram = (clone $query)->selectRaw('rating, COUNT(*) as total')->groupBy('rating')->pluck('total', 'rating');
        $count = (int) $histogram->sum();
        $average = $count ? round($histogram->map(fn ($total, $rating) => $rating * $total)->sum() / $count, 1) : null;
        $reviews = (clone $query)->with('user:id,name')->latest('updated_at')->latest('id')->paginate(10);
        $mine = $user ? (clone $query)->where('user_id', $user->id)->first() : null;

        return [
            'summary' => ['count' => $count, 'average' => $average, 'stars' => collect(range(5, 1))->map(fn ($rating) => ['rating' => $rating, 'count' => (int) ($histogram[$rating] ?? 0)])->all()],
            'data' => $reviews->map(fn (PlaceReview $review) => ['id' => $review->id, 'name' => $review->user?->name ?? 'Tài khoản đã xóa', 'rating' => $review->rating, 'comment' => $review->comment, 'updated_at' => $review->updated_at->toIso8601String()])->all(),
            'mine' => $mine ? ['rating' => $mine->rating, 'comment' => $mine->comment] : null,
            'meta' => ['current_page' => $reviews->currentPage(), 'last_page' => $reviews->lastPage()],
        ];
    }

    public function save(int $placeId, int $userId, int $rating, ?string $comment): void
    {
        PlaceReview::updateOrCreate(['place_id' => $placeId, 'user_id' => $userId], ['rating' => $rating, 'comment' => $comment]);
    }

    public function lockAuthor(int $id): User
    {
        return User::whereKey($id)->sharedLock()->firstOrFail();
    }

    public function lockPlace(string $id): Place
    {
        return Place::publiclyVisible()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    public function lockCategory(int $id): Category
    {
        return Category::whereKey($id)->sharedLock()->firstOrFail();
    }
}

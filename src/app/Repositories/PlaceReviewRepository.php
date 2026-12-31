<?php

namespace App\Repositories;

use App\Models\Category;
use App\Models\Place;
use App\Models\PlaceReview;
use App\Models\User;

class PlaceReviewRepository
{
    public function listing(string $place, ?User $user): array
    {
        Place::publiclyVisible()->whereHas('category', fn ($query) => $query->where('dang_hoat_dong', true))->findOrFail($place);
        $query = PlaceReview::where('ma_dia_diem', $place);
        $histogram = (clone $query)->selectRaw('so_sao, COUNT(*) as total')->groupBy('so_sao')->pluck('total', 'so_sao');
        $count = (int) $histogram->sum();
        $average = $count ? round($histogram->map(fn ($total, $rating) => $rating * $total)->sum() / $count, 1) : null;
        $reviews = (clone $query)->with('user:id,ho_ten')->latest('ngay_cap_nhat')->latest('id')->paginate(10);
        $mine = $user ? (clone $query)->where('ma_nguoi_dung', $user->id)->first() : null;

        return [
            'summary' => ['count' => $count, 'average' => $average, 'stars' => collect(range(5, 1))->map(fn ($rating) => ['rating' => $rating, 'count' => (int) ($histogram[$rating] ?? 0)])->all()],
            'data' => $reviews->map(fn (PlaceReview $review) => ['id' => $review->id, 'name' => $review->user?->ho_ten ?? 'Tài khoản đã xóa', 'rating' => $review->so_sao, 'comment' => $review->nhan_xet, 'updated_at' => $review->ngay_cap_nhat->toIso8601String()])->all(),
            'mine' => $mine ? ['rating' => $mine->so_sao, 'comment' => $mine->nhan_xet] : null,
            'meta' => ['current_page' => $reviews->currentPage(), 'last_page' => $reviews->lastPage()],
        ];
    }

    public function save(int $placeId, int $userId, int $rating, ?string $comment): void
    {
        PlaceReview::updateOrCreate(['ma_dia_diem' => $placeId, 'ma_nguoi_dung' => $userId], ['so_sao' => $rating, 'nhan_xet' => $comment]);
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

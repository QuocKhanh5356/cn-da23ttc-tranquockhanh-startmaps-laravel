<?php

namespace App\BLL;

use App\DAL\PlaceReviewRepository;
use Illuminate\Support\Facades\DB;

class PlaceReviewService
{
    public function __construct(private PlaceReviewRepository $reviews) {}

    public function save(string $place, int $userId, array $data): void
    {
        DB::transaction(function () use ($data, $userId, $place): void {
            $user = $this->reviews->lockAuthor($userId);
            abort_unless($user->is_active, 403);
            $point = $this->reviews->lockPlace($place);
            $category = $this->reviews->lockCategory($point->category_id);
            abort_unless($category->is_active, 404);
            $comment = trim((string) ($data['comment'] ?? ''));
            $this->reviews->save($point->id, $user->id, (int) $data['rating'], $comment === '' ? null : $comment);
        }, 3);

    }
}

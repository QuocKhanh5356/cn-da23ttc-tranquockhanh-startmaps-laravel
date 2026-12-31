<?php

namespace App\Repositories;

use App\Models\Place;
use Illuminate\Database\Eloquent\Builder;

class ProposalReviewRepository
{
    /** Chờ duyệt tính từ ngày gửi, đã duyệt tính từ ngày xử lý, theo lịch Việt Nam. */
    public function queueQuery(Builder $query, string $status): Builder
    {
        if ($status !== 'all') {
            $query->where('trang_thai', $status);
        }
        if (in_array($status, ['pending', 'approved'], true)) {
            $column = $status === 'approved' ? 'ngay_duyet' : 'ngay_tao';
            $cutoff = now('Asia/Ho_Chi_Minh')->startOfDay()->subDays(14)->utc();
            $query->whereBetween($column, [$cutoff, now()]);
        }

        return $query;
    }

    public function reviewQuery(array $filters): Builder
    {
        $query = Place::query()->where(fn (Builder $contributions) => $contributions
            ->where('trang_thai', '!=', 'approved')
            ->orWhereDoesntHave('submitter', fn (Builder $submitter) => $submitter->where('vai_tro', 'admin')));
        if (! empty($filters['category_id'])) {
            $query->where('ma_loai_tien_ich', $filters['category_id']);
        }
        if (($keyword = $filters['q'] ?? '') !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword).'%';
            $query->where(fn (Builder $search) => $search->whereRaw("dia_diem.ten LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereHas('submitter', fn (Builder $user) => $user->whereRaw("ho_ten LIKE ? ESCAPE '!'", [$pattern])));
        }

        return $query;
    }

    public function workspace(array $data, array $queryString): array
    {
        $status = $data['status'] ?? 'pending';
        $sort = $data['sort'] ?? 'newest';
        $direction = $sort === 'oldest' ? 'asc' : 'desc';
        $comparison = $sort === 'oldest' ? '<' : '>';
        $base = $this->reviewQuery($data);
        // Đếm bốn tab trong một lượt truy vấn, vẫn giữ cửa sổ 15 ngày cho hai tab đầu.
        $cutoff = now('Asia/Ho_Chi_Minh')->startOfDay()->subDays(14)->utc();
        $now = now();
        $totals = (clone $base)->selectRaw(
            'COUNT(*) AS total, '
            ."COUNT(CASE WHEN trang_thai = 'pending' AND ngay_tao BETWEEN ? AND ? THEN 1 END) AS pending, "
            ."COUNT(CASE WHEN trang_thai = 'approved' AND ngay_duyet BETWEEN ? AND ? THEN 1 END) AS approved, "
            ."COUNT(CASE WHEN trang_thai = 'rejected' THEN 1 END) AS rejected",
            [$cutoff, $now, $cutoff, $now],
        )->first();
        $counts = collect([
            'pending' => (int) $totals->pending,
            'approved' => (int) $totals->approved,
            'rejected' => (int) $totals->rejected,
            'all' => (int) $totals->total,
        ]);
        $query = $this->queueQuery(clone $base, $status)->with(['category', 'submitter', 'images']);
        $column = $status === 'approved' ? 'ngay_duyet' : 'ngay_tao';
        $selectedId = $data['selected'] ?? null;
        $selected = $selectedId ? (clone $query)->whereKey($selectedId)->first() : null;
        $page = $data['page'] ?? 1;
        if ($selected && ! isset($data['page'])) {
            $newer = (clone $query)->where(fn (Builder $newer) => $newer->where($column, $comparison, $selected->{$column})
                ->orWhere(fn (Builder $tie) => $tie->where($column, $selected->{$column})->where('id', $comparison, $selected->id)))->count();
            $page = (int) floor($newer / 8) + 1;
        }
        $places = (clone $query)->orderBy($column, $direction)->orderBy('id', $direction)->paginate(8, ['*'], 'page', $page)->appends(array_diff_key($queryString, ['page' => true]));
        $selected ??= $places->first();

        return compact('counts', 'places', 'selected');
    }
}

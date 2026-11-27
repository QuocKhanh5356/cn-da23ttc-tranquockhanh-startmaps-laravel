<?php

namespace App\DAL;

use App\Models\Place;
use Illuminate\Database\Eloquent\Builder;

class ProposalReviewRepository
{
    public function queueQuery(Builder $query, string $status): Builder
    {
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        if (in_array($status, ['pending', 'approved'], true)) {
            $column = $status === 'approved' ? 'reviewed_at' : 'created_at';
            $cutoff = now('Asia/Ho_Chi_Minh')->startOfDay()->subDays(14)->utc();
            $query->whereBetween($column, [$cutoff, now()]);
        }

        return $query;
    }

    public function reviewQuery(array $filters): Builder
    {
        $query = Place::query()->where(fn (Builder $contributions) => $contributions
            ->where('status', '!=', 'approved')
            ->orWhereDoesntHave('submitter', fn (Builder $submitter) => $submitter->where('role', 'admin')));
        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }
        if (($keyword = $filters['q'] ?? '') !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword).'%';
            $query->where(fn (Builder $search) => $search->whereRaw("dia_diem.name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereHas('submitter', fn (Builder $user) => $user->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])));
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
        $counts = collect(['pending', 'approved', 'rejected', 'all'])->mapWithKeys(fn ($key) => [$key => $this->queueQuery(clone $base, $key)->count()]);
        $query = $this->queueQuery(clone $base, $status)->with(['category', 'submitter', 'images']);
        $column = $status === 'approved' ? 'reviewed_at' : 'created_at';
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

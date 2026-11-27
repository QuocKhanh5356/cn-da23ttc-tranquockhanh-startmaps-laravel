<?php

namespace App\DAL;

use App\Models\Place;

class ProposalRepository
{
    public function listing(int $userId, array $filters): array
    {
        $query = Place::where('submitted_by', $userId);
        $grouped = (clone $query)->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts = ['total' => (int) $grouped->sum(), 'approved' => (int) ($grouped['approved'] ?? 0),
            'pending' => (int) ($grouped['pending'] ?? 0), 'rejected' => (int) ($grouped['rejected'] ?? 0)];
        if ($filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }
        if (($filters['q'] ?? '') !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%';
            $query->whereRaw("name LIKE ? ESCAPE '!'", [$pattern]);
        }
        $direction = $filters['sort'] === 'oldest' ? 'asc' : 'desc';
        $places = $query->with('category')->orderBy('created_at', $direction)->orderBy('id', $direction)
            ->paginate(10)->appends(array_intersect_key($filters, array_flip(['q', 'status', 'sort'])));

        return compact('places', 'counts');
    }

    public function ownedDetail(int $userId, string $id): Place
    {
        return Place::where('submitted_by', $userId)->with(['category', 'images', 'moderationLogs'])->findOrFail($id);
    }
}

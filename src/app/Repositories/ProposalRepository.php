<?php

namespace App\Repositories;

use App\Models\Place;

class ProposalRepository
{
    public function listing(int $userId, array $filters): array
    {
        $query = Place::where('ma_nguoi_dong_gop', $userId);
        $grouped = (clone $query)->select('trang_thai')->selectRaw('COUNT(*) as total')->groupBy('trang_thai')->pluck('total', 'trang_thai');
        $counts = ['total' => (int) $grouped->sum(), 'approved' => (int) ($grouped['approved'] ?? 0),
            'pending' => (int) ($grouped['pending'] ?? 0), 'rejected' => (int) ($grouped['rejected'] ?? 0)];
        if ($filters['status'] !== 'all') {
            $query->where('trang_thai', $filters['status']);
        }
        if (($filters['q'] ?? '') !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%';
            $query->whereRaw("ten LIKE ? ESCAPE '!'", [$pattern]);
        }
        $direction = $filters['sort'] === 'oldest' ? 'asc' : 'desc';
        $places = $query->with('category')->orderBy('ngay_tao', $direction)->orderBy('id', $direction)
            ->paginate(10)->appends(array_intersect_key($filters, array_flip(['q', 'status', 'sort'])));

        return compact('places', 'counts');
    }

    public function ownedDetail(int $userId, string $id): Place
    {
        return Place::where('ma_nguoi_dong_gop', $userId)->with(['category', 'images', 'moderationLogs'])->findOrFail($id);
    }
}

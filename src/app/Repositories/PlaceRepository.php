<?php

namespace App\Repositories;

use App\Models\Category;
use App\Models\Place;
use App\Models\PlaceImage;
use App\Support\TraVinhArea;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class PlaceRepository
{
    public function listing(array $filters): array
    {
        $trash = ($filters['view'] ?? 'active') === 'trash';
        $query = $trash ? Place::onlyTrashed() : Place::query();
        $query->matchingNameOrAddress($filters['q'] ?? '');
        if (! empty($filters['category_id'])) {
            $query->where('ma_loai_tien_ich', $filters['category_id']);
        }
        if (! empty($filters['status'])) {
            $query->where('trang_thai', $filters['status']);
        }

        $allCategories = collect();
        $allPlacesByCategory = collect();
        if (! $trash) {
            $allCategories = Category::query()
                ->withCount(['places as active_places_count' => fn ($query) => $query->where('cong_khai', true)->where('trang_thai', 'approved')])
                ->withCount('places')
                ->get();
            if (class_exists(\Collator::class)) {
                $collator = new \Collator('vi_VN');
                $allCategories = $allCategories->sort(fn (Category $a, Category $b) => $collator->compare($a->ten, $b->ten))->values();
            } else {
                $allCategories = $allCategories->sortBy(fn (Category $c) => mb_strtolower($c->ten, 'UTF-8'))->values();
            }
            $allPlacesByCategory = Place::query()->with(['category', 'images'])->orderBy('ten')->get()->groupBy('ma_loai_tien_ich');
        }

        return [
            'places' => $query->with(['category', 'images'])->orderByDesc('id')->paginate(12)->withQueryString(),
            'categories' => $trash ? collect() : $allCategories,
            'allCategories' => $allCategories,
            'allPlacesByCategory' => $allPlacesByCategory,
            'trash' => $trash,
        ];
    }

    public function publicQuery(): Builder
    {
        return Place::query()->publiclyVisible()
            ->whereHas('category', fn (Builder $query) => $query->where('dang_hoat_dong', true))
            ->with('category:id,ten,duong_dan_tinh,anh_dai_dien')->withCount('reviews')->withAvg('reviews', 'so_sao');
    }

    public function locked(int $id, bool $trashed = false): Place
    {
        return ($trashed ? Place::withTrashed() : Place::query())->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    public function save(Place $place): void
    {
        $place->save();
    }

    public function hasCategory(int $id): bool
    {
        return Place::withTrashed()->where('ma_loai_tien_ich', $id)->exists();
    }

    public function searchPublic(array $filters): LengthAwarePaginator
    {
        $query = $this->publicQuery()->with('images');
        if (($region = $filters['region'] ?? 'all') !== 'all') {
            TraVinhArea::constrain($query, $region);
        }

        if (($slug = $filters['category'] ?? '') !== '') {
            $query->whereHas('category', fn (Builder $category) => $category->where('duong_dan_tinh', $slug));
        }
        $query->matchingNameOrAddress($filters['q'] ?? '');

        return $query->orderBy('dia_diem.id')->paginate(
            (int) ($filters['per_page'] ?? 12),
            ['dia_diem.id', 'dia_diem.ma_loai_tien_ich', 'dia_diem.ten', 'dia_diem.dia_chi', 'dia_diem.vi_do', 'dia_diem.kinh_do', 'dia_diem.thong_tin_bo_sung'],
            'page',
            (int) ($filters['page'] ?? 1),
        )->appends(array_intersect_key($filters, array_flip(['q', 'category', 'per_page', 'region'])));
    }

    public function remove(Place $place): void
    {
        $place->delete();
    }

    public function restore(Place $place): void
    {
        $place->restore();
    }

    public function removePermanently(Place $place): array
    {
        $paths = $place->images()->pluck('duong_dan')->all();
        $place->images()->delete();
        $place->moderationLogs()->delete();
        $place->forceDelete();

        return $paths;
    }

    public function images(Place $place): Collection
    {
        return $place->images()->get();
    }

    public function imageRevisionRows(Place $place): string
    {
        return $place->images()->get(['id', 'duong_dan', 'thu_tu'])->toJson();
    }

    public function addImage(Place $place, array $attributes): void
    {
        $place->images()->create($attributes);
    }

    public function removeImage(PlaceImage $image): void
    {
        $image->delete();
    }

    public function reorderImage(PlaceImage $image, int $order): void
    {
        $image->update(['thu_tu' => $order]);
    }

    public function addModerationLog(Place $place, array $attributes): void
    {
        $place->moderationLogs()->create($attributes);
    }

    public function publicDetail(string $id): Place
    {
        return $this->publicQuery()->with('images')->whereKey($id)->firstOrFail();
    }

    public function loadImages(Place $place): void
    {
        $place->load('images');
    }
}

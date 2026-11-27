<?php

namespace App\DAL;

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
        if (($keyword = $filters['q'] ?? '') !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword).'%';
            $query->where(function ($query) use ($pattern): void {
                $query->whereRaw("dia_diem.name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("dia_diem.address LIKE ? ESCAPE '!'", [$pattern]);
            });
        }
        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return [
            'places' => $query->with(['category', 'images'])->orderByDesc('id')->paginate(12)->withQueryString(),
            'categories' => Category::withCount(['places' => fn ($query) => $query->withTrashed()])->orderBy('name')->get(),
            'trash' => $trash,
            'trashCount' => Place::onlyTrashed()->count(),
        ];
    }

    public function publicQuery(): Builder
    {
        return Place::query()->publiclyVisible()
            ->whereHas('category', fn (Builder $query) => $query->where('is_active', true))
            ->with('category:id,name,slug,avatar_path')->withCount('reviews')->withAvg('reviews', 'rating');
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
        return Place::withTrashed()->where('category_id', $id)->exists();
    }

    public function searchPublic(array $filters): LengthAwarePaginator
    {
        $query = $this->publicQuery()->with('images');
        if (($region = $filters['region'] ?? 'all') !== 'all') {
            TraVinhArea::constrain($query, $region);
        }

        if (($slug = $filters['category'] ?? '') !== '') {
            $query->whereHas('category', fn (Builder $category) => $category->where('slug', $slug));
        }
        if (($keyword = $filters['q'] ?? '') !== '') {
            // Escape ký tự LIKE để %, _ và ! được tìm như ký tự thông thường.
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword).'%';
            $query->where(function (Builder $search) use ($pattern): void {
                $search->whereRaw("dia_diem.name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("dia_diem.address LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        $places = $query->orderBy('dia_diem.id')->paginate(
            (int) ($filters['per_page'] ?? 12),
            ['dia_diem.id', 'dia_diem.category_id', 'dia_diem.name', 'dia_diem.address', 'dia_diem.latitude', 'dia_diem.longitude', 'dia_diem.thong_tin_bo_sung'],
            'page',
            (int) ($filters['page'] ?? 1),
        )->appends(array_intersect_key($filters, array_flip(['q', 'category', 'per_page', 'region'])));

        return $places;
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
        $paths = $place->images()->pluck('path')->all();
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
        return $place->images()->get(['id', 'path', 'sort_order'])->toJson();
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
        $image->update(['sort_order' => $order]);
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

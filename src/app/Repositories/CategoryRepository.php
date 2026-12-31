<?php

namespace App\Repositories;

use App\Models\Category;
use App\Models\Place;
use Illuminate\Database\Eloquent\Collection;

class CategoryRepository
{
    public function listing(array $filters): array
    {
        $query = Category::query()->withCount(['places as places_count' => fn ($query) => $query->withTrashed()]);
        if (($keyword = $filters['q'] ?? '') !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword).'%';
            $query->where(function ($query) use ($pattern): void {
                $query->whereRaw("ten LIKE ? ESCAPE '!'", [$pattern])->orWhereRaw("duong_dan_tinh LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        $places = Place::query()->with(['category', 'images']);
        $places->matchingNameOrAddress($filters['place_q'] ?? '');
        if (! empty($filters['category_id'])) {
            $places->where('ma_loai_tien_ich', $filters['category_id']);
        }
        if (! empty($filters['status'])) {
            $places->where('trang_thai', $filters['status']);
        }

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

        $allPlacesByCategory = Place::query()
            ->with(['category', 'images'])
            ->orderBy('ten')
            ->get()
            ->groupBy('ma_loai_tien_ich');

        return [
            'categories' => $query->orderBy('ten')->paginate(12)->withQueryString(),
            'allCategories' => $allCategories,
            'allPlacesByCategory' => $allPlacesByCategory,
            'places' => $places->orderByDesc('id')->paginate(12, ['*'], 'places_page')->withQueryString()->fragment('managed-places'),
            'trash' => false,
        ];
    }

    public function locked(int $id): Category
    {
        return Category::whereKey($id)->lockForUpdate()->firstOrFail();
    }

    public function shared(int $id): ?Category
    {
        return Category::whereKey($id)->sharedLock()->first();
    }

    public function save(Category $category): void
    {
        $category->save();
    }

    public function remove(Category $category): void
    {
        $category->delete();
    }

    public function sharedRequired(int $id): Category
    {
        return Category::whereKey($id)->sharedLock()->firstOrFail();
    }

    public function options(): Collection
    {
        return Category::orderBy('ten')->get(['id', 'ten', 'dang_hoat_dong']);
    }

    public function activeOptions(): Collection
    {
        return Category::where('dang_hoat_dong', true)->orderBy('ten')->get();
    }

    public function publicOptions(): Collection
    {
        return Category::where('dang_hoat_dong', true)->orderBy('ten')->get(['id', 'ten', 'duong_dan_tinh', 'anh_dai_dien']);
    }
}

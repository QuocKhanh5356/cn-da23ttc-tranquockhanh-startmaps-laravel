<?php

namespace App\DAL;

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
                $query->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])->orWhereRaw("slug LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        $places = Place::query()->with(['category', 'images']);
        if (($keyword = $filters['place_q'] ?? '') !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword).'%';
            $places->where(fn ($search) => $search->whereRaw("dia_diem.name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("dia_diem.address LIKE ? ESCAPE '!'", [$pattern]));
        }
        if (! empty($filters['category_id'])) {
            $places->where('category_id', $filters['category_id']);
        }
        if (! empty($filters['status'])) {
            $places->where('status', $filters['status']);
        }

        return [
            'categories' => $query->orderBy('name')->paginate(12)->withQueryString(),
            'categoryOptions' => Category::orderBy('name')->get(['id', 'name', 'is_active']),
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
        return Category::orderBy('name')->get(['id', 'name', 'is_active']);
    }

    public function activeOptions(): Collection
    {
        return Category::where('is_active', true)->orderBy('name')->get();
    }

    public function publicOptions(): Collection
    {
        return Category::where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug', 'avatar_path']);
    }
}

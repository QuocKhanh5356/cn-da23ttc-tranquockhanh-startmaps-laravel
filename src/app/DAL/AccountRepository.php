<?php

namespace App\DAL;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AccountRepository
{
    public function listing(array $filters): array
    {
        $query = User::query();
        if (($q = $filters['q'] ?? '') !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';
            $query->where(fn ($search) => $search->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])->orWhereRaw("email LIKE ? ESCAPE '!'", [$pattern]));
        }
        if (in_array($filters['role'] ?? 'all', ['user', 'admin'], true)) {
            $query->where('role', $filters['role']);
        }
        if (in_array($filters['status'] ?? 'all', ['active', 'locked'], true)) {
            $query->where('is_active', $filters['status'] === 'active');
        }
        $columns = ['id', 'name', 'email', 'role', 'is_active', 'auth_version', 'avatar_path', 'created_at'];
        $managerAccounts = (clone $query)->where('role', 'admin')->orderByDesc('id')
            ->paginate(15, $columns, 'managers_page')->withQueryString();
        $userAccounts = (clone $query)->where('role', 'user')->orderByDesc('id')
            ->paginate(15, $columns, 'users_page')->withQueryString();

        return compact('managerAccounts', 'userAccounts');
    }

    public function locked(int $id): User
    {
        return User::whereKey($id)->lockForUpdate()->firstOrFail();
    }

    public function activeManagers(): Collection
    {
        return User::where('role', 'admin')->where('is_active', true)->orderBy('id')->lockForUpdate()->get(['id']);
    }

    public function remove(User $user): void
    {
        DB::table('dia_diem')->where('submitted_by', $user->id)->update(['submitted_by' => null]);
        DB::table('dia_diem')->where('reviewed_by', $user->id)->update(['reviewed_by' => null]);
        DB::table('nhat_ky_duyet')->where('reviewed_by', $user->id)->update(['reviewed_by' => null]);
        DB::table('phien_dang_nhap')->where('user_id', $user->id)->delete();
        DB::table('ma_dat_lai_mat_khau')->where('email', $user->email)->delete();
        $user->delete();
    }

    public function save(User $user): void
    {
        $user->save();
    }

    public function savedPlaces(User $user): LengthAwarePaginator
    {
        $places = $user->savedPlaces()->publiclyVisible()
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->with('category')->orderByPivot('created_at', 'desc')->orderByDesc('dia_diem.id')->paginate(12);

        return $places;
    }

    public function savePlace(User $user, int $id): void
    {
        $user->savedPlaces()->syncWithoutDetaching([$id]);
    }

    public function unsavePlace(User $user, string $id): void
    {
        $user->savedPlaces()->detach($id);
    }
}

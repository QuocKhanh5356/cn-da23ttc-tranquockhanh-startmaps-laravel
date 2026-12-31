<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AccountRepository
{
    public function listing(array $filters): array
    {
        $query = User::query();
        if (($q = $filters['q'] ?? '') !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';
            $query->where(fn ($search) => $search->whereRaw("ho_ten LIKE ? ESCAPE '!'", [$pattern])->orWhereRaw("email LIKE ? ESCAPE '!'", [$pattern]));
        }
        if (in_array($filters['role'] ?? 'all', ['user', 'admin'], true)) {
            $query->where('vai_tro', $filters['role']);
        }
        if (in_array($filters['status'] ?? 'all', ['active', 'locked'], true)) {
            $query->where('dang_hoat_dong', $filters['status'] === 'active');
        }
        $columns = ['id', 'ho_ten', 'email', 'vai_tro', 'dang_hoat_dong', 'phien_ban_xac_thuc', 'anh_dai_dien', 'ngay_tao'];
        $managerAccounts = (clone $query)->where('vai_tro', 'admin')->orderByDesc('id')
            ->paginate(15, $columns, 'managers_page')->withQueryString();
        $userAccounts = (clone $query)->where('vai_tro', 'user')->orderByDesc('id')
            ->paginate(15, $columns, 'users_page')->withQueryString();

        return compact('managerAccounts', 'userAccounts');
    }

    public function unifiedListing(array $filters): array
    {
        $query = User::query()
            ->select(['id', 'ho_ten', 'email', 'vai_tro', 'dang_hoat_dong', 'phien_ban_xac_thuc', 'anh_dai_dien', 'ngay_tao'])
            ->selectSub(
                DB::table('dia_diem')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('dia_diem.ma_nguoi_dong_gop', 'nguoi_dung.id'),
                'proposals_count'
            );

        if (($q = trim((string) ($filters['q'] ?? ''))) !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';
            $query->where(fn ($search) => $search
                ->whereRaw("ho_ten LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("email LIKE ? ESCAPE '!'", [$pattern]));
        }

        $role = $filters['role'] ?? 'all';
        if (in_array($role, ['user', 'admin'], true)) {
            $query->where('vai_tro', $role);
        }

        $accounts = $query
            ->orderByRaw("CASE WHEN vai_tro = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('ngay_tao')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'all' => User::query()->count(),
            'admin' => User::query()->where('vai_tro', 'admin')->count(),
            'user' => User::query()->where('vai_tro', 'user')->count(),
        ];

        $displayCodes = [];
        $userSeq = 1;
        foreach (User::query()->orderBy('ngay_tao')->orderBy('id')->get(['id', 'vai_tro']) as $row) {
            $displayCodes[$row->id] = $row->vai_tro === 'admin'
                ? 'SM0'
                : 'SM'.str_pad((string) $userSeq++, 3, '0', STR_PAD_LEFT);
        }

        return compact('accounts', 'counts', 'displayCodes');
    }

    public function locked(int $id): User
    {
        return User::whereKey($id)->lockForUpdate()->firstOrFail();
    }

    public function activeManagers(): Collection
    {
        return User::where('vai_tro', 'admin')->where('dang_hoat_dong', true)->orderBy('id')->lockForUpdate()->get(['id']);
    }

    public function remove(User $user): void
    {
        DB::table('dia_diem')->where('ma_nguoi_dong_gop', $user->id)->update(['ma_nguoi_dong_gop' => null]);
        DB::table('dia_diem')->where('ma_nguoi_duyet', $user->id)->update(['ma_nguoi_duyet' => null]);
        DB::table('nhat_ky_duyet')->where('ma_nguoi_duyet', $user->id)->update(['ma_nguoi_duyet' => null]);
        if (Schema::hasTable('phien_dang_nhap')) {
            DB::table('phien_dang_nhap')->where('user_id', $user->id)->delete();
        }
        DB::table('ma_dat_lai_mat_khau')->where('email', $user->email)->delete();
        $user->delete();
    }

    public function save(User $user): void
    {
        $user->save();
    }

    public function savedPlaces(User $user): LengthAwarePaginator
    {
        return $user->savedPlaces()->publiclyVisible()
            ->whereHas('category', fn ($query) => $query->where('dang_hoat_dong', true))
            ->with(['category', 'images'])->orderByPivot('ngay_tao', 'desc')->orderByDesc('dia_diem.id')->paginate(12);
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

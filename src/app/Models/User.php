<?php

namespace App\Models;

use App\Models\Concerns\HasVietnameseColumns;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['ho_ten', 'email', 'mat_khau'])]
#[Hidden(['mat_khau', 'ma_ghi_nho', 'phien_ban_xac_thuc'])]
class User extends Authenticatable
{
    use HasFactory, HasVietnameseColumns, Notifiable;

    protected $table = 'nguoi_dung';

    public const CREATED_AT = 'ngay_tao';

    public const UPDATED_AT = 'ngay_cap_nhat';

    protected const COLUMN_ALIASES = [
        'name' => 'ho_ten',
        'email_verified_at' => 'ngay_xac_thuc_email',
        'password' => 'mat_khau',
        'remember_token' => 'ma_ghi_nho',
        'role' => 'vai_tro',
        'is_active' => 'dang_hoat_dong',
        'auth_version' => 'phien_ban_xac_thuc',
        'avatar_path' => 'anh_dai_dien',
        'created_at' => 'ngay_tao',
        'updated_at' => 'ngay_cap_nhat',
    ];

    protected $attributes = [
        'vai_tro' => 'user',
        'dang_hoat_dong' => true,
        'phien_ban_xac_thuc' => 0,
    ];

    protected function casts(): array
    {
        return [
            'ngay_xac_thuc_email' => 'datetime',
            'mat_khau' => 'hashed',
            'dang_hoat_dong' => 'boolean',
            'phien_ban_xac_thuc' => 'integer',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'mat_khau';
    }

    public function getRememberTokenName(): string
    {
        return 'ma_ghi_nho';
    }

    public function isAdmin(): bool
    {
        return (bool) $this->dang_hoat_dong && $this->vai_tro === 'admin';
    }

    public function avatarInitial(): string
    {
        $parts = preg_split('/\s+/u', trim((string) $this->ho_ten), -1, PREG_SPLIT_NO_EMPTY);
        $last = $parts ? end($parts) : '';

        return $last !== '' ? mb_strtoupper(mb_substr($last, 0, 1, 'UTF-8'), 'UTF-8') : '?';
    }

    public function savedPlaces(): BelongsToMany
    {
        return $this->belongsToMany(Place::class, 'dia_diem_da_luu', 'ma_nguoi_dung', 'ma_dia_diem')
            ->withPivot('ngay_tao');
    }
}

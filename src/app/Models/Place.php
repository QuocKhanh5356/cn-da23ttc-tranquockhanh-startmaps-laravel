<?php

namespace App\Models;

use App\Models\Concerns\HasVietnameseColumns;
use App\Support\TraVinhArea;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'ma_loai_tien_ich',
    'ten',
    'dia_chi',
    'mo_ta',
    'vi_do',
    'kinh_do',
])]
class Place extends Model
{
    use HasFactory, HasVietnameseColumns, SoftDeletes;

    protected $table = 'dia_diem';

    public const CREATED_AT = 'ngay_tao';

    public const UPDATED_AT = 'ngay_cap_nhat';

    public const DELETED_AT = 'ngay_xoa';

    protected const COLUMN_ALIASES = [
        'category_id' => 'ma_loai_tien_ich',
        'submitted_by' => 'ma_nguoi_dong_gop',
        'name' => 'ten',
        'address' => 'dia_chi',
        'description' => 'mo_ta',
        'latitude' => 'vi_do',
        'longitude' => 'kinh_do',
        'status' => 'trang_thai',
        'is_public' => 'cong_khai',
        'reviewed_by' => 'ma_nguoi_duyet',
        'reviewed_at' => 'ngay_duyet',
        'rejection_reason' => 'ly_do_tu_choi',
        'source_provider' => 'nguon_du_lieu',
        'source_id' => 'ma_nguon',
        'source_url' => 'lien_ket_nguon',
        'source_imported_at' => 'ngay_nhap_nguon',
        'created_at' => 'ngay_tao',
        'updated_at' => 'ngay_cap_nhat',
        'deleted_at' => 'ngay_xoa',
    ];

    protected function casts(): array
    {
        return [
            'vi_do' => 'float',
            'kinh_do' => 'float',
            'cong_khai' => 'boolean',
            'ngay_duyet' => 'datetime',
            'ngay_nhap_nguon' => 'datetime',
            'thong_tin_bo_sung' => 'array',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'ma_loai_tien_ich');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ma_nguoi_dong_gop');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ma_nguoi_duyet');
    }

    public function images(): HasMany
    {
        return $this->hasMany(PlaceImage::class, 'ma_dia_diem')->orderBy('thu_tu')->orderBy('id');
    }

    public function moderationLogs(): HasMany
    {
        return $this->hasMany(ModerationLog::class, 'ma_dia_diem')->orderByDesc('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(PlaceReview::class, 'ma_dia_diem');
    }

    /** Tìm theo tên hoặc địa chỉ, kể cả khi từ khóa chứa ký tự đặc biệt của LIKE. */
    #[Scope]
    protected function matchingNameOrAddress(Builder $query, string $keyword): void
    {
        if ($keyword === '') {
            return;
        }

        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword).'%';
        $query->where(function (Builder $search) use ($pattern): void {
            $search->whereRaw("dia_diem.ten LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("dia_diem.dia_chi LIKE ? ESCAPE '!'", [$pattern]);
        });
    }

    #[Scope]
    protected function publiclyVisible(Builder $query): void
    {
        TraVinhArea::constrain($query);
        $query
            ->where('dia_diem.trang_thai', 'approved')
            ->where('dia_diem.cong_khai', true)
            ->whereNull('dia_diem.ngay_xoa');
    }
}

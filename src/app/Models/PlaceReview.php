<?php

namespace App\Models;

use App\Models\Concerns\HasVietnameseColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlaceReview extends Model
{
    use HasVietnameseColumns;

    protected $table = 'danh_gia_dia_diem';

    public const CREATED_AT = 'ngay_tao';

    public const UPDATED_AT = 'ngay_cap_nhat';

    protected const COLUMN_ALIASES = [
        'place_id' => 'ma_dia_diem',
        'user_id' => 'ma_nguoi_dung',
        'rating' => 'so_sao',
        'comment' => 'nhan_xet',
        'created_at' => 'ngay_tao',
        'updated_at' => 'ngay_cap_nhat',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['so_sao' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ma_nguoi_dung');
    }
}

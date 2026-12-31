<?php

namespace App\Models;

use App\Models\Concerns\HasVietnameseColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlaceImage extends Model
{
    use HasVietnameseColumns;

    protected $table = 'anh_dia_diem';

    public const CREATED_AT = 'ngay_tao';

    public const UPDATED_AT = 'ngay_cap_nhat';

    protected const COLUMN_ALIASES = [
        'place_id' => 'ma_dia_diem',
        'path' => 'duong_dan',
        'mime_type' => 'loai_tep',
        'size' => 'kich_thuoc',
        'sort_order' => 'thu_tu',
        'created_at' => 'ngay_tao',
        'updated_at' => 'ngay_cap_nhat',
    ];

    protected $guarded = ['id'];

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class, 'ma_dia_diem')->withTrashed();
    }
}

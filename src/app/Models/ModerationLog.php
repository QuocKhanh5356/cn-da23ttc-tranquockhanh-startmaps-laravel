<?php

namespace App\Models;

use App\Models\Concerns\HasVietnameseColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModerationLog extends Model
{
    use HasVietnameseColumns;

    protected $table = 'nhat_ky_duyet';

    public $timestamps = false;

    protected const COLUMN_ALIASES = [
        'place_id' => 'ma_dia_diem',
        'reviewed_by' => 'ma_nguoi_duyet',
        'decision' => 'quyet_dinh',
        'reason' => 'ly_do',
        'created_at' => 'ngay_tao',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['ngay_tao' => 'datetime'];
    }

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class, 'ma_dia_diem')->withTrashed();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ma_nguoi_duyet');
    }
}

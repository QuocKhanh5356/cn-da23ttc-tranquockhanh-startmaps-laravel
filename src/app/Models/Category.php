<?php

namespace App\Models;

use App\Models\Concerns\HasVietnameseColumns;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'ten',
    'duong_dan_tinh',
    'mo_ta',
    'dang_hoat_dong',
])]
class Category extends Model
{
    use HasFactory, HasVietnameseColumns;

    protected $table = 'loai_tien_ich';

    public const CREATED_AT = 'ngay_tao';

    public const UPDATED_AT = 'ngay_cap_nhat';

    protected const COLUMN_ALIASES = [
        'name' => 'ten',
        'slug' => 'duong_dan_tinh',
        'description' => 'mo_ta',
        'is_active' => 'dang_hoat_dong',
        'avatar_path' => 'anh_dai_dien',
        'avatar_mime_type' => 'loai_anh_dai_dien',
        'created_at' => 'ngay_tao',
        'updated_at' => 'ngay_cap_nhat',
    ];

    protected function casts(): array
    {
        return [
            'dang_hoat_dong' => 'boolean',
        ];
    }

    public function places(): HasMany
    {
        return $this->hasMany(Place::class, 'ma_loai_tien_ich');
    }

    public function imageUrl(): ?string
    {
        return $this->anh_dai_dien ? route('category-images.show', ['category' => $this->id, 'v' => basename($this->anh_dai_dien)], false) : null;
    }
}

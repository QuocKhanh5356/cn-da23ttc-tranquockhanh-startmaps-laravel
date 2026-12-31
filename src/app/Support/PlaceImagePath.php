<?php

namespace App\Support;

use App\Models\Category;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Str;

/** Chuẩn hóa tên thư mục, đuôi tệp và kiểm tra đường dẫn ảnh địa điểm dùng chung. */
final class PlaceImagePath
{
    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public static function extensionForMime(?string $mime): ?string
    {
        return self::MIME_EXTENSIONS[$mime ?? ''] ?? null;
    }

    public static function categoryFolder(?Category $category): string
    {
        return Str::slug((string) ($category?->name ?? ''), '') ?: 'khac';
    }

    public static function nextSequence(Filesystem $disk, string $folder): int
    {
        return count($disk->files($folder)) + 1;
    }

    public static function build(string $folder, int $sequence, string $extension): string
    {
        return $folder.'/'.$sequence.'-'.Str::uuid().'.'.$extension;
    }

    public static function isValid(string $path, int|string $placeId): bool
    {
        return (bool) (
            preg_match('#^[a-z0-9]+/[1-9]\d*-[a-f0-9-]{36}\.(jpg|png|webp)$#D', $path)
            || preg_match('#^'.preg_quote((string) $placeId, '#').'/[a-f0-9-]{36}\.(jpg|png|webp)$#D', $path)
        );
    }
}

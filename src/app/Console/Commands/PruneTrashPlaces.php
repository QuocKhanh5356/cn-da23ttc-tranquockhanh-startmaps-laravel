<?php

namespace App\Console\Commands;

use App\Models\Place;
use App\Services\AdminPlaceService;
use App\Support\AdminRecordVersion;
use Illuminate\Console\Command;

class PruneTrashPlaces extends Command
{
    protected $signature = 'places:prune-trash';

    protected $description = 'Tự động xóa vĩnh viễn các địa điểm trong thùng rác quá 30 ngày';

    public function handle(AdminPlaceService $service): int
    {
        $cutoff = now()->subDays(30);
        $expired = Place::onlyTrashed()->where('ngay_xoa', '<=', $cutoff)->get();
        $deleted = 0;

        foreach ($expired as $place) {
            $service->forceDelete($place, AdminRecordVersion::token($place));
            $deleted++;
        }

        $this->info("Đã xóa vĩnh viễn {$deleted} địa điểm quá hạn 30 ngày trong thùng rác.");

        return self::SUCCESS;
    }
}

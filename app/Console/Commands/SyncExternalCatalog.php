<?php

namespace App\Console\Commands;

use App\Services\Catalog\ExternalCatalogSyncService;
use Illuminate\Console\Command;

class SyncExternalCatalog extends Command
{
    protected $signature = 'catalog:sync-external
                            {--hide-legacy-ttc : Ẩn bản ghi TTC tách lẻ khi nhập dữ liệu demo}
                            {--keep-legacy-ttc : Không ẩn các sản phẩm TTC cũ ở danh mục điện thoại/laptop/PC}';

    protected $description = 'Đồng bộ danh mục sản phẩm thật từ snapshot MobileCity & PhongVu vào database';

    public function handle(ExternalCatalogSyncService $sync): int
    {
        $sync->warmLookups();

        if ($this->option('hide-legacy-ttc') && ! $this->option('keep-legacy-ttc')) {
            $hidden = $sync->cleanupLegacyClutter(true);
            $this->info("Đã dọn {$hidden} bản ghi TTC cũ trùng lặp/thiếu thông số ở danh mục Điện thoại, Laptop, PC.");
        }

        $totalSynced = 0;

        foreach (['mobilecity_phones.json', 'phongvu_catalog.json'] as $snapshotFile) {
            $items = $sync->loadSnapshot($snapshotFile);
            if ($items === []) {
                $this->warn("Không tìm thấy hoặc rỗng: database/data/{$snapshotFile}");

                continue;
            }

            $count = 0;
            foreach ($items as $item) {
                if ($sync->upsertProduct($item)) {
                    $count++;
                }
            }

            $totalSynced += $count;
            $this->info("Đã đồng bộ {$count} sản phẩm từ database/data/{$snapshotFile}.");
        }

        $this->info("Tổng cộng đồng bộ thành công {$totalSynced} sản phẩm.");

        return self::SUCCESS;
    }
}

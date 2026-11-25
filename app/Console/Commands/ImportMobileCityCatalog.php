<?php

namespace App\Console\Commands;

use App\Services\Catalog\MobileCityImporter;
use Illuminate\Console\Command;

class ImportMobileCityCatalog extends Command
{
    protected $signature = 'catalog:import-mobilecity
                            {--per-brand=14 : Số sản phẩm tối đa mỗi đầu mục MobileCity}';

    protected $description = 'Nhập dữ liệu & ảnh thật điện thoại từ mobilecity.vn (gộp dung lượng trong trang sản phẩm)';

    public function handle(MobileCityImporter $importer): int
    {
        $limit = max(1, (int) $this->option('per-brand'));
        $this->info("Đang lấy dữ liệu điện thoại từ https://mobilecity.vn/ (tối đa {$limit} mẫu/hãng)...");

        $stats = $importer->import($limit, fn (string $msg) => $this->line($msg));

        $this->newLine();
        $this->info("Hoàn tất MobileCity: thêm/cập nhật {$stats['imported']} máy mới, nâng cấp ảnh thật cho {$stats['enriched']} máy có sẵn, bỏ qua {$stats['skipped']}.");
        $this->info("Đã lưu snapshot JSON ({$stats['snapshot_count']} sản phẩm) vào database/data/mobilecity_phones.json");

        return self::SUCCESS;
    }
}

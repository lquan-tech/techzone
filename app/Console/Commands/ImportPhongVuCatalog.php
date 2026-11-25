<?php

namespace App\Console\Commands;

use App\Services\Catalog\PhongVuCatalogImporter;
use Illuminate\Console\Command;

class ImportPhongVuCatalog extends Command
{
    protected $signature = 'catalog:import-phongvu
                            {--scale=100 : Tỉ lệ % số lượng lấy mỗi nhóm trên PhongVu (mặc định 100)}';

    protected $description = 'Nhập dữ liệu & ảnh thật Laptop, MacBook, PC, Màn hình từ phongvu.vn';

    public function handle(PhongVuCatalogImporter $importer): int
    {
        $scale = (int) $this->option('scale');
        $this->info('Đang lấy dữ liệu Laptop, MacBook, PC & Màn hình từ https://phongvu.vn/ ...');

        $stats = $importer->import($scale, fn (string $msg) => $this->line($msg));

        $this->newLine();
        $this->info("Hoàn tất PhongVu: nhập/cập nhật {$stats['imported']} sản phẩm, bỏ qua {$stats['skipped']}.");
        $this->info("Đã lưu snapshot JSON ({$stats['snapshot_count']} sản phẩm) vào database/data/phongvu_catalog.json");

        return self::SUCCESS;
    }
}

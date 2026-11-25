<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;

class ImportCatalogSql extends Command
{
    protected $signature = 'catalog:import-sql {--force : Import even if the catalog already has products}';

    protected $description = 'Nhập catalog bổ sung (Tablet, Phụ kiện) từ database/dumps/catalog.sql';

    public function handle(): int
    {
        $path = database_path('dumps/catalog.sql');

        if (! is_file($path)) {
            $this->error('Không tìm thấy database/dumps/catalog.sql');

            return self::FAILURE;
        }

        $current = Product::query()->count();

        if (! $this->option('force') && $current >= 100) {
            $this->info("Catalog đã có {$current} sản phẩm, bỏ qua import.");

            return self::SUCCESS;
        }

        if (Order::query()->exists()) {
            $this->warn('Đã có đơn hàng trong database, không tự động import để tránh mất dữ liệu.');

            return self::SUCCESS;
        }

        $this->info("Đang import catalog từ database/dumps/catalog.sql (hiện có {$current} sản phẩm)...");

        $config = DB::connection()->getConfig();
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $config['host'] ?? '127.0.0.1',
            $config['port'] ?? 3306,
            $config['database'] ?? ''
        );

        $pdo = new PDO($dsn, $config['username'] ?? '', $config['password'] ?? '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => true,
        ]);

        $pdo->exec((string) file_get_contents($path));

        $this->info('Đã import catalog: '.Product::query()->count().' sản phẩm.');

        return self::SUCCESS;
    }
}

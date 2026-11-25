<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExternalCatalogSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    public function test_external_catalog_syncs_mobilecity_and_phongvu_with_real_webp_images(): void
    {
        $this->artisan('catalog:sync-external')
            ->assertExitCode(0);

        $phonesCount = Product::query()
            ->active()
            ->whereHas('category', fn ($q) => $q->where('slug', 'dien-thoai'))
            ->count();

        $laptopsCount = Product::query()
            ->active()
            ->whereHas('category', fn ($q) => $q->whereIn('slug', ['laptop-gaming', 'laptop-van-phong', 'laptop-do-hoa']))
            ->count();

        $pcMonitorsCount = Product::query()
            ->active()
            ->whereHas('category', fn ($q) => $q->where('slug', 'pc-man-hinh'))
            ->count();

        $this->assertGreaterThanOrEqual(120, $phonesCount);
        $this->assertGreaterThanOrEqual(60, $laptopsCount);
        $this->assertGreaterThanOrEqual(70, $pcMonitorsCount);

        // Kiểm tra không còn ảnh placeholder SVG và mọi ảnh thật đều tồn tại trên ổ đĩa
        $svgCount = Product::query()->where('thumbnail', 'like', '%.svg')->count();
        $this->assertSame(0, $svgCount);

        $missingFiles = Product::query()->active()->get()
            ->filter(fn (Product $p) => ! $p->thumbnail || ! is_file(public_path($p->thumbnail)))
            ->pluck('slug')
            ->all();
        $this->assertSame([], $missingFiles);

        // Kiểm tra các máy core được nâng cấp ảnh thật từ MobileCity (không dùng nhầm ảnh iPhone cho Samsung/Xiaomi/OPPO)
        $s24Ultra = Product::query()->where('slug', 'samsung-galaxy-s24-ultra')->first();
        $this->assertNotNull($s24Ultra);
        $this->assertStringStartsWith('images/catalog/mc/', (string) $s24Ultra->thumbnail);
        $this->assertTrue(is_file(public_path((string) $s24Ultra->thumbnail)));

        // Kiểm tra 1 máy điện thoại nhập từ MobileCity có chọn dung lượng và hiển thị tốt
        $mcPhone = Product::query()->where('sku', 'like', 'MC-%')->first();
        $this->assertNotNull($mcPhone);
        $this->assertTrue(is_file(public_path((string) $mcPhone->thumbnail)));

        $phoneResp = $this->get('/san-pham/'.$mcPhone->slug);
        $phoneResp->assertStatus(200);
        $phoneResp->assertSee($mcPhone->name);

        // Kiểm tra bộ lọc PhongVu (PC Văn phòng, VGA RTX 5060, Ryzen 7, MacBook M5)
        $officePcResp = $this->get('/danh-muc/pc-man-hinh?demand[]=pc-van-phong');
        $officePcResp->assertStatus(200);
        $officePcResp->assertSee('PC PV Home Office');

        $rtx5060Resp = $this->get('/danh-muc/laptop?vga[]=rtx-5060');
        $rtx5060Resp->assertStatus(200);
        $rtx5060Resp->assertSee('RTX');

        $macM5Resp = $this->get('/danh-muc/macbook?cpu_series[]=m5');
        $macM5Resp->assertStatus(200);
        $macM5Resp->assertSee('MacBook');
    }
}

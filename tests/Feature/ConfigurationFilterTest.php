<?php

namespace Tests\Feature;

use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConfigurationFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    public function test_category_pc_displays_pc_filter_options(): void
    {
        $response = $this->get('/danh-muc/pc-man-hinh');

        $response->assertStatus(200);
        $response->assertSee('Bộ lọc theo thiết bị:');
        $response->assertSee('Máy PC');
        $response->assertSee('Dòng CPU');
        $response->assertSee('Dung lượng RAM');
        $response->assertSee('Dung lượng SSD');
        $response->assertSee('Card đồ hoạ');
        $response->assertSee('Core i5');
        $response->assertSee('Ryzen 7');
        $response->assertSee('RTX 4060');
    }

    public function test_category_laptop_displays_laptop_filter_options(): void
    {
        $response = $this->get('/danh-muc/laptop');

        $response->assertStatus(200);
        $response->assertSee('Laptop');
        $response->assertSee('Dòng CPU');
        $response->assertSee('Apple M2/M3/M4');
        $response->assertSee('16GB RAM');
        $response->assertSee('RTX 4050');
    }

    public function test_category_phone_displays_phone_filter_options(): void
    {
        $response = $this->get('/danh-muc/dien-thoai');

        $response->assertStatus(200);
        $response->assertSee('Điện thoại');
        $response->assertSee('Bộ nhớ trong (ROM)');
        $response->assertSee('Chip xử lý');
        $response->assertSee('Apple A18 Pro');
        $response->assertSee('Snapdragon (Qualcomm)');
        $response->assertSee('Dung lượng Pin');
    }

    public function test_filtering_pc_by_cpu_series_and_ram(): void
    {
        $response = $this->get('/danh-muc/pc-man-hinh?cpu_series[]=i5&ram_size[]=16gb');

        $response->assertStatus(200);
        $response->assertSee('PC STAR Gaming Core i5 13400F RTX 4060');
        $response->assertDontSee('PC ASUS ROG Strix Core i9 14900K RTX 4080');
    }

    public function test_filtering_phone_by_brand_and_storage(): void
    {
        $response = $this->get('/danh-muc/dien-thoai?brand[]=samsung&storage[]=512gb');

        $response->assertStatus(200);
        $response->assertSee('Samsung Galaxy S24 Ultra 12GB 512GB');
        $response->assertDontSee('Samsung Galaxy A55 5G 8GB 128GB');
        $response->assertDontSee('iPhone 16 Pro Max 256GB');
    }

    public function test_filtering_by_price_range(): void
    {
        $response = $this->get('/danh-muc/laptop?price_min=30000000&price_max=40000000');

        $response->assertStatus(200);
        $response->assertSee('ASUS ROG Strix G16 2024');
        $response->assertDontSee('Acer Aspire 3 A315');
    }

    public function test_active_filter_chips_rendered_with_clear_button(): void
    {
        $response = $this->get('/danh-muc/pc-man-hinh?brand[]=asus&cpu_series[]=i5');

        $response->assertStatus(200);
        $response->assertSee('PC ASUS');
        $response->assertSee('Core i5');
        $response->assertSee('Xoá bộ lọc');
    }

    public function test_category_macbook_displays_macbook_filter_options(): void
    {
        $response = $this->get('/danh-muc/macbook');

        $response->assertStatus(200);
        $response->assertSee('Dòng MacBook');
        $response->assertSee('MacBook Air');
        $response->assertSee('MacBook Pro');
        $response->assertSee('Chip Apple Silicon');
        $response->assertSee('Apple M2');
        $response->assertSee('Apple M3');
        $response->assertSee('Apple M4');
        $response->assertSee('Bộ nhớ RAM (Unified)');
        $response->assertSee('16GB RAM');
        $response->assertSee('24GB RAM');
        $response->assertSee('36GB RAM');
        $response->assertSee('Dung lượng SSD');
        $response->assertSee('Kích thước màn hình');
        $response->assertSee('14.2 inch');
    }

    public function test_filtering_macbook_by_chip_and_model(): void
    {
        $response = $this->get('/danh-muc/macbook?model[]=air&cpu_series[]=m2');

        $response->assertStatus(200);
        $response->assertSee('MacBook Air 13 M2');
        $response->assertDontSee('MacBook Pro 16 M4 Max');
    }
}

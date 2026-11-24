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
        $response->assertSee('Samsung Galaxy S24 Ultra');
        $response->assertDontSee('Samsung Galaxy A55 5G');
        $response->assertDontSee('iPhone 16 Pro Max');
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

    public function test_iphone_detail_page_displays_storage_options(): void
    {
        $response = $this->get('/san-pham/iphone-16-pro-max');

        $response->assertStatus(200);
        $response->assertSee('iPhone 16 Pro Max');
        $response->assertSee('Chọn dung lượng:');
        $response->assertSee('256GB');
        $response->assertSee('512GB');
        $response->assertSee('1TB');
    }

    public function test_adding_iphone_with_storage_variant_to_cart(): void
    {
        $user = \App\Models\User::factory()->create();

        $response = $this->actingAs($user)->post('/gio-hang/them/iphone-16-pro-max', [
            'quantity' => 1,
            'variant' => '512GB',
        ]);

        $response->assertSessionHas('status');

        $cartResponse = $this->actingAs($user)->get('/gio-hang');
        $cartResponse->assertStatus(200);
        $cartResponse->assertSee('iPhone 16 Pro Max');
        $cartResponse->assertSee('Dung lượng: 512GB');
        $cartResponse->assertSee('38.690.000₫');
    }

    public function test_phone_catalog_shows_iphone_17_18_and_duo_series(): void
    {
        $response = $this->get('/danh-muc/dien-thoai');

        $response->assertStatus(200);
        $response->assertSee('Apple A20 / A20 Pro');
        $response->assertSee('Apple A19 / A19 Pro');
        $response->assertSee('2TB');

        $responseA19 = $this->get('/danh-muc/dien-thoai?phone_chip[]=a19');
        $responseA19->assertStatus(200);
        $responseA19->assertSee('iPhone 17 Pro Max');
        $responseA19->assertSee('iPhone 17 Air');

        $responseA20 = $this->get('/danh-muc/dien-thoai?phone_chip[]=a20');
        $responseA20->assertStatus(200);
        $responseA20->assertSee('iPhone 18 Pro Max');
        $responseA20->assertSee('iPhone Duo Pro');
    }

    public function test_filtering_phones_by_a20_chip(): void
    {
        $response = $this->get('/danh-muc/dien-thoai?phone_chip[]=a20');

        $response->assertStatus(200);
        $response->assertSee('iPhone 18 Pro Max');
        $response->assertSee('iPhone Duo Pro');
        $response->assertDontSee('iPhone 16 Pro Max');
        $response->assertDontSee('iPhone 17 Pro Max');
    }

    public function test_filtering_phones_by_2tb_storage(): void
    {
        $response = $this->get('/danh-muc/dien-thoai?storage[]=2tb');

        $response->assertStatus(200);
        $response->assertSee('iPhone 17 Pro Max');
        $response->assertSee('iPhone 18 Pro Max');
        $response->assertSee('iPhone Duo Pro');
        $response->assertDontSee('iPhone 16');
    }

    public function test_iphone_duo_pro_detail_and_cart(): void
    {
        $response = $this->get('/san-pham/iphone-duo-pro');

        $response->assertStatus(200);
        $response->assertSee('iPhone Duo Pro');
        $response->assertSee('Apple A20 Pro Duo');
        $response->assertSee('8.1" Gập Ultra XDR');
        $response->assertSee('Chọn dung lượng:');
        $response->assertSee('2TB');

        $user = \App\Models\User::factory()->create();

        $cartAdd = $this->actingAs($user)->post('/gio-hang/them/iphone-duo-pro', [
            'quantity' => 1,
            'variant' => '2TB',
        ]);
        $cartAdd->assertSessionHas('status');

        $cartResponse = $this->actingAs($user)->get('/gio-hang');
        $cartResponse->assertStatus(200);
        $cartResponse->assertSee('iPhone Duo Pro');
        $cartResponse->assertSee('Dung lượng: 2TB');
        $cartResponse->assertSee('62.990.000₫');
    }
}

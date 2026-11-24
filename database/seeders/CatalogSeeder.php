<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Services\ProductImageGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $tree = [
            ['name' => 'Laptop', 'slug' => 'laptop', 'image' => 'images/site/categories/laptop.webp', 'children' => [
                ['name' => 'Laptop Gaming', 'slug' => 'laptop-gaming', 'image' => 'images/site/categories/laptop.webp'],
                ['name' => 'Laptop Văn phòng', 'slug' => 'laptop-van-phong', 'image' => 'images/site/categories/laptop.webp'],
                ['name' => 'Laptop Đồ hoạ', 'slug' => 'laptop-do-hoa', 'image' => 'images/site/categories/laptop.webp'],
            ]],
            ['name' => 'MacBook', 'slug' => 'macbook', 'image' => 'images/site/categories/macbook.webp'],
            ['name' => 'Điện thoại', 'slug' => 'dien-thoai', 'image' => 'images/site/categories/phone.webp'],
            ['name' => 'Tablet', 'slug' => 'tablet', 'image' => 'images/site/categories/tablet.webp'],
            ['name' => 'PC - Màn hình', 'slug' => 'pc-man-hinh', 'image' => 'images/site/categories/pc.webp'],
            ['name' => 'Phụ kiện', 'slug' => 'phu-kien', 'image' => 'images/site/categories/accessories.webp'],
        ];

        $order = 0;
        foreach ($tree as $node) {
            $parent = Category::updateOrCreate(
                ['slug' => $node['slug']],
                ['name' => $node['name'], 'image' => $node['image'] ?? null, 'sort_order' => $order++, 'is_active' => true]
            );

            foreach ($node['children'] ?? [] as $i => $child) {
                Category::updateOrCreate(
                    ['slug' => $child['slug']],
                    ['name' => $child['name'], 'image' => $child['image'] ?? null, 'parent_id' => $parent->id, 'sort_order' => $i, 'is_active' => true]
                );
            }
        }

        $brands = [
            'dell' => 'Dell', 'asus' => 'ASUS', 'acer' => 'Acer', 'lenovo' => 'Lenovo',
            'hp' => 'HP', 'apple' => 'Apple', 'msi' => 'MSI', 'samsung' => 'Samsung', 'lg' => 'LG',
            'gigabyte' => 'GIGABYTE', 'asrock' => 'ASRock', 'xiaomi' => 'Xiaomi', 'oppo' => 'OPPO',
        ];

        $brandLogos = [
            'dell' => 'images/site/brands/dell.webp',
            'asus' => 'images/site/brands/asus.webp',
            'acer' => 'images/site/brands/acer.webp',
            'lenovo' => 'images/site/brands/lenovo.webp',
            'hp' => 'images/site/brands/hp.webp',
            'msi' => 'images/site/brands/msi.webp',
            'samsung' => 'images/site/brands/samsung.webp',
        ];

        foreach ($brands as $slug => $name) {
            Brand::updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'logo' => $brandLogos[$slug] ?? null,
                'is_active' => true,
            ]);
        }

        $products = [
            [
                'name' => 'Dell Inspiron 14 5440 i5 1334U',
                'category' => 'laptop-van-phong', 'brand' => 'dell', 'price' => 16490000, 'sale' => 15290000,
                'stock' => 12, 'featured' => true, 'warranty' => 24, 'sold' => 148,
                'short' => 'Laptop văn phòng 14 inch, Intel Core i5 thế hệ 13, RAM 16GB, SSD 512GB.',
                'specs' => ['CPU' => 'Intel Core i5-1334U', 'RAM' => '16GB DDR5', 'Ổ cứng' => '512GB SSD NVMe', 'Màn hình' => '14" FHD 60Hz', 'Đồ hoạ' => 'Intel Iris Xe', 'Pin' => '54Wh', 'Khối lượng' => '1.43 kg', 'HĐH' => 'Windows 11'],
            ],
            [
                'name' => 'Dell XPS 13 9340 Ultra 7',
                'category' => 'laptop-do-hoa', 'brand' => 'dell', 'price' => 32990000, 'sale' => null,
                'stock' => 5, 'featured' => true, 'warranty' => 24, 'sold' => 37,
                'short' => 'Ultrabook cao cấp 13.4 inch, Intel Core Ultra 7, màn hình OLED 3K.',
                'specs' => ['CPU' => 'Intel Core Ultra 7 155H', 'RAM' => '16GB LPDDR5', 'Ổ cứng' => '512GB SSD', 'Màn hình' => '13.4" 3K OLED', 'Đồ hoạ' => 'Intel Arc', 'Pin' => '55Wh', 'Khối lượng' => '1.19 kg', 'HĐH' => 'Windows 11'],
            ],
            [
                'name' => 'ASUS Vivobook 15 OLED A1505',
                'category' => 'laptop-van-phong', 'brand' => 'asus', 'price' => 15990000, 'sale' => 14490000,
                'stock' => 20, 'featured' => true, 'warranty' => 24, 'sold' => 312,
                'short' => 'Laptop 15.6 inch màn hình OLED, Ryzen 5, phù hợp học tập và văn phòng.',
                'specs' => ['CPU' => 'AMD Ryzen 5 7530U', 'RAM' => '16GB DDR4', 'Ổ cứng' => '512GB SSD', 'Màn hình' => '15.6" FHD OLED', 'Đồ hoạ' => 'AMD Radeon', 'Pin' => '50Wh', 'Khối lượng' => '1.7 kg', 'HĐH' => 'Windows 11'],
            ],
            [
                'name' => 'ASUS ROG Strix G16 2024',
                'category' => 'laptop-gaming', 'brand' => 'asus', 'price' => 34990000, 'sale' => 32990000,
                'stock' => 7, 'featured' => true, 'warranty' => 24, 'sold' => 64,
                'short' => 'Laptop gaming 16 inch, Intel Core i7, RTX 4060, màn hình 165Hz.',
                'specs' => ['CPU' => 'Intel Core i7-13650HX', 'RAM' => '16GB DDR5', 'Ổ cứng' => '1TB SSD', 'Màn hình' => '16" FHD+ 165Hz', 'Đồ hoạ' => 'RTX 4060 8GB', 'Pin' => '90Wh', 'Khối lượng' => '2.5 kg', 'HĐH' => 'Windows 11'],
            ],
            [
                'name' => 'Acer Aspire 3 A315',
                'category' => 'laptop-van-phong', 'brand' => 'acer', 'price' => 10990000, 'sale' => 9990000,
                'stock' => 25, 'featured' => false, 'warranty' => 12, 'sold' => 421,
                'short' => 'Laptop phổ thông 15.6 inch, cấu hình đủ dùng cho sinh viên.',
                'specs' => ['CPU' => 'Intel Core i3-N305', 'RAM' => '8GB DDR4', 'Ổ cứng' => '256GB SSD', 'Màn hình' => '15.6" FHD', 'Đồ hoạ' => 'Intel UHD', 'Pin' => '36Wh', 'Khối lượng' => '1.78 kg', 'HĐH' => 'Windows 11'],
            ],
            [
                'name' => 'Acer Nitro V 15 ANV15',
                'category' => 'laptop-gaming', 'brand' => 'acer', 'price' => 22990000, 'sale' => null,
                'stock' => 9, 'featured' => false, 'warranty' => 24, 'sold' => 96,
                'short' => 'Gaming tầm trung với RTX 4050, màn hình 144Hz.',
                'specs' => ['CPU' => 'Intel Core i5-13420H', 'RAM' => '16GB DDR5', 'Ổ cứng' => '512GB SSD', 'Màn hình' => '15.6" FHD 144Hz', 'Đồ hoạ' => 'RTX 4050 6GB', 'Pin' => '57Wh', 'Khối lượng' => '2.1 kg', 'HĐH' => 'Windows 11'],
            ],
            [
                'name' => 'Lenovo IdeaPad Slim 5 14',
                'category' => 'laptop-van-phong', 'brand' => 'lenovo', 'price' => 17490000, 'sale' => 16490000,
                'stock' => 15, 'featured' => true, 'warranty' => 24, 'sold' => 203,
                'short' => 'Mỏng nhẹ 1.46kg, Ryzen 7, màn hình 2.2K.',
                'specs' => ['CPU' => 'AMD Ryzen 7 7735HS', 'RAM' => '16GB LPDDR5', 'Ổ cứng' => '512GB SSD', 'Màn hình' => '14" 2.2K', 'Đồ hoạ' => 'AMD Radeon 680M', 'Pin' => '56.6Wh', 'Khối lượng' => '1.46 kg', 'HĐH' => 'Windows 11'],
            ],
            [
                'name' => 'Lenovo Legion 5 15IRX9',
                'category' => 'laptop-gaming', 'brand' => 'lenovo', 'price' => 29990000, 'sale' => 27990000,
                'stock' => 6, 'featured' => true, 'warranty' => 36, 'sold' => 58,
                'short' => 'Gaming hiệu năng cao, RTX 4060, tản nhiệt buồng hơi.',
                'specs' => ['CPU' => 'Intel Core i7-13650HX', 'RAM' => '16GB DDR5', 'Ổ cứng' => '512GB SSD', 'Màn hình' => '15.6" FHD 144Hz', 'Đồ hoạ' => 'RTX 4060 8GB', 'Pin' => '60Wh', 'Khối lượng' => '2.4 kg', 'HĐH' => 'Windows 11'],
            ],
            [
                'name' => 'HP Pavilion 15 EG3095',
                'category' => 'laptop-van-phong', 'brand' => 'hp', 'price' => 16990000, 'sale' => null,
                'stock' => 11, 'featured' => false, 'warranty' => 24, 'sold' => 77,
                'short' => 'Laptop 15.6 inch, Core i5, thiết kế bạc sang trọng.',
                'specs' => ['CPU' => 'Intel Core i5-1335U', 'RAM' => '16GB DDR4', 'Ổ cứng' => '512GB SSD', 'Màn hình' => '15.6" FHD IPS', 'Đồ hoạ' => 'Intel Iris Xe', 'Pin' => '41Wh', 'Khối lượng' => '1.75 kg', 'HĐH' => 'Windows 11'],
            ],
            [
                'name' => 'HP Victus 16 R0076TX',
                'category' => 'laptop-gaming', 'brand' => 'hp', 'price' => 25990000, 'sale' => 24490000,
                'stock' => 8, 'featured' => false, 'warranty' => 24, 'sold' => 45,
                'short' => 'Gaming 16.1 inch, RTX 4050, màn hình 144Hz.',
                'specs' => ['CPU' => 'Intel Core i5-13500H', 'RAM' => '16GB DDR5', 'Ổ cứng' => '512GB SSD', 'Màn hình' => '16.1" FHD 144Hz', 'Đồ hoạ' => 'RTX 4050 6GB', 'Pin' => '70Wh', 'Khối lượng' => '2.3 kg', 'HĐH' => 'Windows 11'],
            ],
            [
                'name' => 'MacBook Air 13 M3 2024',
                'category' => 'macbook', 'brand' => 'apple', 'price' => 27990000, 'sale' => 25990000,
                'stock' => 14, 'featured' => true, 'warranty' => 12, 'sold' => 268,
                'short' => 'Chip Apple M3, RAM 8GB, SSD 256GB, màn hình Liquid Retina 13.6 inch.',
                'specs' => ['CPU' => 'Apple M3 8-core', 'RAM' => '8GB Unified', 'Ổ cứng' => '256GB SSD', 'Màn hình' => '13.6" Liquid Retina', 'Đồ hoạ' => 'GPU 8-core', 'Pin' => '52.6Wh', 'Khối lượng' => '1.24 kg', 'HĐH' => 'macOS'],
            ],
            [
                'name' => 'MacBook Air 13 M2 2022',
                'category' => 'macbook', 'brand' => 'apple', 'price' => 23990000, 'sale' => 22490000,
                'stock' => 18, 'featured' => false, 'warranty' => 12, 'sold' => 310,
                'short' => 'Thiết kế vuông vức siêu mỏng nhẹ, chip M2 mạnh mẽ, pin trâu đến 18 tiếng.',
                'specs' => ['CPU' => 'Apple M2 8-core', 'RAM' => '8GB Unified', 'Ổ cứng' => '256GB SSD', 'Màn hình' => '13.6" Liquid Retina', 'Đồ hoạ' => 'GPU 8-core', 'Pin' => '52.6Wh', 'Khối lượng' => '1.24 kg', 'HĐH' => 'macOS'],
            ],
            [
                'name' => 'MacBook Air 13 M3 16GB 512GB',
                'category' => 'macbook', 'brand' => 'apple', 'price' => 34990000, 'sale' => 32990000,
                'stock' => 10, 'featured' => true, 'warranty' => 12, 'sold' => 142,
                'short' => 'RAM 16GB mở rộng thoải mái đa nhiệm lập trình và chỉnh sửa ảnh nhẹ, SSD 512GB.',
                'specs' => ['CPU' => 'Apple M3 8-core', 'RAM' => '16GB Unified', 'Ổ cứng' => '512GB SSD', 'Màn hình' => '13.6" Liquid Retina', 'Đồ hoạ' => 'GPU 10-core', 'Pin' => '52.6Wh', 'Khối lượng' => '1.24 kg', 'HĐH' => 'macOS'],
            ],
            [
                'name' => 'MacBook Air 15 M3 16GB 512GB',
                'category' => 'macbook', 'brand' => 'apple', 'price' => 39990000, 'sale' => 37490000,
                'stock' => 8, 'featured' => false, 'warranty' => 12, 'sold' => 89,
                'short' => 'Màn hình lớn 15.3 inch sắc nét, hệ thống 6 loa âm thanh vòm sống động.',
                'specs' => ['CPU' => 'Apple M3 8-core', 'RAM' => '16GB Unified', 'Ổ cứng' => '512GB SSD', 'Màn hình' => '15.3" Liquid Retina', 'Đồ hoạ' => 'GPU 10-core', 'Pin' => '66.5Wh', 'Khối lượng' => '1.51 kg', 'HĐH' => 'macOS'],
            ],
            [
                'name' => 'MacBook Pro 14 M4 2024',
                'category' => 'macbook', 'brand' => 'apple', 'price' => 39990000, 'sale' => null,
                'stock' => 12, 'featured' => true, 'warranty' => 12, 'sold' => 52,
                'short' => 'Chip M4 thế hệ mới, màn hình Liquid Retina XDR 120Hz ProMotion 14.2 inch.',
                'specs' => ['CPU' => 'Apple M4 10-core', 'RAM' => '16GB Unified', 'Ổ cứng' => '512GB SSD', 'Màn hình' => '14.2" Liquid Retina XDR', 'Đồ hoạ' => 'GPU 10-core', 'Pin' => '72.4Wh', 'Khối lượng' => '1.55 kg', 'HĐH' => 'macOS'],
            ],
            [
                'name' => 'MacBook Pro 14 M4 Pro 24GB 512GB',
                'category' => 'macbook', 'brand' => 'apple', 'price' => 52990000, 'sale' => 49990000,
                'stock' => 6, 'featured' => true, 'warranty' => 12, 'sold' => 64,
                'short' => 'Sức mạnh Apple M4 Pro chuyên nghiệp cho kỹ sư phần mềm, dựng video 4K/8K mượt mà.',
                'specs' => ['CPU' => 'Apple M4 Pro 12-core', 'RAM' => '24GB Unified', 'Ổ cứng' => '512GB SSD', 'Màn hình' => '14.2" Liquid Retina XDR', 'Đồ hoạ' => 'GPU 16-core', 'Pin' => '72.4Wh', 'Khối lượng' => '1.60 kg', 'HĐH' => 'macOS'],
            ],
            [
                'name' => 'MacBook Pro 16 M4 Pro 24GB 512GB',
                'category' => 'macbook', 'brand' => 'apple', 'price' => 68990000, 'sale' => 64990000,
                'stock' => 5, 'featured' => false, 'warranty' => 12, 'sold' => 38,
                'short' => 'Màn hình 16.2 inch Liquid Retina XDR cực lớn, tản nhiệt buồng hơi cho hiệu năng liên tục đỉnh cao.',
                'specs' => ['CPU' => 'Apple M4 Pro 14-core', 'RAM' => '24GB Unified', 'Ổ cứng' => '512GB SSD', 'Màn hình' => '16.2" Liquid Retina XDR', 'Đồ hoạ' => 'GPU 20-core', 'Pin' => '100Wh', 'Khối lượng' => '2.14 kg', 'HĐH' => 'macOS'],
            ],
            [
                'name' => 'MacBook Pro 16 M4 Max 36GB 1TB',
                'category' => 'macbook', 'brand' => 'apple', 'price' => 94990000, 'sale' => 89990000,
                'stock' => 3, 'featured' => true, 'warranty' => 12, 'sold' => 21,
                'short' => 'Đỉnh cao hiệu năng với M4 Max 14-core CPU, 32-core GPU, 36GB Unified Memory, render và huấn luyện AI di động.',
                'specs' => ['CPU' => 'Apple M4 Max 14-core', 'RAM' => '36GB Unified', 'Ổ cứng' => '1TB SSD', 'Màn hình' => '16.2" Liquid Retina XDR', 'Đồ hoạ' => 'GPU 32-core', 'Pin' => '100Wh', 'Khối lượng' => '2.16 kg', 'HĐH' => 'macOS'],
            ],
            [
                'name' => 'MSI Katana 15 B13V',
                'category' => 'laptop-gaming', 'brand' => 'msi', 'price' => 23990000, 'sale' => 22490000,
                'stock' => 10, 'featured' => false, 'warranty' => 24, 'sold' => 88,
                'short' => 'Gaming RTX 4060, màn hình 144Hz, bàn phím RGB.',
                'specs' => ['CPU' => 'Intel Core i7-13620H', 'RAM' => '16GB DDR5', 'Ổ cứng' => '512GB SSD', 'Màn hình' => '15.6" FHD 144Hz', 'Đồ hoạ' => 'RTX 4060 8GB', 'Pin' => '53.5Wh', 'Khối lượng' => '2.25 kg', 'HĐH' => 'Windows 11'],
            ],
            [
                'name' => 'iPhone 16 128GB',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 21990000, 'sale' => 20490000,
                'stock' => 30, 'featured' => true, 'warranty' => 12, 'sold' => 356,
                'short' => 'Chip A18, camera 48MP, màn hình Super Retina XDR 6.1 inch.',
                'specs' => ['Màn hình' => '6.1" Super Retina XDR', 'Chip' => 'Apple A18', 'Camera' => '48MP + 12MP', 'Pin' => '3561mAh', 'Bộ nhớ' => '128GB', 'HĐH' => 'iOS 18'],
            ],
            [
                'name' => 'iPhone 16 Pro Max 256GB',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 34990000, 'sale' => 32990000,
                'stock' => 22, 'featured' => true, 'warranty' => 12, 'sold' => 289,
                'short' => 'Chip A18 Pro, màn hình Super Retina XDR 6.9 inch, camera 48MP.',
                'specs' => ['Màn hình' => '6.9" Super Retina XDR', 'Chip' => 'Apple A18 Pro', 'Camera' => '48MP + 12MP + 12MP', 'Pin' => '4685mAh', 'Bộ nhớ' => '256GB', 'HĐH' => 'iOS 18'],
            ],
            [
                'name' => 'iPad Air 11 M2 2024',
                'category' => 'tablet', 'brand' => 'apple', 'price' => 16990000, 'sale' => 15990000,
                'stock' => 16, 'featured' => false, 'warranty' => 12, 'sold' => 134,
                'short' => 'Chip M2, màn hình Liquid Retina 11 inch, hỗ trợ Apple Pencil Pro.',
                'specs' => ['Màn hình' => '11" Liquid Retina', 'Chip' => 'Apple M2', 'Bộ nhớ' => '128GB', 'Camera' => '12MP', 'Pin' => '28.93Wh', 'HĐH' => 'iPadOS 18'],
            ],
            [
                'name' => 'PC Gaming RTX 4060 Ryzen 5',
                'category' => 'pc-man-hinh', 'brand' => 'msi', 'price' => 24990000, 'sale' => 23490000,
                'stock' => 5, 'featured' => true, 'warranty' => 36, 'sold' => 41,
                'short' => 'Bộ PC gaming lắp sẵn, RTX 4060, Ryzen 5 7600, RAM 16GB.',
                'specs' => ['CPU' => 'AMD Ryzen 5 7600', 'RAM' => '16GB DDR5', 'Ổ cứng' => '1TB SSD', 'Đồ hoạ' => 'RTX 4060 8GB', 'Nguồn' => '650W 80 Plus', 'HĐH' => 'Windows 11'],
            ],
            [
                'name' => 'ASUS TUF Gaming VG27AQ5A 27 2K 210Hz',
                'category' => 'pc-man-hinh', 'brand' => 'asus', 'price' => 7490000, 'sale' => 6990000,
                'stock' => 18, 'featured' => false, 'warranty' => 24, 'sold' => 173,
                'short' => 'Màn hình gaming 27 inch QHD 210Hz, Fast IPS, 1ms, có loa.',
                'specs' => ['Kích thước' => '27"', 'Độ phân giải' => '2560 x 1440', 'Tần số' => '210Hz', 'Tấm nền' => 'Fast IPS', 'Cổng' => 'HDMI, DisplayPort'],
            ],
            // --- PC Products ---
            [
                'name' => 'PC STAR Gaming Core i5 13400F RTX 4060',
                'category' => 'pc-man-hinh', 'brand' => 'asus', 'price' => 19890000, 'sale' => 18490000,
                'stock' => 15, 'featured' => true, 'warranty' => 36, 'sold' => 88,
                'short' => 'PC Gaming PC STAR Intel Core i5 13400F, RAM 16GB DDR4, SSD 512GB, RTX 4060 8GB.',
                'specs' => ['CPU' => 'Intel Core i5-13400F', 'RAM' => '16GB DDR4', 'Ổ cứng' => '512GB SSD NVMe', 'Đồ hoạ' => 'RTX 4060 8GB', 'Nguồn' => '650W 80 Plus', 'HĐH' => 'Windows 11'],
            ],
            [
                'name' => 'PC STAR Ultra Gaming Core i7 14700F RTX 4070',
                'category' => 'pc-man-hinh', 'brand' => 'msi', 'price' => 33990000, 'sale' => 31990000,
                'stock' => 8, 'featured' => true, 'warranty' => 36, 'sold' => 45,
                'short' => 'PC đồ hoạ và gaming cao cấp, Core i7-14700F, RAM 32GB DDR5, SSD 1TB, RTX 4070 12GB.',
                'specs' => ['CPU' => 'Intel Core i7-14700F', 'RAM' => '32GB DDR5', 'Ổ cứng' => '1TB SSD NVMe', 'Đồ hoạ' => 'RTX 4070 12GB', 'Nguồn' => '750W Gold', 'HĐH' => 'Windows 11'],
            ],
            [
                'name' => 'PC ASUS ROG Strix Core i9 14900K RTX 4080',
                'category' => 'pc-man-hinh', 'brand' => 'asus', 'price' => 59990000, 'sale' => 56990000,
                'stock' => 4, 'featured' => true, 'warranty' => 36, 'sold' => 23,
                'short' => 'Siêu cỗ máy Gaming & AI hàng đầu, Core i9 14900K, RAM 64GB DDR5, SSD 2TB, RTX 4080 16GB.',
                'specs' => ['CPU' => 'Intel Core i9-14900K', 'RAM' => '64GB DDR5', 'Ổ cứng' => '2TB SSD NVMe', 'Đồ hoạ' => 'RTX 4080 16GB', 'Nguồn' => '1000W Platinum', 'HĐH' => 'Windows 11'],
            ],
            [
                'name' => 'PC GIGABYTE AORUS Ryzen 7 7800X3D RTX 4070',
                'category' => 'pc-man-hinh', 'brand' => 'gigabyte', 'price' => 36490000, 'sale' => 34990000,
                'stock' => 6, 'featured' => true, 'warranty' => 36, 'sold' => 59,
                'short' => 'PC Gaming AMD vô địch phân khúc, Ryzen 7 7800X3D, RAM 32GB DDR5, SSD 1TB, RTX 4070 12GB.',
                'specs' => ['CPU' => 'AMD Ryzen 7 7800X3D', 'RAM' => '32GB DDR5', 'Ổ cứng' => '1TB SSD NVMe', 'Đồ hoạ' => 'RTX 4070 12GB', 'Nguồn' => '750W 80 Plus Gold', 'HĐH' => 'Windows 11'],
            ],
            [
                'name' => 'PC Văn Phòng ASROCK Core i3 12100',
                'category' => 'pc-man-hinh', 'brand' => 'asrock', 'price' => 7990000, 'sale' => 7290000,
                'stock' => 25, 'featured' => false, 'warranty' => 24, 'sold' => 142,
                'short' => 'PC văn phòng học tập gọn gàng bền bỉ, Intel Core i3 12100, RAM 8GB DDR4, SSD 256GB.',
                'specs' => ['CPU' => 'Intel Core i3-12100', 'RAM' => '8GB DDR4', 'Ổ cứng' => '256GB SSD', 'Đồ hoạ' => 'Intel UHD 730 tích hợp', 'Nguồn' => '450W', 'HĐH' => 'Windows 11'],
            ],
            [
                'name' => 'PC AI DeepLearning AMD Threadripper 7960X RTX 4090',
                'category' => 'pc-man-hinh', 'brand' => 'asus', 'price' => 89900000, 'sale' => null,
                'stock' => 3, 'featured' => true, 'warranty' => 36, 'sold' => 12,
                'short' => 'Workstation chuyên dụng mô phỏng AI và giả lập nhiều tài khoản, AMD Threadripper 7960X 24 nhân 48 luồng, RAM 64GB DDR5, SSD 2TB, RTX 4090 24GB.',
                'specs' => ['CPU' => 'AMD Threadripper 7960X', 'RAM' => '64GB DDR5', 'Ổ cứng' => '2TB SSD NVMe', 'Đồ hoạ' => 'RTX 4090 24GB', 'Nguồn' => '1200W Platinum', 'HĐH' => 'Windows 11 Pro'],
            ],
            [
                'name' => 'PC Mini ASUS NUC 14 Pro Core Ultra 5',
                'category' => 'pc-man-hinh', 'brand' => 'asus', 'price' => 13990000, 'sale' => 12990000,
                'stock' => 10, 'featured' => false, 'warranty' => 24, 'sold' => 31,
                'short' => 'Máy tính siêu nhỏ gọn PC Mini, Intel Core Ultra 5 125H, RAM 16GB DDR5, SSD 512GB, hỗ trợ Wi-Fi 6E.',
                'specs' => ['CPU' => 'Intel Core Ultra 5 125H', 'RAM' => '16GB DDR5', 'Ổ cứng' => '512GB SSD', 'Đồ hoạ' => 'Intel Arc tích hợp', 'Nguồn' => 'Adapter 120W', 'HĐH' => 'Windows 11'],
            ],
            // --- Phone Products ---
            [
                'name' => 'Samsung Galaxy S24 Ultra 12GB 512GB',
                'category' => 'dien-thoai', 'brand' => 'samsung', 'price' => 31990000, 'sale' => 29990000,
                'stock' => 18, 'featured' => true, 'warranty' => 12, 'sold' => 245,
                'short' => 'Điện thoại Galaxy S24 Ultra, Snapdragon 8 Gen 3 for Galaxy, RAM 12GB, ROM 512GB, camera 200MP, bút S-Pen, pin 5000mAh.',
                'specs' => ['Màn hình' => '6.8" Dynamic AMOLED 2X 120Hz', 'Chip' => 'Snapdragon 8 Gen 3', 'RAM' => '12GB', 'Bộ nhớ' => '512GB', 'Camera' => '200MP + 50MP + 12MP + 10MP', 'Pin' => '5000mAh', 'HĐH' => 'Android 14 (One UI 6.1)'],
            ],
            [
                'name' => 'Samsung Galaxy A55 5G 8GB 128GB',
                'category' => 'dien-thoai', 'brand' => 'samsung', 'price' => 9990000, 'sale' => 8990000,
                'stock' => 35, 'featured' => false, 'warranty' => 12, 'sold' => 480,
                'short' => 'Điện thoại tầm trung bán chạy nhất, Exynos 1480, RAM 8GB, ROM 128GB, màn hình 120Hz Super AMOLED, pin 5000mAh.',
                'specs' => ['Màn hình' => '6.6" Super AMOLED 120Hz', 'Chip' => 'Exynos 1480', 'RAM' => '8GB', 'Bộ nhớ' => '128GB', 'Camera' => '50MP + 12MP + 5MP', 'Pin' => '5000mAh', 'HĐH' => 'Android 14'],
            ],
            [
                'name' => 'Xiaomi 14 12GB 256GB',
                'category' => 'dien-thoai', 'brand' => 'xiaomi', 'price' => 19990000, 'sale' => 18490000,
                'stock' => 14, 'featured' => true, 'warranty' => 18, 'sold' => 112,
                'short' => 'Flagship cao cấp ống kính Leica, Snapdragon 8 Gen 3, RAM 12GB, ROM 256GB, sạc nhanh 90W.',
                'specs' => ['Màn hình' => '6.36" LTPO AMOLED 120Hz', 'Chip' => 'Snapdragon 8 Gen 3', 'RAM' => '12GB', 'Bộ nhớ' => '256GB', 'Camera' => '50MP Leica', 'Pin' => '4610mAh', 'HĐH' => 'Xiaomi HyperOS'],
            ],
            [
                'name' => 'iPhone 15 128GB',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 19490000, 'sale' => 17990000,
                'stock' => 28, 'featured' => true, 'warranty' => 12, 'sold' => 520,
                'short' => 'Chip Apple A16 Bionic, màn hình Dynamic Island 6.1 inch, camera 48MP sắc nét.',
                'specs' => ['Màn hình' => '6.1" Super Retina XDR', 'Chip' => 'Apple A16', 'RAM' => '6GB', 'Bộ nhớ' => '128GB', 'Camera' => '48MP + 12MP', 'Pin' => '3349mAh', 'HĐH' => 'iOS 17'],
            ],
            [
                'name' => 'OPPO Reno 12 5G 12GB 256GB',
                'category' => 'dien-thoai', 'brand' => 'oppo', 'price' => 12490000, 'sale' => 11490000,
                'stock' => 20, 'featured' => false, 'warranty' => 12, 'sold' => 176,
                'short' => 'Chuyên gia chụp ảnh chân dung AI, MediaTek Dimensity 7300-Energy, RAM 12GB, ROM 256GB, pin 5000mAh.',
                'specs' => ['Màn hình' => '6.7" AMOLED 120Hz', 'Chip' => 'Dimensity 7300', 'RAM' => '12GB', 'Bộ nhớ' => '256GB', 'Camera' => '50MP AI', 'Pin' => '5000mAh', 'HĐH' => 'ColorOS 14.1'],
            ],
            // --- Extra Laptops ---
            [
                'name' => 'Dell Gaming G15 5530 i7 13650HX 32GB',
                'category' => 'laptop-gaming', 'brand' => 'dell', 'price' => 31490000, 'sale' => 29990000,
                'stock' => 7, 'featured' => true, 'warranty' => 24, 'sold' => 48,
                'short' => 'Laptop Gaming siêu bền, Intel Core i7 13650HX, RAM 32GB DDR5, SSD 1TB, RTX 4060 8GB, màn hình 165Hz.',
                'specs' => ['CPU' => 'Intel Core i7-13650HX', 'RAM' => '32GB DDR5', 'Ổ cứng' => '1TB SSD', 'Màn hình' => '15.6" FHD 165Hz', 'Đồ hoạ' => 'RTX 4060 8GB', 'Pin' => '86Wh', 'Khối lượng' => '2.6 kg', 'HĐH' => 'Windows 11'],
            ],
            [
                'name' => 'Lenovo ThinkPad E14 Gen 6 Core Ultra 5',
                'category' => 'laptop-van-phong', 'brand' => 'lenovo', 'price' => 21990000, 'sale' => 20490000,
                'stock' => 12, 'featured' => false, 'warranty' => 24, 'sold' => 65,
                'short' => 'Laptop doanh nhân bền bỉ chuẩn quân đội, Intel Core Ultra 5 125H, RAM 16GB DDR5, SSD 512GB, bàn phím gõ êm.',
                'specs' => ['CPU' => 'Intel Core Ultra 5 125H', 'RAM' => '16GB DDR5', 'Ổ cứng' => '512GB SSD', 'Màn hình' => '14" 2.2K IPS', 'Đồ hoạ' => 'Intel Arc tích hợp', 'Pin' => '57Wh', 'Khối lượng' => '1.44 kg', 'HĐH' => 'Windows 11'],
            ],
        ];

        $skuCounter = (int) (Product::max('id') ?? 0);
        foreach ($products as $row) {
            $category = Category::where('slug', $row['category'])->first();
            $brand = Brand::where('slug', $row['brand'])->first();
            $slug = Str::slug($row['name']);
            $existing = Product::where('slug', $slug)->first();
            $skuCounter++;
            $sku = $existing?->sku ?? (strtoupper($row['brand']).'-'.str_pad((string) $skuCounter, 4, '0', STR_PAD_LEFT));

            $product = Product::updateOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $category?->id,
                    'brand_id' => $brand?->id,
                    'name' => $row['name'],
                    'sku' => $sku,
                    'short_description' => $row['short'],
                    'description' => '<p>'.$row['short'].'</p><p>Sản phẩm chính hãng, bảo hành '.$row['warranty'].' tháng, hỗ trợ trả góp 0% và giao hàng toàn quốc.</p>',
                    'price' => $row['price'],
                    'sale_price' => $row['sale'],
                    'stock' => $row['stock'],
                    'specs' => $row['specs'],
                    'warranty_months' => $row['warranty'],
                    'sold_count' => $row['sold'],
                    'is_featured' => $row['featured'],
                    'is_active' => true,
                ]
            );

            app(ProductImageGenerator::class)->generate($product);

            if ($product->reviews()->count() === 0) {
                foreach ([
                    ['name' => 'Nguyễn Minh Anh', 'rating' => 5, 'comment' => 'Máy chạy êm, đóng gói cẩn thận, giao hàng nhanh.'],
                    ['name' => 'Trần Quốc Huy', 'rating' => 4, 'comment' => 'Cấu hình ổn trong tầm giá, nhân viên tư vấn nhiệt tình.'],
                ] as $review) {
                    Review::create([
                        'product_id' => $product->id,
                        'name' => $review['name'],
                        'rating' => $review['rating'],
                        'comment' => $review['comment'],
                        'is_approved' => true,
                    ]);
                }
            }
        }
    }
}

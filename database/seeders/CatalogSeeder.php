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
            // --- Phone Products (iPhone X to present with storage options & Android phones) ---
            [
                'name' => 'iPhone X',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 5490000, 'sale' => 4990000,
                'stock' => 15, 'featured' => false, 'warranty' => 6, 'sold' => 420,
                'short' => 'Thiết kế tai thỏ đột phá, màn hình 5.8" Super Retina OLED, Face ID thế hệ đầu, chip A11 Bionic.',
                'specs' => [
                    'Màn hình' => '5.8" Super Retina OLED',
                    'Chip' => 'Apple A11 Bionic',
                    'RAM' => '3GB',
                    'Bộ nhớ' => '64GB / 256GB',
                    'Camera' => '12MP + 12MP Telephoto',
                    'Pin' => '2716mAh',
                    'HĐH' => 'iOS 16',
                    'storage_options' => [
                        ['storage' => '64GB', 'price' => 5490000, 'sale_price' => 4990000, 'stock' => 10],
                        ['storage' => '256GB', 'price' => 6490000, 'sale_price' => 5990000, 'stock' => 5],
                    ],
                ],
            ],
            [
                'name' => 'iPhone XR',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 5990000, 'sale' => 5490000,
                'stock' => 20, 'featured' => false, 'warranty' => 6, 'sold' => 510,
                'short' => 'Nhiều màu sắc cá tính, màn hình Liquid Retina 6.1 inch, chip Apple A12 Bionic mượt mà, pin trâu.',
                'specs' => [
                    'Màn hình' => '6.1" Liquid Retina IPS',
                    'Chip' => 'Apple A12 Bionic',
                    'RAM' => '3GB',
                    'Bộ nhớ' => '64GB / 128GB',
                    'Camera' => '12MP F/1.8',
                    'Pin' => '2942mAh',
                    'HĐH' => 'iOS 17',
                    'storage_options' => [
                        ['storage' => '64GB', 'price' => 5990000, 'sale_price' => 5490000, 'stock' => 12],
                        ['storage' => '128GB', 'price' => 6990000, 'sale_price' => 6390000, 'stock' => 8],
                    ],
                ],
            ],
            [
                'name' => 'iPhone XS',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 6490000, 'sale' => 5990000,
                'stock' => 18, 'featured' => false, 'warranty' => 6, 'sold' => 380,
                'short' => 'Màn hình OLED 5.8 inch nhỏ gọn cao cấp, khung viền thép bóng bẩy, chip Apple A12 Bionic, RAM 4GB.',
                'specs' => [
                    'Màn hình' => '5.8" Super Retina OLED',
                    'Chip' => 'Apple A12 Bionic',
                    'RAM' => '4GB',
                    'Bộ nhớ' => '64GB / 256GB / 512GB',
                    'Camera' => '12MP + 12MP Telephoto',
                    'Pin' => '2658mAh',
                    'HĐH' => 'iOS 17',
                    'storage_options' => [
                        ['storage' => '64GB', 'price' => 6490000, 'sale_price' => 5990000, 'stock' => 8],
                        ['storage' => '256GB', 'price' => 7490000, 'sale_price' => 6990000, 'stock' => 7],
                        ['storage' => '512GB', 'price' => 8490000, 'sale_price' => 7990000, 'stock' => 3],
                    ],
                ],
            ],
            [
                'name' => 'iPhone XS Max',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 7490000, 'sale' => 6990000,
                'stock' => 22, 'featured' => false, 'warranty' => 6, 'sold' => 620,
                'short' => 'Màn hình 6.5 inch OLED rộng rãi xem phim đã mắt, khung thép sang trọng, chip Apple A12 Bionic.',
                'specs' => [
                    'Màn hình' => '6.5" Super Retina OLED',
                    'Chip' => 'Apple A12 Bionic',
                    'RAM' => '4GB',
                    'Bộ nhớ' => '64GB / 256GB / 512GB',
                    'Camera' => '12MP + 12MP Telephoto',
                    'Pin' => '3174mAh',
                    'HĐH' => 'iOS 17',
                    'storage_options' => [
                        ['storage' => '64GB', 'price' => 7490000, 'sale_price' => 6990000, 'stock' => 10],
                        ['storage' => '256GB', 'price' => 8990000, 'sale_price' => 8290000, 'stock' => 8],
                        ['storage' => '512GB', 'price' => 9990000, 'sale_price' => 9290000, 'stock' => 4],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 11',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 8990000, 'sale' => 8190000,
                'stock' => 35, 'featured' => false, 'warranty' => 12, 'sold' => 890,
                'short' => 'Chiếc iPhone quốc dân bán chạy nhất, camera kép góc siêu rộng, chip A13 Bionic bền bỉ.',
                'specs' => [
                    'Màn hình' => '6.1" Liquid Retina HD',
                    'Chip' => 'Apple A13 Bionic',
                    'RAM' => '4GB',
                    'Bộ nhớ' => '64GB / 128GB / 256GB',
                    'Camera' => '12MP + 12MP Siêu rộng',
                    'Pin' => '3110mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '64GB', 'price' => 8990000, 'sale_price' => 8190000, 'stock' => 15],
                        ['storage' => '128GB', 'price' => 10490000, 'sale_price' => 9690000, 'stock' => 14],
                        ['storage' => '256GB', 'price' => 11990000, 'sale_price' => 10990000, 'stock' => 6],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 11 Pro',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 9990000, 'sale' => 8990000,
                'stock' => 16, 'featured' => false, 'warranty' => 12, 'sold' => 310,
                'short' => 'Mặt lưng kính nhám sang trọng, 3 camera góc siêu rộng và tele, màn hình Super Retina XDR OLED 5.8 inch.',
                'specs' => [
                    'Màn hình' => '5.8" Super Retina XDR',
                    'Chip' => 'Apple A13 Bionic',
                    'RAM' => '4GB',
                    'Bộ nhớ' => '64GB / 256GB / 512GB',
                    'Camera' => '12MP + 12MP + 12MP',
                    'Pin' => '3046mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '64GB', 'price' => 9990000, 'sale_price' => 8990000, 'stock' => 7],
                        ['storage' => '256GB', 'price' => 11490000, 'sale_price' => 10490000, 'stock' => 6],
                        ['storage' => '512GB', 'price' => 12990000, 'sale_price' => 11990000, 'stock' => 3],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 11 Pro Max',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 11490000, 'sale' => 10490000,
                'stock' => 24, 'featured' => false, 'warranty' => 12, 'sold' => 740,
                'short' => 'Thời lượng pin ấn tượng, màn hình 6.5 inch Super Retina XDR, cụm 3 camera đỉnh cao, chip A13 Bionic.',
                'specs' => [
                    'Màn hình' => '6.5" Super Retina XDR',
                    'Chip' => 'Apple A13 Bionic',
                    'RAM' => '4GB',
                    'Bộ nhớ' => '64GB / 256GB / 512GB',
                    'Camera' => '12MP + 12MP + 12MP',
                    'Pin' => '3969mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '64GB', 'price' => 11490000, 'sale_price' => 10490000, 'stock' => 10],
                        ['storage' => '256GB', 'price' => 12990000, 'sale_price' => 11990000, 'stock' => 9],
                        ['storage' => '512GB', 'price' => 14490000, 'sale_price' => 13490000, 'stock' => 5],
                    ],
                ],
            ],
            [
                'name' => 'iPhone SE 2022',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 9990000, 'sale' => 8990000,
                'stock' => 15, 'featured' => false, 'warranty' => 12, 'sold' => 160,
                'short' => 'Kích thước nhỏ gọn 4.7 inch phím Home Touch ID truyền thống, mang sức mạnh chip A15 Bionic 5G.',
                'specs' => [
                    'Màn hình' => '4.7" Retina HD',
                    'Chip' => 'Apple A15 Bionic',
                    'RAM' => '4GB',
                    'Bộ nhớ' => '64GB / 128GB / 256GB',
                    'Camera' => '12MP Smart HDR 4',
                    'Pin' => '2018mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '64GB', 'price' => 9990000, 'sale_price' => 8990000, 'stock' => 6],
                        ['storage' => '128GB', 'price' => 11490000, 'sale_price' => 10490000, 'stock' => 6],
                        ['storage' => '256GB', 'price' => 13490000, 'sale_price' => 12490000, 'stock' => 3],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 12 mini',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 9490000, 'sale' => 8490000,
                'stock' => 14, 'featured' => false, 'warranty' => 12, 'sold' => 195,
                'short' => 'Thiết kế viền vuông vắn siêu nhỏ gọn 5.4 inch, màn hình OLED Super Retina XDR, chip A14 Bionic 5G.',
                'specs' => [
                    'Màn hình' => '5.4" Super Retina XDR',
                    'Chip' => 'Apple A14 Bionic',
                    'RAM' => '4GB',
                    'Bộ nhớ' => '64GB / 128GB / 256GB',
                    'Camera' => '12MP + 12MP',
                    'Pin' => '2227mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '64GB', 'price' => 9490000, 'sale_price' => 8490000, 'stock' => 6],
                        ['storage' => '128GB', 'price' => 10990000, 'sale_price' => 9990000, 'stock' => 5],
                        ['storage' => '256GB', 'price' => 12490000, 'sale_price' => 11490000, 'stock' => 3],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 12',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 11990000, 'sale' => 10990000,
                'stock' => 28, 'featured' => false, 'warranty' => 12, 'sold' => 610,
                'short' => 'Thiết kế cạnh phẳng hiện đại, kính Ceramic Shield chống trầy, màn hình OLED 6.1 inch, chip A14 Bionic.',
                'specs' => [
                    'Màn hình' => '6.1" Super Retina XDR',
                    'Chip' => 'Apple A14 Bionic',
                    'RAM' => '4GB',
                    'Bộ nhớ' => '64GB / 128GB / 256GB',
                    'Camera' => '12MP + 12MP',
                    'Pin' => '2815mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '64GB', 'price' => 11990000, 'sale_price' => 10990000, 'stock' => 12],
                        ['storage' => '128GB', 'price' => 13490000, 'sale_price' => 12490000, 'stock' => 10],
                        ['storage' => '256GB', 'price' => 15490000, 'sale_price' => 14290000, 'stock' => 6],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 12 Pro',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 13990000, 'sale' => 12990000,
                'stock' => 18, 'featured' => false, 'warranty' => 12, 'sold' => 340,
                'short' => 'Khung thép không gỉ sáng bóng, cảm biến LiDAR chụp đêm xuất sắc, chip A14 Bionic, RAM 6GB.',
                'specs' => [
                    'Màn hình' => '6.1" Super Retina XDR',
                    'Chip' => 'Apple A14 Bionic',
                    'RAM' => '6GB',
                    'Bộ nhớ' => '128GB / 256GB / 512GB',
                    'Camera' => '12MP + 12MP + 12MP + LiDAR',
                    'Pin' => '2815mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '128GB', 'price' => 13990000, 'sale_price' => 12990000, 'stock' => 8],
                        ['storage' => '256GB', 'price' => 15990000, 'sale_price' => 14890000, 'stock' => 6],
                        ['storage' => '512GB', 'price' => 17990000, 'sale_price' => 16790000, 'stock' => 4],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 12 Pro Max',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 15990000, 'sale' => 14990000,
                'stock' => 25, 'featured' => false, 'warranty' => 12, 'sold' => 780,
                'short' => 'Màn hình 6.7 inch siêu lớn, cảm biến camera Sensor-shift chống rung quang học, pin bền, hiệu năng mạnh mẽ.',
                'specs' => [
                    'Màn hình' => '6.7" Super Retina XDR',
                    'Chip' => 'Apple A14 Bionic',
                    'RAM' => '6GB',
                    'Bộ nhớ' => '128GB / 256GB / 512GB',
                    'Camera' => '12MP + 12MP + 12MP + LiDAR',
                    'Pin' => '3687mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '128GB', 'price' => 15990000, 'sale_price' => 14990000, 'stock' => 10],
                        ['storage' => '256GB', 'price' => 17990000, 'sale_price' => 16890000, 'stock' => 9],
                        ['storage' => '512GB', 'price' => 19990000, 'sale_price' => 18790000, 'stock' => 6],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 13 mini',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 13490000, 'sale' => 12490000,
                'stock' => 12, 'featured' => false, 'warranty' => 12, 'sold' => 150,
                'short' => 'Mẫu flagship mini cuối cùng của Apple, dung lượng khởi điểm 128GB, chip A15 Bionic pin cải tiến lớn.',
                'specs' => [
                    'Màn hình' => '5.4" Super Retina XDR',
                    'Chip' => 'Apple A15 Bionic',
                    'RAM' => '4GB',
                    'Bộ nhớ' => '128GB / 256GB / 512GB',
                    'Camera' => '12MP + 12MP Chéo',
                    'Pin' => '2438mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '128GB', 'price' => 13490000, 'sale_price' => 12490000, 'stock' => 6],
                        ['storage' => '256GB', 'price' => 15490000, 'sale_price' => 14290000, 'stock' => 4],
                        ['storage' => '512GB', 'price' => 17490000, 'sale_price' => 16290000, 'stock' => 2],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 13',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 14990000, 'sale' => 13790000,
                'stock' => 32, 'featured' => false, 'warranty' => 12, 'sold' => 840,
                'short' => 'Camera đặt chéo nổi bật, chế độ Điện ảnh Cinematic Mode quay phim chuyên nghiệp, chip A15 Bionic.',
                'specs' => [
                    'Màn hình' => '6.1" Super Retina XDR',
                    'Chip' => 'Apple A15 Bionic',
                    'RAM' => '4GB',
                    'Bộ nhớ' => '128GB / 256GB / 512GB',
                    'Camera' => '12MP + 12MP Chéo',
                    'Pin' => '3240mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '128GB', 'price' => 14990000, 'sale_price' => 13790000, 'stock' => 14],
                        ['storage' => '256GB', 'price' => 17490000, 'sale_price' => 16190000, 'stock' => 11],
                        ['storage' => '512GB', 'price' => 20490000, 'sale_price' => 18990000, 'stock' => 7],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 13 Pro',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 17990000, 'sale' => 16990000,
                'stock' => 18, 'featured' => false, 'warranty' => 12, 'sold' => 410,
                'short' => 'Màn hình ProMotion 120Hz mượt mà, camera macro sắc nét, chip Apple A15 Bionic 5-core GPU.',
                'specs' => [
                    'Màn hình' => '6.1" Super Retina XDR 120Hz',
                    'Chip' => 'Apple A15 Bionic',
                    'RAM' => '6GB',
                    'Bộ nhớ' => '128GB / 256GB / 512GB / 1TB',
                    'Camera' => '12MP + 12MP + 12MP + LiDAR',
                    'Pin' => '3095mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '128GB', 'price' => 17990000, 'sale_price' => 16990000, 'stock' => 7],
                        ['storage' => '256GB', 'price' => 19990000, 'sale_price' => 18790000, 'stock' => 5],
                        ['storage' => '512GB', 'price' => 22990000, 'sale_price' => 21490000, 'stock' => 4],
                        ['storage' => '1TB', 'price' => 25990000, 'sale_price' => 24290000, 'stock' => 2],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 13 Pro Max',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 19990000, 'sale' => 18990000,
                'stock' => 25, 'featured' => false, 'warranty' => 12, 'sold' => 920,
                'short' => 'Màn hình 6.7 inch ProMotion 120Hz mượt mà, thời lượng pin trâu vô địch, camera tele zoom 3x.',
                'specs' => [
                    'Màn hình' => '6.7" Super Retina XDR 120Hz',
                    'Chip' => 'Apple A15 Bionic',
                    'RAM' => '6GB',
                    'Bộ nhớ' => '128GB / 256GB / 512GB / 1TB',
                    'Camera' => '12MP + 12MP + 12MP + LiDAR',
                    'Pin' => '4352mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '128GB', 'price' => 19990000, 'sale_price' => 18990000, 'stock' => 10],
                        ['storage' => '256GB', 'price' => 21990000, 'sale_price' => 20790000, 'stock' => 8],
                        ['storage' => '512GB', 'price' => 24990000, 'sale_price' => 23490000, 'stock' => 5],
                        ['storage' => '1TB', 'price' => 27990000, 'sale_price' => 26290000, 'stock' => 2],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 14',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 17490000, 'sale' => 16290000,
                'stock' => 26, 'featured' => false, 'warranty' => 12, 'sold' => 530,
                'short' => 'Chip Apple A15 Bionic 5 nhân đồ họa, cảm biến va chạm khẩn cấp Crash Detection, Action Mode quay mượt.',
                'specs' => [
                    'Màn hình' => '6.1" Super Retina XDR',
                    'Chip' => 'Apple A15 Bionic',
                    'RAM' => '6GB',
                    'Bộ nhớ' => '128GB / 256GB / 512GB',
                    'Camera' => '12MP + 12MP',
                    'Pin' => '3279mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '128GB', 'price' => 17490000, 'sale_price' => 16290000, 'stock' => 12],
                        ['storage' => '256GB', 'price' => 19990000, 'sale_price' => 18690000, 'stock' => 9],
                        ['storage' => '512GB', 'price' => 23490000, 'sale_price' => 21990000, 'stock' => 5],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 14 Plus',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 19990000, 'sale' => 18590000,
                'stock' => 20, 'featured' => false, 'warranty' => 12, 'sold' => 370,
                'short' => 'Màn hình lớn 6.7 inch giá mềm, trọng lượng nhẹ nhàng, thời lượng pin siêu khủng cho ngày dài.',
                'specs' => [
                    'Màn hình' => '6.7" Super Retina XDR',
                    'Chip' => 'Apple A15 Bionic',
                    'RAM' => '6GB',
                    'Bộ nhớ' => '128GB / 256GB / 512GB',
                    'Camera' => '12MP + 12MP',
                    'Pin' => '4325mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '128GB', 'price' => 19990000, 'sale_price' => 18590000, 'stock' => 9],
                        ['storage' => '256GB', 'price' => 22490000, 'sale_price' => 20990000, 'stock' => 7],
                        ['storage' => '512GB', 'price' => 25990000, 'sale_price' => 24290000, 'stock' => 4],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 14 Pro',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 22990000, 'sale' => 21490000,
                'stock' => 22, 'featured' => false, 'warranty' => 12, 'sold' => 610,
                'short' => 'Đột phá Dynamic Island, camera chính 48MP sắc nét gấp 4 lần, Always-On Display, chip Apple A16 Bionic.',
                'specs' => [
                    'Màn hình' => '6.1" Super Retina XDR 120Hz',
                    'Chip' => 'Apple A16 Bionic',
                    'RAM' => '6GB',
                    'Bộ nhớ' => '128GB / 256GB / 512GB / 1TB',
                    'Camera' => '48MP + 12MP + 12MP + LiDAR',
                    'Pin' => '3200mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '128GB', 'price' => 22990000, 'sale_price' => 21490000, 'stock' => 9],
                        ['storage' => '256GB', 'price' => 25490000, 'sale_price' => 23990000, 'stock' => 7],
                        ['storage' => '512GB', 'price' => 28990000, 'sale_price' => 27290000, 'stock' => 4],
                        ['storage' => '1TB', 'price' => 32490000, 'sale_price' => 30590000, 'stock' => 2],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 14 Pro Max',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 25490000, 'sale' => 23990000,
                'stock' => 30, 'featured' => false, 'warranty' => 12, 'sold' => 880,
                'short' => 'Flagship màn hình 6.7 inch Dynamic Island, camera 48MP ProRAW, thời lượng pin hàng đầu, chip A16 Bionic.',
                'specs' => [
                    'Màn hình' => '6.7" Super Retina XDR 120Hz',
                    'Chip' => 'Apple A16 Bionic',
                    'RAM' => '6GB',
                    'Bộ nhớ' => '128GB / 256GB / 512GB / 1TB',
                    'Camera' => '48MP + 12MP + 12MP + LiDAR',
                    'Pin' => '4323mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '128GB', 'price' => 25490000, 'sale_price' => 23990000, 'stock' => 12],
                        ['storage' => '256GB', 'price' => 27990000, 'sale_price' => 26390000, 'stock' => 10],
                        ['storage' => '512GB', 'price' => 31990000, 'sale_price' => 30190000, 'stock' => 5],
                        ['storage' => '1TB', 'price' => 35990000, 'sale_price' => 33990000, 'stock' => 3],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 15',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 19490000, 'sale' => 17990000,
                'stock' => 28, 'featured' => false, 'warranty' => 12, 'sold' => 520,
                'short' => 'Chip Apple A16 Bionic, màn hình Dynamic Island 6.1 inch, cổng USB-C tiện dụng, camera chính 48MP.',
                'specs' => [
                    'Màn hình' => '6.1" Super Retina XDR',
                    'Chip' => 'Apple A16 Bionic',
                    'RAM' => '6GB',
                    'Bộ nhớ' => '128GB / 256GB / 512GB',
                    'Camera' => '48MP + 12MP',
                    'Pin' => '3349mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '128GB', 'price' => 19490000, 'sale_price' => 17990000, 'stock' => 14],
                        ['storage' => '256GB', 'price' => 22490000, 'sale_price' => 20890000, 'stock' => 9],
                        ['storage' => '512GB', 'price' => 26490000, 'sale_price' => 24690000, 'stock' => 5],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 15 Plus',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 22990000, 'sale' => 21290000,
                'stock' => 22, 'featured' => false, 'warranty' => 12, 'sold' => 390,
                'short' => 'Màn hình 6.7 inch Dynamic Island, cổng sạc Type-C, pin siêu bền vượt trội, camera 48MP chụp chân dung thế hệ mới.',
                'specs' => [
                    'Màn hình' => '6.7" Super Retina XDR',
                    'Chip' => 'Apple A16 Bionic',
                    'RAM' => '6GB',
                    'Bộ nhớ' => '128GB / 256GB / 512GB',
                    'Camera' => '48MP + 12MP',
                    'Pin' => '4383mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '128GB', 'price' => 22990000, 'sale_price' => 21290000, 'stock' => 10],
                        ['storage' => '256GB', 'price' => 25490000, 'sale_price' => 23690000, 'stock' => 8],
                        ['storage' => '512GB', 'price' => 29990000, 'sale_price' => 27990000, 'stock' => 4],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 15 Pro',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 25990000, 'sale' => 24290000,
                'stock' => 24, 'featured' => false, 'warranty' => 12, 'sold' => 670,
                'short' => 'Khung viền Titanium chuẩn hàng không vũ trụ siêu nhẹ, chip A17 Pro chơi game AAA ray tracing, nút Tác vụ Action Button.',
                'specs' => [
                    'Màn hình' => '6.1" Super Retina XDR 120Hz',
                    'Chip' => 'Apple A17 Pro',
                    'RAM' => '8GB',
                    'Bộ nhớ' => '128GB / 256GB / 512GB / 1TB',
                    'Camera' => '48MP + 12MP + 12MP + LiDAR',
                    'Pin' => '3274mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '128GB', 'price' => 25990000, 'sale_price' => 24290000, 'stock' => 9],
                        ['storage' => '256GB', 'price' => 28990000, 'sale_price' => 26990000, 'stock' => 8],
                        ['storage' => '512GB', 'price' => 33990000, 'sale_price' => 31890000, 'stock' => 4],
                        ['storage' => '1TB', 'price' => 38990000, 'sale_price' => 36690000, 'stock' => 3],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 15 Pro Max',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 29990000, 'sale' => 28190000,
                'stock' => 30, 'featured' => false, 'warranty' => 12, 'sold' => 960,
                'short' => 'Khung Titanium nhẹ và bền, ống kính tiềm vọng Tele 5x quang học, chip A17 Pro 3nm, cổng USB-C tốc độ 10Gbps.',
                'specs' => [
                    'Màn hình' => '6.7" Super Retina XDR 120Hz',
                    'Chip' => 'Apple A17 Pro',
                    'RAM' => '8GB',
                    'Bộ nhớ' => '256GB / 512GB / 1TB',
                    'Camera' => '48MP + 12MP Tele 5x + 12MP + LiDAR',
                    'Pin' => '4422mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '256GB', 'price' => 29990000, 'sale_price' => 28190000, 'stock' => 15],
                        ['storage' => '512GB', 'price' => 35490000, 'sale_price' => 33390000, 'stock' => 10],
                        ['storage' => '1TB', 'price' => 41490000, 'sale_price' => 38990000, 'stock' => 5],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 16',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 21990000, 'sale' => 20490000,
                'stock' => 30, 'featured' => false, 'warranty' => 12, 'sold' => 356,
                'short' => 'Chip Apple A18 thế hệ mới tối ưu Apple Intelligence, nút Điều khiển Camera Control, nút Action Button.',
                'specs' => [
                    'Màn hình' => '6.1" Super Retina XDR',
                    'Chip' => 'Apple A18',
                    'RAM' => '8GB',
                    'Bộ nhớ' => '128GB / 256GB / 512GB',
                    'Camera' => '48MP Fusion + 12MP Siêu rộng',
                    'Pin' => '3561mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '128GB', 'price' => 21990000, 'sale_price' => 20490000, 'stock' => 15],
                        ['storage' => '256GB', 'price' => 24990000, 'sale_price' => 23390000, 'stock' => 10],
                        ['storage' => '512GB', 'price' => 29990000, 'sale_price' => 28190000, 'stock' => 5],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 16 Plus',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 24990000, 'sale' => 23390000,
                'stock' => 25, 'featured' => false, 'warranty' => 12, 'sold' => 240,
                'short' => 'Màn hình 6.7 inch cực đã, chip Apple A18 RAM 8GB hỗ trợ Apple Intelligence, pin trâu đến 27 giờ phát video.',
                'specs' => [
                    'Màn hình' => '6.7" Super Retina XDR',
                    'Chip' => 'Apple A18',
                    'RAM' => '8GB',
                    'Bộ nhớ' => '128GB / 256GB / 512GB',
                    'Camera' => '48MP Fusion + 12MP',
                    'Pin' => '4674mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '128GB', 'price' => 24990000, 'sale_price' => 23390000, 'stock' => 12],
                        ['storage' => '256GB', 'price' => 27990000, 'sale_price' => 26190000, 'stock' => 8],
                        ['storage' => '512GB', 'price' => 33490000, 'sale_price' => 31490000, 'stock' => 5],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 16 Pro',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 28990000, 'sale' => 27190000,
                'stock' => 28, 'featured' => false, 'warranty' => 12, 'sold' => 450,
                'short' => 'Màn hình 6.3 inch viền mỏng kỷ lục, chip Apple A18 Pro sức mạnh vượt trội, camera 48MP Ultra Wide và Tele 5x.',
                'specs' => [
                    'Màn hình' => '6.3" Super Retina XDR 120Hz',
                    'Chip' => 'Apple A18 Pro',
                    'RAM' => '8GB',
                    'Bộ nhớ' => '128GB / 256GB / 512GB / 1TB',
                    'Camera' => '48MP + 48MP Siêu rộng + 12MP Tele 5x',
                    'Pin' => '3582mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '128GB', 'price' => 28990000, 'sale_price' => 27190000, 'stock' => 10],
                        ['storage' => '256GB', 'price' => 31990000, 'sale_price' => 29990000, 'stock' => 9],
                        ['storage' => '512GB', 'price' => 37490000, 'sale_price' => 35290000, 'stock' => 5],
                        ['storage' => '1TB', 'price' => 43490000, 'sale_price' => 40990000, 'stock' => 4],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 16 Pro Max',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 34990000, 'sale' => 32990000,
                'stock' => 35, 'featured' => true, 'warranty' => 12, 'sold' => 780,
                'short' => 'Đỉnh cao công nghệ Apple: Màn hình 6.9 inch lớn nhất từng có, chip A18 Pro, pin trâu 4685mAh, nút Camera Control xúc giác.',
                'specs' => [
                    'Màn hình' => '6.9" Super Retina XDR 120Hz',
                    'Chip' => 'Apple A18 Pro',
                    'RAM' => '8GB',
                    'Bộ nhớ' => '256GB / 512GB / 1TB',
                    'Camera' => '48MP Fusion + 48MP Siêu rộng + 12MP Tele 5x',
                    'Pin' => '4685mAh',
                    'HĐH' => 'iOS 18',
                    'storage_options' => [
                        ['storage' => '256GB', 'price' => 34990000, 'sale_price' => 32990000, 'stock' => 15],
                        ['storage' => '512GB', 'price' => 40990000, 'sale_price' => 38690000, 'stock' => 12],
                        ['storage' => '1TB', 'price' => 46990000, 'sale_price' => 44290000, 'stock' => 8],
                    ],
                ],
            ],

            // --- iPhone 17 Series ---
            [
                'name' => 'iPhone 17',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 22990000, 'sale' => 21490000,
                'stock' => 35, 'featured' => false, 'warranty' => 12, 'sold' => 195,
                'short' => 'Thế hệ iPhone 17 trang bị chip Apple A19 siêu mượt, màn hình 120Hz ProMotion 6.3 inch, camera kép 48MP và Wi-Fi 7 siêu tốc.',
                'specs' => [
                    'Màn hình' => '6.3" Super Retina XDR OLED 120Hz ProMotion',
                    'Chip' => 'Apple A19',
                    'RAM' => '8GB',
                    'Bộ nhớ' => '128GB / 256GB / 512GB',
                    'Camera' => '48MP Fusion + 24MP Siêu rộng, Center Stage 24MP',
                    'Pin' => '3750mAh',
                    'HĐH' => 'iOS 19',
                    'storage_options' => [
                        ['storage' => '128GB', 'price' => 22990000, 'sale_price' => 21490000, 'stock' => 20],
                        ['storage' => '256GB', 'price' => 25990000, 'sale_price' => 24490000, 'stock' => 15],
                        ['storage' => '512GB', 'price' => 31990000, 'sale_price' => 29990000, 'stock' => 8],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 17 Air',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 26990000, 'sale' => 25490000,
                'stock' => 30, 'featured' => false, 'warranty' => 12, 'sold' => 280,
                'short' => 'Đột phá thiết kế siêu mỏng 5.5mm thời thượng, khung titan siêu nhẹ, chip Apple A19 mạnh mẽ, camera 48MP thế hệ mới.',
                'specs' => [
                    'Màn hình' => '6.6" Super Retina XDR OLED 120Hz ProMotion',
                    'Chip' => 'Apple A19',
                    'RAM' => '8GB',
                    'Bộ nhớ' => '256GB / 512GB / 1TB',
                    'Camera' => '48MP Fusion Camera, chống rung Sensor-shift 3D',
                    'Pin' => '3400mAh (Công nghệ pin Silicon-Carbon)',
                    'HĐH' => 'iOS 19',
                    'storage_options' => [
                        ['storage' => '256GB', 'price' => 26990000, 'sale_price' => 25490000, 'stock' => 18],
                        ['storage' => '512GB', 'price' => 32990000, 'sale_price' => 31190000, 'stock' => 10],
                        ['storage' => '1TB', 'price' => 38990000, 'sale_price' => 36990000, 'stock' => 5],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 17 Pro',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 29990000, 'sale' => 28490000,
                'stock' => 40, 'featured' => false, 'warranty' => 12, 'sold' => 520,
                'short' => 'Chip Apple A19 Pro tiến trình 2nm đỉnh cao, RAM 12GB Apple Intelligence siêu tốc, hệ thống 3 camera 48MP toàn diện zoom quang học 5x.',
                'specs' => [
                    'Màn hình' => '6.3" Super Retina XDR OLED 120Hz ProMotion Always-on',
                    'Chip' => 'Apple A19 Pro',
                    'RAM' => '12GB',
                    'Bộ nhớ' => '256GB / 512GB / 1TB / 2TB',
                    'Camera' => '48MP Fusion + 48MP Siêu rộng + 48MP Periscope Telephoto 5x',
                    'Pin' => '3900mAh',
                    'HĐH' => 'iOS 19',
                    'storage_options' => [
                        ['storage' => '256GB', 'price' => 29990000, 'sale_price' => 28490000, 'stock' => 20],
                        ['storage' => '512GB', 'price' => 35990000, 'sale_price' => 34290000, 'stock' => 15],
                        ['storage' => '1TB', 'price' => 41990000, 'sale_price' => 39990000, 'stock' => 8],
                        ['storage' => '2TB', 'price' => 48990000, 'sale_price' => 46990000, 'stock' => 4],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 17 Pro Max',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 35990000, 'sale' => 34190000,
                'stock' => 45, 'featured' => false, 'warranty' => 12, 'sold' => 890,
                'short' => 'Flagship tối thượng của Apple: Màn hình 6.9 inch viền siêu mỏng, chip Apple A19 Pro 2nm, RAM 12GB, pin khủng 5000mAh bền bỉ.',
                'specs' => [
                    'Màn hình' => '6.9" Super Retina XDR OLED 120Hz ProMotion',
                    'Chip' => 'Apple A19 Pro',
                    'RAM' => '12GB',
                    'Bộ nhớ' => '256GB / 512GB / 1TB / 2TB',
                    'Camera' => '48MP Fusion + 48MP Siêu rộng + 48MP Telephoto 5x zoom quang học',
                    'Pin' => '5000mAh',
                    'HĐH' => 'iOS 19',
                    'storage_options' => [
                        ['storage' => '256GB', 'price' => 35990000, 'sale_price' => 34190000, 'stock' => 25],
                        ['storage' => '512GB', 'price' => 41990000, 'sale_price' => 39990000, 'stock' => 18],
                        ['storage' => '1TB', 'price' => 47990000, 'sale_price' => 45990000, 'stock' => 10],
                        ['storage' => '2TB', 'price' => 54990000, 'sale_price' => 52990000, 'stock' => 5],
                    ],
                ],
            ],

            // --- iPhone 18 Series ---
            [
                'name' => 'iPhone 18',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 23990000, 'sale' => 22490000,
                'stock' => 30, 'featured' => false, 'warranty' => 12, 'sold' => 140,
                'short' => 'Thế hệ tương lai với chip Apple A20 2nm thế hệ 2, Under-Display Face ID thu nhỏ Dynamic Island, RAM 10GB mượt mà.',
                'specs' => [
                    'Màn hình' => '6.3" Super Retina XDR OLED 120Hz Micro-lens',
                    'Chip' => 'Apple A20 Bionic',
                    'RAM' => '10GB',
                    'Bộ nhớ' => '256GB / 512GB / 1TB',
                    'Camera' => '48MP Fusion + 24MP Siêu rộng, chống rung Sensor-shift 3D',
                    'Pin' => '3850mAh',
                    'HĐH' => 'iOS 20',
                    'storage_options' => [
                        ['storage' => '256GB', 'price' => 23990000, 'sale_price' => 22490000, 'stock' => 20],
                        ['storage' => '512GB', 'price' => 29990000, 'sale_price' => 28490000, 'stock' => 14],
                        ['storage' => '1TB', 'price' => 35990000, 'sale_price' => 33990000, 'stock' => 6],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 18 Plus',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 26990000, 'sale' => 25290000,
                'stock' => 25, 'featured' => false, 'warranty' => 12, 'sold' => 110,
                'short' => 'Màn hình lớn 6.7 inch 120Hz sống động, chip Apple A20, thời lượng pin dẫn đầu phân khúc lên đến 30 giờ sử dụng liên tục.',
                'specs' => [
                    'Màn hình' => '6.7" Super Retina XDR OLED 120Hz ProMotion',
                    'Chip' => 'Apple A20 Bionic',
                    'RAM' => '10GB',
                    'Bộ nhớ' => '256GB / 512GB / 1TB',
                    'Camera' => '48MP Fusion + 24MP Siêu rộng',
                    'Pin' => '4900mAh',
                    'HĐH' => 'iOS 20',
                    'storage_options' => [
                        ['storage' => '256GB', 'price' => 26990000, 'sale_price' => 25290000, 'stock' => 18],
                        ['storage' => '512GB', 'price' => 32990000, 'sale_price' => 31290000, 'stock' => 12],
                        ['storage' => '1TB', 'price' => 38990000, 'sale_price' => 36990000, 'stock' => 5],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 18 Pro',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 31990000, 'sale' => 29990000,
                'stock' => 35, 'featured' => false, 'warranty' => 12, 'sold' => 380,
                'short' => 'Công nghệ màn hình tràn viền không khuyết điểm với Under-Display Face ID, chip Apple A20 Pro 2nm, RAM 12GB, bộ nhớ lên tới 2TB.',
                'specs' => [
                    'Màn hình' => '6.3" Ultra Retina XDR OLED 120Hz True Full-Screen',
                    'Chip' => 'Apple A20 Pro',
                    'RAM' => '12GB',
                    'Bộ nhớ' => '256GB / 512GB / 1TB / 2TB',
                    'Camera' => '48MP Fusion + 48MP Siêu rộng + 48MP Periscope 6x zoom quang học',
                    'Pin' => '4100mAh',
                    'HĐH' => 'iOS 20',
                    'storage_options' => [
                        ['storage' => '256GB', 'price' => 31990000, 'sale_price' => 29990000, 'stock' => 22],
                        ['storage' => '512GB', 'price' => 37990000, 'sale_price' => 35990000, 'stock' => 16],
                        ['storage' => '1TB', 'price' => 43990000, 'sale_price' => 41990000, 'stock' => 8],
                        ['storage' => '2TB', 'price' => 50990000, 'sale_price' => 48990000, 'stock' => 4],
                    ],
                ],
            ],
            [
                'name' => 'iPhone 18 Pro Max',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 37990000, 'sale' => 35990000,
                'stock' => 40, 'featured' => false, 'warranty' => 12, 'sold' => 640,
                'short' => 'Siêu phẩm công nghệ đột phá: Màn hình vô cực 6.9 inch, chip Apple A20 Pro 2nm, RAM 16GB, camera tiềm vọng 10x, pin 5200mAh.',
                'specs' => [
                    'Màn hình' => '6.9" Ultra Retina XDR OLED 120Hz True Full-Screen',
                    'Chip' => 'Apple A20 Pro',
                    'RAM' => '16GB',
                    'Bộ nhớ' => '256GB / 512GB / 1TB / 2TB',
                    'Camera' => '48MP Fusion OIS 3D + 48MP Siêu rộng + 48MP Periscope Telephoto 10x',
                    'Pin' => '5200mAh',
                    'HĐH' => 'iOS 20',
                    'storage_options' => [
                        ['storage' => '256GB', 'price' => 37990000, 'sale_price' => 35990000, 'stock' => 28],
                        ['storage' => '512GB', 'price' => 43990000, 'sale_price' => 41990000, 'stock' => 20],
                        ['storage' => '1TB', 'price' => 49990000, 'sale_price' => 47990000, 'stock' => 12],
                        ['storage' => '2TB', 'price' => 56990000, 'sale_price' => 54990000, 'stock' => 6],
                    ],
                ],
            ],

            // --- iPhone Duo Series (Màn hình gập kép) ---
            [
                'name' => 'iPhone Duo',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 42990000, 'sale' => 40990000,
                'stock' => 20, 'featured' => false, 'warranty' => 12, 'sold' => 150,
                'short' => 'Điện thoại màn hình gập kép Apple đột phá: Màn hình phụ 5.8 inch và màn hình chính gập mở 7.6 inch Liquid Retina XDR, chip A20 Duo, bản lề titan không nếp gấp.',
                'specs' => [
                    'Màn hình' => 'Chính: 7.6" Gập OLED 120Hz + Phụ: 5.8" Super Retina XDR',
                    'Chip' => 'Apple A20 Duo Bionic',
                    'RAM' => '16GB',
                    'Bộ nhớ' => '256GB / 512GB / 1TB',
                    'Camera' => 'Dual 48MP Fusion + 48MP Siêu rộng + Camera trước kép',
                    'Pin' => '4800mAh (Pin kép công nghệ cao)',
                    'HĐH' => 'iOS 20 Duo Edition',
                    'storage_options' => [
                        ['storage' => '256GB', 'price' => 42990000, 'sale_price' => 40990000, 'stock' => 15],
                        ['storage' => '512GB', 'price' => 48990000, 'sale_price' => 46990000, 'stock' => 10],
                        ['storage' => '1TB', 'price' => 54990000, 'sale_price' => 52990000, 'stock' => 5],
                    ],
                ],
            ],
            [
                'name' => 'iPhone Duo Pro',
                'category' => 'dien-thoai', 'brand' => 'apple', 'price' => 49990000, 'sale' => 47990000,
                'stock' => 18, 'featured' => false, 'warranty' => 12, 'sold' => 210,
                'short' => 'Đỉnh cao smartphone gập kép của Apple: Màn hình phụ 6.4 inch, màn hình gập 8.1 inch Ultra Retina XDR hỗ trợ Apple Pencil, chip Apple A20 Pro Duo, RAM 16GB, dung lượng đến 2TB.',
                'specs' => [
                    'Màn hình' => 'Chính: 8.1" Gập Ultra XDR 120Hz + Phụ: 6.4" OLED 120Hz ProMotion',
                    'Chip' => 'Apple A20 Pro Duo',
                    'RAM' => '16GB',
                    'Bộ nhớ' => '512GB / 1TB / 2TB',
                    'Camera' => 'Hệ thống Pro 3 camera 48MP (Chính + Siêu rộng + Tiềm vọng 5x) + Lidar Scanner',
                    'Pin' => '5300mAh (Sạc nhanh không dây MagSafe Duo 45W)',
                    'HĐH' => 'iOS 20 Duo Edition',
                    'storage_options' => [
                        ['storage' => '512GB', 'price' => 49990000, 'sale_price' => 47990000, 'stock' => 15],
                        ['storage' => '1TB', 'price' => 56990000, 'sale_price' => 54990000, 'stock' => 10],
                        ['storage' => '2TB', 'price' => 64990000, 'sale_price' => 62990000, 'stock' => 6],
                    ],
                ],
            ],
            // --- Android Phones ---
            [
                'name' => 'Samsung Galaxy S24 Ultra',
                'category' => 'dien-thoai', 'brand' => 'samsung', 'price' => 31990000, 'sale' => 29990000,
                'stock' => 18, 'featured' => false, 'warranty' => 12, 'sold' => 245,
                'short' => 'Điện thoại Galaxy S24 Ultra, Snapdragon 8 Gen 3 for Galaxy, RAM 12GB, camera 200MP, bút S-Pen, pin 5000mAh.',
                'specs' => [
                    'Màn hình' => '6.8" Dynamic AMOLED 2X 120Hz',
                    'Chip' => 'Snapdragon 8 Gen 3',
                    'RAM' => '12GB',
                    'Bộ nhớ' => '256GB / 512GB / 1TB',
                    'Camera' => '200MP + 50MP + 12MP + 10MP',
                    'Pin' => '5000mAh',
                    'HĐH' => 'Android 14 (One UI 6.1)',
                    'storage_options' => [
                        ['storage' => '256GB', 'price' => 29990000, 'sale_price' => 27990000, 'stock' => 8],
                        ['storage' => '512GB', 'price' => 31990000, 'sale_price' => 29990000, 'stock' => 6],
                        ['storage' => '1TB', 'price' => 37990000, 'sale_price' => 35990000, 'stock' => 4],
                    ],
                ],
            ],
            [
                'name' => 'Samsung Galaxy A55 5G',
                'category' => 'dien-thoai', 'brand' => 'samsung', 'price' => 9990000, 'sale' => 8990000,
                'stock' => 35, 'featured' => false, 'warranty' => 12, 'sold' => 480,
                'short' => 'Điện thoại tầm trung bán chạy nhất, Exynos 1480, RAM 8GB, màn hình 120Hz Super AMOLED, pin 5000mAh.',
                'specs' => [
                    'Màn hình' => '6.6" Super AMOLED 120Hz',
                    'Chip' => 'Exynos 1480',
                    'RAM' => '8GB',
                    'Bộ nhớ' => '128GB / 256GB',
                    'Camera' => '50MP + 12MP + 5MP',
                    'Pin' => '5000mAh',
                    'HĐH' => 'Android 14',
                    'storage_options' => [
                        ['storage' => '128GB', 'price' => 9990000, 'sale_price' => 8990000, 'stock' => 20],
                        ['storage' => '256GB', 'price' => 10990000, 'sale_price' => 9990000, 'stock' => 15],
                    ],
                ],
            ],
            [
                'name' => 'Xiaomi 14',
                'category' => 'dien-thoai', 'brand' => 'xiaomi', 'price' => 19990000, 'sale' => 18490000,
                'stock' => 14, 'featured' => false, 'warranty' => 18, 'sold' => 112,
                'short' => 'Flagship cao cấp ống kính Leica, Snapdragon 8 Gen 3, RAM 12GB, sạc nhanh 90W.',
                'specs' => [
                    'Màn hình' => '6.36" LTPO AMOLED 120Hz',
                    'Chip' => 'Snapdragon 8 Gen 3',
                    'RAM' => '12GB',
                    'Bộ nhớ' => '256GB / 512GB',
                    'Camera' => '50MP Leica',
                    'Pin' => '4610mAh',
                    'HĐH' => 'Xiaomi HyperOS',
                    'storage_options' => [
                        ['storage' => '256GB', 'price' => 19990000, 'sale_price' => 18490000, 'stock' => 9],
                        ['storage' => '512GB', 'price' => 22490000, 'sale_price' => 20990000, 'stock' => 5],
                    ],
                ],
            ],
            [
                'name' => 'OPPO Reno 12 5G',
                'category' => 'dien-thoai', 'brand' => 'oppo', 'price' => 12490000, 'sale' => 11490000,
                'stock' => 20, 'featured' => false, 'warranty' => 12, 'sold' => 176,
                'short' => 'Chuyên gia chụp ảnh chân dung AI, MediaTek Dimensity 7300-Energy, RAM 12GB, pin 5000mAh.',
                'specs' => [
                    'Màn hình' => '6.7" AMOLED 120Hz',
                    'Chip' => 'Dimensity 7300',
                    'RAM' => '12GB',
                    'Bộ nhớ' => '256GB / 512GB',
                    'Camera' => '50MP AI',
                    'Pin' => '5000mAh',
                    'HĐH' => 'ColorOS 14.1',
                    'storage_options' => [
                        ['storage' => '256GB', 'price' => 12490000, 'sale_price' => 11490000, 'stock' => 12],
                        ['storage' => '512GB', 'price' => 13990000, 'sale_price' => 12990000, 'stock' => 8],
                    ],
                ],
            ],
            // --- Extra Laptops ---
            [
                'name' => 'Dell Gaming G15 5530 i7 13650HX 32GB',
                'category' => 'laptop-gaming', 'brand' => 'dell', 'price' => 31490000, 'sale' => 29990000,
                'stock' => 7, 'featured' => false, 'warranty' => 24, 'sold' => 48,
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

        Product::whereIn('slug', [
            'iphone-15-128gb',
            'iphone-16-128gb',
            'iphone-16-pro-max-256gb',
            'samsung-galaxy-s24-ultra-12gb-512gb',
            'samsung-galaxy-a55-5g-8gb-128gb',
            'xiaomi-14-12gb-256gb',
            'oppo-reno-12-5g-12gb-256gb',
        ])->delete();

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

            if (! $product->thumbnail || str_ends_with($product->thumbnail, '.svg') || ! file_exists(public_path($product->thumbnail))) {
                app(ProductImageGenerator::class)->generate($product);
            }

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

        \Illuminate\Support\Facades\Artisan::call('catalog:restore-images');
    }
}

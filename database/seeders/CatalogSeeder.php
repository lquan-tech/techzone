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
                'name' => 'MacBook Pro 14 M4 2024',
                'category' => 'macbook', 'brand' => 'apple', 'price' => 39990000, 'sale' => null,
                'stock' => 4, 'featured' => true, 'warranty' => 12, 'sold' => 52,
                'short' => 'Chip M4, màn hình Liquid Retina XDR, dành cho đồ hoạ chuyên nghiệp.',
                'specs' => ['CPU' => 'Apple M4 10-core', 'RAM' => '16GB Unified', 'Ổ cứng' => '512GB SSD', 'Màn hình' => '14.2" Liquid Retina XDR', 'Đồ hoạ' => 'GPU 10-core', 'Pin' => '72.4Wh', 'Khối lượng' => '1.55 kg', 'HĐH' => 'macOS'],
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
        ];

        foreach ($products as $row) {
            $category = Category::where('slug', $row['category'])->first();
            $brand = Brand::where('slug', $row['brand'])->first();

            $product = Product::updateOrCreate(
                ['slug' => Str::slug($row['name'])],
                [
                    'category_id' => $category?->id,
                    'brand_id' => $brand?->id,
                    'name' => $row['name'],
                    'sku' => strtoupper($row['brand']).'-'.str_pad((string) (Product::count() + 1), 4, '0', STR_PAD_LEFT),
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

<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@techzone.test'],
            [
                'name' => 'Quản trị viên',
                'phone' => '0900000000',
                'password' => 'Admin@12345',
                'is_admin' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'khach@techzone.test'],
            [
                'name' => 'Khách hàng demo',
                'phone' => '0911111111',
                'password' => 'Khach@12345',
                'is_admin' => false,
            ]
        );

        Coupon::updateOrCreate(
            ['code' => 'WELCOME10'],
            [
                'type' => 'percent', 'value' => 10, 'min_order' => 5000000,
                'max_discount' => 500000, 'is_active' => true,
            ]
        );

        Coupon::updateOrCreate(
            ['code' => 'FREESHIP'],
            [
                'type' => 'fixed', 'value' => 200000, 'min_order' => 3000000,
                'is_active' => true,
            ]
        );

        $posts = [
            [
                'title' => 'Cách chọn laptop phù hợp cho sinh viên năm nhất',
                'excerpt' => 'Ngân sách 10-15 triệu nên ưu tiên điều gì: CPU, RAM hay màn hình?',
                'content' => '<p>Với sinh viên, ưu tiên hàng đầu là độ bền và thời lượng pin. CPU tầm trung thế hệ mới thường đủ cho Word, Excel, PowerPoint và vài tab trình duyệt.</p><p>Nên chọn RAM tối thiểu 16GB nếu học lập trình hoặc thiết kế, và ổ SSD 512GB để không phải nâng cấp sớm.</p>',
            ],
            [
                'title' => 'Bảo quản pin laptop đúng cách để dùng bền',
                'excerpt' => 'Có nên vừa sạc vừa dùng? Sạc qua đêm có hại pin không?',
                'content' => '<p>Pin Li-ion hiện đại không còn hiệu ứng nhớ, nhưng nhiệt độ cao vẫn là kẻ thù lớn nhất. Hãy giữ máy thoáng, tránh để trên chăn hay đệm khi đang tải nặng.</p><p>Nếu thường xuyên cắm sạc, bật chế độ giới hạn sạc 80% để kéo dài tuổi thọ pin.</p>',
            ],
            [
                'title' => '5 dấu hiệu bạn cần nâng cấp RAM',
                'excerpt' => 'Máy chậm khi mở nhiều tab, quạt kêu to, hay bị treo? Có thể RAM đã đầy.',
                'content' => '<p>Khi RAM đầy, hệ điều hành phải dùng ổ cứng làm bộ nhớ tạm, khiến máy chậm rõ rệt. Kiểm tra bằng Task Manager hoặc Activity Monitor.</p><p>Với laptop có RAM hàn chết, cân nhắc đổi máy thay vì nâng cấp.</p>',
            ],
        ];

        foreach ($posts as $row) {
            Post::updateOrCreate(
                ['slug' => Str::slug($row['title'])],
                [
                    'title' => $row['title'],
                    'excerpt' => $row['excerpt'],
                    'content' => $row['content'],
                    'is_published' => true,
                    'published_at' => now()->subDays(rand(1, 20)),
                ]
            );
        }
    }
}

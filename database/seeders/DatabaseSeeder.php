<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Tránh seed lặp lại mỗi lần container khởi động trên môi trường deploy.
        if (Category::query()->exists()) {
            return;
        }

        $this->call([
            CatalogSeeder::class,
            ContentSeeder::class,
        ]);
    }
}

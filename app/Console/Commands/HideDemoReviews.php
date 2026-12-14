<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Review;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class HideDemoReviews extends Command
{
    protected $signature = 'catalog:hide-demo-reviews {--apply : Ẩn các cặp đánh giá mẫu đã nhận diện}';

    protected $description = 'Rà soát đánh giá được sinh bởi hai bộ dữ liệu mẫu cũ';

    private const PAIRS = [
        [
            ['Nguyễn Minh Anh', 5, 'Máy chạy êm, đóng gói cẩn thận, giao hàng nhanh.'],
            ['Trần Quốc Huy', 4, 'Cấu hình ổn trong tầm giá, nhân viên tư vấn nhiệt tình.'],
        ],
        [
            ['Minh Quân', 5, 'Hàng chính hãng nguyên seal, cấu hình đúng mô tả, giao hàng nhanh.'],
            ['Thảo Vy', 4, 'Giá tốt, nhân viên tư vấn kỹ, đóng gói chắc chắn.'],
        ],
    ];

    public function handle(): int
    {
        $apply = $this->option('apply');
        $count = DB::transaction(function () use ($apply) {
            $candidates = Review::whereNull('user_id')->where('is_approved', true)
                ->whereColumn('created_at', 'updated_at')
                ->whereIn('name', array_column(array_merge(...self::PAIRS), 0))
                ->when($apply, fn ($q) => $q->lockForUpdate())
                ->orderBy('id')->get()->groupBy('product_id');
            $ids = [];
            foreach ($candidates as $reviews) {
                // Match both untouched guest rows byte-for-byte, even on accent-insensitive MySQL.
                if ($reviews->count() !== 2 || $reviews->first()->created_at->diffInSeconds($reviews->last()->created_at, true) > 60) {
                    continue;
                }
                $pair = $reviews->map(fn ($review) => [$review->name, $review->rating, $review->comment])->all();
                if (in_array($pair, self::PAIRS, true)) {
                    array_push($ids, ...$reviews->pluck('id'));
                }
            }
            if ($apply) {
                foreach (array_chunk($ids, 500) as $batch) {
                    Review::whereKey($batch)->update(['is_approved' => false]);
                    AuditLog::record('reviews.demo_hidden', meta: ['ids' => $batch]);
                }
            }

            return count($ids);
        });
        $this->info($apply ? "Đã ẩn {$count} đánh giá mẫu." : "Tìm thấy {$count} đánh giá mẫu. Thêm --apply để ẩn.");

        return self::SUCCESS;
    }
}

<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);

        $user = $request->user();

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'name' => [$user ? 'nullable' : 'required', 'string', 'max:100'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Vui lòng chọn số sao đánh giá (từ 1 đến 5 sao).',
            'rating.min' => 'Số sao đánh giá tối thiểu là 1 sao.',
            'rating.max' => 'Số sao đánh giá tối đa là 5 sao.',
            'name.required' => 'Vui lòng nhập họ tên của bạn.',
            'name.max' => 'Họ tên không được vượt quá 100 ký tự.',
            'comment.max' => 'Nội dung nhận xét không được vượt quá 1000 ký tự.',
        ]);

        $authorName = trim((string) ($validated['name'] ?? '')) ?: ($user?->name ?? 'Khách hàng');
        $comment = isset($validated['comment']) ? trim($validated['comment']) : null;

        $review = $user
            ? $product->reviews()->firstOrNew(['user_id' => $user->id])
            : $product->reviews()->make();
        if (! $review->exists) {
            $review->is_approved = $user !== null;
        }
        $review->fill([
            'name' => $authorName,
            'rating' => (int) $validated['rating'],
            'comment' => $comment !== '' ? $comment : null,
        ])->save();

        $message = $review->is_approved ? 'Cảm ơn bạn đã đánh giá sản phẩm!' : 'Đã nhận đánh giá. Nhận xét sẽ hiển thị sau khi được duyệt.';
        if ($request->expectsJson()) {
            $avg = round((float) $product->approvedReviews()->avg('rating'), 1);
            $count = $product->approvedReviews()->count();

            return response()->json([
                'message' => $message,
                'rating' => $avg,
                'reviews_count' => $count,
            ]);
        }

        return redirect()
            ->to(route('product.show', $product).'#danh-gia')
            ->with('status', $message);
    }
}

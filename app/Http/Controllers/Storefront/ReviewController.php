<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Review;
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

        if ($user) {
            Review::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'user_id' => $user->id,
                ],
                [
                    'name' => $authorName,
                    'rating' => (int) $validated['rating'],
                    'comment' => $comment !== '' ? $comment : null,
                    'is_approved' => true,
                ]
            );
        } else {
            Review::create([
                'product_id' => $product->id,
                'user_id' => null,
                'name' => $authorName,
                'rating' => (int) $validated['rating'],
                'comment' => $comment !== '' ? $comment : null,
                'is_approved' => true,
            ]);
        }

        if ($request->expectsJson()) {
            $avg = round((float) $product->approvedReviews()->avg('rating'), 1);
            $count = $product->approvedReviews()->count();

            return response()->json([
                'message' => 'Cảm ơn bạn đã đánh giá sản phẩm!',
                'rating' => $avg,
                'reviews_count' => $count,
            ]);
        }

        return redirect()
            ->to(route('product.show', $product).'#danh-gia')
            ->with('status', 'Cảm ơn bạn đã đánh giá sản phẩm!');
    }
}

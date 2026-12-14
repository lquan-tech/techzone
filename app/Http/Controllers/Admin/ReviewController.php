<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $query = Review::query()
            ->with(['product', 'user'])
            ->when($request->boolean('hidden'), fn ($q) => $q->where('is_approved', false))
            ->latest();

        if ($rating = $request->query('rating')) {
            if (is_numeric($rating)) {
                $query->where('rating', (int) $rating);
            }
        }

        $reviews = $query->paginate(20)->withQueryString();

        return view('admin.reviews.index', compact('reviews'));
    }

    public function toggle(Review $review)
    {
        $review->update([
            'is_approved' => ! $review->is_approved,
        ]);

        return back()->with('status', $review->is_approved ? 'Đã hiển thị đánh giá.' : 'Đã ẩn đánh giá.');
    }

    public function destroy(Review $review)
    {
        $review->delete();

        return back()->with('status', 'Đã xoá đánh giá.');
    }
}

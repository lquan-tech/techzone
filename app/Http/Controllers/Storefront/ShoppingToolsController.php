<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Warranty;
use App\Services\LaptopAdvisor;
use App\Services\ProductFilterService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ShoppingToolsController extends Controller
{
    private const NEEDS = [
        'van-phong' => 'Học tập, văn phòng',
        'gaming' => 'Chơi game',
        'do-hoa' => 'Thiết kế, đồ hoạ',
        'all' => 'Mọi nhu cầu',
    ];

    private function selections(Request $request)
    {
        $chosen = $request->session()->get('comparison', []);
        $products = Product::active()->with('brand')->whereKey(array_keys($chosen))->get()->keyBy('id');

        return collect($chosen)->map(function ($variant, $id) use ($products) {
            $product = $products->get($id);
            if (! $product) {
                return null;
            }
            $offer = $product->getStorageOption($variant) ?? $product->defaultStorageOption() ?? $product->offer(null);

            return compact('product', 'offer');
        })->filter();
    }

    public function compare(Request $request)
    {
        $items = $this->selections($request);
        $request->session()->put('comparison', $items->map(fn ($entry) => $entry['offer']['storage'])->all());
        $labels = $items->flatMap(fn ($entry) => collect($entry['product']->specs)->filter(fn ($v) => is_scalar($v))->keys())
            ->unique()->values();

        $lowest = $items->min('offer.final_price');

        return view('compare', compact('items', 'labels', 'lowest'));
    }

    public function add(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);
        $variant = $request->validate(['variant' => 'nullable|string|max:50'])['variant'] ?? null;
        $offer = $product->offer($variant ?? ($product->defaultStorageOption()['storage'] ?? null));
        $chosen = $this->selections($request)->map(fn ($entry) => $entry['offer']['storage']);
        if ($chosen->count() >= 3 && ! $chosen->has($product->id)) {
            return redirect()->route('compare')->with('error', 'Đã chọn 3 sản phẩm. Bỏ một mẫu trước khi thêm máy mới.');
        }
        $chosen->put($product->id, $offer['storage']);
        $request->session()->put('comparison', $chosen->all());

        return $chosen->count() >= 2 ? redirect()->route('compare') : back()->with('status', 'Đã chọn 1 máy. Chọn thêm một sản phẩm để so sánh.');
    }

    public function remove(Request $request, int $id)
    {
        $request->session()->forget('comparison.'.$id);

        return redirect()->route('compare');
    }

    public function advisor(Request $request, ProductFilterService $filters, LaptopAdvisor $advisor)
    {
        $data = $request->validate([
            'need' => ['sometimes', Rule::in(array_keys(self::NEEDS))],
            'budget' => 'sometimes|integer|between:1,200',
            'priority' => ['sometimes', Rule::in(array_keys(LaptopAdvisor::PRIORITIES))],
        ]);
        $need = $data['need'] ?? 'van-phong';
        $budget = (int) ($data['budget'] ?? 20);
        $priority = $data['priority'] ?? 'price';
        $priorities = LaptopAdvisor::PRIORITIES;
        $category = Category::active()->where('slug', 'laptop')->first();
        $criteria = ['price_max' => $budget * 1000000];
        if ($need !== 'all') {
            $criteria['demand'] = [$need];
        }
        $query = Product::active()->with(['category', 'brand'])->withRatingStats()
            ->whereIn('category_id', $category?->descendantIds() ?? [])->where('stock', '>', 0);
        $eligible = $filters->filter($query, new Request($criteria))->get()
            ->filter(fn ($p) => $p->canRecommend($criteria['price_max']));
        $products = $advisor->shortlist($eligible, $priority);
        $lowest = $products->min(fn ($p) => $p->startingPrice());
        $notes = $products->mapWithKeys(fn ($p) => [$p->id => $advisor->summary($p, $lowest)]);
        $needs = self::NEEDS;

        return view('advisor', compact('budget', 'need', 'needs', 'products', 'criteria', 'priority', 'priorities', 'notes'));
    }

    public function comparePicks(Request $request)
    {
        $ids = $request->validate(['products' => 'required|array|min:2|max:3', 'products.*' => 'integer|distinct'])['products'];
        $products = Product::active()->whereKey($ids)->get()->keyBy('id');
        $chosen = [];
        foreach ($ids as $id) {
            $product = $products->get($id);
            if (! $product?->canRecommend(null)) {
                return back()->with('error', 'Một mẫu đã hết hàng hoặc ngừng bán. Vui lòng xem lại gợi ý.');
            }
            $chosen[$id] = $product->defaultStorageOption()['storage'] ?? null;
        }
        $request->session()->put('comparison', $chosen);

        return redirect()->route('compare');
    }

    public function warranty(Request $request)
    {
        $checked = $request->isMethod('post');
        $warranty = null;
        if ($checked) {
            $data = $request->validate(['serial' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{5,64}$/']]);
            $warranty = Warranty::with('item')->where('serial', strtoupper($data['serial']))->first();
        }

        return response()->view('warranty', compact('checked', 'warranty'))->header('Cache-Control', 'private, no-store');
    }
}

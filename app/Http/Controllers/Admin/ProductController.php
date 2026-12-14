<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::query()
            ->search($request->string('q')->limit(150, '')->toString())
            ->when($request->boolean('low'), fn ($q) => $q->lowStock())
            ->with(['brand', 'category'])
            ->withCount('images')
            ->withRatingStats()
            ->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('admin.products.index', compact('products'));
    }

    public function edit(?Product $product = null)
    {
        $product ??= new Product(['is_active' => true, 'stock' => 0, 'warranty_months' => 12]);
        $brands = Brand::orderBy('name')->get();
        $categories = Category::orderBy('name')->get();
        $version = $this->version($product);

        return view('admin.products.edit', compact('product', 'brands', 'categories', 'version'));
    }

    private function version(Product $product): string
    {
        // A sale may change quantity in the very same second the form was opened.
        return hash('sha256', serialize($product->getRawOriginal()));
    }

    public function save(Request $request, ?Product $product = null)
    {
        $variants = collect($request->input('variants', []))->filter(fn ($row) => is_array($row) && array_filter($row, 'filled'))->values();
        $request->merge([
            'variants' => $variants->all(),
            'slug' => Str::slug($request->input('slug') ?: $request->string('name')),
        ]);
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'slug' => ['required', 'string', 'max:180', Rule::unique('products')->ignore($product?->id)],
            'sku' => ['required', 'string', 'max:80', Rule::unique('products')->ignore($product?->id)],
            'category_id' => 'required|integer|exists:categories,id',
            'brand_id' => 'nullable|integer|exists:brands,id',
            'short_description' => 'nullable|string|max:1000',
            'description' => 'nullable|string|max:50000',
            'price' => 'required|integer|between:1,9999999999',
            'sale_price' => 'nullable|integer|min:1|lt:price',
            'stock' => 'required|integer|between:0,1000000',
            'warranty_months' => 'required|integer|between:0,240',
            'variants' => 'array|max:24',
            'variants.*.storage' => ['required', 'string', 'regex:/^[1-9][0-9]{0,4}(GB|TB)$/i', 'distinct:ignore_case'],
            'variants.*.price' => 'required|integer|between:1,9999999999',
            'variants.*.sale_price' => 'nullable|integer|min:1|lt:variants.*.price',
            'variants.*.stock' => 'required|integer|between:0,1000000',
            'attributes' => 'nullable|string|max:20000',
            'version' => $product ? 'required|string|size:64' : 'nullable',
        ]);
        $saved = DB::transaction(function () use ($product, $request, $data) {
            $entry = $product ? Product::lockForUpdate()->findOrFail($product->id) : new Product;
            if ($entry->exists && ! hash_equals($this->version($entry), $data['version'])) {
                throw ValidationException::withMessages(['version' => 'Tồn kho hoặc dữ liệu đã đổi. Tải lại trang trước khi lưu.']);
            }
            $options = collect($data['variants'])->map(fn ($row) => [
                'storage' => strtoupper($row['storage']), 'stock' => (int) $row['stock'], 'price' => (int) $row['price'],
                'sale_price' => filled($row['sale_price'] ?? null) ? (int) $row['sale_price'] : null,
            ]);
            // Both inventory limits are independent. Some imported units have no assigned capacity yet.
            if ($entry->exists) {
                $open = OrderItem::where('product_id', $entry->id)
                    ->whereHas('order', fn ($q) => $q->whereIn('status', Order::OPEN_STATUSES))
                    ->pluck('variant');
                foreach ($open as $variant) {
                    if ($variant === null ? $options->isNotEmpty() : ! $options->contains('storage', $variant)) {
                        throw ValidationException::withMessages(['variants' => 'Không thể đổi phiên bản của đơn đang xử lý.']);
                    }
                }
            }
            $specs = collect($entry->specs)->except('storage_options')
                ->filter(fn ($v) => ! $request->has('attributes') || is_array($v))->all();
            foreach (preg_split('/\R/u', (string) ($data['attributes'] ?? '')) as $line) {
                if (blank($line)) {
                    continue;
                }
                [$key, $value] = array_map('trim', array_pad(explode(':', $line, 2), 2, ''));
                if ($key === '' || $key === 'storage_options' || $value === '') {
                    throw ValidationException::withMessages(['attributes' => 'Mỗi dòng thông số cần có dạng Tên: Giá trị.']);
                }
                $specs[$key] = $value;
            }
            if ($options->isNotEmpty()) {
                $specs['storage_options'] = $options->all();
                $specs['Bộ nhớ'] = $options->pluck('storage')->implode(' / ');
            }
            // Preserve existing rich content unless the editor changed the plain-text description.
            if ($request->has('description') && $entry->plainDescription() !== str_replace("\r\n", "\n", (string) $data['description'])) {
                $entry->description = nl2br(e($data['description'] ?? ''));
            }
            unset($data['attributes'], $data['variants'], $data['version'], $data['description']);
            $entry->fill($data);
            $entry->specs = $specs;
            $entry->is_active = $request->boolean('is_active');
            $entry->is_featured = $request->boolean('is_featured');
            $entry->save();
            AuditLog::record($product ? 'product.updated' : 'product.created', $entry, ['stock' => $entry->stock]);

            return $entry;
        });

        return redirect()->route('admin.products.edit', $saved)->with('status', 'Đã lưu sản phẩm.');
    }

    public function destroy(Product $product)
    {
        DB::transaction(function () use ($product) {
            $product = Product::lockForUpdate()->findOrFail($product->id);
            if (OrderItem::where('product_id', $product->id)->exists() || CartItem::where('product_id', $product->id)->exists()
                || $product->reviews()->exists()) {
                throw ValidationException::withMessages(['product' => 'Đã có đơn, giỏ hàng hoặc đánh giá. Hãy tắt hiển thị để giữ lịch sử.']);
            }
            AuditLog::record('product.deleted', $product, ['sku' => $product->sku]);
            $product->delete();
        });

        return redirect()->route('admin.products.index')->with('status', 'Đã xoá sản phẩm.');
    }
}

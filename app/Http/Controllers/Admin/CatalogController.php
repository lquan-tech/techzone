<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CatalogController extends Controller
{
    private const TYPES = ['categories' => Category::class, 'brands' => Brand::class, 'coupons' => Coupon::class];

    public function index()
    {
        return view('admin.catalog', [
            'categories' => Category::orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
            'coupons' => Coupon::orderBy('code')->get(),
        ]);
    }

    public function save(Request $request, string $type, ?int $id = null)
    {
        $class = self::TYPES[$type] ?? abort(404);
        DB::transaction(function () use ($class, $id, $type, $request) {
            $item = $id ? $class::lockForUpdate()->findOrFail($id) : new $class;
            if ($type === 'coupons') {
                $request->merge(['code' => $item->code ?? strtoupper($request->string('code')->toString())]);
                $data = $request->validate([
                    'code' => ['required', 'alpha_dash:ascii', 'max:50', Rule::unique('coupons')->ignore($id)],
                    'type' => 'required|in:fixed,percent',
                    'value' => 'required|integer|min:1|max:'.($request->type === 'percent' ? 100 : 9999999999),
                    'min_order' => 'required|integer|between:0,9999999999',
                    'max_discount' => 'nullable|integer|between:1,9999999999',
                    'usage_limit' => 'nullable|integer|between:1,1000000',
                    'starts_at' => 'nullable|date_format:Y-m-d\TH:i',
                    'ends_at' => 'nullable|date_format:Y-m-d\TH:i'.($request->filled('starts_at') ? '|after:starts_at' : ''),
                ]);
                foreach (['starts_at', 'ends_at'] as $field) {
                    $data[$field] = $request->date($field, null, 'Asia/Ho_Chi_Minh')?->timezone(config('app.timezone'));
                }
            } else {
                $request->merge(['slug' => $item->slug ?? Str::slug($request->string('name'))]);
                $data = $request->validate([
                    'name' => 'required|string|max:120',
                    'slug' => ['required', 'max:150', Rule::unique($type)->ignore($id)],
                ]);
                if ($type === 'categories') {
                    $data += $request->validate(['parent_id' => 'nullable|integer|exists:categories,id']);
                    if (! empty($data['parent_id'])) {
                        $parent = Category::lockForUpdate()->findOrFail($data['parent_id']);
                        if ($parent->parent_id || $parent->is($item) || ($id && $item->children()->exists())) {
                            throw ValidationException::withMessages(['parent_id' => 'Chỉ hỗ trợ hai cấp danh mục và không thể tự làm danh mục cha.']);
                        }
                    }
                }
            }
            $item->fill($data);
            $item->is_active = $request->boolean('is_active');
            $item->save();
            AuditLog::record($type.'.saved', $item);
        }, 3);

        return back()->with('status', 'Đã lưu thay đổi.');
    }

    public function destroy(string $type, int $id)
    {
        $class = self::TYPES[$type] ?? abort(404);
        DB::transaction(function () use ($class, $type, $id) {
            $item = $class::lockForUpdate()->findOrFail($id);
            $inUse = match ($type) {
                'categories' => $item->children()->exists() || $item->products()->exists(),
                'brands' => $item->products()->exists(),
                'coupons' => Order::where('coupon_code', $item->code)->exists(),
            };
            if ($inUse) {
                throw ValidationException::withMessages(['catalog' => 'Mục này đang được sử dụng. Hãy tắt hoạt động thay vì xoá.']);
            }
            AuditLog::record($type.'.deleted', $item);
            $item->delete();
        });

        return back()->with('status', 'Đã xoá.');
    }
}

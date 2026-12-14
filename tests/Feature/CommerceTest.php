<?php

namespace Tests\Feature;

use App\Mail\OrderUpdate;
use App\Models\AuditLog;
use App\Models\BankTransfer;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\Catalog\ExternalCatalogSyncService;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class CommerceTest extends TestCase
{
    use RefreshDatabase;

    private Product $phone;

    private User $admin;

    private array $customer = [
        'customer_name' => 'Khách thử', 'phone' => '0912345678', 'province' => 'Hà Nội',
        'address' => '01 Test', 'payment_method' => 'bank', 'email' => 'buyer@example.test',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->withCredentials()->withCookie(session()->getName(), Str::random(40));
        $this->admin = User::factory()->create(['is_admin' => true]);
        $category = Category::create(['name' => 'Điện thoại', 'slug' => 'dien-thoai']);
        $this->phone = Product::create([
            'name' => 'iPhone 16 Pro Max', 'sku' => 'IP16', 'slug' => 'iphone-16-pro-max',
            'category_id' => $category->id, 'price' => 32990000, 'stock' => 4, 'is_active' => true,
            'specs' => ['storage_options' => [
                ['storage' => '256GB', 'price' => 32990000, 'stock' => 3],
                ['storage' => '512GB', 'price' => 40000000, 'sale_price' => 38690000, 'stock' => 2],
            ]],
        ])->refresh();
    }

    private function order(string $method = 'bank', array $extra = []): Order
    {
        $this->post(route('cart.add', $this->phone), ['variant' => '512GB', 'buy_now' => 1])
            ->assertRedirectToRoute('checkout.index');
        $this->post(route('checkout.store'), ['payment_method' => $method] + $extra + $this->customer)
            ->assertSessionHasNoErrors()->assertRedirect();

        return Order::latest('id')->firstOrFail();
    }

    public function test_capacity_in_search_price_and_suggestions_targets_same_offer(): void
    {
        $this->get('/tim-kiem?q=iphone+16+pro+max+512gb&price_min=38000000')
            ->assertOk()->assertSee('name="variant" value="512GB"', false)->assertSee('38.690.000₫');
        $this->get('/danh-muc/dien-thoai?storage[]=512gb&price_max=35000000')
            ->assertOk()->assertDontSee('data-card="iphone-16-pro-max"', false);
        $this->getJson('/api/search/suggestions?q=iphone+16+pro+max+512gb')
            ->assertJsonPath('suggestions.0.price', '38.690.000₫')
            ->assertJsonPath('suggestions.0.url', route('product.show', [$this->phone, 'variant' => '512GB']));
        $this->get(route('product.show', [$this->phone, 'variant' => '512GB']))
            ->assertSeeText('Còn 2 sản phẩm')->assertSee('max="2"', false);
    }

    public function test_storage_links_use_the_selected_offer_and_ignore_memory_upgrade_limits(): void
    {
        $this->get('/tim-kiem?q=iphone+16+pro+max&storage[]=512GB')->assertOk()
            ->assertSee('name="variant" value="512GB"', false)->assertDontSee('name="variant" value="256GB"', false);
        $this->getJson('/api/search/suggestions?q=iphone&storage=512+GB')
            ->assertJsonPath('suggestions.0.price', '38.690.000₫');
        $this->get('/danh-muc/dien-thoai?storage[]=4tb')->assertOk()->assertDontSee('data-card=', false);

        $workstation = Product::create(['name' => 'Máy 128GB RAM', 'slug' => 'workstation', 'stock' => 1, 'price' => 40000000,
            'specs' => ['RAM' => '128GB', 'Ổ cứng' => '512 GB NVMe']]);
        $this->get('/tim-kiem?storage[]=128gb')->assertOk()->assertDontSee('data-card="workstation"', false);
        $this->get('/tim-kiem?storage[]=512gb')->assertOk()->assertSee('data-card="workstation"', false);
        DB::table('products')->where('id', $workstation->id)->update(['specs' => '{"Bộ nhớ":"1TB"}']);
        $this->get('/tim-kiem?storage[]=1tb')->assertOk()->assertSee('data-card="workstation"', false);
        $this->get('/tim-kiem?storage[]=512gb')->assertOk()->assertDontSee('data-card="workstation"', false);
    }

    public function test_category_totals_and_combined_filters_use_the_same_active_inventory(): void
    {
        $laptop = Category::create(['slug' => 'laptop', 'name' => 'Laptop']);
        $office = Category::create(['slug' => 'laptop-van-phong', 'name' => 'Văn phòng', 'parent_id' => $laptop->id]);
        $mac = Category::create(['slug' => 'macbook', 'name' => 'MacBook']);
        foreach ([[$office, 18], [$office, 12], [$office, 25], [$mac, 16], [$mac, 10]] as $i => [$category, $price]) {
            Product::create(['name' => 'Máy '.$i, 'slug' => 'may-'.$i, 'category_id' => $category->id,
                'price' => $price * 1000000, 'stock' => 1, 'is_active' => $i !== 4,
                'specs' => ['RAM' => $i === 1 ? '8GB' : '16GB'],
            ]);
        }
        $home = $this->get('/')->assertOk();
        $this->assertSame(5, $home->viewData('productTotal'));
        $totals = $home->viewData('categories')->pluck('products_count', 'slug');
        foreach (['laptop' => 4, 'macbook' => 1] as $slug => $total) {
            $this->assertSame($total, $totals[$slug]);
            $this->assertSame($total, $this->get('/danh-muc/'.$slug)->assertOk()->viewData('products')->total());
        }
        $this->get('/danh-muc/laptop?price=10000000-20000000&ram_size[]=16gb&sort=price_asc')
            ->assertOk()->assertSeeTextInOrder(['Máy 3', 'Máy 0'])->assertDontSeeText('Máy 1')
            ->assertDontSeeText('Máy 2')->assertDontSeeText('Máy 4');
    }

    public function test_legacy_catalog_displays_current_warranty_without_the_old_financing_promise(): void
    {
        $original = '<p>Giao cả tuần.</p><p>Sản phẩm chính hãng, bảo hành 12 tháng, hỗ trợ trả góp 0% và giao hàng toàn quốc.</p>';
        $this->phone->update(['description' => $original, 'warranty_months' => 24]);
        $this->get(route('product.show', $this->phone))->assertOk()->assertSeeText('Giao cả tuần.')
            ->assertSeeText('Bảo hành 24 tháng')->assertDontSeeText('trả góp 0%')->assertDontSeeText('bảo hành 12 tháng');
        $this->assertSame($original, $this->phone->refresh()->description);
        $this->assertSame('Giao cả tuần.', $this->phone->plainDescription());
    }

    public function test_price_slider_covers_the_catalog_and_respects_an_explicit_hundred_million_limit(): void
    {
        $pc = Product::create(['name' => 'Máy trạm', 'slug' => 'workstation', 'stock' => 2, 'price' => 449000000,
            'sale_price' => 395000000, 'specs' => ['RAM' => '32GB']]);
        $this->get('/tim-kiem?price=30000000-')->assertOk()->assertSee('data-card="workstation"', false)
            ->assertSee('id="cfgHiddenPriceMax" value=""', false);
        $filtered = $this->get('/tim-kiem?price_max=100000000')->assertOk()
            ->assertDontSee('data-card="workstation"', false)->assertSee('id="cfgHiddenPriceMax" value="100000000"', false);
        $this->assertGreaterThan($pc->price, $filtered->viewData('priceSlider')['rangeEnd']);
        $this->get('/tim-kiem?price_min=394990000&ram_size[]=32gb')->assertOk()
            ->assertSee('data-card="workstation"', false)->assertSee('id="cfgHiddenPriceMin" value="394990000"', false);
    }

    public function test_unknown_and_excess_variants_are_rejected_and_stock_changes_roll_back_entire_order(): void
    {
        $url = route('cart.add', $this->phone);
        $this->postJson($url, ['variant' => '1TB'])->assertUnprocessable();
        $this->postJson($url, ['variant' => '256GB', 'quantity' => 3])->assertOk();
        $this->postJson($url, ['variant' => '512GB', 'quantity' => 2])->assertUnprocessable();
        $this->postJson($url, ['variant' => '512GB'])->assertOk();
        $this->phone->update(['stock' => 3]);
        $this->postJson(route('checkout.store'), $this->customer)->assertUnprocessable();
        $this->assertSame(3, $this->phone->refresh()->stock);
        $this->assertSame(3, $this->phone->getStorageOption('256GB')['stock']);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 2);
    }

    public function test_login_keeps_separate_capacity_prices_and_checkout_rejects_stale_quotes(): void
    {
        $user = User::factory()->create(['password' => 'DemoPass123']);
        $cart = Cart::create(['user_id' => $user->id]);
        $cart->items()->create(['product_id' => $this->phone->id, 'variant' => '256GB', 'quantity' => 1, 'price' => 32990000]);
        $this->postJson(route('cart.add', $this->phone), ['variant' => '512GB'])->assertOk();
        $this->post(route('login'), ['email' => $user->email, 'password' => 'DemoPass123'])->assertSessionHasNoErrors();
        $this->get(route('checkout.index'))->assertOk()->assertSeeText('512GB')->assertSeeText('71.680.000₫');
        $quote = app(CheckoutService::class)->quote(app(CartService::class)->current());
        $this->postJson(route('cart.add', $this->phone), ['variant' => '256GB'])->assertOk();
        $this->postJson(route('checkout.store'), $this->customer + ['fingerprint' => $quote['fingerprint']])
            ->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_rejects_an_oversized_subtotal_without_reserving_stock(): void
    {
        $product = Product::create(['name' => 'Máy trạm', 'slug' => 'workstation', 'stock' => 120, 'price' => 100000000]);
        $this->postJson(route('cart.add', $product), ['quantity' => 100])->assertOk();
        $this->postJson(route('checkout.store'), $this->customer)->assertJsonValidationErrors('cart');
        $this->assertSame(120, $product->refresh()->stock);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_expiry_restores_stock_and_coupon_once_and_guest_access_is_session_bound(): void
    {
        $coupon = Coupon::create(['code' => 'TEST', 'type' => 'percent', 'value' => 10, 'usage_limit' => 1]);
        $order = $this->order('bank', ['coupon_code' => 'test']);
        $url = route('checkout.success', $order->code);
        $this->get($url)->assertOk();
        $this->get($url)->assertOk();
        $this->flushSession()->withCookie(session()->getName(), Str::random(40))->get($url)->assertForbidden();
        $this->assertSame(34821000, (int) $order->total);
        $this->assertSame(1, $coupon->refresh()->used_count);
        $this->assertSame(1, $this->phone->refresh()->getStorageOption('512GB')['stock']);
        $this->travel(31)->minutes();
        $this->artisan('orders:expire')->assertSuccessful();
        $this->artisan('orders:expire')->assertSuccessful();
        $this->assertSame('cancelled', $order->refresh()->status);
        $this->assertSame(0, $coupon->refresh()->used_count);
        $this->assertSame(4, $this->phone->refresh()->stock);
        $this->assertSame(2, $this->phone->getStorageOption('512GB')['stock']);
        $logs = AuditLog::where('subject_type', Order::class)->where('subject_id', $order->id)->orderBy('id')->get();
        $this->assertSame([-1, 1], $logs->pluck('meta.stock.0.delta')->all());
        $this->assertSame([1, 2], $logs->pluck('meta.stock.0.variant_after')->all());
    }

    public function test_admin_permissions_payment_gate_and_refund_state(): void
    {
        $order = $this->order();
        $url = route('admin.orders.update', $order);
        $this->actingAs(User::factory()->create())->patch($url, ['action' => 'confirmed'])->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.orders.show', $order))->assertOk()->assertSee('IP16-512GB');
        $this->patch($url, ['action' => 'confirmed'])->assertSessionHasNoErrors();
        $this->patchJson($url, ['action' => 'packing'])->assertUnprocessable();
        $this->patchJson($url, ['action' => 'shipping'])->assertUnprocessable();
        $this->patch($url, ['action' => 'paid', 'reference' => 'TST-1'])->assertSessionHasNoErrors();
        $this->patch($url, ['action' => 'packing'])->assertSessionHasNoErrors();
        $this->get(route('admin.orders.index', ['status' => 'packing']))->assertOk()->assertSeeText($order->code);
        $this->patch($url, ['action' => 'cancelled'])->assertSessionHasNoErrors();
        $this->assertSame('refund_pending', $order->refresh()->payment_status);
        $this->patchJson($url, ['action' => 'cancelled'])->assertUnprocessable();
        $this->patch($url, ['action' => 'refunded', 'reference' => 'BACK-1'])->assertSessionHasNoErrors();
        $this->assertSame('refunded', $order->refresh()->payment_status);
        $this->assertSame(4, $this->phone->refresh()->stock);
    }

    public function test_admin_product_edit_cannot_overwrite_a_sale_or_drop_an_open_variant(): void
    {
        $this->actingAs($this->admin);
        $edit = route('admin.products.edit', $this->phone);
        $update = route('admin.products.update', $this->phone);
        $data = $this->phone->only(['name', 'sku', 'category_id', 'stock', 'warranty_months']) + [
            'price' => 32990000, 'variants' => $this->phone->specs['storage_options'], 'is_active' => true,
            'version' => $this->get($edit)->assertOk()->viewData('version'),
        ];
        $this->order('cod');
        $this->putJson($update, $data)->assertJsonValidationErrors('version');
        $data['version'] = $this->get($edit)->viewData('version');
        $data['stock'] = 3;
        $data['variants'] = [$data['variants'][0]];
        $this->putJson($update, $data)->assertJsonValidationErrors('variants');
        $data['variants'] = $this->phone->refresh()->specs['storage_options'];
        $data['variants'][1]['price'] = 41000000;
        $this->put($update, $data)->assertSessionHasNoErrors();
        $this->assertSame(41000000, (int) $this->phone->refresh()->getStorageOption('512GB')['price']);
        $this->deleteJson(route('admin.products.destroy', $this->phone))->assertUnprocessable();
    }

    public function test_imported_stock_limits_can_differ_and_a_low_capacity_is_reported_separately(): void
    {
        $this->phone->update(['stock' => 25]);
        $this->actingAs($this->admin);
        $version = $this->get(route('admin.products.edit', $this->phone))->assertOk()->viewData('version');
        $this->put(route('admin.products.update', $this->phone), [
            'name' => $this->phone->name, 'sku' => $this->phone->sku, 'price' => 32990000,
            'stock' => 25, 'category_id' => $this->phone->category_id, 'warranty_months' => 12,
            'description' => 'Thông tin mới', 'is_active' => true, 'version' => $version,
            'variants' => $this->phone->specs['storage_options'],
        ])->assertSessionHasNoErrors();
        $this->assertSame('Thông tin mới', $this->phone->refresh()->plainDescription());
        $this->assertSame(25, $this->phone->stock);
        $this->assertSame(2, $this->phone->getStorageOption('512GB')['stock']);
        $this->get(route('admin.dashboard'))->assertOk()->assertSeeText('512GB: 2');
        $low = route('admin.products.index', ['low' => 1]);
        $this->get($low)->assertOk()->assertSeeText('Chung: 25')->assertSeeText('512GB: 2');
        $this->phone->update(['is_active' => false]);
        $this->get($low)->assertOk()->assertDontSeeText($this->phone->name);
    }

    public function test_signed_transfer_is_applied_once_and_only_to_matching_unexpired_order(): void
    {
        $order = $this->order();
        config(['services.sepay.secret' => 'example-secret', 'services.sepay.gateway' => 'VCB', 'services.vietqr.account_no' => '00123']);
        $incoming = [
            'gateway' => 'VCB', 'accountNumber' => '00123', 'transferAmount' => 38690000,
            'content' => 'Thanh toan don '.$order->code, 'transferType' => 'in', 'id' => 701,
        ];
        $send = function (array $override = [], int $offset = 0) use ($incoming) {
            $ts = now()->timestamp + $offset;
            $body = json_encode($override + $incoming);

            return $this->postJson(route('payments.sepay'), $override + $incoming, [
                'X-SePay-Timestamp' => (string) $ts,
                'X-SePay-Signature' => 'sha256='.hash_hmac('sha256', $ts.'.'.$body, 'example-secret'),
            ]);
        };
        $this->postJson(route('payments.sepay'), $incoming)->assertUnauthorized();
        $this->postJson(route('payments.sepay'), $incoming, [
            'X-SePay-Timestamp' => (string) now()->timestamp, 'X-SePay-Signature' => 'sha256='.str_repeat('0', 64),
        ])->assertUnauthorized();
        $send([], -301)->assertUnauthorized();
        $send(['gateway' => 'Another bank'])->assertUnprocessable();
        $send(['accountNumber' => '999'])->assertUnprocessable();
        $send(['transferType' => 'out'])->assertUnprocessable();
        $send(['id' => 702, 'transferAmount' => 10])->assertOk();
        $send(['id' => 703, 'code' => 'OTHER'])->assertOk();
        $this->assertSame('unpaid', $order->refresh()->payment_status);
        $this->getJson(route('checkout.success', $order->code))->assertJsonPath('can_pay', true);
        $send()->assertOk()->assertJson(['success' => true]);
        $send()->assertOk()->assertJson(['success' => true]);
        $this->assertSame('paid', $order->refresh()->payment_status);
        $this->assertSame('sepay:701', $order->payment_reference);
        $this->getJson(route('checkout.success', $order->code))->assertJson(['can_pay' => false, 'payment' => 'paid']);
        $this->get(route('checkout.success', $order->code))->assertDontSee('data-payment-watch', false);
        $this->assertDatabaseCount('bank_transfers', 3);
        $this->assertDatabaseHas('bank_transfers', ['reference' => 'sepay:702', 'outcome' => 'wrong_amount']);
        $this->assertDatabaseHas('bank_transfers', ['reference' => 'sepay:703', 'outcome' => 'unrecognized']);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'order.paid')->count());
        Mail::assertQueued(OrderUpdate::class, 2);
        $another = $this->order();
        $send(['content' => $another->code])->assertOk();
        $this->assertSame('unpaid', $another->refresh()->payment_status);
        $this->travel(31)->minutes();
        $send(['id' => 704, 'content' => $another->code])->assertOk();
        $this->assertSame('unpaid', $another->refresh()->payment_status);
        $this->assertSame('unavailable', BankTransfer::where('reference', 'sepay:704')->sole()->outcome);
        $this->actingAs($this->admin)->get(route('admin.orders.transfers'))->assertOk()->assertSee('sepay:704');
        $this->patchJson(route('admin.orders.resolve', BankTransfer::where('reference', 'sepay:704')->sole()), [
            'resolution' => 'Đến muộn', 'order_code' => $another->code,
        ])->assertUnprocessable();
    }

    public function test_manual_transfer_application_requires_exact_amount_and_cannot_be_reused(): void
    {
        $order = $this->order();
        $another = $this->order();
        $transfer = BankTransfer::create(['reference' => 'sepay:901', 'amount' => 38690000, 'outcome' => 'unrecognized']);
        $wrong = BankTransfer::create(['reference' => 'sepay:902', 'amount' => 100000, 'outcome' => 'wrong_amount']);
        $data = ['resolution' => 'Đã xác minh tại ngân hàng', 'order_code' => $order->code];
        $url = route('admin.orders.resolve', $transfer);
        $this->actingAs(User::factory()->create())->patchJson($url, $data)->assertForbidden();
        $this->actingAs($this->admin)->patchJson(route('admin.orders.resolve', $wrong), $data)->assertUnprocessable();
        $this->assertSame('unpaid', $order->refresh()->payment_status);
        $this->assertSame('wrong_amount', $wrong->refresh()->outcome);
        $this->patch($url, $data)->assertSessionHasNoErrors();
        $this->assertSame('sepay:901', $order->refresh()->payment_reference);
        $this->assertSame($order->id, $transfer->refresh()->order_id);
        $this->patchJson($url, ['order_code' => $another->code] + $data)->assertConflict();
        $this->patch(route('admin.orders.resolve', $wrong), ['resolution' => 'Hoàn lại khoản chuyển thiếu.'])->assertSessionHasNoErrors();
        $this->assertSame('resolved', $wrong->refresh()->outcome);
        $this->assertSame('unpaid', $another->refresh()->payment_status);
        Mail::assertQueued(OrderUpdate::class, 3);
    }

    public function test_device_metrics_exclude_admin_empty_checkouts_and_paginated_searches(): void
    {
        $this->withHeader('User-Agent', 'iPhone Mobile');
        $this->get('/tim-kiem?q=iphone+512gb')->assertOk();
        $this->get('/tim-kiem?q=nomatch123')->assertOk();
        $this->get('/tim-kiem?q=nomatch123&page=2')->assertOk();
        $this->get(route('product.show', $this->phone))->assertOk();
        $this->get(route('checkout.index'))->assertRedirectToRoute('cart.index');
        $this->postJson(route('cart.add', $this->phone), ['variant' => '1TB'])->assertUnprocessable();
        $visit = DB::table('store_visits')->sole();
        $this->assertNull($visit->cart_at);
        $this->assertNull($visit->checkout_at);
        $this->assertSame(2, (int) $visit->searches);
        $this->assertSame(1, (int) $visit->empty_searches);
        $this->post(route('cart.add', $this->phone), ['variant' => '512GB'])->assertRedirect();
        $this->get(route('checkout.index'))->assertOk();
        $this->post(route('checkout.store'), $this->customer)->assertSessionHasNoErrors();
        $order = Order::sole();
        $this->assertSame('mobile', $order->store_device);
        $this->flushSession()->withCookie(session()->getName(), Str::random(40))->withHeader('User-Agent', 'Computer');
        $this->get('/tim-kiem?q=iphone')->assertOk();
        $this->actingAs($this->admin)->get('/tim-kiem?q=nomatch123')->assertOk();
        $this->patch(route('admin.orders.update', $order), ['action' => 'paid', 'reference' => 'bank-ref'])->assertSessionHasNoErrors();
        $report = $this->get(route('admin.dashboard'))->assertOk()->assertSeeText('50,0%')->viewData('rates');
        $this->assertEquals([[1, 2], [1, 1], [1, 1], [1, 1]], array_values($report['Di động']));
        $this->assertEquals([0, 1], $report['Máy tính']['Tìm kiếm trống']);
        $this->assertDatabaseCount('store_visits', 2);
    }

    public function test_coupon_preview_is_non_consuming_and_tracks_one_session_through_to_order_email(): void
    {
        $coupon = Coupon::create(['code' => 'WELCOME', 'type' => 'fixed', 'value' => 400000]);
        $this->get(route('product.show', $this->phone))->assertOk();
        $this->postJson(route('cart.add', $this->phone), ['variant' => '512GB'])->assertOk();
        $this->get(route('checkout.index'))->assertOk();
        $this->get(route('checkout.index'))->assertOk();
        $quote = $this->postJson(route('checkout.quote'), ['coupon_code' => 'welcome'])
            ->assertOk()->assertJsonPath('total', 38290000)->json();
        $this->assertSame(0, $coupon->refresh()->used_count);
        $this->post(route('checkout.store'), $this->customer + [
            'coupon_code' => 'welcome', 'quoted_total' => $quote['total'], 'fingerprint' => $quote['fingerprint'],
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, $coupon->refresh()->used_count);
        $visit = DB::table('store_visits')->sole();
        $this->assertNotNull($visit->cart_at);
        $this->assertNotNull($visit->checkout_at);
        $this->assertNotNull($visit->ordered_at);
        Mail::assertQueued(OrderUpdate::class, 1);
        $mail = Mail::queued(OrderUpdate::class)->sole();
        $this->assertTrue($mail->hasTo('buyer@example.test'));
        $this->assertStringContainsString('38.290.000₫', $mail->render());
        $this->flushSession()->withCookie(session()->getName(), Str::random(40));
        $this->get($mail->link)->assertOk();
        $this->get($mail->link.'x')->assertForbidden();
        $this->travel(8)->days();
        $this->get($mail->link)->assertForbidden();
    }

    public function test_completed_order_enables_one_warranty_per_unit_without_exposing_buyer_details(): void
    {
        $order = $this->order('cod');
        $this->actingAs($this->admin);
        $warranty = route('admin.warranty.store', $order);
        $entry = ['item' => $order->items()->sole()->id, 'serial' => 'abc-12345'];
        $this->postJson($warranty, $entry)->assertUnprocessable();
        foreach (['confirmed', 'packing', 'shipping', 'completed'] as $action) {
            $this->patch(route('admin.orders.update', $order), compact('action'))->assertSessionHasNoErrors();
        }
        $this->get(route('admin.dashboard'))->assertOk()->assertSeeText('38.690.000₫');
        $this->get(route('admin.orders.show', $order))->assertOk()->assertSeeText('Đăng ký');
        $this->post($warranty, $entry)->assertSessionHasNoErrors();
        $this->postJson($warranty, ['serial' => 'abc-67890'] + $entry)->assertUnprocessable();
        $this->post(route('logout'));
        $this->post(route('warranty.lookup'), ['serial' => 'ABC-12345'])->assertOk()
            ->assertSeeText('Còn bảo hành')->assertSee('512GB')->assertDontSee($order->phone)->assertDontSee($order->code);
        $this->travel(13)->months();
        $this->post(route('warranty.lookup'), ['serial' => 'abc-12345'])->assertOk()->assertSeeText('Đã hết bảo hành');
    }

    public function test_compare_keeps_chosen_price_and_rejects_fourth_product(): void
    {
        $this->post(route('compare.add', $this->phone), ['variant' => '512GB'])->assertRedirect();
        foreach (range(1, 3) as $i) {
            $product = Product::create(['name' => 'Model '.$i, 'slug' => 'model-'.$i, 'price' => 2000000, 'stock' => 1]);
            $this->post(route('compare.add', $product))->assertRedirectToRoute('compare');
        }
        $this->get(route('compare'))->assertOk()->assertSeeText('38.690.000₫')
            ->assertSeeText('+36.690.000₫')
            ->assertSeeText('Model 2')->assertDontSeeText('Model 3');
        $this->delete(route('compare.remove', $this->phone->id))->assertRedirectToRoute('compare');
        $this->get(route('compare'))->assertOk()->assertDontSeeText('38.690.000₫');
    }

    public function test_guided_and_chat_recommendations_exclude_sold_out_and_over_budget_items(): void
    {
        config(['services.ai.api_key' => null]);
        Http::preventStrayRequests();
        $category = Category::create(['name' => 'Laptop', 'slug' => 'laptop']);
        Category::create(['name' => 'Gaming', 'slug' => 'laptop-gaming', 'parent_id' => $category->id]);
        foreach ([[19900000, 1], [18000000, 0], [21000000, 5]] as $i => [$price, $stock]) {
            Product::create(['name' => 'Gaming laptop '.$i, 'slug' => 'gaming-laptop-'.$i,
                'category_id' => Category::where('slug', 'laptop-gaming')->value('id'), 'price' => $price, 'stock' => $stock]);
        }
        $this->get('/chon-laptop?need=gaming&budget=20')->assertOk()
            ->assertSee('Gaming laptop 0')->assertDontSee('Gaming laptop 1')->assertDontSee('Gaming laptop 2');
        $this->postJson(route('assistant.chat'), ['message' => 'Laptop gaming dưới 20 triệu'])
            ->assertOk()->assertJsonCount(1, 'products')->assertJsonPath('products.0.name', 'Gaming laptop 0');
    }

    public function test_advisor_uses_installed_memory_battery_and_graphics_and_keeps_recommendations_in_chat(): void
    {
        config(['services.ai.api_key' => null]);
        Http::preventStrayRequests();
        $category = Category::create(['name' => 'Laptop', 'slug' => 'laptop']);
        $ids = [];
        foreach (['50 Wh', '4 cell 90 Wh', '53.8Wh', '75 Wh'] as $i => $battery) {
            $ids[] = Product::create(['name' => 'Laptop test '.$i, 'slug' => 'laptop-test-'.$i, 'category_id' => $category->id,
                'price' => 10000000 + $i * 1000000, 'stock' => 1,
                'specs' => ['Pin' => $battery, 'RAM' => '2 x 8GB DDR5 (tối đa 64GB)', 'Đồ hoạ' => $i === 2 ? 'NVIDIA RTX 4060' : 'Intel Graphics'],
            ])->id;
        }
        $battery = $this->get('/chon-laptop?need=all&priority=battery')->assertOk()->assertSeeText('16 GB RAM')->viewData('products');
        $this->assertSame([$ids[1], $ids[3], $ids[2]], $battery->pluck('id')->all());
        $this->assertSame($ids[2], $this->get('/chon-laptop?need=all&priority=performance')->viewData('products')->first()->id);
        $this->get('/danh-muc/laptop?ram_size[]=16gb')->assertSeeText('Laptop test 0');
        $this->get('/danh-muc/laptop?ram_size[]=64gb')->assertDontSeeText('Laptop test 0');
        $this->get('/danh-muc/laptop?ram_size[]=8gb')->assertDontSeeText('Laptop test 0');
        $picks = $battery->pluck('id')->all();
        $this->post(route('advisor.compare'), ['products' => $picks])->assertRedirectToRoute('compare');
        $this->get(route('compare'))->assertOk()->assertSeeTextInOrder(['Laptop test 1', 'Laptop test 3', 'Laptop test 2']);
        $this->postJson(route('assistant.chat'), ['products' => $picks, 'message' => 'Laptop dưới 20 triệu'])
            ->assertOk()->assertJsonCount(3, 'products')->assertJsonPath('products.0.name', 'Laptop test 1');
    }

    public function test_verified_purchase_badge_requires_a_completed_order_for_this_buyer_and_product(): void
    {
        $buyer = User::factory()->create();
        $this->actingAs($buyer);
        $order = $this->order('cod');
        $this->post(route('product.reviews.store', $this->phone), ['rating' => 5])->assertSessionHasNoErrors();
        $this->get(route('product.show', $this->phone))->assertDontSeeText('Đã mua hàng');
        $this->actingAs($this->admin);
        foreach (['confirmed', 'shipping', 'completed'] as $action) {
            $this->patch(route('admin.orders.update', $order), compact('action'))->assertSessionHasNoErrors();
        }
        $this->get(route('product.show', $this->phone))->assertSeeText('Đã mua hàng');
        $this->assertSame($buyer->id, $order->user_id);
        $this->get(route('checkout.success', $order->code))->assertForbidden();
        $this->actingAs($buyer)->get(route('checkout.success', $order->code))->assertOk();
        $this->get(route('account.orders'))->assertOk()->assertSeeText('512GB')->assertSeeText('38.690.000₫');
        $this->post(route('logout'));
        $this->get(route('checkout.success', $order->code))->assertRedirectToRoute('login')
            ->assertSessionHas('url.intended', route('checkout.success', $order->code));
    }

    public function test_uploaded_photo_and_operational_values_survive_snapshot_refresh(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP required');
        }
        $this->actingAs($this->admin)->post(route('admin.products.images.store', $this->phone), [
            'images' => [UploadedFile::fake()->image('demo.png', 1500, 900)],
        ])->assertSessionHasNoErrors();
        $image = $this->phone->images()->sole();
        $filename = public_path($image->path);
        try {
            $this->assertSame('image/webp', mime_content_type($filename));
            $this->assertSame(1400, getimagesize($filename)[0]);
            $this->phone->update(['warranty_months' => 18, 'is_active' => false]);
            app(ExternalCatalogSyncService::class)->upsertProduct([
                'category_slug' => 'dien-thoai', 'name' => 'Imported', 'slug' => $this->phone->slug,
                'sku' => $this->phone->sku, 'price' => 100, 'stock' => 123, 'images' => ['images/site/categories/phone.webp'],
            ]);
            $this->assertSame($image->path, $this->phone->refresh()->thumbnail);
            $this->assertFalse($this->phone->is_active);
            $this->assertSame(18, $this->phone->warranty_months);
            $this->assertSame(4, $this->phone->stock);
            $this->assertSame(32990000, (int) $this->phone->price);
            $this->assertSame(2, $this->phone->getStorageOption('512GB')['stock']);
            $this->delete(route('admin.products.images.destroy', [$this->phone, $image]))->assertRedirect();
            $this->assertFileDoesNotExist($filename);
        } finally {
            if (is_file($filename)) {
                unlink($filename);
            }
        }
    }

    public function test_admin_avif_is_decoded_to_webp_and_unreadable_data_is_rejected(): void
    {
        if (! function_exists('imageavif') || ! function_exists('imagewebp')) {
            $this->markTestSkipped('GD AVIF and WebP required');
        }
        $url = route('admin.products.images.store', $this->phone);
        $this->actingAs($this->admin)->postJson($url, [
            'images' => [UploadedFile::fake()->createWithContent('broken.avif', 'not an image')],
        ])->assertUnprocessable();
        $this->assertDatabaseCount('product_images', 0);
        ob_start();
        imageavif(imagecreatetruecolor(48, 32));
        $file = UploadedFile::fake()->createWithContent('photo.avif', ob_get_clean());
        $this->post($url, [
            'images' => [new UploadedFile($file->getRealPath(), 'photo.avif', test: true)],
        ])->assertSessionHasNoErrors();
        $filename = public_path($this->phone->images()->sole()->path);
        try {
            $this->assertSame('image/webp', mime_content_type($filename));
            $this->assertSame([48, 32], array_slice(getimagesize($filename), 0, 2));
        } finally {
            if (is_file($filename)) {
                unlink($filename);
            }
        }
    }

    public function test_admin_can_create_a_catalog_and_coupon_without_seeding_and_cannot_create_category_cycles(): void
    {
        $this->actingAs($this->admin);
        $this->post(route('admin.catalog.save', 'categories'), ['name' => 'Máy mới', 'is_active' => 1])
            ->assertSessionHasNoErrors();
        $category = Category::where('slug', 'may-moi')->sole();
        $this->postJson(route('admin.catalog.save', ['categories', $category->id]), [
            'name' => $category->name, 'parent_id' => $category->id,
        ])->assertJsonValidationErrors('parent_id');
        $this->post(route('admin.products.store'), [
            'name' => 'Laptop mẫu', 'category_id' => $category->id, 'sku' => 'L-001',
            'stock' => 1, 'price' => 10000000, 'warranty_months' => 12, 'is_active' => 1, 'attributes' => 'RAM: 16GB',
        ])->assertSessionHasNoErrors();
        $this->get('/danh-muc/may-moi?ram_size[]=16gb')->assertOk()->assertSeeText('Laptop mẫu');
        $this->deleteJson(route('admin.catalog.destroy', ['categories', $category->id]))->assertUnprocessable();
        $this->post(route('admin.catalog.save', 'coupons'), [
            'code' => 'gift', 'type' => 'percent', 'value' => 100, 'min_order' => 0, 'is_active' => 1,
            'starts_at' => '2025-01-01T12:00',
        ])->assertSessionHasNoErrors();
        $this->assertSame('12:00', Coupon::where('code', 'GIFT')->sole()->starts_at->timezone('Asia/Ho_Chi_Minh')->format('H:i'));
        $order = $this->order('bank', ['coupon_code' => 'gift']);
        $this->assertSame(0, (int) $order->total);
        $this->assertFalse($order->canPay());
        $this->assertNull($order->expires_at);
    }

    public function test_cancelling_pre_upgrade_order_only_restores_original_shared_inventory(): void
    {
        $order = Order::create($this->customer + [
            'code' => 'TTOLD123', 'subtotal' => 38690000, 'total' => 38690000,
            'status' => 'pending', 'payment_status' => 'unpaid',
        ]);
        $order->items()->create([
            'product_id' => $this->phone->id, 'variant' => '512GB', 'quantity' => 1,
            'product_name' => 'iPhone 16 Pro Max', 'price' => 38690000, 'subtotal' => 38690000,
        ]);
        $this->actingAs($this->admin)->patch(route('admin.orders.update', $order), ['action' => 'cancelled'])
            ->assertSessionHasNoErrors();
        $this->assertSame(5, $this->phone->refresh()->stock);
        $this->assertSame(2, $this->phone->getStorageOption('512GB')['stock']);
    }
}

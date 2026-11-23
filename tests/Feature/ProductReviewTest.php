<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductReviewTest extends TestCase
{
    use RefreshDatabase;

    private function createProduct(): Product
    {
        $category = Category::create([
            'name' => 'Laptop',
            'slug' => 'laptop',
            'is_active' => true,
        ]);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'MacBook Air M3 Test',
            'slug' => 'macbook-air-m3-test',
            'sku' => 'APPLE-0001',
            'price' => 25990000,
            'stock' => 10,
            'is_active' => true,
            'is_featured' => true,
        ]);
    }

    public function test_guest_can_submit_five_star_review_for_product(): void
    {
        $product = $this->createProduct();

        $response = $this->post(route('product.reviews.store', $product), [
            'rating' => 5,
            'name' => 'Lê Văn Hoàng',
            'comment' => 'Sản phẩm rất mượt, pin trâu, đáng tiền!',
        ]);

        $response->assertRedirect(route('product.show', $product).'#danh-gia');

        $this->assertDatabaseHas('reviews', [
            'product_id' => $product->id,
            'name' => 'Lê Văn Hoàng',
            'rating' => 5,
            'comment' => 'Sản phẩm rất mượt, pin trâu, đáng tiền!',
            'is_approved' => true,
        ]);

        $this->get(route('product.show', $product))
            ->assertOk()
            ->assertSee('Lê Văn Hoàng')
            ->assertSee('Sản phẩm rất mượt, pin trâu, đáng tiền!')
            ->assertSee('5.0/5');
    }

    public function test_authenticated_user_updates_their_existing_review_on_resubmit(): void
    {
        $product = $this->createProduct();
        $user = User::factory()->create(['name' => 'Trần Thị Mai']);

        $this->actingAs($user)->post(route('product.reviews.store', $product), [
            'rating' => 4,
            'comment' => 'Máy tốt.',
        ]);

        $this->actingAs($user)->post(route('product.reviews.store', $product), [
            'rating' => 5,
            'comment' => 'Sau 1 tuần dùng thấy quá tuyệt vời, nâng lên 5 sao!',
        ]);

        $this->assertSame(1, Review::where('product_id', $product->id)->count());
        $this->assertDatabaseHas('reviews', [
            'product_id' => $product->id,
            'user_id' => $user->id,
            'rating' => 5,
            'comment' => 'Sau 1 tuần dùng thấy quá tuyệt vời, nâng lên 5 sao!',
        ]);
    }

    public function test_review_validation_rejects_invalid_star_rating(): void
    {
        $product = $this->createProduct();

        $this->from(route('product.show', $product))
            ->post(route('product.reviews.store', $product), [
                'rating' => 6,
                'name' => 'Tester',
            ])
            ->assertRedirect(route('product.show', $product))
            ->assertSessionHasErrors('rating');

        $this->assertSame(0, Review::count());
    }

    public function test_product_card_displays_average_rating_and_review_count(): void
    {
        $product = $this->createProduct();

        Review::create([
            'product_id' => $product->id,
            'name' => 'User 1',
            'rating' => 5,
            'is_approved' => true,
        ]);
        Review::create([
            'product_id' => $product->id,
            'name' => 'User 2',
            'rating' => 4,
            'is_approved' => true,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('4.5')
            ->assertSee('(2)');
    }

    public function test_admin_can_toggle_and_delete_reviews(): void
    {
        $product = $this->createProduct();
        $admin = User::factory()->create(['is_admin' => true]);

        $review = Review::create([
            'product_id' => $product->id,
            'name' => 'Khách hàng',
            'rating' => 3,
            'comment' => 'Tạm ổn',
            'is_approved' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee('Khách hàng');

        $this->actingAs($admin)
            ->patch(route('admin.reviews.toggle', $review))
            ->assertRedirect();

        $this->assertFalse($review->fresh()->is_approved);

        $this->actingAs($admin)
            ->delete(route('admin.reviews.destroy', $review))
            ->assertRedirect();

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }
}

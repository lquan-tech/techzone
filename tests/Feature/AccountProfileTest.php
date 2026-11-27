<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_accessing_profile(): void
    {
        $response = $this->get(route('account.profile'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_profile_page(): void
    {
        $user = User::factory()->create([
            'name' => 'Nguyễn Văn A',
            'email' => 'nguyenvana@example.com',
            'phone' => '0912345678',
        ]);

        $response = $this->actingAs($user)->get(route('account.profile'));

        $response->assertOk()
            ->assertSee('Nguyễn Văn A')
            ->assertSee('nguyenvana@example.com')
            ->assertSee('0912345678')
            ->assertSee('Hồ sơ cá nhân');
    }

    public function test_user_can_update_profile_information(): void
    {
        $user = User::factory()->create([
            'name' => 'Tên Cũ',
            'phone' => '0900000000',
        ]);

        $response = $this->actingAs($user)->put(route('account.profile.update'), [
            'name' => 'Tên Mới',
            'phone' => '0988888888',
        ]);

        $response->assertRedirect()
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertSame('Tên Mới', $user->name);
        $this->assertSame('0988888888', $user->phone);
    }

    public function test_user_can_change_their_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPassword123'),
        ]);

        $response = $this->actingAs($user)->put(route('account.password.update'), [
            'current_password' => 'OldPassword123',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ]);

        $response->assertRedirect()
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('NewPassword123', $user->password));
    }

    public function test_profile_wraps_recent_orders_table_in_responsive_container(): void
    {
        $user = User::factory()->create();

        Order::create([
            'code' => 'TZ-TEST-001',
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'phone' => '0912345678',
            'email' => $user->email,
            'province' => 'Hà Nội',
            'address' => '123 Cầu Giấy',
            'subtotal' => 25000000,
            'discount' => 0,
            'shipping_fee' => 0,
            'total' => 25000000,
            'status' => 'pending',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
        ]);

        $response = $this->actingAs($user)->get(route('account.profile'));

        $response->assertOk()
            ->assertSee('TZ-TEST-001')
            ->assertSee('<div class="table-responsive">', false);
    }
}

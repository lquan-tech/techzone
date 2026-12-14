<?php

use App\Models\Order;
use App\Models\User;
use App\Services\OrderWorkflow;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('shop:create-admin', function () {
    $data = [
        'name' => $this->ask('Họ tên quản trị viên'),
        'email' => $this->ask('Email'),
        'password' => $this->secret('Mật khẩu (ít nhất 12 ký tự, có chữ và số)'),
        'password_confirmation' => $this->secret('Nhập lại mật khẩu'),
    ];
    $validator = Validator::make($data, [
        'name' => 'required|string|max:120',
        'email' => 'required|email|max:150|unique:users,email',
        'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
    ]);
    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return 1;
    }
    User::create($validator->validated() + ['is_admin' => true]);
    $this->info('Đã tạo quản trị viên.');

    return 0;
})->purpose('Tạo tài khoản quản trị cho cửa hàng mới');

Artisan::command('orders:expire', function (OrderWorkflow $workflow) {
    Order::where('payment_method', 'bank')->where('payment_status', 'unpaid')
        ->whereIn('status', Order::BEFORE_SHIPPING)->where('expires_at', '<=', now())
        ->eachById(function (Order $order) use ($workflow) {
            try {
                $workflow->apply($order, 'expired');
            } catch (Throwable $e) {
                report($e);
                $this->error("Không thể hoàn kho cho {$order->code}.");
            }
        });
})->purpose('Hoàn kho đơn chuyển khoản hết hạn');

Schedule::command('orders:expire')->everyMinute()->withoutOverlapping(5);
Schedule::call(fn () => DB::table('store_visits')->where('created_at', '<', now()->subDays(90))->delete())
    ->daily()->name('visits:prune');

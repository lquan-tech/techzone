<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankTransfer extends Model
{
    protected $fillable = ['reference', 'order_id', 'order_code', 'amount', 'outcome', 'resolution'];

    public const RESULTS = [
        'matched' => 'Đã khớp',
        'unrecognized' => 'Không rõ mã đơn',
        'wrong_amount' => 'Lệch số tiền',
        'unavailable' => 'Đơn không còn chờ thu',
        'resolved' => 'Đã đối soát tay',
    ];
}

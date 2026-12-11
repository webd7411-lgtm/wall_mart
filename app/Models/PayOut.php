<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToBranch;

class PayOut extends Model
{
    use HasFactory, BelongsToBranch;

    protected $table = 'pay_outs';

    protected $fillable = [
        'branch_id',
        'payout_no',
        'payout_date',
        'category',
        'paid_to',
        'payment_method',
        'amount',
        'description',
        'created_by',
    ];

    protected $casts = [
        'payout_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

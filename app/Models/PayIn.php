<?php

namespace App\Models;

use App\Traits\BelongsToBranch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayIn extends Model
{
    use HasFactory, BelongsToBranch;

    protected $table = 'pay_ins';

    protected $fillable = [
        'branch_id',
        'receipt_no',
        'receipt_date',
        'category',
        'received_from',
        'customer_id',
        'account_id',
        'payment_method',
        'amount',
        'description',
        'created_by',
    ];

    protected $casts = [
        'receipt_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopTransfer extends Model
{
    protected $guarded = [];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function toProduct()
    {
        return $this->belongsTo(Product::class, 'to_product_id');
    }

    public function fromBranch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function toBranch()
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }
}

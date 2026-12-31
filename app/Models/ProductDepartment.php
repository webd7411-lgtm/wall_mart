<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductDepartment extends Model
{
    use HasFactory, \App\Traits\BelongsToBranch;

    protected $fillable = [
        'branch_id',
        'name',
        'description',
        'printer_name',
        'image',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'branch_id' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function products()
    {
        return $this->hasMany(Product::class, 'department_id');
    }
}

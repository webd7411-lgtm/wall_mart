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
        'image',
        'is_active',
    ];

    protected $casts = [
        'branch_id' => 'integer',
        'is_active' => 'boolean',
    ];

    public function products()
    {
        return $this->hasMany(Product::class, 'department_id');
    }
}

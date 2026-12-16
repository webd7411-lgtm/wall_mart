<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Waiter extends Model
{
    protected $guarded = [];

    protected $casts = [
        'commission_rate' => 'float',
        'is_active' => 'boolean',
    ];
}

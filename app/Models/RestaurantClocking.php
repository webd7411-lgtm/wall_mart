<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RestaurantClocking extends Model
{
    protected $guarded = [];

    protected $casts = [
        'date' => 'date',
        'clock_in' => 'datetime',
        'clock_out' => 'datetime',
    ];

    public function shift()
    {
        return $this->belongsTo(RestaurantShift::class, 'shift_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

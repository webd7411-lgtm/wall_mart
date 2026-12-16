<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'short_name',
        'base_unit_id',
        'conversion_factor',
    ];

    protected $casts = [
        'base_unit_id' => 'integer',
        'conversion_factor' => 'float',
    ];

    public function baseUnit()
    {
        return $this->belongsTo(self::class, 'base_unit_id');
    }

    public function subUnits()
    {
        return $this->hasMany(self::class, 'base_unit_id');
    }
}

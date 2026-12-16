<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted()
    {
        static::addGlobalScope('exclude_mart', function ($query) {
            $query->where(function ($q) {
                $q->whereNull('branches.type')
                    ->orWhereRaw("LOWER(TRIM(branches.type)) != 'mart'");
            });
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

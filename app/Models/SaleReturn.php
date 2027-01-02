<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SaleReturn extends Model
{
    use HasFactory, \App\Traits\BelongsToBranch;

    protected $table = 'sale_returns';

    public $preserveSyncState = false;

    protected $fillable = [
        'uuid',
        'is_synced',
        'sync_hash',
        'sale_id',
        'return_invoice',
        'customer_id',
        'warehouse_id',
        'branch_id',
        'return_date',
        'bill_amount',
        'item_discount',
        'extra_discount',
        'net_amount',
        'paid',
        'balance',
        'remarks',
        'status',
    ];

    protected $casts = [
        'return_date' => 'date',
        'bill_amount' => 'decimal:2',
        'item_discount' => 'decimal:2',
        'extra_discount' => 'decimal:2',
        'net_amount' => 'decimal:2',
        'paid' => 'decimal:2',
        'balance' => 'decimal:2',
    ];

    // Relationships
    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items()
    {
        return $this->hasMany(SaleReturnItem::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) \Illuminate\Support\Str::uuid();
            }
            if (!isset($model->is_synced)) {
                $model->is_synced = 0;
            }
        });

        static::updating(function ($model) {
            if ($model->preserveSyncState) {
                return;
            }
            if (!array_key_exists('is_synced', $model->getAttributes())) {
                return;
            }
            if ($model->isDirty('is_synced') && (int) $model->is_synced === 1) {
                return;
            }
            $dirty = array_diff(array_keys($model->getDirty()), ['is_synced', 'updated_at', 'created_at']);
            if (!empty($dirty) && !array_key_exists('is_synced', $model->getDirty())) {
                $model->is_synced = 0;
            }
        });
    }
}

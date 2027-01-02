<?php

// app/Models/Sale.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    use \App\Traits\BelongsToBranch;

    public $preserveSyncState = false;

    protected $fillable = [
        'uuid', 'is_synced', 'sync_hash',
        'customer_id', 'user_id', 'walkin_name', 'reference', 'manual_invoice', 'total_amount_Words', 'total_bill_amount',
        'total_extradiscount', 'total_net', 'cash', 'card', 'change',
        'total_items', 'discount_type', 'sale_status', 'invoice_no', 'is_booking', 'branch_id',
        'credit_days', 'due_date',
        'order_type', 'table_no', 'token_no', 'order_status', 'order_notes', 'rider_name', 'rider_phone', 'kot_printed_at',
        'rider_id', 'delivery_address', 'delivery_charges', 'delivery_status', 'dispatched_at', 'delivered_at', 'rider_cash_settled',
        'ecommerce_order_id',
        'waiter_id', 'waiter_name', 'waiter_commission', 'service_charge', 'is_complementary', 'order_deal_id', 'deal_discount'
    ];

    public function rider()
    {
        return $this->belongsTo(Rider::class, 'rider_id');
    }

    public function ecommerceOrder()
    {
        return $this->belongsTo(EcommerceOrder::class, 'ecommerce_order_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function customer_relation()
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id');
    }

    public function product_relation()
    {
        return $this->belongsTo(Product::class, 'product', 'id');
    }

    public static function generateInvoiceNo($prefix = null)
    {
        return \App\Models\InvoiceSeries::generateNextNo($prefix);
    }

    public static function resolveByIdOrInvoice($id, array $with = [])
    {
        $query = self::query();
        if (!empty($with)) {
            $query->with($with);
        }

        // 1. Exact ID match (if numeric)
        if (is_numeric($id)) {
            $sale = (clone $query)->find((int)$id);
            if ($sale) {
                return $sale;
            }
        }

        // 2. Exact invoice_no match
        $sale = (clone $query)->where('invoice_no', $id)->first();
        if ($sale) {
            return $sale;
        }

        // 3. Normalized / padded invoice match
        $numericOnly = preg_replace('/[^0-9]/', '', (string)$id);
        if (!empty($numericOnly)) {
            $padded4 = 'INV-' . str_pad((int)$numericOnly, 4, '0', STR_PAD_LEFT);
            $padded5 = 'INV-' . str_pad((int)$numericOnly, 5, '0', STR_PAD_LEFT);
            $sale = (clone $query)->whereIn('invoice_no', [$padded4, $padded5, 'INV-' . $numericOnly])
                ->orWhere('invoice_no', 'LIKE', '%-' . $numericOnly)
                ->first();
            if ($sale) {
                return $sale;
            }
        }

        return null;
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function journalEntries()
    {
        return $this->morphMany(JournalEntry::class, 'source');
    }

    public function returns()
    {
        return $this->hasMany(SaleReturn::class, 'sale_id');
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

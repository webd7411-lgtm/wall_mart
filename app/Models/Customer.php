<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory, \App\Traits\BelongsToBranch;
    
    public $preserveSyncState = false;

    protected $fillable = [
        'customer_id', 'customer_name', 'customer_name_ur', 'cnic', 'filer_type', 'zone',
        'contact_person', 'mobile', 'email_address', 'contact_person_2', 'mobile_2',
        'email_address_2', 'opening_balance', 'balance_range', 'address', 'status',
        'customer_type', 'previous_balance', 'sales_officer_id',
        'payment_reminder_date', 'reminder_snoozed_at', 'reminder_day', 'source', 'branch_id'
    ];

    public function salesOfficer()
    {
        return $this->belongsTo(SalesOfficer::class, 'sales_officer_id');
    }

    /**
     * Polymorphic relationship to journal entries
     */
    public function journalEntries()
    {
        return $this->morphMany(JournalEntry::class, 'party');
    }

    protected ?float $resolvedPreviousBalance = null;

    /**
     * Get current balance from BalanceService
     */
    public function getPreviousBalanceAttribute()
    {
        if ($this->resolvedPreviousBalance !== null) {
            return $this->resolvedPreviousBalance;
        }

        // Use BalanceService to calculate the real-time balance
        // including opening balance and journal entries.
        try {
            $balanceService = app(\App\Services\BalanceService::class);
            return $this->resolvedPreviousBalance = (float) $balanceService->getCustomerBalance($this);
        } catch (\Exception $e) {
            // Fallback to column if service fails
            return $this->attributes['previous_balance'] ?? 0;
        }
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

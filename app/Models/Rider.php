<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToBranch;

class Rider extends Model
{
    use HasFactory, BelongsToBranch;

    protected $table = 'riders';

    protected $fillable = [
        'branch_id',
        'user_id',
        'name',
        'phone',
        'cnic',
        'vehicle_no',
        'duty_status',
        'is_active',
        'address',
        'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Relationship to Branch.
     */
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    /**
     * Relationship to linked User.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * All delivery orders assigned to this rider.
     */
    public function deliveryOrders()
    {
        return $this->hasMany(Sale::class, 'rider_id');
    }

    /**
     * Currently active deliveries (on the road).
     */
    public function activeDeliveries()
    {
        return $this->hasMany(Sale::class, 'rider_id')
            ->where('delivery_status', 'dispatched')
            ->whereNotIn('sale_status', ['cancelled'])
            ->where(function ($q) {
                $q->whereNull('order_status')->orWhere('order_status', '!=', 'cancelled');
            });
    }

    /**
     * Delivered orders where COD cash has not yet been settled/cleared at counter.
     */
    public function unsettledDeliveries()
    {
        return $this->hasMany(Sale::class, 'rider_id')
            ->where('delivery_status', 'delivered')
            ->whereNotIn('sale_status', ['cancelled'])
            ->where(function ($q) {
                $q->whereNull('rider_cash_settled')->orWhere('rider_cash_settled', false);
            });
    }

    /**
     * Total unsettled cash amount in rider's hand.
     */
    public function getCashInHandAttribute()
    {
        return (float) $this->unsettledDeliveries()
            ->where(function ($q) {
                $q->whereNull('is_complementary')->orWhere('is_complementary', 0);
            })
            ->selectRaw('COALESCE(SUM(GREATEST(0, COALESCE(total_net, total_bill_amount) - COALESCE(card, 0))), 0) as total')
            ->value('total');
    }

    /**
     * Scope for active riders.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Auto sync rider duty status based on active deliveries.
     */
    public static function syncDutyStatus($riderId = null)
    {
        $query = static::query()->where('duty_status', '!=', 'off_duty');
        if ($riderId) {
            $query->where('id', $riderId);
        }
        $riders = $query->get(['id', 'duty_status']);
        if ($riders->isEmpty()) {
            return;
        }

        $riderIds = $riders->pluck('id')->all();

        $activeSalesRiderIds = Sale::whereIn('rider_id', $riderIds)
            ->where('delivery_status', 'dispatched')
            ->whereNotIn('order_status', ['cancelled', 'completed'])
            ->where('sale_status', 'booked')
            ->distinct()
            ->pluck('rider_id')
            ->flip();

        $activeOnlineRiderIds = EcommerceOrder::whereIn('rider_id', $riderIds)
            ->where('order_status', 'shipped')
            ->distinct()
            ->pluck('rider_id')
            ->flip();

        $toOnDelivery = [];
        $toAvailable = [];

        foreach ($riders as $rider) {
            $isBusy = $activeSalesRiderIds->has($rider->id) || $activeOnlineRiderIds->has($rider->id);
            $expectedStatus = $isBusy ? 'on_delivery' : 'available';

            if ($rider->duty_status !== $expectedStatus) {
                if ($expectedStatus === 'on_delivery') {
                    $toOnDelivery[] = $rider->id;
                } else {
                    $toAvailable[] = $rider->id;
                }
            }
        }

        if (!empty($toOnDelivery)) {
            static::whereIn('id', $toOnDelivery)->update(['duty_status' => 'on_delivery']);
        }
        if (!empty($toAvailable)) {
            static::whereIn('id', $toAvailable)->update(['duty_status' => 'available']);
        }
    }
}

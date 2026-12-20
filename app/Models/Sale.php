<?php

namespace App\Models;

use App\Enums\SaleStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/**
 * @property SaleStatus $status
 * @property int $subtotal
 * @property int $discount_amount
 * @property int $order_discount_amount
 * @property int $grand_total
 * @property int $paid_amount
 * @property int $change_amount
 * @property string|null $invoice_number
 * @property string $idempotency_key
 * @property string|null $customer_name_snapshot
 * @property string|null $customer_phone_snapshot
 * @property CarbonInterface|null $transaction_date
 * @property CarbonInterface|null $completed_at
 * @property CarbonInterface|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property string|null $proof_path
 * @property string|null $proof_original_name
 * @property string|null $proof_mime_type
 * @property int|null $proof_size_bytes
 */
#[Fillable([
    'invoice_number',
    'idempotency_key',
    'customer_id',
    'customer_name_snapshot',
    'customer_phone_snapshot',
    'cashier_id',
    'transaction_date',
    'subtotal',
    'discount_amount',
    'order_discount_amount',
    'grand_total',
    'paid_amount',
    'change_amount',
    'status',
    'notes',
    'proof_path',
    'proof_original_name',
    'proof_mime_type',
    'proof_size_bytes',
    'completed_at',
    'cancelled_at',
    'cancelled_by',
    'cancellation_reason',
    'refund_confirmed_at',
    'items_returned_at',
])]
class Sale extends Model
{
    protected function casts(): array
    {
        return [
            'status' => SaleStatus::class,
            'subtotal' => 'integer',
            'discount_amount' => 'integer',
            'order_discount_amount' => 'integer',
            'grand_total' => 'integer',
            'paid_amount' => 'integer',
            'change_amount' => 'integer',
            'proof_size_bytes' => 'integer',
            'transaction_date' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'refund_confirmed_at' => 'datetime',
            'items_returned_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(static function (): void {
            throw new LogicException('Sales records cannot be permanently deleted.');
        });
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<User, $this> */
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    /** @return BelongsTo<User, $this> */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /** @return HasMany<SaleItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /** @return HasOne<Payment, $this> */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
}

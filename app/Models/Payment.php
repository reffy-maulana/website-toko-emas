<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * @property PaymentMethod $payment_method
 * @property int $amount
 * @property string|null $reference_number
 * @property string $status
 * @property CarbonInterface $paid_at
 */
#[Fillable(['sale_id', 'payment_method', 'amount', 'reference_number', 'status', 'paid_at', 'created_by'])]
class Payment extends Model
{
    protected function casts(): array
    {
        return [
            'payment_method' => PaymentMethod::class,
            'amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (): void {
            throw new LogicException('Payment records are append-only.');
        });

        static::deleting(static function (): void {
            throw new LogicException('Payment records are append-only.');
        });
    }

    /** @return BelongsTo<Sale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

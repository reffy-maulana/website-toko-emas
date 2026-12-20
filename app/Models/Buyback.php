<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * @property int $id
 * @property string $buyback_number
 * @property int|null $customer_id
 * @property string $seller_name
 * @property string|null $seller_phone
 * @property string|null $seller_identity_number
 * @property string $item_name
 * @property int|null $gold_purity_id
 * @property string $gold_purity_snapshot
 * @property string $weight_grams
 * @property int $price_per_gram
 * @property int $total_amount
 * @property PaymentMethod $payment_method
 * @property string|null $reference_number
 * @property string $proof_path
 * @property string $proof_original_name
 * @property string $proof_mime_type
 * @property int $proof_size_bytes
 * @property CarbonImmutable $transaction_date
 * @property string|null $notes
 * @property int $handled_by
 */
#[Fillable([
    'buyback_number',
    'customer_id',
    'seller_name',
    'seller_phone',
    'seller_identity_number',
    'item_name',
    'gold_purity_id',
    'gold_purity_snapshot',
    'weight_grams',
    'price_per_gram',
    'total_amount',
    'payment_method',
    'reference_number',
    'proof_path',
    'proof_original_name',
    'proof_mime_type',
    'proof_size_bytes',
    'transaction_date',
    'notes',
    'handled_by',
])]
class Buyback extends Model
{
    protected static function booted(): void
    {
        static::updating(static function (self $buyback): void {
            if ($buyback->isDirty('buyback_number')) {
                throw new LogicException('Buyback numbers are immutable.');
            }
        });

        static::deleting(static function (): void {
            throw new LogicException('Buyback records cannot be permanently deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'weight_grams' => 'decimal:3',
            'price_per_gram' => 'integer',
            'total_amount' => 'integer',
            'proof_size_bytes' => 'integer',
            'payment_method' => PaymentMethod::class,
            'transaction_date' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<GoldPurity, $this> */
    public function goldPurity(): BelongsTo
    {
        return $this->belongsTo(GoldPurity::class);
    }

    /** @return BelongsTo<User, $this> */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function isProofImage(): bool
    {
        return str_starts_with($this->proof_mime_type, 'image/');
    }
}

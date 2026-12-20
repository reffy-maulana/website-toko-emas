<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * @property int $id
 * @property int $gold_purity_id
 * @property int $selling_price_per_gram
 * @property CarbonInterface $effective_at
 * @property int $created_by
 */
#[Fillable(['gold_purity_id', 'selling_price_per_gram', 'effective_at', 'created_by'])]
class GoldPrice extends Model
{
    protected function casts(): array
    {
        return [
            'selling_price_per_gram' => 'integer',
            'effective_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (): void {
            throw new LogicException('Gold price records are immutable.');
        });
    }

    /**
     * @return BelongsTo<GoldPurity, $this>
     */
    public function goldPurity(): BelongsTo
    {
        return $this->belongsTo(GoldPurity::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function latestEffectiveFor(int $goldPurityId, ?CarbonInterface $asOf = null): ?self
    {
        return static::query()
            ->where('gold_purity_id', $goldPurityId)
            ->where('effective_at', '<=', $asOf ?? Carbon::now())
            ->orderByDesc('effective_at')
            ->first();
    }
}

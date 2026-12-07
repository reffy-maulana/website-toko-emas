<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use LogicException;
use OverflowException;

class InvoiceNumberService
{
    public function next(CarbonInterface $date): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Invoice numbers must be allocated inside a database transaction.');
        }

        $sequenceDate = $date->format('Y-m-d');

        DB::table('invoice_sequences')->insertOrIgnore([
            'sequence_date' => $sequenceDate,
            'next_number' => 0,
        ]);

        $currentNumber = (int) DB::table('invoice_sequences')
            ->where('sequence_date', $sequenceDate)
            ->lockForUpdate()
            ->value('next_number');

        if ($currentNumber >= 4_294_967_295) {
            throw new OverflowException('Invoice sequence exhausted for this date.');
        }

        $nextNumber = $currentNumber + 1;

        DB::table('invoice_sequences')
            ->where('sequence_date', $sequenceDate)
            ->update(['next_number' => $nextNumber]);

        return 'INV-'.$date->format('Ymd').'-'.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}

<?php

namespace App\Data;

final readonly class ReportDataset
{
    /**
     * @param  list<array{key: string, label: string, format: 'text'|'count'|'money'|'weight'}>  $columns
     * @param  list<array<string, int|float|string>>  $rows
     * @param  list<array{label: string, value: int|float|string, format: 'text'|'count'|'money'|'weight'}>  $summary
     * @param  array<string, int|float>  $totals
     */
    public function __construct(
        public string $title,
        public array $columns,
        public array $rows,
        public array $summary,
        public array $totals,
        public int $rowCount,
        public int $currentPage,
        public int $perPage,
        public bool $snapshot = false,
    ) {}
}

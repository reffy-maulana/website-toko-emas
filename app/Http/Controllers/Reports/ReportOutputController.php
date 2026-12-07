<?php

namespace App\Http\Controllers\Reports;

use App\Enums\Ability;
use App\Enums\ReportType;
use App\Models\User;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportOutputController
{
    public function csv(Request $request, ReportService $reportService): StreamedResponse
    {
        Gate::authorize(Ability::ViewOperationalReports->value);
        $actor = $this->actor($request);
        $filters = $this->filters($request);
        $dataset = $reportService->generate(
            $filters['type'],
            $filters['from'],
            $filters['to'],
            $filters['grouping'],
            $actor,
            paginate: false,
        );
        $period = $dataset->snapshot
            ? CarbonImmutable::now(config('app.timezone'))->format('Ymd')
            : $filters['from']->format('Ymd').'-'.$filters['to']->format('Ymd');
        $filename = sprintf('laporan-%s-%s.csv', $filters['type']->value, $period);

        return response()->streamDownload(static function () use ($dataset): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new RuntimeException('CSV laporan tidak dapat dibuka untuk ditulis.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, array_column($dataset->columns, 'label'), ';', '"', '');

            foreach ($dataset->rows as $row) {
                $values = [];

                foreach ($dataset->columns as $column) {
                    $value = $row[$column['key']] ?? '';
                    $values[] = is_string($value) && preg_match('/^[\s]*[=+@-]/u', $value) === 1 ? "'".$value : $value;
                }

                fputcsv($output, $values, ';', '"', '');
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function print(Request $request, ReportService $reportService): View
    {
        Gate::authorize(Ability::ViewOperationalReports->value);
        $actor = $this->actor($request);
        $filters = $this->filters($request);
        $dataset = $reportService->generate(
            $filters['type'],
            $filters['from'],
            $filters['to'],
            $filters['grouping'],
            $actor,
            paginate: false,
        );

        return view('reports.print', [
            'report' => $dataset,
            'dateFrom' => $filters['from'],
            'dateTo' => $filters['to'],
            'generatedAt' => CarbonImmutable::now(config('app.timezone')),
        ]);
    }

    /** @return array{type: ReportType, from: CarbonImmutable, to: CarbonImmutable, grouping: string} */
    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'type' => ['required', Rule::enum(ReportType::class)],
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'grouping' => ['nullable', Rule::in(['day', 'week', 'month'])],
        ]);
        $from = CarbonImmutable::createFromFormat('!Y-m-d', $validated['from'], config('app.timezone'));
        $to = CarbonImmutable::createFromFormat('!Y-m-d', $validated['to'], config('app.timezone'));

        return [
            'type' => ReportType::from($validated['type']),
            'from' => $from,
            'to' => $to,
            'grouping' => (string) ($validated['grouping'] ?? 'day'),
        ];
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return $actor;
    }
}

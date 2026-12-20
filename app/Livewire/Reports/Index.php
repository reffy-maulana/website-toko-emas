<?php

namespace App\Livewire\Reports;

use App\Enums\Ability;
use App\Enums\ReportType;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Laporan')]
class Index extends Component
{
    use WithPagination;

    public string $reportType = 'sales';

    public string $dateFrom = '';

    public string $dateTo = '';

    public string $grouping = 'day';

    public function mount(): void
    {
        $this->authorize(Ability::ViewOperationalReports->value);
        $today = CarbonImmutable::now(config('app.timezone'));
        $this->dateTo = $today->format('Y-m-d');
        $this->dateFrom = $today->subDays(29)->format('Y-m-d');
    }

    public function applyFilters(): void
    {
        $this->authorize(Ability::ViewOperationalReports->value);
        $validated = $this->validate($this->rules());
        $from = CarbonImmutable::createFromFormat('!Y-m-d', $validated['dateFrom'], config('app.timezone'));
        $to = CarbonImmutable::createFromFormat('!Y-m-d', $validated['dateTo'], config('app.timezone'));

        if ($from->diffInDays($to) > 365) {
            $this->addError('dateTo', 'Rentang laporan maksimal 366 hari.');
        }

        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->authorize(Ability::ViewOperationalReports->value);
        $today = CarbonImmutable::now(config('app.timezone'));
        $this->reportType = ReportType::Sales->value;
        $this->dateTo = $today->format('Y-m-d');
        $this->dateFrom = $today->subDays(29)->format('Y-m-d');
        $this->grouping = 'day';
        $this->resetValidation();
        $this->resetPage();
    }

    public function render(ReportService $reportService): View
    {
        $this->authorize(Ability::ViewOperationalReports->value);
        $report = null;
        $validator = Validator::make($this->filterValues(), $this->rules());

        if ($validator->passes()) {
            $from = CarbonImmutable::createFromFormat('!Y-m-d', $this->dateFrom, config('app.timezone'));
            $to = CarbonImmutable::createFromFormat('!Y-m-d', $this->dateTo, config('app.timezone'));

            if ($from->diffInDays($to) <= 365) {
                $report = $reportService->generate(
                    ReportType::from($this->reportType),
                    $from,
                    $to,
                    $this->grouping,
                    auth()->user(),
                    $this->getPage(),
                );
            }
        }

        return view('livewire.reports.index', [
            'report' => $report,
            'reportTypes' => array_filter(
                ReportType::cases(),
                fn (ReportType $type): bool => $type !== ReportType::GrossProfit || auth()->user()->can(Ability::ViewGrossProfit->value),
            ),
            'showGrouping' => in_array($this->reportType, [ReportType::Sales->value, ReportType::Buybacks->value, ReportType::GrossProfit->value], true),
        ]);
    }

    /** @return array<string, mixed> */
    private function filterValues(): array
    {
        return [
            'reportType' => $this->reportType,
            'dateFrom' => $this->dateFrom,
            'dateTo' => $this->dateTo,
            'grouping' => $this->grouping,
        ];
    }

    /** @return array<string, array<int, mixed>> */
    private function rules(): array
    {
        return [
            'reportType' => ['required', Rule::in(array_map(static fn (ReportType $type): string => $type->value, ReportType::cases()))],
            'dateFrom' => ['required', 'date_format:Y-m-d'],
            'dateTo' => ['required', 'date_format:Y-m-d', 'after_or_equal:dateFrom'],
            'grouping' => ['required', Rule::in(['day', 'week', 'month'])],
        ];
    }
}

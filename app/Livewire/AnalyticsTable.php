<?php

namespace App\Livewire;

use App\Models\Report;
use App\Support\Csv;
use App\Support\Disasters;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;

class AnalyticsTable extends Component
{
    use WithPagination;

    private const SORTABLE = ['id', 'location', 'state', 'disaster_type', 'severity', 'status', 'date', 'time', 'created_at'];

    public $search = '';

    public $perPage = 10;

    public $sortField = 'created_at';

    public $sortDirection = 'desc';

    /** Runs on every request, because Livewire updates skip the page's own middleware. */
    public function boot()
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function updating($property)
    {
        if (in_array($property, ['search', 'perPage', 'sortField'])) {
            $this->resetPage();
        }
    }

    public function sortBy($field)
    {
        $this->sortDirection = $this->sortField === $field && $this->sortDirection === 'asc' ? 'desc' : 'asc';
        $this->sortField = $field;
    }

    public function render()
    {
        return view('livewire.analytics-table', [
            'reports' => $this->reports()->paginate(max(1, min(100, (int) $this->perPage))),
        ]);
    }

    public function export()
    {
        $reports = $this->reports()->get();

        return response()->streamDownload(function () use ($reports) {
            $handle = fopen('php://output', 'w');
            Csv::writeRow($handle, ['ID', 'Location', 'State', 'Type', 'Severity', 'Status', 'Date', 'Time']);

            foreach ($reports as $report) {
                Csv::writeRow($handle, [
                    $report->id,
                    $report->location,
                    $report->state,
                    $report->typeLabel(),
                    ucfirst($report->severity),
                    $report->status === 'done' ? 'Resolved' : 'Active',
                    $report->date,
                    $report->time,
                ]);
            }

            fclose($handle);
        }, 'disaster_reports.csv', ['Content-Type' => 'text/csv']);
    }

    private function reports(): Builder
    {
        // Public properties can be set from the browser, so only accept known columns.
        $direction = $this->sortDirection === 'asc' ? 'asc' : 'desc';
        $field = in_array($this->sortField, self::SORTABLE, true) ? $this->sortField : 'created_at';

        return Report::query()
            ->where(fn (Builder $query) => $query
                ->whereAny(['location', 'state', 'disaster_type', 'severity', 'status'], 'like', "%{$this->search}%")
                ->orWhereIn('disaster_type', $this->matching(array_map(fn ($type) => $type['label'], Disasters::types())))
                ->orWhereIn('status', $this->matching(['pending' => 'Active', 'done' => 'Resolved'])))
            ->when(
                $field === 'severity',
                fn (Builder $query) => $query->orderBySeverity($direction),
                fn (Builder $query) => $query->orderBy($field, $direction),
            );
    }

    /** Stored values whose on-screen wording contains the search text. */
    private function matching(array $labels): array
    {
        return array_keys(array_filter($labels, fn ($label) => stripos($label, (string) $this->search) !== false));
    }
}

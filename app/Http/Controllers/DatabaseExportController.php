<?php

namespace App\Http\Controllers;

use App\Support\Csv;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseExportController extends Controller
{
    /** Tables holding live credentials or framework internals. Never downloadable. */
    private const EXCLUDED_TABLES = [
        'cache', 'cache_locks', 'failed_jobs', 'job_batches', 'jobs',
        'password_reset_tokens', 'personal_access_tokens', 'sessions',
    ];

    private const EXCLUDED_COLUMNS = ['password', 'remember_token'];

    public function index()
    {
        return view('export.index', ['tables' => $this->tables()]);
    }

    public function exportAll()
    {
        $data = collect($this->tables())->mapWithKeys(fn ($table) => [$table => $this->rows($table)]);

        return $this->download($data->toJson(JSON_PRETTY_PRINT), 'database_export', 'json');
    }

    public function exportTable(string $table)
    {
        $this->ensureExportable($table);

        return $this->download($this->rows($table)->toJson(JSON_PRETTY_PRINT), "{$table}_export", 'json');
    }

    public function exportCsv(?string $table = null)
    {
        if ($table) {
            $this->ensureExportable($table);

            return $this->download($this->toCsv($table), "{$table}_export", 'csv');
        }

        $path = tempnam(sys_get_temp_dir(), 'export');
        $zip = new \ZipArchive;

        if ($zip->open($path, \ZipArchive::OVERWRITE) !== true) {
            return redirect()->route('export.index')->with('error', 'Failed to create export file');
        }

        foreach ($this->tables() as $name) {
            $zip->addFromString("{$name}.csv", $this->toCsv($name));
        }
        $zip->close();

        return response()
            ->download($path, $this->filename('database_export', 'zip'))
            ->deleteFileAfterSend(true);
    }

    /** @return list<string> */
    private function tables(): array
    {
        return array_values(array_diff(
            array_column(Schema::getTables(), 'name'),
            self::EXCLUDED_TABLES,
        ));
    }

    private function ensureExportable(string $table): void
    {
        abort_unless(in_array($table, $this->tables(), true), 404, 'Table not found');
    }

    /** @return Collection<int, array<string, mixed>> */
    private function rows(string $table): Collection
    {
        return DB::table($table)->get()
            ->map(fn ($row) => Arr::except((array) $row, self::EXCLUDED_COLUMNS));
    }

    private function toCsv(string $table): string
    {
        $rows = $this->rows($table);

        if ($rows->isEmpty()) {
            return '';
        }

        $handle = fopen('php://temp', 'r+');
        Csv::writeRow($handle, array_keys($rows->first()));
        $rows->each(fn ($row) => Csv::writeRow($handle, $row));
        rewind($handle);

        return stream_get_contents($handle);
    }

    private function download(string $content, string $name, string $extension)
    {
        return response($content, 200, [
            'Content-Type' => $extension === 'json' ? 'application/json' : 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$this->filename($name, $extension).'"',
        ]);
    }

    private function filename(string $name, string $extension): string
    {
        return $name.'_'.date('Y-m-d_H-i-s').'.'.$extension;
    }
}

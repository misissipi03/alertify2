<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    // ============= WEB =============

    public function home()
    {
        $active = Report::where('status', '!=', 'done');

        return view('home', [
            'stats' => [
                'active' => (clone $active)->count(),
                'urgent' => (clone $active)->whereIn('severity', ['high', 'critical'])->count(),
                'states' => (clone $active)->distinct()->count('state'),
            ],
            'feed' => Report::orderByDesc('date')->orderByDesc('time')->limit(12)->get(),
        ]);
    }

    public function showForm()
    {
        return view('report');
    }

    public function submit(Request $request)
    {
        $validated = $request->validate([
            'location' => 'required|string|max:255',
            'state' => 'required|string|max:255',
            'description' => 'required|string|max:1000',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'disaster_type' => ['required', Rule::in(Report::DISASTER_TYPES)],
            'severity' => ['sometimes', Rule::in(Report::SEVERITIES)],
            'date' => 'required|date',
            'time' => 'required|date_format:H:i',
            // SVG is deliberately excluded: it can carry scripts.
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:4096',
        ], [
            'latitude.required' => 'We could not place that location. Click the map to mark the spot.',
            'longitude.required' => 'We could not place that location. Click the map to mark the spot.',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('reports', 'public');
        }

        $validated['user_id'] = $request->user()?->id;

        Report::create($validated);

        return redirect()->route('report.form')->with('success', 'Disaster report submitted successfully!');
    }

    public function view(Request $request)
    {
        if (! $request->query('id')) {
            return redirect()->route('home');
        }

        $report = Report::find($request->query('id'));

        return response()->view('report_view', compact('report'), $report ? 200 : 404);
    }

    // ============= REST API =============
    // Validation and "not found" errors are turned into JSON in bootstrap/app.php.

    /** GET /api/reports/data and GET /reports */
    public function getReports()
    {
        return response()->json(
            Report::all(['latitude', 'longitude', 'disaster_type', 'location', 'state', 'description', 'date', 'time'])
        );
    }

    /** GET /api/reports */
    public function index(Request $request)
    {
        $request->validate([
            'date_from' => 'sometimes|date',
            'date_to' => 'sometimes|date',
        ]);

        $reports = Report::query()
            ->when($request->disaster_type, fn ($query, $type) => $query->where('disaster_type', $type))
            ->when($request->state, fn ($query, $state) => $query->where('state', $state))
            ->when($request->date_from, fn ($query, $date) => $query->whereDate('date', '>=', $date))
            ->when($request->date_to, fn ($query, $date) => $query->whereDate('date', '<=', $date))
            ->orderByDesc('created_at')
            ->paginate($this->perPage($request));

        return response()->json([
            'success' => true,
            'data' => $reports->items(),
            'pagination' => $this->pagination($reports),
            'message' => 'Reports retrieved successfully',
        ]);
    }

    /** POST /api/reports */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'location' => 'required|string|max:255',
            'state' => 'required|string|max:255',
            'description' => 'required|string|max:1000',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'disaster_type' => 'required|string|max:100',
            'date' => 'required|date',
            'time' => 'required|date_format:H:i',
            'severity' => ['sometimes', Rule::in(Report::SEVERITIES)],
        ]);

        $report = Report::create($validated + ['user_id' => $request->user()->id]);

        return response()->json([
            'success' => true,
            'data' => $report->fresh(),
            'message' => 'Report created successfully',
        ], 201);
    }

    /** GET /api/reports/{id} */
    public function show($id)
    {
        return response()->json([
            'success' => true,
            'data' => Report::findOrFail($id),
            'message' => 'Report retrieved successfully',
        ]);
    }

    /** PUT/PATCH /api/reports/{id} */
    public function update(Request $request, $id)
    {
        $report = Report::findOrFail($id);
        $this->authorizeChange($request, $report);

        $report->update($request->validate([
            'location' => 'sometimes|string|max:255',
            'state' => 'sometimes|string|max:255',
            'description' => 'sometimes|string|max:1000',
            'latitude' => 'sometimes|numeric|between:-90,90',
            'longitude' => 'sometimes|numeric|between:-180,180',
            'disaster_type' => 'sometimes|string|max:100',
            'date' => 'sometimes|date',
            'time' => 'sometimes|date_format:H:i',
            'severity' => ['sometimes', Rule::in(Report::SEVERITIES)],
        ]));

        return response()->json([
            'success' => true,
            'data' => $report->fresh(),
            'message' => 'Report updated successfully',
        ]);
    }

    /** DELETE /api/reports/{id} */
    public function destroy(Request $request, $id)
    {
        $report = Report::findOrFail($id);
        $this->authorizeChange($request, $report);
        $report->delete();

        return response()->json([
            'success' => true,
            'message' => 'Report deleted successfully',
        ]);
    }

    /** GET /api/reports/map (last 30 days unless days_back is given; "all" disables the limit) */
    public function getMapData(Request $request)
    {
        $daysBack = $request->query('days_back', 30);

        $reports = Report::query()
            ->select([
                'id', 'latitude', 'longitude', 'disaster_type', 'severity', 'location', 'state',
                'date', 'time', 'description', 'image', 'created_at', 'status',
            ])
            ->when($request->disaster_type, fn ($query, $type) => $query->where('disaster_type', $type))
            ->when($request->state, fn ($query, $state) => $query->where('state', $state))
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->when(is_numeric($daysBack), fn ($query) => $query->whereDate('created_at', '>=', now()->subDays((int) $daysBack)))
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $reports,
            'count' => $reports->count(),
            'message' => 'Map data retrieved successfully',
        ]);
    }

    /** POST /api/reports/nearby */
    public function getNearbyReports(Request $request)
    {
        $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius' => 'sometimes|numeric|min:1|max:100', // kilometres
            'hours_back' => 'sometimes|integer|min:1|max:168', // up to a week
        ]);

        $radius = $request->input('radius', 10);
        $hoursBack = $request->input('hours_back', 24);

        $notifications = Report::nearby(
            (float) $request->latitude,
            (float) $request->longitude,
            (float) $radius,
            now()->subHours((int) $hoursBack),
        )->map(fn (Report $report) => [
            'id' => $report->id,
            'title' => $report->disaster_type.' Alert',
            'message' => $report->location.', '.$report->state,
            'description' => $report->description,
            'severity' => $report->severity,
            'distance' => round($report->distance, 1),
            'time_ago' => $report->created_at->diffForHumans(),
            'coordinates' => [
                'latitude' => $report->latitude,
                'longitude' => $report->longitude,
            ],
            'date' => $report->date,
            'time' => $report->time,
        ]);

        return response()->json([
            'success' => true,
            'notifications' => $notifications,
            'count' => $notifications->count(),
            'search_params' => [
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'radius_km' => $radius,
                'hours_back' => $hoursBack,
            ],
            'message' => 'Nearby reports retrieved successfully',
        ]);
    }

    /** GET /api/reports/statistics */
    public function getStatistics(Request $request)
    {
        $request->validate(['days_back' => 'sometimes|integer|min:1|max:36500']);

        $daysBack = $request->input('days_back', 30);
        $recent = fn () => Report::whereDate('created_at', '>=', now()->subDays((int) $daysBack));
        $countBy = fn (string $column) => $recent()
            ->selectRaw("$column, COUNT(*) as count")
            ->groupBy($column)
            ->orderByDesc('count');

        return response()->json([
            'success' => true,
            'data' => [
                'total_reports' => $recent()->count(),
                'reports_by_type' => $countBy('disaster_type')->get(),
                'reports_by_state' => $countBy('state')->limit(10)->get(),
                'recent_reports' => $recent()
                    ->orderByDesc('created_at')
                    ->limit(5)
                    ->get(['id', 'disaster_type', 'location', 'state', 'date', 'created_at']),
                'period_days' => $daysBack,
            ],
            'message' => 'Statistics retrieved successfully',
        ]);
    }

    /** GET /api/reports/search */
    public function search(Request $request)
    {
        $request->validate([
            'query' => 'required|string|min:3|max:255',
            'fields' => 'sometimes|array',
            'fields.*' => 'string|in:location,state,description,disaster_type',
        ]);

        // Not $request->query: that property is the query-string bag.
        $term = $request->input('query');
        $fields = $request->input('fields', ['location', 'state', 'description', 'disaster_type']);

        $reports = Report::whereAny($fields, 'like', "%{$term}%")
            ->orderByDesc('created_at')
            ->paginate($this->perPage($request));

        return response()->json([
            'success' => true,
            'data' => $reports->items(),
            'pagination' => $this->pagination($reports),
            'search_query' => $term,
            'message' => 'Search completed successfully',
        ]);
    }

    /** Only the person who filed a report, or an admin, may change it. */
    private function authorizeChange(Request $request, Report $report): void
    {
        $user = $request->user();
        $isOwner = $report->user_id !== null && $report->user_id == $user->id;

        abort_unless($isOwner || $user->isAdmin(), 403, 'You can only change your own reports.');
    }

    private function perPage(Request $request): int
    {
        return max(1, min(100, (int) $request->input('per_page', 15)));
    }

    private function pagination(LengthAwarePaginator $page): array
    {
        return [
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
            'from' => $page->firstItem(),
            'to' => $page->lastItem(),
        ];
    }
}

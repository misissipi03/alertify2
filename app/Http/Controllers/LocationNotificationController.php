<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\Request;

class LocationNotificationController extends Controller
{
    /** Distances (km) within which each disaster type is critical / high. */
    private const SEVERITY_DISTANCES = [
        'earthquake' => [5, 15],
        'flood' => [3, 10],
        'fire' => [2, 8],
        'tsunami' => [10, 25],
        'landslide' => [1, 5],
    ];

    public function checkNearbyReports(Request $request)
    {
        $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius' => 'numeric|min:1|max:100', // kilometres
        ]);

        $notifications = Report::nearby(
            (float) $request->latitude,
            (float) $request->longitude,
            (float) ($request->radius ?? 10),
            now()->subHours(24),
        )->map(fn (Report $report) => [
            'id' => $report->id,
            'title' => ucfirst($report->disaster_type).' Alert',
            'message' => "A {$report->disaster_type} has been reported in {$report->location}, {$report->state}",
            'description' => $report->description,
            'location' => $report->location,
            'state' => $report->state,
            'distance' => round($report->distance, 2),
            'time_ago' => $report->created_at->diffForHumans(),
            'severity' => $this->severityFor($report),
            'coordinates' => [
                'lat' => $report->latitude,
                'lng' => $report->longitude,
            ],
        ]);

        return response()->json([
            'success' => true,
            'notifications' => $notifications,
            'count' => $notifications->count(),
            'user_location' => [
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
            ],
        ]);
    }

    /** The worse of the reported severity and the severity implied by how close it is. */
    private function severityFor(Report $report): string
    {
        [$critical, $high] = self::SEVERITY_DISTANCES[strtolower($report->disaster_type)] ?? [0, 0];

        $byDistance = match (true) {
            $report->distance <= $critical => 'critical',
            $report->distance <= $high => 'high',
            default => 'medium',
        };

        $rank = array_flip(Report::SEVERITIES);

        return $rank[$report->severity] > $rank[$byDistance] ? $report->severity : $byDistance;
    }
}

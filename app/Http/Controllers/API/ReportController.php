<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    // Show the report form
    public function showForm()
    {
        return view('report');
    }

    // Handle form submission
    public function submit(Request $request)
    {
        $validated = $request->validate([
        'location' => 'required|string|max:255',
        'state' => 'required|string|max:255',
        'description' => 'required|string|max:1000',
        'latitude' => 'required|numeric',
        'longitude' => 'required|numeric',
        'disaster_type' => 'required|string|max:100',
        'date' => 'required|date',
        'time' => 'required|date_format:H:i',
        ]);

        Report::create($request->all());

        return redirect()->back()->with('success', 'Disaster report submitted successfully!');
    }

    // Fetch all reports as JSON
    public function getReports()
    {
    $reports = Report::all(['latitude', 'longitude', 'disaster_type', 'location', 'state', 'description', 'date', 'time']);
    return response()->json($reports);
    }
}


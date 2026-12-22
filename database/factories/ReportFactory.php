<?php

namespace Database\Factories;

use App\Models\Report;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Report> */
class ReportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'location' => 'Kuala Lumpur',
            'state' => 'Kuala Lumpur',
            'description' => fake()->sentence(),
            'latitude' => 3.139,
            'longitude' => 101.6869,
            'disaster_type' => fake()->randomElement(Report::DISASTER_TYPES),
            'severity' => 'medium',
            'status' => 'pending',
            'date' => now()->toDateString(),
            'time' => '10:00',
        ];
    }
}

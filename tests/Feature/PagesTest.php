<?php

use App\Livewire\AnalyticsTable;
use App\Models\Account;
use App\Models\Report;
use App\Support\Disasters;
use Database\Seeders\ReportSeeder;
use Livewire\Livewire;

test('every disaster type and severity has wording, an icon and advice', function () {
    expect(array_keys(Disasters::types()))->toEqualCanonicalizing(Report::DISASTER_TYPES)
        ->and(array_keys(Disasters::severities()))->toEqualCanonicalizing(Report::SEVERITIES);
});

test('an unknown disaster type still gets a usable label', function () {
    expect(Disasters::type('tsunami'))->label->toBe('Tsunami')->icon->not->toBeEmpty();
});

test('the home page works with no reports and with many', function () {
    $this->get('/')->assertOk()->assertDontSee('Latest reports');

    Report::factory()->count(8)->create(['severity' => 'high', 'location' => '<b>Ipoh</b>']);

    $this->get('/')->assertOk()->assertSee('Latest reports')->assertDontSee('<b>Ipoh</b>', false);
});

test('demo reports are plausible', function () {
    $this->seed(ReportSeeder::class);
    $reports = Report::all();

    expect($reports)->toHaveCount(107)
        ->and($reports->where('disaster_type', 'earthquake')->pluck('state')->unique()->all())->toBe(['Sabah'])
        ->and($reports->filter(fn ($report) => $report->occurredAt()->isFuture()))->toBeEmpty()
        ->and($reports->pluck('status')->unique())->toHaveCount(2);
});

test('admin pages render with seeded data', function (string $url) {
    $this->seed(ReportSeeder::class);

    $this->actingAs(Account::factory()->admin()->create())->get($url)->assertOk();
})->with(['/admin', '/admin/analytics', '/admin/chat', '/export']);

test('the analytics table can be searched by the words it shows', function () {
    Report::factory()->create(['disaster_type' => 'hurricane', 'location' => 'Raub']);
    Report::factory()->create(['disaster_type' => 'flood', 'location' => 'Muar', 'status' => 'done']);

    Livewire::actingAs(Account::factory()->admin()->create())->test(AnalyticsTable::class)
        ->set('search', 'storm')->assertSee('Raub')->assertDontSee('Muar')
        ->set('search', 'resolved')->assertSee('Muar')->assertDontSee('Raub');
});

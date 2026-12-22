<?php

use App\Models\Account;
use App\Models\Report;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function reportInput(array $overrides = []): array
{
    return $overrides + [
        'location' => 'Ipoh', 'state' => 'Perak', 'description' => 'Water rising',
        'latitude' => 4.5975, 'longitude' => 101.0901, 'disaster_type' => 'flood',
        'severity' => 'high', 'date' => '2026-01-02', 'time' => '08:30',
    ];
}

test('anyone can submit a report and sees confirmation', function () {
    $this->followingRedirects()->post('/report', reportInput())->assertSee('submitted successfully');

    expect(Report::sole())->severity->toBe('high')->user_id->toBeNull();
});

test('a failed submission explains why and keeps what was typed', function () {
    $this->from('/report')->followingRedirects()
        ->post('/report', reportInput(['latitude' => '', 'longitude' => '']))
        ->assertSee('Click the map to mark the spot')
        ->assertSee('Water rising');

    expect(Report::count())->toBe(0);
});

test('photos are stored, svg is rejected, and deleting a report removes its photo', function () {
    Storage::fake('public');

    $this->post('/report', reportInput(['image' => UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')]))
        ->assertSessionHasErrors('image');

    $this->post('/report', reportInput(['image' => UploadedFile::fake()->image('photo.jpg')]))->assertSessionHasNoErrors();
    $report = Report::sole();
    Storage::disk('public')->assertExists($report->image);

    $report->delete();
    Storage::disk('public')->assertMissing($report->image);
});

test('a missing report gives a 404 page', function () {
    $this->get('/report-view?id=999')->assertNotFound()->assertSee('Report not found');
    $this->get('/report-view?id='.Report::factory()->create()->id)->assertOk();
});

test('both nearby endpoints return only close, recent reports, nearest first', function (string $url) {
    $near = Report::factory()->create(['latitude' => 3.15, 'severity' => 'critical']);
    $nearest = Report::factory()->create(['severity' => 'critical', 'created_at' => now()->subHours(2)]);
    Report::factory()->create(['latitude' => 5.4141, 'longitude' => 100.3288]);
    Report::factory()->create(['longitude' => 103.0]); // same latitude, far away
    Report::factory()->create(['created_at' => now()->subDays(3)]);

    $response = $this->postJson($url, ['latitude' => 3.139, 'longitude' => 101.6869])->assertOk();

    expect($response->json('notifications.*.id'))->toBe([$nearest->id, $near->id])
        ->and($response->json('notifications.0.time_ago'))->toBe('2 hours ago')
        ->and($response->json('notifications.0.severity'))->toBe('critical')
        ->and($response->json('notifications.1.distance'))->toEqualWithDelta(1.2, 0.05);
})->with(['/api/reports/nearby', '/api/check-nearby-reports']);

test('api users can change only their own reports, admins any', function () {
    [$owner, $other, $admin] = [Account::factory()->create(), Account::factory()->create(), Account::factory()->admin()->create()];

    $id = $this->actingAs($owner, 'sanctum')->postJson('/api/reports', reportInput())->assertCreated()->json('data.id');

    $this->actingAs($other, 'sanctum')->deleteJson("/api/reports/$id")->assertForbidden()->assertJson(['success' => false]);
    $this->actingAs($other, 'sanctum')->patchJson("/api/reports/$id", ['state' => 'Johor'])->assertForbidden();
    $this->actingAs($owner, 'sanctum')->patchJson("/api/reports/$id", ['state' => 'Johor'])->assertOk()->assertJsonPath('data.state', 'Johor');
    $this->actingAs($admin, 'sanctum')->deleteJson("/api/reports/$id")->assertOk();
    $this->getJson("/api/reports/$id")->assertNotFound()->assertExactJson(['success' => false, 'message' => 'Report not found']);
});

test('public api reads work and do not reveal the reporter', function () {
    Report::factory()->create(['location' => 'Taiping', 'user_id' => Account::factory()->create()->id]);

    $this->getJson('/api/reports/map?days_back=all')->assertOk()->assertJsonPath('count', 1);
    $this->getJson('/api/reports/statistics')->assertOk()->assertJsonPath('data.total_reports', 1);
    $this->getJson('/api/reports/data')->assertOk()->assertJsonCount(1);
    $this->getJson('/api/reports/search?query=Taip')->assertOk()
        ->assertJsonPath('pagination.total', 1)->assertJsonMissingPath('data.0.user_id');
    $this->get('/api/reports/search')->assertUnprocessable()->assertJsonPath('success', false)->assertJsonStructure(['errors' => ['query']]);
});

test('api tokens work until logout', function () {
    $user = Account::factory()->create();
    $token = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertOk()->json('token');
    $this->app['auth']->forgetGuards();

    $this->withToken($token)->getJson('/api/reports')->assertOk();
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->postJson('/api/logout')->assertOk();
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson('/api/reports')->assertUnauthorized();
});

test('demo data can be seeded', function () {
    $this->seed();

    expect(Report::count())->toBe(107)->and(Account::where('role', 'admin')->count())->toBe(1);
});

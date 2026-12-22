<?php

use App\Models\Account;
use App\Models\Report;
use Livewire\Livewire;

dataset('admin pages', ['/admin', '/admin/analytics', '/admin/chat', '/admin/chat/check-new', '/export', '/export/all', '/export/csv', '/export/table/accounts']);

test('guests are sent to login', function (string $url) {
    $this->get($url)->assertRedirect('/login');
})->with('admin pages');

test('ordinary users are refused', function (string $url) {
    $this->actingAs(Account::factory()->create())->get($url)->assertForbidden();
})->with('admin pages');

test('admins are let in', function (string $url) {
    Report::factory()->count(3)->create();

    $this->actingAs(Account::factory()->admin()->create())->get($url)->assertOk();
})->with('admin pages');

test('only admins can change or delete reports on the web', function () {
    $report = Report::factory()->create();

    $this->delete("/admin/report/{$report->id}")->assertRedirect('/login');
    $this->actingAs(Account::factory()->create())->delete("/admin/report/{$report->id}")->assertForbidden();
    expect($report->fresh())->not->toBeNull();

    $this->actingAs(Account::factory()->admin()->create());
    $this->patch("/admin/report/{$report->id}/done");
    expect($report->fresh()->status)->toBe('done');
    $this->patch("/admin/report/{$report->id}/revert");
    expect($report->fresh()->status)->toBe('pending');
    $this->delete("/admin/report/{$report->id}");
    expect($report->fresh())->toBeNull();
});

test('exports never contain credentials', function () {
    $admin = Account::factory()->admin()->create();
    $admin->createToken('mobile');
    $this->actingAs($admin);

    foreach (['/export/all', '/export/table/accounts', '/export/table/accounts/csv'] as $url) {
        $content = $this->get($url)->assertOk()->getContent();
        expect($content)->toContain($admin->email)->not->toContain($admin->password)->not->toMatch('/[",]remember_token\b/');
    }

    $this->get('/export/table/personal_access_tokens')->assertNotFound();
    $this->get('/export/table/sessions/csv')->assertNotFound();
});

test('csv exports neutralise spreadsheet formulas', function () {
    Report::factory()->create(['description' => '=HYPERLINK("http://evil.test")']);

    $csv = $this->actingAs(Account::factory()->admin()->create())->get('/export/table/reports/csv')->getContent();

    expect($csv)->toContain("'=HYPERLINK");
});

test('the analytics table is admin only and ignores unknown sort columns', function () {
    Livewire::actingAs(Account::factory()->create())->test('analytics-table')->assertForbidden();

    Report::factory()->create(['location' => 'Ipoh']);
    Livewire::actingAs(Account::factory()->admin()->create())->test('analytics-table')
        ->set('sortField', 'no_such_column')->assertSee('Ipoh')
        ->call('sortBy', 'severity')->assertSet('sortDirection', 'asc')
        ->set('search', 'nowhere')->assertSee('No reports found');
});

test('severity sorts by seriousness, not alphabetically', function () {
    foreach (['medium', 'critical', 'low', 'high'] as $severity) {
        Report::factory()->create(['severity' => $severity, 'location' => "place-$severity"]);
    }
    $this->actingAs(Account::factory()->admin()->create());

    Livewire::test('analytics-table')->call('sortBy', 'severity')
        ->assertSeeInOrder(['place-low', 'place-medium', 'place-high', 'place-critical']);
    $this->get('/admin')->assertSeeInOrder(['place-critical', 'place-high', 'place-medium', 'place-low']);
});

test('an account can be promoted from the command line', function () {
    $account = Account::factory()->create();

    $this->artisan('account:promote', ['email' => $account->email])->assertSuccessful();
    $this->artisan('account:promote', ['email' => 'nobody@example.com'])->assertFailed();

    expect($account->fresh()->isAdmin())->toBeTrue();
});

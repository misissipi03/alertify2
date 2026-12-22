<?php

use App\Models\Account;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users can authenticate using the login screen', function () {
    $user = Account::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('home'));
});

test('users can not authenticate with invalid password', function () {
    $user = Account::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = Account::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/login');
});

test('admins land on the dashboard after login', function () {
    $admin = Account::factory()->admin()->create();

    $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect(route('admin.dashboard'));
});

test('repeated login attempts are throttled', function () {
    foreach (range(1, 10) as $attempt) {
        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong-password'])->assertRedirect();
    }

    $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong-password'])->assertTooManyRequests();
});

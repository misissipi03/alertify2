<?php

use App\Models\Account;

test('registration screen can be rendered', function () {
    $this->get('/signup')->assertOk();
});

test('new users can register, but never as an admin', function () {
    $this->post('/signup', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'admin',
    ])->assertRedirect(route('login'));

    expect(Account::firstWhere('email', 'test@example.com')->isAdmin())->toBeFalse();
});

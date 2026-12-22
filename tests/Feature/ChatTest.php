<?php

use App\Models\Account;
use App\Models\ChatMessage;

test('chat requires login', function () {
    $this->get('/chat')->assertRedirect('/login');
    $this->postJson('/chat/send', ['message' => 'hi'])->assertUnauthorized();
});

test('a user and an admin can hold a conversation', function () {
    $user = Account::factory()->create();
    $admin = Account::factory()->admin()->create();

    $this->actingAs($user)->postJson('/chat/send', ['message' => 'Need help'])->assertOk();
    $question = ChatMessage::sole();

    $this->actingAs($admin)->get('/admin/chat')->assertOk()->assertSee($user->name);
    $this->getJson("/admin/chat/user-messages/{$user->id}")->assertJsonPath('messages.0.message', 'Need help');
    expect($question->fresh()->read)->toBeTruthy();
    $this->postJson('/admin/chat/send', ['user_id' => $user->id, 'message' => 'On our way'])->assertOk();

    $this->actingAs($user)->getJson("/chat/messages?after_id={$question->id}")
        ->assertJsonCount(1, 'messages')
        ->assertJsonPath('messages.0.message', 'On our way');
    expect(ChatMessage::where('read', false)->count())->toBe(0);
});

test('users see only their own messages', function () {
    ChatMessage::create(['user_id' => Account::factory()->create()->id, 'message' => 'private', 'sender_type' => 'user']);

    $this->actingAs(Account::factory()->create())->getJson('/chat/messages')->assertJsonCount(0, 'messages');
});

test('message text cannot break out of the page script', function () {
    $user = Account::factory()->create();
    ChatMessage::create(['user_id' => $user->id, 'message' => '</script><script>alert(1)</script>', 'sender_type' => 'user']);

    $this->actingAs($user)->get('/chat')->assertOk()->assertDontSee('<script>alert(1)', false);
    $this->actingAs(Account::factory()->admin()->create())->get("/admin/chat?user_id={$user->id}")
        ->assertOk()->assertDontSee('<script>alert(1)', false);
});

<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\SupportMessage;
use App\Services\AccountService;
use App\Services\AppTracker;
use Tests\TestCase;

class MessageTest extends TestCase
{
    private const PHONE = '7f3a21000000000000000000000000ab';

    private const QUESTION = ['kind' => 'contact', 'topic' => 'business', 'message' => 'Can my tea shop join?'];

    public function test_a_guest_can_send_feedback_and_a_question(): void
    {
        $this->withHeaders(['X-Guest' => self::PHONE, 'X-Platform' => 'android', 'X-App-Version' => '1.0.0']);
        $this->postJson('/api/v1/messages', ['kind' => 'feedback', 'topic' => 'idea', 'rating' => 4])->assertCreated();
        $this->postJson('/api/v1/messages', self::QUESTION)->assertJsonValidationErrors(['name', 'email']);
        $this->postJson('/api/v1/messages', self::QUESTION + ['name' => 'Maya', 'email' => 'maya@example.test'])->assertCreated();

        $this->assertDatabaseHas('support_messages', ['guest' => self::PHONE, 'user_id' => null, 'rating' => 4, 'platform' => 'android', 'app_version' => '1.0.0']);
        $this->assertDatabaseHas('support_messages', ['kind' => 'contact', 'name' => 'Maya', 'email' => 'maya@example.test']);
    }

    public function test_a_member_is_known_and_cannot_pretend_to_be_someone_else(): void
    {
        $asha = $this->person('Asha Rai');
        $this->as($asha)->postJson('/api/v1/messages', self::QUESTION + ['name' => 'Fake', 'email' => 'fake@example.test'])->assertCreated();

        $message = SupportMessage::sole();
        $this->assertSame([$asha->id, null, null], [$message->user_id, $message->name, $message->email]);
        $this->assertSame($asha->email, $message->replyTo());
    }

    public function test_wrong_messages_are_refused(): void
    {
        foreach ([[], ['kind' => 'spam', 'topic' => 'idea'], ['kind' => 'feedback', 'topic' => 'business', 'rating' => 3], ['kind' => 'feedback', 'topic' => 'idea', 'rating' => 9], ['kind' => 'feedback', 'topic' => 'idea']] as $data) {
            $this->postJson('/api/v1/messages', $data)->assertUnprocessable();
        }
        $this->withToken('old-token')->postJson('/api/v1/messages', self::QUESTION)->assertUnauthorized();
        $this->assertSame(0, SupportMessage::count());
    }

    public function test_one_phone_cannot_flood_the_inbox(): void
    {
        $this->withHeader('X-Guest', self::PHONE);
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/messages', ['kind' => 'feedback', 'topic' => 'idea', 'rating' => 4])->assertCreated();
        }
        $this->postJson('/api/v1/messages', ['kind' => 'feedback', 'topic' => 'idea', 'rating' => 4])->assertTooManyRequests();
    }

    public function test_admins_read_and_finish_messages(): void
    {
        $admin = Admin::create(['name' => 'Boss', 'email' => 'boss@x.test', 'password' => 'secret-pass']);
        $asha = $this->person('Asha Rai');
        $message = SupportMessage::create(self::QUESTION + ['name' => 'Maya', 'email' => 'maya@example.test', 'guest' => self::PHONE]);
        SupportMessage::create(['kind' => 'feedback', 'topic' => 'praise', 'rating' => 5, 'message' => 'Lovely <b>app</b>', 'user_id' => $asha->id]);

        $this->get('/admin/messages')->assertRedirect('/admin/login');
        $this->actingAs($admin, 'admin')->get('/admin/messages')->assertOk()
            ->assertSee('Can my tea shop join?')->assertSee('maya@example.test')->assertSee('not signed in')
            ->assertSee('Asha Rai')->assertSee('5.0 of 5')->assertSee('Lovely <b>app</b>');
        $this->get('/admin/messages?kind=feedback')->assertDontSee('Can my tea shop join?');

        $this->put("/admin/messages/{$message->id}", ['done' => 1, 'admin_note' => 'Called her'])->assertRedirect();
        $this->assertSame($admin->id, $message->fresh()->handled_by);
        $this->get('/admin/messages')->assertDontSee('Can my tea shop join?');
        $this->get('/admin/messages?show=done')->assertSee('Called her');
        $this->put("/admin/messages/{$message->id}", ['done' => 0])->assertRedirect();
        $this->assertNull($message->fresh()->handled_at);
    }

    public function test_messages_show_in_the_activity_log_and_leave_with_the_account(): void
    {
        $asha = $this->person('Asha Rai');
        $this->withHeader('X-Guest', self::PHONE)->postJson('/api/v1/messages', ['kind' => 'feedback', 'topic' => 'problem', 'rating' => 2, 'message' => 'Secret words']);
        $log = file_get_contents(collect(glob(config('chiya.activity.path').'/*'))->sole());
        $this->assertStringContainsString('App feedback: A problem, 2 of 5', $log);
        $this->assertStringNotContainsString('Secret words', $log);

        app(AppTracker::class)->claim(self::PHONE, $asha);
        $this->assertSame($asha->id, SupportMessage::sole()->user_id);

        app(AccountService::class)->delete($asha);
        $this->assertSame(0, SupportMessage::count());
    }
}

<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The profile screen: name, password and viewing preferences.
 */
class AccountApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_payload_has_preferences_with_defaults(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/user')
            ->assertJsonPath('data.preferences.autoplay_next', true)
            ->assertJsonPath('data.preferences.new_episode_alerts', true)
            ->assertJsonPath('data.password_changed_at', null);
    }

    public function test_updates_the_name(): void
    {
        $user = User::factory()->create(['email' => 'layla@example.com']);

        $this->actingAs($user)->patchJson('/api/user', ['name' => '  ليلى  ', 'email' => 'other@example.com'])
            ->assertOk()
            ->assertJsonPath('data.name', 'ليلى')
            ->assertJsonPath('data.email', 'layla@example.com'); // the email cannot be changed here

        $this->patchJson('/api/user', ['name' => ''])->assertJsonValidationErrors(['name' => 'اكتب اسمك.']);
        $this->patchJson('/api/user', ['name' => str_repeat('ا', 101)])->assertJsonValidationErrors(['name' => 'الاسم طويل جداً.']);
    }

    public function test_updates_preferences(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patchJson('/api/user/preferences', ['autoplay_next' => false])
            ->assertOk()
            ->assertJsonPath('data.preferences.autoplay_next', false)
            ->assertJsonPath('data.preferences.new_episode_alerts', true);

        $this->patchJson('/api/user/preferences', ['new_episode_alerts' => false, 'unknown' => true])
            ->assertJsonPath('data.preferences', ['autoplay_next' => false, 'new_episode_alerts' => false]);

        $this->patchJson('/api/user/preferences', ['autoplay_next' => 'maybe'])->assertUnprocessable();
    }

    public function test_changes_password_with_the_current_one(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->actingAs($user)->putJson('/api/user/password', [
            'current_password' => 'wrong-pass1',
            'password' => 'newpass456',
            'password_confirmation' => 'newpass456',
        ])->assertJsonValidationErrors(['current_password' => 'كلمة المرور الحالية غير صحيحة.']);

        $this->putJson('/api/user/password', [
            'current_password' => 'secret123',
            'password' => 'newpass',
            'password_confirmation' => 'newpass',
        ])->assertJsonValidationErrors(['password']);

        $this->putJson('/api/user/password', [
            'current_password' => 'secret123',
            'password' => 'newpass456',
            'password_confirmation' => 'newpass456',
        ])->assertOk()->assertJsonPath('message', 'تم تغيير كلمة المرور.');

        $user->refresh();
        $this->assertTrue(Hash::check('newpass456', $user->password));
        $this->assertNotNull($user->password_changed_at);
    }

    public function test_guests_cannot_change_the_account(): void
    {
        $this->patchJson('/api/user', ['name' => 'x'])->assertUnauthorized();
        $this->patchJson('/api/user/preferences', ['autoplay_next' => false])->assertUnauthorized();
        $this->putJson('/api/user/password', [])->assertUnauthorized();
    }
}

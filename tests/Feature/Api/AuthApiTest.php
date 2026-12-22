<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Sign-up, sign-in and password reset for the Siraj web app, which signs in with Sanctum's
 * cookie-based session (no tokens in the browser).
 */
class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Requests from the web app count as first-party: they get a session cookie.
        config(['sanctum.stateful' => ['localhost:5174'], 'app.frontend_url' => 'http://localhost:5174']);
        $this->withHeader('Origin', 'http://localhost:5174');
    }

    private function registration(array $overrides = []): array
    {
        return array_merge([
            'name' => 'ليلى أحمد',
            'email' => 'Layla@Example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'terms' => true,
        ], $overrides);
    }

    public function test_registers_and_signs_in(): void
    {
        $this->postJson('/api/register', $this->registration())
            ->assertCreated()
            ->assertJsonPath('data.name', 'ليلى أحمد')
            ->assertJsonPath('data.email', 'layla@example.com')
            ->assertJsonMissingPath('data.password');

        $this->assertAuthenticated();
        $user = User::firstWhere('email', 'layla@example.com');
        $this->assertTrue(Hash::check('secret123', $user->password));
    }

    public function test_registration_can_be_closed_once_an_account_exists(): void
    {
        config(['auth.registration_open' => false]);
        User::factory()->create();

        $this->postJson('/api/register', $this->registration())
            ->assertForbidden()
            ->assertJsonPath('message', 'إنشاء الحسابات مقفل في هذا الموقع.');

        $this->assertGuest();
        $this->assertSame(1, User::count());
        $this->withHeader('Accept-Language', 'en')->postJson('/api/register', $this->registration())
            ->assertJsonPath('message', 'Sign-ups are closed on this site.');
    }

    public function test_the_first_account_can_sign_up_while_registration_is_closed(): void
    {
        config(['auth.registration_open' => false]);

        $this->postJson('/api/register', $this->registration())->assertCreated();

        $this->assertAuthenticated();
    }

    public function test_registration_rules(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/register', $this->registration(['email' => 'TAKEN@example.com']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'هذا البريد مسجّل لدينا بالفعل.']);

        $this->postJson('/api/register', $this->registration(['password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh']))
            ->assertJsonValidationErrors(['password' => 'يجب أن تحتوي كلمة المرور على رقم واحد على الأقل.']);

        $this->postJson('/api/register', $this->registration(['password' => 'abc12', 'password_confirmation' => 'abc12']))
            ->assertJsonValidationErrors(['password' => 'يجب ألا تقل كلمة المرور عن ٨ أحرف.']);

        $this->postJson('/api/register', $this->registration(['password_confirmation' => 'other1234']))
            ->assertJsonValidationErrors(['password' => 'كلمتا المرور غير متطابقتين.']);

        $this->postJson('/api/register', $this->registration(['terms' => false]))
            ->assertJsonValidationErrors(['terms' => 'يجب الموافقة على الشروط والأحكام وسياسة الخصوصية.']);

        $this->postJson('/api/register', $this->registration(['name' => ' ']))
            ->assertJsonValidationErrors(['name' => 'اكتب اسمك.']);

        $this->assertGuest();
        $this->assertSame(1, User::count());
    }

    public function test_signs_in_with_correct_password_only(): void
    {
        User::factory()->create(['email' => 'layla@example.com', 'password' => 'secret123']);

        $this->postJson('/api/login', ['email' => 'layla@example.com', 'password' => 'wrong-pass1'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.']);
        $this->assertGuest();

        $this->postJson('/api/login', ['email' => ' LAYLA@example.com ', 'password' => 'secret123', 'remember' => true])
            ->assertOk()
            ->assertJsonPath('data.email', 'layla@example.com');
        $this->assertAuthenticated();
    }

    public function test_sign_in_is_throttled_after_five_failures(): void
    {
        User::factory()->create(['email' => 'layla@example.com', 'password' => 'secret123']);

        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/login', ['email' => 'layla@example.com', 'password' => "wrong{$attempt}pass"])->assertUnprocessable();
        }

        $this->postJson('/api/login', ['email' => 'layla@example.com', 'password' => 'secret123'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', fn (string $message) => str_starts_with($message, 'محاولات كثيرة.'));
        $this->assertGuest();
    }

    public function test_current_user_is_null_for_guests(): void
    {
        $this->getJson('/api/user')->assertOk()->assertJsonPath('data', null);

        $user = User::factory()->create(['name' => 'ليلى']);
        $this->actingAs($user)->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.name', 'ليلى');
    }

    public function test_signs_out(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/logout')->assertUnauthorized();

        $this->actingAs($user)->postJson('/api/logout')->assertNoContent();
        $this->assertGuest('web');
    }

    public function test_reset_link_goes_to_the_web_app_and_never_reveals_accounts(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'layla@example.com']);

        $message = 'إذا كان هذا البريد مسجّلاً لدينا، فستصلك رسالة خلال دقائق.';
        $this->postJson('/api/forgot-password', ['email' => 'Layla@example.com'])->assertOk()->assertJsonPath('message', $message);
        $this->postJson('/api/forgot-password', ['email' => 'nobody@example.com'])->assertOk()->assertJsonPath('message', $message);

        Notification::assertSentToTimes($user, ResetPassword::class, 1);
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $mail = $notification->toMail($user);
            $this->assertSame('إعادة تعيين كلمة المرور — سِراج', $mail->subject);
            $this->assertSame('فريق سِراج', $mail->salutation);
            $this->assertStringStartsWith('http://localhost:5174/reset-password?token=', $mail->actionUrl);
            $this->assertStringContainsString('email=layla%40example.com', $mail->actionUrl);

            return true;
        });
    }

    public function test_resets_password_with_a_valid_token(): void
    {
        $user = User::factory()->create(['email' => 'layla@example.com', 'password' => 'secret123']);
        $token = Password::createToken($user);

        $this->postJson('/api/reset-password', [
            'token' => 'not-the-token',
            'email' => 'layla@example.com',
            'password' => 'newpass456',
            'password_confirmation' => 'newpass456',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email' => 'رابط إعادة التعيين غير صالح أو انتهت صلاحيته. اطلب رابطاً جديداً.']);

        $this->postJson('/api/reset-password', [
            'token' => $token,
            'email' => 'layla@example.com',
            'password' => 'newpass456',
            'password_confirmation' => 'newpass456',
        ])->assertOk()->assertJsonPath('message', 'تم تغيير كلمة المرور. سجّل الدخول بكلمة المرور الجديدة.');

        $this->assertTrue(Hash::check('newpass456', $user->fresh()->password));
        $this->assertGuest();
    }
}

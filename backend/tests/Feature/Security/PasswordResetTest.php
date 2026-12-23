<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutDefer();
        Notification::fake();
    }

    private function linkFor(User $user): string
    {
        $this->postJson(route('api.v1.auth.password.forgot'), ['email' => $user->email])->assertOk();
        $url = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $mail) use ($user, &$url): bool {
            $url = $mail->toMail($user)->actionUrl;

            return true;
        });

        return $url;
    }

    /**
     * @return array<string, string>
     */
    private function form(string $url, string $password, ?string $again = null): array
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        return ['token' => basename((string) parse_url($url, PHP_URL_PATH)), 'email' => $query['email'], 'password' => $password, 'password_confirmation' => $again ?? $password];
    }

    public function test_a_student_chooses_a_new_password_from_the_email(): void
    {
        $user = User::factory()->create();
        $url = $this->linkFor($user);

        $page = $this->get($url)->assertOk()->assertSee('Choose a new password')->assertSee($user->email);
        $this->assertStringContainsString("form-action 'self'", (string) $page->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('no-store', (string) $page->headers->get('Cache-Control'));

        $this->post(route('password.update'), $this->form($url, 'brand-new-pass'))->assertOk()->assertSee('Password changed');

        $this->postJson(route('api.v1.auth.login'), ['email' => $user->email, 'password' => 'password'])->assertUnauthorized();
        $this->postJson(route('api.v1.auth.login'), ['email' => $user->email, 'password' => 'brand-new-pass'])->assertOk();
    }

    public function test_the_answer_does_not_tell_whether_an_account_exists(): void
    {
        $user = User::factory()->create();

        $known = $this->postJson(route('api.v1.auth.password.forgot'), ['email' => $user->email])->assertOk()->json();
        $unknown = $this->postJson(route('api.v1.auth.password.forgot'), ['email' => 'nobody@ua.edu.lb'])->assertOk()->json();

        $this->assertSame($known, $unknown);
        Notification::assertCount(1);
    }

    public function test_asking_again_right_away_does_not_flood_the_mailbox(): void
    {
        $user = User::factory()->create();
        foreach (range(1, 3) as $i) {
            $this->postJson(route('api.v1.auth.password.forgot'), ['email' => $user->email])->assertOk();
        }

        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }

    public function test_a_link_works_once_and_for_one_hour(): void
    {
        $user = User::factory()->create();
        $url = $this->linkFor($user);
        $this->post(route('password.update'), $this->form($url, 'brand-new-pass'))->assertOk();
        $this->post(route('password.update'), $this->form($url, 'another-pass-1'))->assertForbidden()->assertSee('This link no longer works');

        $late = User::factory()->create();
        $url = $this->linkFor($late);
        $this->travel(61)->minutes();
        $this->post(route('password.update'), $this->form($url, 'brand-new-pass'))->assertForbidden();
        $this->assertTrue(Hash::check('password', $late->refresh()->password));
    }

    public function test_a_link_cannot_change_someone_elses_password(): void
    {
        $url = $this->linkFor(User::factory()->create());
        $victim = User::factory()->create();

        $this->post(route('password.update'), ['email' => $victim->email] + $this->form($url, 'brand-new-pass'))->assertForbidden();
        $this->assertTrue(Hash::check('password', $victim->refresh()->password));
    }

    public function test_mistakes_in_the_form_are_explained_and_the_link_still_works(): void
    {
        $url = $this->linkFor(User::factory()->create());

        $this->post(route('password.update'), $this->form($url, 'short'))->assertUnprocessable()->assertSee('at least 8 characters');
        $this->post(route('password.update'), $this->form($url, 'brand-new-pass', 'something-else'))->assertUnprocessable()->assertSee('does not match');
        $this->post(route('password.update'), $this->form($url, 'brand-new-pass'))->assertOk();
    }

    public function test_changing_the_password_signs_out_every_other_phone(): void
    {
        $user = User::factory()->create();
        $stolen = JWTAuth::fromUser($user);
        $url = $this->linkFor($user);
        $this->travel(5)->seconds();
        $this->post(route('password.update'), $this->form($url, 'brand-new-pass'))->assertOk();

        $this->withToken($stolen)->getJson(route('api.v1.me'))->assertUnauthorized();
        $this->forgetAuthenticatedRequest();
        $this->withToken($stolen)->postJson(route('api.v1.auth.refresh'))->assertUnauthorized();
        $this->forgetAuthenticatedRequest();

        $this->withToken(JWTAuth::fromUser($user->refresh()))->getJson(route('api.v1.me'))->assertOk();
    }

    public function test_opening_the_link_also_confirms_the_email(): void
    {
        $user = User::factory()->unverified()->create();
        $this->post(route('password.update'), $this->form($this->linkFor($user), 'brand-new-pass'))->assertOk();

        $this->assertTrue($user->refresh()->hasVerifiedEmail());
    }
}

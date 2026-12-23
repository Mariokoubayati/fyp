<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    use RefreshDatabase;

    private function breakMailServer(): void
    {
        Mail::extend('broken', fn () => new class extends AbstractTransport
        {
            protected function doSend(SentMessage $message): void
            {
                throw new TransportException('Connection refused');
            }

            public function __toString(): string
            {
                return 'broken://';
            }
        });
        config(['mail.mailers.broken' => ['transport' => 'broken'], 'mail.default' => 'broken']);
    }

    public function test_api_responses_carry_security_headers_and_are_not_cached(): void
    {
        $response = $this->getJson(route('api.v1.me'))->assertUnauthorized();

        $response->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString("default-src 'none'", (string) $response->headers->get('Content-Security-Policy'));
        $this->assertFalse($response->headers->has('Strict-Transport-Security'));
    }

    public function test_https_responses_tell_browsers_to_stay_on_https(): void
    {
        $this->get('https://localhost/up')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_requests_are_limited_per_student(): void
    {
        $token = JWTAuth::fromUser(User::factory()->create());

        foreach (range(1, 240) as $i) {
            $this->withToken($token)->getJson(route('api.v1.me'))->assertOk();
        }

        $this->withToken($token)->getJson(route('api.v1.me'))->assertTooManyRequests();
    }

    public function test_one_address_cannot_try_passwords_on_many_accounts(): void
    {
        foreach (range(1, 60) as $i) {
            $this->postJson(route('api.v1.auth.login'), ['email' => "student{$i}@ua.edu.lb", 'password' => 'guess-1234'])->assertUnauthorized();
        }

        $this->postJson(route('api.v1.auth.login'), ['email' => 'student61@ua.edu.lb', 'password' => 'guess-1234'])->assertTooManyRequests();
    }

    public function test_sign_up_works_when_the_mail_server_is_down(): void
    {
        $this->breakMailServer();

        $this->postJson(route('api.v1.auth.register'), ['name' => 'Sara', 'email' => 'sara@ua.edu.lb', 'password' => 'Sup3r-secret-pass'])
            ->assertCreated()
            ->assertJsonPath('data.user.email_verified_at', null);
    }

    public function test_resending_says_so_when_the_mail_server_is_down(): void
    {
        $this->breakMailServer();

        $this->withToken(JWTAuth::fromUser(User::factory()->unverified()->create()))
            ->postJson(route('api.v1.auth.verification.resend'))
            ->assertServiceUnavailable()
            ->assertJsonPath('message', 'The email could not be sent right now. Please try again in a few minutes.');
    }

    public function test_opening_the_verification_link_in_a_browser_shows_a_page(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('api.v1.auth.verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

        $this->get($url)->assertOk()->assertSee('Email verified')->assertHeader('Content-Type', 'text/html; charset=utf-8');
        $this->assertTrue($user->refresh()->hasVerifiedEmail());

        $this->travel(2)->hours();
        $this->get($url)->assertForbidden()->assertSee('This link no longer works');
    }

    public function test_demo_accounts_never_reach_a_production_server(): void
    {
        Notification::fake();
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])->assertSuccessful();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseHas('courses', ['code' => 'DBMG125', 'name' => 'Database Design']);

        $this->expectException(RuntimeException::class);
        $this->artisan('db:seed', ['--class' => DemoSeeder::class, '--force' => true])->run();
    }
}

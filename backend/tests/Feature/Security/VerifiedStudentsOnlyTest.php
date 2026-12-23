<?php

namespace Tests\Feature\Security;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\Loan;
use App\Models\User;
use App\Services\Trust\TrustService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

/**
 * Anyone can type an address that ends in @ua.edu.lb. Until it is confirmed, the account
 * must not see other students' personal and financial data or influence anyone's trust score.
 */
class VerifiedStudentsOnlyTest extends TestCase
{
    use RefreshDatabase;

    private function actingWithToken(User $user): static
    {
        $this->forgetAuthenticatedRequest();

        return $this->withToken(JWTAuth::fromUser($user));
    }

    public function test_an_unverified_account_cannot_read_other_students_or_loans(): void
    {
        $student = User::factory()->create();
        $loan = Loan::factory()->create(['borrower_id' => $student->id]);
        $this->actingWithToken(User::factory()->unverified()->create());

        foreach ([
            route('api.v1.users.search', ['search' => $student->name]),
            route('api.v1.users.show', $student),
            route('api.v1.users.trust', $student),
            route('api.v1.loans.index'),
            route('api.v1.loans.show', $loan),
        ] as $url) {
            $this->getJson($url)->assertForbidden();
        }
    }

    public function test_an_unverified_account_can_still_use_its_own_profile(): void
    {
        $this->actingWithToken(User::factory()->unverified()->create());

        $this->getJson(route('api.v1.me'))->assertOk();
        $this->getJson(route('api.v1.me.trust'))->assertOk();
        $this->getJson(route('api.v1.courses.index'))->assertOk();
    }

    public function test_a_seller_cannot_raise_their_score_by_selling_to_fake_accounts(): void
    {
        $seller = User::factory()->create();
        $before = app(TrustService::class)->current($seller)->score;

        foreach (range(1, 3) as $i) {
            $fake = User::factory()->unverified()->create();
            $listing = Listing::factory()->create(['seller_id' => $seller->id]);

            $this->actingWithToken($seller)
                ->postJson(route('api.v1.listings.sold', $listing), ['buyer_id' => $fake->id])
                ->assertUnprocessable()
                ->assertJsonPath('errors.buyer_id.0', 'Pick a student with a verified university email.');
        }

        $this->assertSame($before, app(TrustService::class)->current($seller->refresh())->score);
    }

    public function test_an_unverified_account_cannot_rate_a_seller(): void
    {
        $fake = User::factory()->unverified()->create();
        $listing = Listing::factory()->create(['status' => ListingStatus::Sold, 'buyer_id' => $fake->id, 'sold_at' => now()]);

        $this->actingWithToken($fake)
            ->postJson(route('api.v1.listings.rating.store', $listing), ['stars' => 5])
            ->assertForbidden();

        $this->assertDatabaseCount('listing_ratings', 0);
    }

    public function test_every_route_needs_a_token_except_the_sign_in_routes(): void
    {
        $open = [];

        foreach (Route::getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'api/') && ! in_array('auth:api', $route->gatherMiddleware(), true)) {
                $open[] = $route->getName();
            }
        }

        sort($open);
        $this->assertSame([
            'api.v1.auth.login',
            'api.v1.auth.password.forgot',
            'api.v1.auth.refresh',
            'api.v1.auth.register',
            'api.v1.auth.verification.verify',
        ], $open);
    }
}

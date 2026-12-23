<?php

namespace Tests\Feature\Console\Commands;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PruneUnverifiedAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_removes_only_old_accounts_that_were_never_verified(): void
    {
        $old = User::factory()->unverified()->create(['created_at' => now()->subDays(8)]);
        $recent = User::factory()->unverified()->create(['created_at' => now()->subDays(6)]);
        $verified = User::factory()->create(['created_at' => now()->subYear()]);

        $this->artisan('accounts:prune-unverified')->expectsOutput('Removed 1 unverified account(s).')->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
        $this->assertModelExists($verified);
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerifyEmailController extends Controller
{
    /**
     * Confirm a student's email from the signed link in the verification mail.
     */
    public function __invoke(Request $request, int $id, string $hash): JsonResponse|View
    {
        $user = User::findOrFail($id);

        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403, 'Invalid verification link.');

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        // Students open this link in a browser, so they get a page; API clients get JSON.
        return $request->expectsJson()
            ? response()->json(['message' => 'Email verified.'])
            : view('page', [
                'title' => 'Email verified',
                'message' => 'You are all set. Go back to the UniCircle app to start using it.',
            ]);
    }
}

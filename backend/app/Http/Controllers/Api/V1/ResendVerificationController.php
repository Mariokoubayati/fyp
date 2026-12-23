<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ResendVerificationController extends Controller
{
    /**
     * Send the verification email again.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->hasVerifiedEmail()) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (TransportExceptionInterface $exception) {
                report($exception);

                return response()->json(['message' => 'The email could not be sent right now. Please try again in a few minutes.'], 503);
            }
        }

        return response()->json(['message' => 'Verification link sent.'], 202);
    }
}

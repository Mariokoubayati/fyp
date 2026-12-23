<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

use function Illuminate\Support\defer;

class ForgotPasswordController extends Controller
{
    /**
     * Email a link to choose a new password.
     *
     * The answer is the same whether the account exists or not, and the email is sent after answering,
     * so neither the text nor the waiting time tells a stranger who has an account.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $credentials = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);

        defer(fn () => rescue(fn () => Password::sendResetLink($credentials)));

        return response()->json(['message' => 'If there is an account with this email, we sent a link to choose a new password.']);
    }
}

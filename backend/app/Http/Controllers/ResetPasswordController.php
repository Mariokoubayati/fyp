<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password as PasswordRule;

/**
 * The page behind the link in the "forgot password" email.
 *
 * It uses no session or cookie: the secret token from the email is what protects the form.
 */
class ResetPasswordController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        return $this->form($token, $request->string('email')->toString());
    }

    public function update(Request $request): Response
    {
        $token = $request->string('token')->toString();
        $email = $request->string('email')->toString();

        $validator = Validator::make($request->all(), [
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ]);

        if ($validator->fails()) {
            return $this->form($token, $email, $validator->errors()->first());
        }

        $status = Password::reset($validator->validated() + ['password_confirmation' => $request->input('password_confirmation')], function (User $user, string $password): void {
            $user->forceFill(['password' => $password, 'password_changed_at' => now()])->save();

            // Opening the link proves the mailbox is theirs, exactly like the verification email does.
            if ($user->markEmailAsVerified()) {
                event(new Verified($user));
            }
        });

        return $status === Password::PASSWORD_RESET
            ? response()->view('page', ['title' => 'Password changed', 'message' => 'Open the UniCircle app and sign in with your new password. Other phones were signed out.'])
            : response()->view('page', ['title' => 'This link no longer works', 'message' => 'Password links last one hour and work once. Open the app and tap "Forgot password?" to get a new one.'], 403);
    }

    private function form(string $token, string $email, ?string $error = null): Response
    {
        return response()->view('reset-password', ['token' => $token, 'email' => $email, 'error' => $error], $error === null ? 200 : 422);
    }
}

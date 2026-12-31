<?php

namespace App\Http\Controllers\Auth;

use App\Mail\SiteEmail;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Models\User;
use App\Services\OneTimeCode;

class ForgotPasswordController extends Controller
{
    // Show the single page for email + code
    public function showVerifyPage()
    {
        return view('auth.verify-account-password-reset');
    }

    // Step 1: Send code to email
    public function sendCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $user = User::where('email', $request->email)->first();
        $code = OneTimeCode::issue($this->account($request->email, $user));

        session(['password_reset_email' => $request->email]);

        if ($user && $code) {
            // Send the email after the response so its timing does not show that the account exists
            app()->terminating(function () use ($user, $code) {
                try {
                    Mail::to($user->email)->send(new SiteEmail('Your GameStuff code to log in through email', 'Log in through email', $user->username,
                        ['Use this code to log in to GameStuff without your password. You can then set a new password.'], $code,
                        'If you did not ask for this, ignore this email. Nobody can log in this way without the code.'));
                } catch (\Exception $e) {
                    \Log::error('Failed to send password reset code', ['user_id' => $user->id, 'error' => $e->getMessage()]);
                }
            });
        }

        // The same answer whether or not the account exists or the limit is reached
        return back()->with('status', 'If an account uses this email, a verification code was sent to it. You can request 5 codes per 15 minutes.');
    }

    // Step 2: Verify code and auto-login
    public function verifyCode(Request $request)
    {
        $request->validate([
            'code' => 'required|string|size:6',
        ]);

        $email = session('password_reset_email');

        if (!$email) {
            return back()->with('error', 'Please start again.');
        }

        $user = User::where('email', $email)->first();

        if (!OneTimeCode::check($this->account($email, $user), $request->code) || !$user) {
            return back()->withErrors(['code' => OneTimeCode::FAILED]);
        }

        session()->forget('password_reset_email');

        // The code replaces the password, not the second factor
        if ($user->two_factor_enabled) {
            return app(LoginController::class)->startTwoFactor($request, $user, true);
        }

        // Login user automatically
        Auth::login($user);
        $request->session()->regenerate();

        return app(LoginController::class)->allowPasswordReset($user);
    }

    // Unknown emails are limited too, so they behave the same
    private function account(string $email, ?User $user): string
    {
        return 'reset:' . ($user->id ?? Str::lower($email));
    }
}

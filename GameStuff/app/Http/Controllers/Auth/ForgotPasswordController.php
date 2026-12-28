<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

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

        if (!$user) {
            return back()->withErrors(['email' => 'No account found with this email.']);
        }

        // 6-digit verification code
        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        session([
            'password_reset_email' => $user->email,
            'password_reset_code' => $code,
            'password_reset_sent_at' => now()
        ]);

        // Send plain text email
        Mail::raw("Your GameStuff verification code is: $code", function ($message) use ($user) {
            $message->to($user->email)
                    ->subject('GameStuff Verification Code');
        });

        return back()->with('status', 'Verification code sent to your email.');
    }

    // Step 2: Verify code and auto-login
    public function verifyCode(Request $request)
    {
        $request->validate([
            'code' => 'required|string|size:6',
        ]);

        if (!session()->has('password_reset_email') || !session()->has('password_reset_code')) {
            return back()->with('error', 'Please start again.');
        }

        // Expired after 10 minutes
        if (now()->diffInMinutes(session('password_reset_sent_at')) > 10) {
            session()->forget(['password_reset_email', 'password_reset_code', 'password_reset_sent_at']);
            return back()->with('error', 'Verification code expired. Try again.');
        }

        if ($request->code != session('password_reset_code')) {
            return back()->withErrors(['code' => 'Invalid verification code.']);
        }

        // Login user automatically
        $user = User::where('email', session('password_reset_email'))->first();
        Auth::login($user);

        // Clear session
        session()->forget(['password_reset_email', 'password_reset_code', 'password_reset_sent_at']);

        return redirect()->route('user.dashboard')->with('success', 'Verified! You are now logged in.');
    }
}

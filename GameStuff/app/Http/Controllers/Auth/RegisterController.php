<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\TwoFactorVerificationCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Models\User;

class RegisterController extends Controller
{
    public function showRegistrationForm()
    {
        if (auth()->check()) {
            return redirect()->route('user.dashboard');
        }
        return view('auth.register');
    }

    // Step 1: Accept form -> store pending data -> send code -> redirect to verify page
    public function register(Request $request)
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255', 'unique:users'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // store pending registration (do NOT create user yet)
        session([
            'pending_user' => [
                'username' => $validated['username'],
                'email' => $validated['email'],
                // store hashed password to avoid storing plain text
                'password' => Hash::make($validated['password']),
            ]
        ]);

        // generate & store verification code (6 digits)
        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        session(['register_email_code' => $code, 'register_code_sent_at' => now()]);

        // send code via plain-text email to Gmail
        try {
            Mail::raw("Your GameStuff verification code is: $code", function($message) use ($validated) {
                $message->to($validated['email'])
                        ->subject('GameStuff Account Verification Code');
            });
        } catch (\Exception $e) {
            session()->forget(['pending_user', 'register_email_code', 'register_code_sent_at']);
            return back()->withErrors(['email' => 'Failed to send verification email. Please try again.']);
        }

        // <-- redirect to verify email blade
        return redirect()->route('register.verify.form')
            ->with('status', 'A verification code was sent to your email. Enter it to complete registration.');
    }

    // Step 2: show the verify form (2FA view)
    public function showVerificationForm()
    {
        if (!session()->has('pending_user')) {
            return redirect()->route('register')->with('error', 'Please start registration first.');
        }

        $email = session('pending_user.email');

        return view('auth.verify-email', compact('email'));
    }

    // Optional: resend code while still pending
    public function resendVerificationCode(Request $request)
    {
        if (!session()->has('pending_user')) {
            return redirect()->route('register')->with('error', 'No pending registration found.');
        }

        $pending = session('pending_user');

        // generate new 6-digit code
        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        session(['register_email_code' => $code, 'register_code_sent_at' => now()]);

        try {
            // send code directly via Gmail
            Mail::raw("Your GameStuff verification code is: $code", function($message) use ($pending) {
                $message->to($pending['email'])
                        ->subject('GameStuff Account Verification Code');
            });
        } catch (\Exception $e) {
            return back()->withErrors(['email' => 'Failed to resend verification email.']);
        }

        return back()->with('status', 'A new verification code was sent to your email.');
    }

    // Step 3: verify submitted code -> create user -> login -> clear session
    public function verifyCode(Request $request)
    {
        if (!session()->has('pending_user')) {
            return redirect()->route('register')->with('error', 'Please start registration first.');
        }

        $request->validate(['code' => 'required|string|size:6']);

        $expected = session('register_email_code');

        if (!$expected || hash_equals((string)$expected, (string)$request->code) === false) {
            return back()->withErrors(['code' => 'Invalid verification code.']);
        }

        // create user now
        $data = session('pending_user');

        $user = User::create([
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'user',
        ]);

        // create profile automatically
        $profileCode = str_pad(random_int(0, 99999999), 8, '0', STR_PAD_LEFT);

        $user->profile()->create([
            'profile_code' => $profileCode,
            'bio' => '',
            'location' => '',
            'profile_picture' => null,
        ]);

        // clear pending session
        session()->forget(['pending_user', 'register_email_code', 'register_code_sent_at']);

        // log user in
        auth()->login($user);

        return redirect()->route('user.dashboard')->with('success', 'Account created and verified!');
    }
}
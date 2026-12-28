<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Models\User;
use App\Services\OneTimeCode;
use Illuminate\Support\Str;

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
            'username' => ['required', 'string', 'max:255', 'not_regex:/[<>\/\\\\]/', 'unique:users'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'username.not_regex' => 'The username may not contain < > / or \\.',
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
        $code = OneTimeCode::issue($this->account());
        if (!$code) {
            return back()->withErrors(['email' => OneTimeCode::THROTTLED])->with('error', OneTimeCode::THROTTLED);
        }

        // send code via plain-text email to Gmail
        try {
            Mail::raw("Your GameStuff verification code is: $code", function($message) use ($validated) {
                $message->to($validated['email'])
                        ->subject('GameStuff Account Verification Code');
            });
        } catch (\Exception $e) {
            session()->forget('pending_user');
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
        $code = OneTimeCode::issue($this->account());
        if (!$code) {
            return back()->withErrors(['email' => OneTimeCode::THROTTLED])->with('error', OneTimeCode::THROTTLED);
        }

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

        if (!OneTimeCode::check($this->account(), $request->code)) {
            return back()->withErrors(['code' => OneTimeCode::FAILED]);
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
        session()->forget('pending_user');

        // log user in
        auth()->login($user);
        $request->session()->regenerate();

        return redirect()->route('user.dashboard')->with('success', 'Account created and verified!');
    }

    private function account(): string
    {
        return 'register:' . Str::lower(session('pending_user.email'));
    }
}

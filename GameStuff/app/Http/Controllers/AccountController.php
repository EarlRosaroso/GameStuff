<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail; // Needed for sending the verification code

class AccountController extends Controller
{
    /**
     * Step 1: Validate input, verify current password, store pending change, send code.
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = auth()->user();

        // 1. Verify current password first
        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        // Store NEW hashed password in session
        session([
            'pending_change_type' => 'password',
            'pending_change_data' => Hash::make($request->new_password),
        ]);

        // 2. Generate and send verification code to the CURRENT email
        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        session(['change_verification_code' => $code, 'change_code_sent_at' => now()]);

        try {
            Mail::raw("A request was made to change your GameStuff password. Your verification code is: $code", function($message) use ($user) {
                $message->to($user->email)
                        ->subject('GameStuff Sensitive Account Change Verification');
            });
        } catch (\Exception $e) {
            session()->forget(['pending_change_type', 'pending_change_data', 'change_verification_code', 'change_code_sent_at']);
            return back()->withErrors(['email' => 'Failed to send verification email. Please try again.']);
        }

        // 3. Redirect to the verification form
        return redirect()->route('account.verify.form') // Assuming you create this route
            ->with('status', 'A verification code was sent to your email to confirm the password change.');
    }

    /**
     * Step 1: Validate input, verify current password, store pending change, send code.
     */
    public function changeEmail(Request $request)
    {
        $request->validate([
            'current_password' => ['required'],
            'new_email' => ['required', 'email', 'unique:users,email'],
            'new_email_confirmation' => ['required', 'same:new_email'],
        ]);

        $user = auth()->user();

        // 1. Verify current password first
        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        // Store NEW email in session
        session([
            'pending_change_type' => 'email',
            'pending_change_data' => $request->new_email,
        ]);

        // 2. Generate and send verification code to the CURRENT email
        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        session(['change_verification_code' => $code, 'change_code_sent_at' => now()]);

        try {
            Mail::raw("A request was made to change your GameStuff email to {$request->new_email}. Your verification code is: $code", function($message) use ($user) {
                $message->to($user->email)
                        ->subject('GameStuff Sensitive Account Change Verification');
            });
        } catch (\Exception $e) {
            session()->forget(['pending_change_type', 'pending_change_data', 'change_verification_code', 'change_code_sent_at']);
            return back()->withErrors(['email' => 'Failed to send verification email. Please try again.']);
        }

        // 3. Redirect to the verification form
        return redirect()->route('account.verify.form') // Assuming you create this route
            ->with('status', 'A verification code was sent to your email to confirm the email change.');
    }

    /**
     * Step 2: Show the verification form.
     */
    public function showVerificationForm()
    {
        if (!session()->has('pending_change_type')) {
            return redirect()->route('user.profile')->with('error', 'No pending account changes found.'); // Redirect to profile view
        }

        $email = auth()->user()->email;
        $changeType = session('pending_change_type');

        // You will need to create this view, e.g., 'auth.verify-account-change'
        // It should prompt the user for the 6-digit code and POST to verifyChange
        return view('auth.verify-account-change', compact('email', 'changeType'));
    }

    /**
     * Step 3: Verify submitted code and commit the change to the database.
     */
    public function verifyChange(Request $request)
    {
        // 1. Make sure session data exists
        if (!session()->has('pending_change_type') || !session()->has('change_verification_code')) {
            return redirect()->route('user.profile')->with('error', 'No verification process found.');
        }

        // 2. Check if the code has expired (valid for 10 minutes only)
        if (now()->diffInMinutes(session('change_code_sent_at')) > 10) {
            session()->forget(['pending_change_type', 'pending_change_data', 'change_verification_code', 'change_code_sent_at']);
            return redirect()->route('user.profile')->with('error', 'Verification code expired. Please request a new one.');
        }

        $request->validate(['code' => 'required|string|size:6']);

        $expected = session('change_verification_code');

        if (! $expected || hash_equals((string)$expected, (string)$request->code) === false) {
            return back()->withErrors(['code' => 'Invalid verification code.']);
        }

        $user = auth()->user();
        $changeType = session('pending_change_type');
        $data = session('pending_change_data');
        $message = '';

        // Commit the change based on the type
        if ($changeType === 'password') {
            $user->password = $data; // $data is already hashed
            $user->save();
            $message = 'Password successfully changed and verified!';
        } elseif ($changeType === 'email') {
            $user->email = $data;
            $user->save();
            $message = 'Email successfully changed and verified!';
        } else {
             // Should not happen, but safe fallback
             return redirect()->route('user.profile')->with('error', 'Unknown pending change type.');
        }

        // Clear all pending session data
        session()->forget(['pending_change_type', 'pending_change_data', 'change_verification_code', 'change_code_sent_at']);

        // For email change, you may want to re-authenticate the user or force a login for security.
        return redirect()->route('user.profile')->with('success', $message);
    }

    /**
     * Optional: Resend verification code.
     */
    public function resendCode(Request $request)
    {
        if (!session()->has('pending_change_type')) {
            return redirect()->route('user.profile')->with('error', 'No pending change found to resend a code for.');
        }

        $user = auth()->user();
        $changeType = session('pending_change_type');
        $subject = ($changeType === 'password') ? 'Password Change Verification' : 'Email Change Verification';

        // generate new 6-digit code
        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        session(['change_verification_code' => $code, 'change_code_sent_at' => now()]);

        try {
            Mail::raw("A request was made to confirm your account change. Your NEW verification code is: $code", function($message) use ($user, $subject) {
                $message->to($user->email)
                        ->subject("GameStuff Account Verification Code: $subject");
            });
        } catch (\Exception $e) {
            return back()->withErrors(['email' => 'Failed to resend verification email.']);
        }

        return back()->with('status', 'A new verification code was sent to your email.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Mail\SiteEmail;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail; // Needed for sending the verification code
use App\Services\OneTimeCode;

class AccountController extends Controller
{
    private const PENDING = ['pending_change_type', 'pending_change_data', 'pending_change_from', 'pending_change_approved', 'pending_change_first_password'];

    /**
     * The code's key and address. The key holds the new address, so its code cannot confirm another one.
     */
    private function codeTarget(User $user, ?string $newEmail): array
    {
        return $newEmail ? ["change:{$user->id}:" . strtolower($newEmail), $newEmail] : ["change:{$user->id}", $user->email];
    }

    /**
     * The new address, once the current one has approved the change.
     */
    private function approvedEmail(): ?string
    {
        return session('pending_change_type') === 'email' && session('pending_change_approved') ? session('pending_change_data') : null;
    }

    /**
     * The email for the pending change, the same for a first and a resent code.
     */
    private function codeEmail(User $user, string $code): SiteEmail
    {
        if (session('pending_change_type') === 'password') {
            return session('pending_change_first_password')
                ? new SiteEmail('Your GameStuff code to set a password', 'Set a password', $user->username,
                    ['Use this code to set a password for your GameStuff account.'], $code,
                    'If you did not ask for this, somebody may be signed in to your account through Steam. Change your Steam password now and write to us. No password is set without the code.')
                : new SiteEmail('Your GameStuff code to change your password', 'Change your password', $user->username,
                    ['Use this code to change the password of your GameStuff account.'], $code,
                    'If you did not ask for this, somebody may know your password. Change it now. Your password stays the same without the code.');
        }

        // The new address may belong to somebody else, so it does not get the name
        $approved = $this->approvedEmail();

        return new SiteEmail('Your GameStuff code to change your email', 'Change your email', $approved ? null : $user->username,
            ['Use this code to change the email of your GameStuff account to ' . session('pending_change_data') . '.'], $code,
            $approved ? 'If you did not ask for this, ignore this email. Your address is not used without the code.'
                : 'If you did not ask for this, somebody may know your password. Change it now. Your email stays the same without the code.');
    }

    /**
     * Refuse a change that another session made outdated: the address that has to approve an email change was replaced,
     * or a password was set after a first one was requested without the current password.
     */
    private function refuseOutdatedChange(User $user)
    {
        $changed = match (session('pending_change_type')) {
            'email' => session('pending_change_from', $user->email) !== $user->email ? 'email' : null,
            'password' => session('pending_change_first_password') && !$user->needs_password ? 'password' : null,
            default => null,
        };
        if (!$changed) {
            return null;
        }

        session()->forget(self::PENDING);
        return redirect()->route('user.profile')->with('error', "Your account $changed has changed since this request. Please start again.");
    }

    /**
     * Step 1: Validate input, verify current password, store pending change, send code.
     */
    public function changePassword(Request $request)
    {
        $user = auth()->user();
        $firstPassword = $user->needs_password;
        $passwordReset = $user->canResetPassword();

        if ($firstPassword && $user->hasSteamEmail()) {
            return back()->with('error', 'Please set a real email address first. We send a code to it to confirm your password.');
        }

        $request->validate([
            'current_password' => [$firstPassword || $passwordReset ? 'nullable' : 'required'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // The reset code already proved the email, so no second code
        if ($passwordReset) {
            $user->password = $request->new_password;
            $user->needs_password = false;
            $user->save();
            session()->forget(['password_reset_permission', ...self::PENDING]);

            return redirect()->route('user.profile')->with('success', 'Password successfully changed!');
        }

        // 1. Verify current password first
        if (!$firstPassword && !Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        // 2. Generate and send verification code to the CURRENT email
        $code = OneTimeCode::issue("change:{$user->id}");
        if (!$code) {
            return back()->withErrors(['code' => OneTimeCode::THROTTLED]);
        }

        // Store NEW hashed password in session
        session([
            'pending_change_type' => 'password',
            'pending_change_data' => Hash::make($request->new_password),
            'pending_change_first_password' => $firstPassword,
        ]);

        try {
            Mail::to($user->email)->send($this->codeEmail($user, $code));
        } catch (\Exception $e) {
            session()->forget(self::PENDING);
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
        $user = auth()->user();
        $steamOnly = $user->hasSteamEmail(); // nobody knows its password or reads its current address

        $request->validate([
            'current_password' => [$steamOnly ? 'nullable' : 'required'],
            'new_email' => ['required', 'string', 'email', 'max:255', 'not_regex:/@steam$/iu', 'unique:users,email'],
            'new_email_confirmation' => ['required', 'same:new_email'],
        ], ['new_email.not_regex' => 'Please enter a real email address, not one that ends in @steam.']);

        // 1. Verify current password first
        if (!$steamOnly && !Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        // 2. Generate and send verification code to the CURRENT email, or to the new one of a Steam account
        [$key, $address] = $this->codeTarget($user, $steamOnly ? $request->new_email : null);
        $code = OneTimeCode::issue($key);
        if (!$code) {
            return back()->withErrors(['code' => OneTimeCode::THROTTLED]);
        }

        // Store NEW email in session
        session([
            'pending_change_type' => 'email',
            'pending_change_data' => $request->new_email,
            'pending_change_from' => $user->email,
            'pending_change_approved' => $steamOnly,
        ]);

        try {
            Mail::to($address)->send($this->codeEmail($user, $code));
        } catch (\Exception $e) {
            session()->forget(self::PENDING);
            return back()->withErrors(['email' => 'Failed to send verification email. Please try again.']);
        }

        // 3. Redirect to the verification form
        return redirect()->route('account.verify.form') // Assuming you create this route
            ->with('status', 'A verification code was sent to your ' . ($steamOnly ? 'new' : 'current') . ' email to confirm the email change.');
    }

    /**
     * Step 2: Show the verification form.
     */
    public function showVerificationForm()
    {
        if (!session()->has('pending_change_type')) {
            return redirect()->route('user.profile')->with('error', 'No pending account changes found.'); // Redirect to profile view
        }

        $newEmail = $this->approvedEmail();
        $email = $newEmail ?? auth()->user()->email;
        $changeType = session('pending_change_type');

        // You will need to create this view, e.g., 'auth.verify-account-change'
        // It should prompt the user for the 6-digit code and POST to verifyChange
        return view('auth.verify-account-change', compact('email', 'newEmail', 'changeType'));
    }

    /**
     * Step 3: Verify submitted code and commit the change to the database.
     */
    public function verifyChange(Request $request)
    {
        // 1. Make sure session data exists
        if (!session()->has('pending_change_type')) {
            return redirect()->route('user.profile')->with('error', 'No verification process found.');
        }

        $request->validate(['code' => 'required|string|size:6']);

        $user = auth()->user();

        if ($refused = $this->refuseOutdatedChange($user)) {
            return $refused;
        }

        $newEmail = $this->approvedEmail();
        if (!OneTimeCode::check($this->codeTarget($user, $newEmail)[0], $request->code)) {
            return back()->withErrors(['code' => OneTimeCode::FAILED]);
        }

        $changeType = session('pending_change_type');
        $data = session('pending_change_data');
        $message = '';

        // Commit the change based on the type
        if ($changeType === 'password') {
            $user->password = $data; // $data is already hashed
            $user->needs_password = false;
            $user->save();
            $message = 'Password successfully changed and verified!';
        } elseif ($changeType === 'email') {
            if (!$newEmail) {
                // The current address approved the change, now the new one has to
                session(['pending_change_approved' => true]);
                return $this->resendCode($request);
            }

            $user->email = $newEmail;
            try {
                $user->save();
            } catch (UniqueConstraintViolationException $e) {
                session()->forget(self::PENDING);
                return redirect()->route('user.profile')->with('error', 'This email address is already in use. Please choose another one.');
            }
            $message = 'Email successfully changed and verified!';
        } else {
             // Should not happen, but safe fallback
             return redirect()->route('user.profile')->with('error', 'Unknown pending change type.');
        }

        // Clear all pending session data
        session()->forget(self::PENDING);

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

        if ($refused = $this->refuseOutdatedChange($user)) {
            return $refused;
        }

        // generate new 6-digit code
        $newEmail = $this->approvedEmail();
        [$key, $address] = $this->codeTarget($user, $newEmail);
        $code = OneTimeCode::issue($key);
        if (!$code) {
            return back()->withErrors(['code' => OneTimeCode::THROTTLED]);
        }

        try {
            Mail::to($address)->send($this->codeEmail($user, $code));
        } catch (\Exception $e) {
            return back()->withErrors(['email' => 'Failed to resend verification email.']);
        }

        return back()->with('status', 'A new verification code was sent to your ' . ($newEmail ? 'new email.' : 'email.'));
    }
}

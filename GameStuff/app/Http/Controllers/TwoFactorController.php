<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use App\Mail\SiteEmail;
use App\Services\OneTimeCode;

class TwoFactorController extends Controller
{
    public function showSetupForm(Request $request)
    {
        return view('user.profile.2fa-setup');
    }

    public function sendVerificationCode(Request $request)
    {
        $email = $request->input('email');

        if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'success' => false,
                'message' => 'Please provide a valid email address.'
            ], 422);
        }

        // Moving the codes to another email would get around the password needed to disable 2FA
        if ($request->user()->two_factor_enabled) {
            return response()->json([
                'success' => false,
                'message' => 'Two-factor authentication is already enabled. Disable it first to use another email.'
            ], 409);
        }

        return $this->sendCode($request, $email);
    }

    public function resendCode(Request $request)
    {
        $email = $request->session()->get('2fa_setup_email');

        if (!$email) {
            return response()->json([
                'success' => false,
                'message' => 'No pending verification found. Please start over.'
            ], 400);
        }

        return $this->sendCode($request, $email);
    }

    private function sendCode(Request $request, string $email)
    {
        $code = OneTimeCode::issue("setup:{$request->user()->id}");

        if (!$code) {
            return response()->json(['success' => false, 'message' => OneTimeCode::THROTTLED], 429);
        }

        $request->session()->put('2fa_setup_email', $email);

        try {
            // The user can enter any address, so only their own gets the name
            $username = $email === $request->user()->email ? $request->user()->username : null;
            Mail::to($email)->send(new SiteEmail('Your GameStuff code to turn on two-factor authentication', 'Turn on two-factor authentication', $username, [
                'Use this code to turn on two-factor authentication for your GameStuff account.',
                'Time: ' . now()->format('F j, Y \a\t g:i A') . "\nIP address: " . $request->ip(),
            ], $code, 'If you did not ask for this, somebody may be signed in to your account. Change your GameStuff and Steam passwords now. '
                . 'If you do not use GameStuff, ignore this email. Nothing changes without the code.'));

            return response()->json([
                'success' => true,
                'message' => 'Verification code sent to your email!',
                'email' => $email // Return unmasked email
            ]);
        } catch (\Exception $e) {
            \Log::error('❌ 2FA Email Failed', [
                'error' => $e->getMessage(),
                'user_id' => $request->user()->id
            ]);

            // Fallback for development environment
            if (app()->environment('local')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Development mode: Email failed, but your code is ' . $code,
                    'email' => $email,
                    'dev_code' => $code,
                    'note' => 'In production, this would be sent via email'
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Failed to send verification code. Please try again later.'
            ], 500);
        }
    }

    public function enable(Request $request)
    {
        $request->validate([
            'code' => 'required|digits:6'
        ]);

        $user = $request->user();
        $email = $request->session()->get('2fa_setup_email');

        if (!$email || $user->two_factor_enabled || !OneTimeCode::check("setup:{$user->id}", $request->code)) {
            return back()->withErrors(['code' => OneTimeCode::FAILED]);
        }

        try {
            // Generate recovery codes
            $recoveryCodes = $this->generateRecoveryCodes();

            // Enable 2FA
            $user->update([
                'two_factor_enabled' => true,
                'two_factor_type' => 'email',
                'two_factor_email' => $email,
                'two_factor_recovery_codes' => $recoveryCodes,
            ]);

            $request->session()->forget('2fa_setup_email');

            \Log::info('✅ 2FA Enabled Successfully', ['user_id' => $user->id]);

            return redirect()->route('user.profile', $user)
                ->with('status', 'Two-factor authentication enabled successfully!')
                ->with('recovery_codes', $recoveryCodes); // You can show recovery codes to user

        } catch (\Exception $e) {
            \Log::error('❌ 2FA Enable Failed', [
                'error' => $e->getMessage(),
                'user_id' => $request->user()->id
            ]);

            return back()->withErrors(['code' => 'Failed to enable two-factor authentication. Please try again.']);
        }
    }

    public function disable(Request $request)
    {
        $request->validate([
            'password' => 'required|current_password',
        ]);

        try {
            $request->user()->update([
                'two_factor_enabled' => false,
                'two_factor_type' => null,
                'two_factor_email' => null,
                'two_factor_recovery_codes' => null,
            ]);

            \Log::info('✅ 2FA Disabled', ['user_id' => $request->user()->id]);

            return back()->with('status', 'Two-factor authentication disabled successfully!');
        } catch (\Exception $e) {
            \Log::error('❌ 2FA Disable Failed', [
                'error' => $e->getMessage(),
                'user_id' => $request->user()->id
            ]);

            return back()->withErrors(['error' => 'Failed to disable two-factor authentication.']);
        }
    }

    public function generateNewRecoveryCodes(Request $request)
    {
        try {
            $recoveryCodes = $this->generateRecoveryCodes();
            $request->user()->update([
                'two_factor_recovery_codes' => $recoveryCodes,
            ]);

            \Log::info('✅ New Recovery Codes Generated', ['user_id' => $request->user()->id]);

            return back()->with('status', 'New recovery codes generated successfully!')
                         ->with('recovery_codes', $recoveryCodes);
        } catch (\Exception $e) {
            \Log::error('❌ Recovery Codes Generation Failed', [
                'error' => $e->getMessage(),
                'user_id' => $request->user()->id
            ]);

            return back()->withErrors(['error' => 'Failed to generate new recovery codes.']);
        }
    }

    private function generateRecoveryCodes()
    {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = Str::random(10) . '-' . Str::random(10);
        }
        return $codes;
    }
}
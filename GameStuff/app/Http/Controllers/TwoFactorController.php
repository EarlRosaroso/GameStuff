<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use App\Mail\TwoFactorVerificationCode;

class TwoFactorController extends Controller
{
    public function showSetupForm(Request $request)
    {
        return view('user.profile.2fa-setup');
    }

    public function sendVerificationCode(Request $request)
    {
        \Log::info('🔐 2FA Send Code Request Started', [
            'user_id' => $request->user()->id,
            'request_data' => $request->all(),
            'content_type' => $request->header('Content-Type')
        ]);

        try {
            // Validate email - handle both JSON and form data
            $email = $request->input('email');
            
            if (!$email) {
                \Log::warning('2FA: No email provided in request');
                return response()->json([
                    'success' => false,
                    'message' => 'Email address is required.'
                ], 422);
            }

            // Validate email format
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                \Log::warning('2FA: Invalid email format', ['email' => $email]);
                return response()->json([
                    'success' => false,
                    'message' => 'Please provide a valid email address.'
                ], 422);
            }

            $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            
            // Store in cache
            Cache::put('2fa_email_code_' . $request->user()->id, [
                'code' => $code,
                'email' => $email,
                'attempts' => 0
            ], 600); // 10 minutes

            \Log::info('🔐 2FA Code Generated', [
                'email' => $email,
                'user_id' => $request->user()->id,
                'code' => $code
            ]);

            try {
                // Send the actual email
                \Log::info("Attempting to send 2FA email to: {$email}");

                Mail::send('emails.two-factor-code', ['code' => $code], function ($message) use ($email) {
                    $message->to($email)
                            ->subject('Your Two-Factor Authentication Code - GameStuff');
                });

                \Log::info('✅ 2FA Email Sent Successfully', ['email' => $email]);

                return response()->json([
                    'success' => true,
                    'message' => 'Verification code sent to your email!',
                    'email' => $email // Return unmasked email
                ]);

            } catch (\Exception $mailException) {
                \Log::error('❌ 2FA Email Failed', [
                    'error' => $mailException->getMessage(),
                    'email' => $email,
                    'user_id' => $request->user()->id
                ]);

                // Fallback for development environment
                if (config('app.env') === 'local' || config('app.debug')) {
                    \Log::info('🎯 2FA Development Fallback - Returning code directly', [
                        'email' => $email,
                        'code' => $code
                    ]);

                    return response()->json([
                        'success' => true,
                        'message' => 'Development mode: Email failed, but your code is ' . $code,
                        'email' => $email,
                        'dev_code' => $code,
                        'note' => 'In production, this would be sent via email'
                    ]);
                }

                // In production, return error
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to send verification code. Please try again later.'
                ], 500);
            }

        } catch (\Exception $e) {
            \Log::error('❌ 2FA Send Code Failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => $request->user()->id
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to process verification request. Please try again.'
            ], 500);
        }
    }

    public function resendCode(Request $request)
    {
        \Log::info('🔐 2FA Resend Code Request', ['user_id' => $request->user()->id]);

        try {
            $cachedData = Cache::get('2fa_email_code_' . $request->user()->id);
            
            if (!$cachedData) {
                \Log::warning('2FA Resend: No cached data found');
                return response()->json([
                    'success' => false,
                    'message' => 'No pending verification found. Please start over.'
                ], 400);
            }

            // Generate new code
            $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            
            // Update cache with new code
            Cache::put('2fa_email_code_' . $request->user()->id, [
                'code' => $code,
                'email' => $cachedData['email'],
                'attempts' => 0
            ], 600);

            \Log::info('🔐 2FA Resend Code Generated', [
                'email' => $cachedData['email'],
                'code' => $code
            ]);

            try {
                // Send the email
                \Log::info("Attempting to resend 2FA email to: {$cachedData['email']}");

                Mail::send('emails.two-factor-code', ['code' => $code], function ($message) use ($cachedData) {
                    $message->to($cachedData['email'])
                            ->subject('Your Two-Factor Authentication Code - GameStuff');
                });

                \Log::info('✅ 2FA Resend Email Sent');

                return response()->json([
                    'success' => true,
                    'message' => 'New verification code sent!',
                    'email' => $cachedData['email'] // Return unmasked email
                ]);

            } catch (\Exception $mailException) {
                \Log::error('❌ 2FA Resend Email Failed', [
                    'error' => $mailException->getMessage(),
                    'email' => $cachedData['email'],
                    'user_id' => $request->user()->id
                ]);

                // Fallback for development environment
                if (config('app.env') === 'local' || config('app.debug')) {
                    \Log::info('🎯 2FA Resend Development Fallback - Returning code directly', [
                        'email' => $cachedData['email'],
                        'code' => $code
                    ]);

                    return response()->json([
                        'success' => true,
                        'message' => 'Development mode: New code is ' . $code,
                        'email' => $cachedData['email'],
                        'dev_code' => $code,
                        'note' => 'In production, this would be sent via email'
                    ]);
                }

                return response()->json([
                    'success' => false,
                    'message' => 'Failed to resend verification code. Please try again later.'
                ], 500);
            }

        } catch (\Exception $e) {
            \Log::error('❌ 2FA Resend Failed', [
                'error' => $e->getMessage(),
                'user_id' => $request->user()->id
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to resend verification code.'
            ], 500);
        }
    }

    public function enable(Request $request)
    {
        \Log::info('🔐 2FA Enable Request', [
            'user_id' => $request->user()->id,
            'code_provided' => $request->input('code')
        ]);

        $request->validate([
            'code' => 'required|digits:6'
        ]);

        try {
            $cachedData = Cache::get('2fa_email_code_' . $request->user()->id);
            
            if (!$cachedData) {
                \Log::warning('2FA Enable: No cached data found');
                return back()->withErrors(['code' => 'Verification session expired. Please request a new code.']);
            }

            // Check attempts
            if ($cachedData['attempts'] >= 3) {
                Cache::forget('2fa_email_code_' . $request->user()->id);
                \Log::warning('2FA Enable: Too many attempts', ['user_id' => $request->user()->id]);
                return back()->withErrors(['code' => 'Too many failed attempts. Please request a new code.']);
            }

            // Verify code
            if ($cachedData['code'] === $request->code) {
                // Generate recovery codes
                $recoveryCodes = $this->generateRecoveryCodes();
                
                // Enable 2FA
                $user = $request->user();
                $user->update([
                    'two_factor_enabled' => true,
                    'two_factor_type' => 'email',
                    'two_factor_email' => $cachedData['email'],
                    'two_factor_recovery_codes' => $recoveryCodes,
                ]);

                // Clear cache
                Cache::forget('2fa_email_code_' . $user->id);

                \Log::info('✅ 2FA Enabled Successfully', [
                    'user_id' => $user->id,
                    'email' => $cachedData['email']
                ]);

                return redirect()->route('user.profile', $user)
                    ->with('status', 'Two-factor authentication enabled successfully!')
                    ->with('recovery_codes', $recoveryCodes); // You can show recovery codes to user

            } else {
                // Increment attempts
                $cachedData['attempts']++;
                Cache::put('2fa_email_code_' . $request->user()->id, $cachedData, 600);

                $attemptsLeft = 3 - $cachedData['attempts'];
                \Log::warning('2FA Enable: Invalid code', [
                    'user_id' => $request->user()->id,
                    'attempts_left' => $attemptsLeft,
                    'expected_code' => $cachedData['code'],
                    'provided_code' => $request->code
                ]);
                
                return back()->withErrors(['code' => "Invalid verification code. {$attemptsLeft} attempts remaining."]);
            }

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
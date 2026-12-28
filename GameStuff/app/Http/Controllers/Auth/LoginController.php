<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    /**
     * Show the login form.
     *
     * @return \Illuminate\View\View
     */
    public function showLoginForm()
    {
        if (auth()->check()) {
            if (auth()->user()->is_admin) {
                return redirect()->route('admin.dashboard');
            } else {
                return redirect()->route('user.dashboard');
            }
        }
        return view('guest.login');
    }

    /**
    * Handle an authentication attempt.
    *
    * @param \Illuminate\Http\Request $request
    * @return \Illuminate\Http\RedirectResponse
    */
    public function login(Request $request)
    {
        // Validate the login credentials
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|min:8',
        ], [
            'password.min' => 'Invalid credentials.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('login')->withErrors($validator)->withInput();
        }

        // Attempt to authenticate the user
        if (Auth::attempt(['email' => $request->email, 'password' => $request->password], $request->remember)) {
            $user = Auth::user();
            
            \Log::info('🔐 User authenticated, checking 2FA', [
                'user_id' => $user->id,
                'two_factor_enabled' => $user->two_factor_enabled,
                'email' => $user->email
            ]);
            
            // Check if user has 2FA enabled
            if ($user->two_factor_enabled) {
                // Check if device is trusted
                $isTrusted = $this->isDeviceTrusted($user, $request);
                
                \Log::info('🔐 Device trust status', [
                    'user_id' => $user->id,
                    'is_trusted' => $isTrusted
                ]);
                
                if ($isTrusted) {
                    \Log::info('🔐 Device is trusted, skipping 2FA', ['user_id' => $user->id]);
                    // Device is trusted, no need for 2FA - proceed to dashboard
                } else {
                    \Log::info('🔐 2FA is enabled, device not trusted - forcing verification', ['user_id' => $user->id]);
                    return $this->handleTwoFactorAuthentication($request, $user);
                }
            } else {
                \Log::info('🔐 2FA not enabled, proceeding to dashboard', ['user_id' => $user->id]);
            }

            // Check if the logged-in user is an admin
            if ($user->is_admin) {
                return redirect()->route('admin.dashboard');
            }

            // Regular user
            return redirect()->route('user.dashboard');
        } else {
            return redirect()->route('login')->with('error', 'Invalid credentials');
        }
    }

    /**
     * Handle 2FA for users who have it enabled
     */
    protected function handleTwoFactorAuthentication(Request $request, $user)
    {
        \Log::info('🔐 Starting 2FA process', ['user_id' => $user->id]);

        // Generate 6-digit code
        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        
        // Store code and user ID in cache for 10 minutes
        Cache::put('2fa_login_code_' . $user->id, [
            'code' => $code,
            'user_id' => $user->id,
            'login_type' => 'regular',
            'remember' => $request->has('remember'),
            'attempts' => 0
        ], 600);

        try {
            // Send the verification code via email
            $targetEmail = $user->two_factor_email ?: $user->email;
            
            \Log::info('🔐 Attempting to send 2FA email', [
                'user_id' => $user->id,
                'email' => $targetEmail,
                'code' => $code
            ]);

            Mail::send('emails.two-factor-login', ['code' => $code], function ($message) use ($targetEmail) {
                $message->to($targetEmail)
                        ->subject('Your Login Verification Code - GameStuff');
            });

            \Log::info('✅ 2FA email sent successfully', ['email' => $targetEmail]);

            // Store user ID in session for 2FA verification
            $request->session()->put([
                '2fa_user_id' => $user->id, 
                '2fa_login_type' => 'regular',
                '2fa_remember' => $request->has('remember')
            ]);
            
            // Logout the user (they'll be fully logged in after 2FA verification)
            Auth::logout();
            
            \Log::info('✅ User logged out, redirecting to 2FA verification', ['user_id' => $user->id]);
            
            return redirect()->route('2fa.verify')
                ->with('status', 'We\'ve sent a verification code to your email. Please enter it to complete login.');

        } catch (\Exception $e) {
            \Log::error('❌ Failed to send 2FA login code', [
                'error' => $e->getMessage(),
                'user_id' => $user->id,
                'email' => $targetEmail ?? 'unknown'
            ]);
            
            // Fallback: Show code in development
            if (config('app.env') === 'local' || config('app.debug')) {
                \Log::info('🎯 2FA Development Fallback - Showing code directly', [
                    'user_id' => $user->id,
                    'code' => $code
                ]);
                
                // Store user ID in session for 2FA verification
                $request->session()->put([
                    '2fa_user_id' => $user->id, 
                    '2fa_login_type' => 'regular',
                    '2fa_remember' => $request->has('remember')
                ]);
                
                Auth::logout();
                
                return redirect()->route('2fa.verify')
                    ->with('status', 'Development mode: Your verification code is ' . $code)
                    ->with('warning', 'Email sending failed: ' . $e->getMessage());
            } else {
                // In production, allow login but log the error
                \Log::error('2FA email failed in production', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage()
                ]);
                
                if ($user->is_admin) {
                    return redirect()->route('admin.dashboard')
                        ->with('warning', 'Logged in (2FA email failed to send)');
                }
                return redirect()->route('user.dashboard')
                    ->with('warning', 'Logged in (2FA email failed to send)');
            }
        }
    }

    /**
     * Show the 2FA verification form
     */
    public function showVerificationForm()
    {
        $userId = session('2fa_user_id');
        
        \Log::info('🔐 Showing 2FA verification form', [
            'session_user_id' => $userId
        ]);

        if (!$userId) {
            return redirect()->route('login')
                ->with('error', 'No pending verification found. Please login again.');
        }
        
        return view('auth.2fa-verify');
    }

    /**
 * Verify the 2FA code
 */
public function verifyTwoFactor(Request $request)
{
    $request->validate([
        'code' => 'required|digits:6'
    ]);

    $userId = $request->session()->get('2fa_user_id');
    $loginType = $request->session()->get('2fa_login_type');
    $remember = $request->session()->get('2fa_remember', false);
    
    \Log::info('🔐 Verifying 2FA code', [
        'user_id' => $userId,
        'code_provided' => $request->code,
        'remember_device' => $request->has('remember_device'),
        'remember_device_value' => $request->remember_device
    ]);

    if (!$userId) {
        return redirect()->route('login')
            ->with('error', 'Verification session expired. Please login again.');
    }

    $cachedData = Cache::get('2fa_login_code_' . $userId);
    
    if (!$cachedData) {
        return redirect()->route('login')
            ->with('error', 'Verification code expired. Please login again.');
    }

    // Check attempts
    if ($cachedData['attempts'] >= 3) {
        Cache::forget('2fa_login_code_' . $userId);
        $request->session()->forget(['2fa_user_id', '2fa_login_type', '2fa_remember']);
        return redirect()->route('login')
            ->with('error', 'Too many failed attempts. Please login again.');
    }

    // Verify code
    if ($cachedData['code'] === $request->code) {
        // Login the user
        Auth::loginUsingId($userId, $remember);
        
        $user = Auth::user();
        
        // Mark device as trusted ONLY if "remember device" is explicitly checked
        if ($request->has('remember_device') && $request->remember_device == '1') {
            $this->markDeviceAsTrusted($user, $request);
            \Log::info('✅ Device marked as trusted', [
                'user_id' => $user->id,
                'device_id' => $this->getDeviceId($request)
            ]);
        } else {
            \Log::info('🔐 Device NOT marked as trusted - checkbox was not checked', [
                'user_id' => $user->id
            ]);
        }
        
        // Clear cache and session
        Cache::forget('2fa_login_code_' . $userId);
        $request->session()->forget(['2fa_user_id', '2fa_login_type', '2fa_remember']);

        \Log::info('✅ 2FA verification successful', ['user_id' => $userId]);
        
        // Redirect based on user type
        if ($user->is_admin) {
            return redirect()->route('admin.dashboard')
                ->with('status', 'Login successful!' . ($request->has('remember_device') ? ' This device will be remembered for 30 days.' : ''));
        }
        
        return redirect()->route('user.dashboard')
            ->with('status', 'Login successful!' . ($request->has('remember_device') ? ' This device will be remembered for 30 days.' : ''));

    } else {
        // Increment attempts
        $cachedData['attempts']++;
        Cache::put('2fa_login_code_' . $userId, $cachedData, 600);

        $attemptsLeft = 3 - $cachedData['attempts'];
        
        \Log::warning('❌ 2FA verification failed', [
            'user_id' => $userId,
            'attempts_left' => $attemptsLeft,
            'expected_code' => $cachedData['code'],
            'provided_code' => $request->code
        ]);
        
        return back()->withErrors(['code' => "Invalid verification code. {$attemptsLeft} attempts remaining."]);
    }
}

    /**
     * Mark device as trusted
     */
    protected function markDeviceAsTrusted($user, Request $request)
    {
        try {
            $trustedDevices = $user->trusted_devices ?? [];
            
            // Ensure it's an array
            if (!is_array($trustedDevices)) {
                $trustedDevices = [];
            }
            
            $deviceId = $this->getDeviceId($request);
            
            // Remove existing entry for this device
            $trustedDevices = array_filter($trustedDevices, function($device) use ($deviceId) {
                return is_array($device) && isset($device['device_id']) && $device['device_id'] !== $deviceId;
            });
            
            // Add new trusted device (30 days validity)
            $trustedDevices[] = [
                'device_id' => $deviceId,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'trusted_at' => now()->toDateTimeString(),
                'trusted_until' => now()->addDays(30)->toDateTimeString(),
            ];
            
            $user->update(['trusted_devices' => $trustedDevices]);
            
        } catch (\Exception $e) {
            \Log::error('Error marking device as trusted', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Check if the current device is trusted
     */
    protected function isDeviceTrusted($user, Request $request)
    {
        try {
            $trustedDevices = $user->trusted_devices ?? [];
            
            // Ensure it's an array
            if (!is_array($trustedDevices)) {
                return false;
            }
            
            $deviceId = $this->getDeviceId($request);
            
            foreach ($trustedDevices as $device) {
                // Skip if device entry is invalid
                if (!is_array($device) || !isset($device['device_id']) || !isset($device['trusted_until'])) {
                    continue;
                }
                
                if ($device['device_id'] === $deviceId) {
                    // Check if device is still valid (30 days)
                    if (strtotime($device['trusted_until']) > time()) {
                        return true;
                    }
                }
            }
            
            return false;
        } catch (\Exception $e) {
            \Log::error('Error checking trusted devices', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Generate a unique device ID based on browser fingerprint
     */
    protected function getDeviceId(Request $request)
    {
        $components = [
            $request->userAgent(),
            $request->ip(),
            $request->header('Accept-Language'),
        ];
        
        return hash('sha256', implode('|', $components));
    }

    /**
     * Resend 2FA code
     */
    public function resendTwoFactorCode(Request $request)
    {
        $userId = $request->session()->get('2fa_user_id');
        
        \Log::info('🔐 Resending 2FA code', ['user_id' => $userId]);

        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Session expired. Please login again.'
            ], 400);
        }

        $user = \App\Models\User::find($userId);
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found.'
            ], 400);
        }

        // Generate new code
        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        
        // Update cache with new code
        Cache::put('2fa_login_code_' . $userId, [
            'code' => $code,
            'user_id' => $userId,
            'login_type' => $request->session()->get('2fa_login_type', 'regular'),
            'remember' => $request->session()->get('2fa_remember', false),
            'attempts' => 0
        ], 600);

        try {
            $targetEmail = $user->two_factor_email ?: $user->email;
            
            \Log::info('🔐 Resending 2FA email', [
                'user_id' => $userId,
                'email' => $targetEmail,
                'code' => $code
            ]);

            Mail::send('emails.two-factor-login', ['code' => $code], function ($message) use ($targetEmail) {
                $message->to($targetEmail)
                        ->subject('Your Login Verification Code - GameStuff');
            });

            \Log::info('✅ 2FA resend email sent successfully');

            return response()->json([
                'success' => true,
                'message' => 'New verification code sent to your email!'
            ]);

        } catch (\Exception $e) {
            \Log::error('❌ Failed to resend 2FA login code', [
                'error' => $e->getMessage(),
                'user_id' => $userId
            ]);

            // Fallback for development
            if (config('app.env') === 'local' || config('app.debug')) {
                return response()->json([
                    'success' => true,
                    'message' => 'New code (development): ' . $code
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Failed to resend code. Please try again.'
            ], 500);
        }
    }

    /**
     * Log the user out of the application.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function logout()
    {
        Auth::logout();
        return redirect('/');
    }

    public function showDashboard()
    {   
        if (Auth::check()) {
            return view('user.dashboard');
        }
        return redirect('/login');
    }
}
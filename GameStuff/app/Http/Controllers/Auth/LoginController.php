<?php

namespace App\Http\Controllers\Auth;

use App\Mail\SiteEmail;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\User;
use App\Services\OneTimeCode;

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

        // Count every try for this account from this address; a successful one clears the count
        $limitKey = 'login:' . $this->limitAccount($request->email) . '|' . $request->ip();
        if (OneTimeCode::locked($limitKey, fn () => RateLimiter::hit($limitKey)) > 5) {
            return redirect()->route('login')
                ->with('error', 'Too many login attempts. Please try again in a minute.');
        }

        // Only check the password here: with 2FA nobody is logged in before the code is verified
        if (!Auth::validate(['email' => $request->email, 'password' => $request->password])) {
            return redirect()->route('login')->with('error', 'Invalid credentials');
        }

        RateLimiter::clear($limitKey);
        $user = Auth::getLastAttempted();

        // Check if user has 2FA enabled
        if ($user->two_factor_enabled && !$this->isDeviceTrusted($user, $request)) {
            return $this->startTwoFactor($request, $user);
        }

        Auth::login($user, $request->filled('remember'));
        $request->session()->regenerate();
        $request->session()->forget(['password_reset_permission', '2fa_password_reset']); // regenerate() keeps them

        return redirect()->route($user->is_admin ? 'admin.dashboard' : 'user.dashboard');
    }

    /**
     * The same account for every spelling that the database treats as the same email. Unknown emails follow
     * the same rules, otherwise the limit would show which emails have an account.
     */
    private function limitAccount(string $email): string
    {
        return User::where('email', $email)->value('id')
            // Without the weight of trailing spaces, which are ignored when comparing
            ?? preg_replace('/(0209)+$/', '', DB::selectOne(
                'select hex(weight_string(convert(? using utf8mb4) collate utf8mb4_unicode_ci)) as email',
                [$email]
            )->email);
    }

    /**
     * Send a login code and ask for it. The user stays logged out until it is verified.
     */
    public function startTwoFactor(Request $request, User $user, bool $passwordReset = false)
    {
        [$sent, $message] = $this->sendTwoFactorCode($user);

        // Store user ID in session for 2FA verification
        $request->session()->put([
            '2fa_user_id' => $user->id,
            '2fa_remember' => $request->filled('remember'),
            '2fa_password_reset' => $passwordReset,
        ]);
        $request->session()->forget('password_reset_permission');

        return redirect()->route('2fa.verify')->with($sent ? 'status' : 'error', $message);
    }

    /**
     * Let the user, just logged in with a password reset code, set a new password without the current one.
     */
    public function allowPasswordReset(User $user)
    {
        session(['password_reset_permission' => ['user_id' => $user->id, 'expires_at' => now()->addMinutes(15)->timestamp]]);

        return redirect(route('user.profile') . '#settings')
            ->with('status', 'You are now logged in. Please set a new password within 15 minutes.');
    }

    /**
     * Email a new login code. Returns [sent, message for the user].
     */
    private function sendTwoFactorCode(User $user): array
    {
        $code = OneTimeCode::issue("login:{$user->id}");

        if (!$code) {
            return [false, 'No code was sent: too many were requested. Use a recovery code or try again in 15 minutes.'];
        }

        try {
            $targetEmail = $user->two_factor_email ?: $user->email;

            Mail::to($targetEmail)->send(new SiteEmail('Your GameStuff sign-in code', 'Finish signing in', $user->username, [
                'Use this code to sign in to GameStuff.',
                'Time: ' . now()->format('F j, Y \a\t g:i A') . "\nIP address: " . request()->ip(),
            ], $code, 'If you are not signing in, somebody may have your GameStuff password, your Steam account or your email. Change those passwords now. This sign-in does not work without the code.'));

            return [true, 'We\'ve sent a verification code to your email. Please enter it to complete login.'];
        } catch (\Exception $e) {
            \Log::error('❌ Failed to send 2FA login code', [
                'error' => $e->getMessage(),
                'user_id' => $user->id,
            ]);

            // Fallback: Show code in development
            if (app()->environment('local')) {
                return [true, 'Development mode: email failed, your verification code is ' . $code];
            }

            return [false, 'No code was sent. Use a recovery code or try again later.'];
        }
    }

    /**
     * Show the 2FA verification form
     */
    public function showVerificationForm()
    {
        if (!session('2fa_user_id')) {
            return redirect()->route('login')
                ->with('error', 'No pending verification found. Please login again.');
        }
        
        return view('auth.2fa-verify');
    }

    /**
 * Verify the emailed 2FA code or a recovery code. When both are sent, only the recovery code is checked.
 */
public function verifyTwoFactor(Request $request)
{
    $isRecovery = $request->has('recovery_code');

    if ($isRecovery) {
        // $request->validate() would save the refused recovery code in the session
        $validator = Validator::make($request->all(), ['recovery_code' => 'required|string|max:64']);

        if ($validator->fails()) {
            return back()->withErrors($validator);
        }
    } else {
        $request->validate([
            'code' => 'bail|required|string|digits:6'
        ]);
    }

    $userId = $request->session()->get('2fa_user_id');

    if (!$userId) {
        return redirect()->route('login')
            ->with('error', 'Verification session expired. Please login again.');
    }

    $verified = $isRecovery
        ? OneTimeCode::checkRecovery("login:{$userId}", $userId, $request->recovery_code)
        : OneTimeCode::check("login:{$userId}", $request->code);

    if (!$verified) {
        \Log::warning('❌ 2FA verification failed', ['user_id' => $userId]);

        return back()->withErrors([$isRecovery ? 'recovery_code' : 'code' => OneTimeCode::FAILED]);
    }

    // Login the user
    $user = Auth::loginUsingId($userId, $request->session()->get('2fa_remember', false));
    $request->session()->regenerate();
    $passwordReset = $request->session()->pull('2fa_password_reset');
    $request->session()->forget(['2fa_user_id', '2fa_remember', 'password_reset_permission']);

    // Mark device as trusted ONLY if "remember device" is explicitly checked
    if ($request->has('remember_device') && $request->remember_device == '1') {
        $this->markDeviceAsTrusted($user, $request);
    }

    if ($passwordReset) {
        return $this->allowPasswordReset($user);
    }

    // Redirect based on user type
    return redirect()->route($user->is_admin ? 'admin.dashboard' : 'user.dashboard')
        ->with('success', 'Login successful!' . ($request->has('remember_device') ? ' This device will be remembered for 30 days.' : ''));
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

        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Session expired. Please login again.'
            ], 400);
        }

        $user = User::find($userId);
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found.'
            ], 400);
        }

        [$sent, $message] = $this->sendTwoFactorCode($user);

        return response()->json(['success' => $sent, 'message' => $message], $sent ? 200 : 429);
    }

    /**
     * Log the user out of the application.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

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
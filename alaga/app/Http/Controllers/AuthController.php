<?php
namespace App\Http\Controllers;

use App\Models\BhsStation;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    public function showLogin() { return view('auth.login'); }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $key = Str::lower($data['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $s = RateLimiter::availableIn($key);
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => "Too many failed attempts. Please wait {$s} second(s) and try again."]);
        }

        $user = User::where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 60);
            return back()->withInput($request->only('email'))->withErrors(['email' => 'These credentials do not match our records.']);
        }
        if ($user->approval_status === 'pending') {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'Your account is waiting for administrator approval.']);
        }
        if ($user->approval_status === 'rejected' || ! $user->is_active) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'This account is inactive. Please contact the administrator.']);
        }

        RateLimiter::clear($key);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    public function showRegister()
    {
        return view('auth.register', ['stations' => BhsStation::where('is_active', true)
            ->where('facility_type', BhsStation::TYPE_BHS)->orderBy('name')->get()]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'bhs_station_id' => ['required', \Illuminate\Validation\Rule::exists('bhs_stations', 'id')
                ->where('facility_type', BhsStation::TYPE_BHS)->where('is_active', true)],
            'password' => ['required', 'confirmed', PasswordRule::min(12)],
        ]);
        User::create([
            'name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'],
            'bhs_station_id' => $data['bhs_station_id'], 'role' => 'bhs_personnel',
            'approval_status' => 'pending', 'is_active' => true,
        ]);
        return redirect()->route('login')->with('status', 'Account created. You can log in after the administrator approves it and assigns your role.');
    }

    public function showForgot() { return view('auth.forgot'); }

    public function sendReset(Request $request)
    {
        $data = $request->validate(['email' => 'required|email']);
        $email = Str::lower(trim($data['email']));

        if (! $this->resetCodeDeliveryConfigured()) {
            return back()->withInput()->withErrors([
                'email' => __('Password reset email is not configured. Please contact an administrator.'),
            ]);
        }

        $sendKey = $this->resetRateKey('send', $email, $request);
        if (RateLimiter::tooManyAttempts($sendKey, 3)) {
            return back()->withInput()->withErrors([
                'email' => __('Too many code requests. Please wait 15 minutes before trying again.'),
            ]);
        }
        RateLimiter::hit($sendKey, 900);

        $request->session()->put('password_reset_email', $email);
        $user = User::where('email', $email)->first();
        if ($user) {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            Cache::put($this->resetCodeCacheKey($email), Hash::make($code), now()->addMinutes(10));
            Mail::raw(
                __('Your ALAGA verification code is :code. It expires in 10 minutes. If you did not request this, ignore this email.', ['code' => $code]),
                fn ($message) => $message->to($email)->subject(__('ALAGA password reset code'))
            );
        }

        return redirect()->route('password.code')->with(
            'status',
            __('If that email is registered, a verification code has been sent. The code expires in 10 minutes.')
        );
    }

    public function showResetCode(Request $request)
    {
        $email = $request->session()->get('password_reset_email');
        if (! is_string($email) || $email === '') {
            return redirect()->route('password.request');
        }

        return view('auth.verify-code');
    }

    public function resetWithCode(Request $request)
    {
        $email = $request->session()->get('password_reset_email');
        if (! is_string($email) || $email === '') {
            return redirect()->route('password.request');
        }

        $verifyKey = $this->resetRateKey('verify', $email, $request);
        if (RateLimiter::tooManyAttempts($verifyKey, 5)) {
            return back()->withErrors([
                'code' => __('Too many incorrect codes. Request a new code.'),
            ]);
        }
        RateLimiter::hit($verifyKey, 600);

        $data = $request->validate([
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)],
        ], [
            'password.confirmed' => __('The new password confirmation does not match.'),
            'password.min' => __('The new password must be at least 12 characters.'),
        ]);

        $cacheKey = $this->resetCodeCacheKey($email);
        $hashedCode = Cache::get($cacheKey);
        $user = User::where('email', $email)->first();
        if (! is_string($hashedCode) || ! $user || ! Hash::check($data['code'], $hashedCode)) {
            if (RateLimiter::tooManyAttempts($verifyKey, 5)) {
                Cache::forget($cacheKey);
            }

            return back()->withErrors([
                'code' => __('That code is invalid or expired. Request a new one.'),
            ])->withInput($request->except(['password', 'password_confirmation']));
        }

        $user->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ])->save();
        event(new PasswordReset($user));

        Cache::forget($cacheKey);
        RateLimiter::clear($verifyKey);
        $request->session()->forget('password_reset_email');
        $request->session()->regenerate();

        return redirect()->route('login')->with('status', __('Your password has been reset. You can now sign in.'));
    }

    private function resetCodeDeliveryConfigured(): bool
    {
        $mailerName = config('mail.default');
        $mailer = config("mail.mailers.{$mailerName}", []);
        $transport = $mailer['transport'] ?? $mailerName;

        if (in_array($transport, ['log', 'array'], true)) {
            return false;
        }

        if ($transport === 'smtp' && (empty($mailer['host']) || empty($mailer['username']) || empty($mailer['password']))) {
            return false;
        }

        return ! ($transport === 'failover' && array_intersect(['log', 'array'], $mailer['mailers'] ?? []));
    }

    private function resetRateKey(string $action, string $email, Request $request): string
    {
        return 'password-reset-' . $action . ':' . hash('sha256', $email . '|' . $request->ip());
    }

    private function resetCodeCacheKey(string $email): string
    {
        return 'password-reset-code:' . hash('sha256', $email);
    }
}

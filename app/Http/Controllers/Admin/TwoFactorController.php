<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController extends Controller
{
    public function __construct(private Google2FA $g2fa)
    {
    }

    public function setup(Request $request)
    {
        $user = $request->user();
        if ($user->hasTwoFactor()) {
            return redirect('/admin');
        }
        if (! $user->two_factor_secret) {
            $user->forceFill(['two_factor_secret' => $this->g2fa->generateSecretKey(32)])->save();
        }
        $uri = $this->g2fa->getQRCodeUrl(config('app.name', 'KHULO'), $user->email, $user->two_factor_secret);
        $svg = (new Writer(new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd)))->writeString($uri);

        return view('admin.two-factor-setup', ['qr' => $svg, 'secret' => $user->two_factor_secret]);
    }

    public function confirm(Request $request)
    {
        $request->validate(['code' => 'required|digits:6']);
        $user = $request->user();
        $this->throttle($request);
        if (! $user->two_factor_secret || ! $this->g2fa->verifyKey($user->two_factor_secret, $request->input('code'))) {
            return back()->withErrors(['code' => 'That code is not correct. Check your phone clock and try again.']);
        }
        $codes = collect(range(1, 8))->map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)))->all();
        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => array_map(fn ($c) => Hash::make($c), $codes),
        ])->save();
        session(['khulo.2fa' => $user->id]);

        return view('admin.two-factor-codes', ['codes' => $codes]);
    }

    public function challenge(Request $request)
    {
        return $request->user()->hasTwoFactor() ? view('admin.two-factor-challenge') : redirect()->route('admin.2fa.setup');
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => 'required|string|max:20']);
        $user = $request->user();
        $this->throttle($request);
        $code = trim($request->input('code'));

        $ok = ctype_digit($code) && strlen($code) === 6 && $this->g2fa->verifyKey($user->two_factor_secret, $code);
        if (! $ok) { // recovery code
            $codes = $user->two_factor_recovery_codes ?? [];
            foreach ($codes as $i => $hash) {
                if (Hash::check(Str::lower($code), $hash)) {
                    unset($codes[$i]);
                    $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
                    $ok = true;
                    break;
                }
            }
        }
        if (! $ok) {
            return back()->withErrors(['code' => 'That code is not correct.']);
        }
        RateLimiter::clear($this->key($request));
        session(['khulo.2fa' => $user->id]);

        return redirect()->intended('/admin');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/admin/login');
    }

    private function key(Request $request): string
    {
        return '2fa:'.$request->user()->id.':'.$request->ip();
    }

    private function throttle(Request $request): void
    {
        $key = $this->key($request);
        if (RateLimiter::tooManyAttempts($key, 6)) {
            abort(429, 'Too many attempts. Wait a minute and try again.');
        }
        RateLimiter::hit($key, 60);
    }
}

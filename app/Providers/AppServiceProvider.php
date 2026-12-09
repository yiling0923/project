<?php

namespace App\Providers;

use App\Auth\PmsUserProvider;
use App\Listeners\AuthEventSubscriber;
use App\Models\SystemSetting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureProxies();
        $this->configureAuth();
        // limit for every web request (bootstrap/app.php): per signed-in person, else per address (2026-11-25)
        \Illuminate\Support\Facades\RateLimiter::for('web', fn (\Illuminate\Http\Request $r) => \Illuminate\Cache\RateLimiting\Limit::perMinute(600)->by($r->user()?->id ?: $r->ip()));
    }

    /**
     * Behind Cloudflare / a load balancer (staging, 2026-12-01): the server sees plain http from the proxy, so links,
     * Livewire's /livewire/update and the /sync poll were built as http:// and the browser blocked them (mixed content).
     *  - APP_URL starts with https → every generated URL is https.
     *  - TRUSTED_PROXIES=cloudflare (or a comma list, or *) → read X-Forwarded-* from those proxies only, so the real
     *    visitor address is used for sign-in history and the per-address limits. Empty (local) = trust nobody.
     */
    protected function configureProxies(): void
    {
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        $proxies = trim((string) config('pms.trusted_proxies', ''));
        if ($proxies === '') {
            return;
        }

        TrustProxies::at(match ($proxies) {
            '*' => '*',
            'cloudflare' => self::CLOUDFLARE_IPS,
            default => array_map('trim', explode(',', $proxies)),
        });
    }

    /** Cloudflare's published edge ranges (https://www.cloudflare.com/ips/). */
    private const CLOUDFLARE_IPS = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
        '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
        '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
        '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    /**
     * Login system: Remember me provider, auth logging, reset-link URL (username, not email).
     */
    protected function configureAuth(): void
    {
        Auth::provider('pms', fn ($app, array $config) => new PmsUserProvider($app['hash'], $config['model']));
        Event::subscribe(AuthEventSubscriber::class);
        ResetPassword::createUrlUsing(fn (User $user, string $token) => route('password.reset', ['token' => $token, 'username' => $user->username]));

        $this->applySettings();
    }

    /**
     * Global Settings, applied to every request:
     *  - Timezone (General): every time is shown and saved in it (default Singapore, user 2026-12-01)
     *  - Company name / short line / logo letters (General): sidebar, page titles, sign-in page
     *  - Session timeout (Security): sign out after this many minutes without activity
     */
    protected function applySettings(): void
    {
        try {
            $tz = SystemSetting::timezone();
            config(['app.timezone' => $tz]);
            date_default_timezone_set($tz);
            config(['pms.company' => SystemSetting::company()]);
            $minutes = (int) SystemSetting::get('session_timeout', 0);
            if ($minutes > 0) {
                config(['session.lifetime' => $minutes]);
            }
        } catch (\Throwable) {
            // database not ready yet (first install / migrations): keep the .env / config values
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        // One password rule everywhere a password is set (reset link, first sign-in, My profile › Security), decided 2026-11-21:
        // at least 8 characters, with an uppercase letter, a lowercase letter, a number and a symbol (e.g. _ - ! @).
        // At most 64, because bcrypt only reads the first 72 bytes. The live server also refuses passwords found in public data leaks.
        Password::defaults(function (): Password {
            // the shortest length follows Global Settings › Security (8 by default)
            $min = 8;
            try {
                $min = SystemSetting::passwordMin();
            } catch (\Throwable) {
            }
            $rule = Password::min($min)->max(64)->mixedCase()->numbers()->symbols();

            return app()->isProduction() ? $rule->uncompromised() : $rule;
        });
    }
}

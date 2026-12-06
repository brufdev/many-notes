<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Setting;
use App\Services\FilesystemManager;
use Carbon\CarbonImmutable;
use Exception;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Email;
use Inertia\ExceptionResponse;
use Inertia\Inertia;
use Override;
use SocialiteProviders\Auth0\Provider as Auth0Provider;
use SocialiteProviders\Authelia\Provider as AutheliaProvider;
use SocialiteProviders\Authentik\Provider as AuthentikProvider;
use SocialiteProviders\Azure\Provider as AzureProvider;
use SocialiteProviders\Keycloak\Provider as KeycloakProvider;
use SocialiteProviders\Manager\SocialiteWasCalled;
use SocialiteProviders\OpenIDConnect\Provider as OpenIDConnectProvider;
use SocialiteProviders\PocketID\Provider as PocketIDProvider;
use SocialiteProviders\Zitadel\Provider as ZitadelProvider;
use Throwable;

final class AppServiceProvider extends ServiceProvider
{
    /** Register any application services. */
    #[Override]
    public function register(): void
    {
        $this->bindSettings();
        $this->bindFilesystem();
    }

    /** Bootstrap any application services. */
    public function boot(): void
    {
        $this->configureDates();
        $this->configureModels();
        $this->configureResources();
        $this->configureValidation();
        $this->configureNotifications();
        $this->configureRateLimiting();
        $this->configureVite();
        $this->configureSocialite();
        $this->configureInertiaExceptions();
        $this->checkForUpdates();
    }

    /** Bind the application's settings singleton. */
    private function bindSettings(): void
    {
        $this->app->singleton(Setting::class, function () {
            try {
                $setting = Setting::firstOrCreate();

                if ($setting->wasRecentlyCreated) {
                    $setting->refresh();
                }

                return $setting;
            } catch (Throwable) {
                $setting = new Setting();

                $setting->fill([
                    'registration' => true,
                    'auto_update_check' => true,
                ]);

                return $setting;
            }
        });
    }

    /** Bind a filesystem manager that allows Unicode format characters in paths. */
    private function bindFilesystem(): void
    {
        $this->app->singleton('filesystem', fn(Application $app): FilesystemManager => new FilesystemManager($app));
    }

    /** Configure the application's dates. */
    private function configureDates(): void
    {
        Date::use(CarbonImmutable::class);
    }

    /** Configure the application's models. */
    private function configureModels(): void
    {
        Model::unguard();
        Model::shouldBeStrict();
    }

    /** Configure the application's resources. */
    private function configureResources(): void
    {
        JsonResource::withoutWrapping();
    }

    /** Configure the application's validation rules. */
    private function configureValidation(): void
    {
        Email::defaults(fn(): Email => Rule::email()
            ->withNativeValidation()
            ->rules(['string', 'max:255', 'lowercase']));
    }

    /** Configure the application's rate limiters. */
    private function configureRateLimiting(): void
    {
        $demoLimitReached = function (): RedirectResponse {
            Inertia::flash('error', __('Too many demos started. Try again soon.'));

            return redirect(route('login', absolute: false));
        };

        RateLimiter::for('demo', fn(Request $request): array => [
            Limit::perMinute(10)->by('minute:' . $request->ip())->response($demoLimitReached),
            Limit::perHour(60)->by('hour:' . $request->ip())->response($demoLimitReached),
        ]);
        RateLimiter::for('invites', fn(Request $request): array => [
            Limit::perMinute(10)->by('minute:' . $request->user()?->id),
            Limit::perHour(50)->by('hour:' . $request->user()?->id),
        ]);
    }

    /** Configure the application's notifications. */
    private function configureNotifications(): void
    {
        ResetPassword::createUrlUsing(function (mixed $user, string $token): string {
            /** @var CanResetPassword $user */
            $path = route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false);

            return mb_rtrim(config()->string('app.url'), '/') . $path;
        });
    }

    /** Configure the application's Vite instance. */
    private function configureVite(): void
    {
        Vite::useAggressivePrefetching();
    }

    /** Configure Laravel Socialite extra providers. */
    private function configureSocialite(): void
    {
        Event::listen(function (SocialiteWasCalled $event): void {
            $event->extendSocialite('auth0', Auth0Provider::class);
        });
        Event::listen(function (SocialiteWasCalled $event): void {
            $event->extendSocialite('authelia', AutheliaProvider::class);
        });
        Event::listen(function (SocialiteWasCalled $event): void {
            $event->extendSocialite('authentik', AuthentikProvider::class);
        });
        Event::listen(function (SocialiteWasCalled $event): void {
            $event->extendSocialite('azure', AzureProvider::class);
        });
        Event::listen(function (SocialiteWasCalled $event): void {
            $event->extendSocialite('keycloak', KeycloakProvider::class);
        });
        Event::listen(function (SocialiteWasCalled $event): void {
            $event->extendSocialite('oidc', OpenIDConnectProvider::class);
        });
        Event::listen(function (SocialiteWasCalled $event): void {
            $event->extendSocialite('pocketid', PocketIDProvider::class);
        });
        Event::listen(function (SocialiteWasCalled $event): void {
            $event->extendSocialite('zitadel', ZitadelProvider::class);
        });
    }

    /** Render Inertia error pages so failures stay inside the app shell. */
    private function configureInertiaExceptions(): void
    {
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response): ?ExceptionResponse {
            if (request()->is('api/*') || request()->expectsJson()) {
                return null;
            }

            if (config('app.debug') && $response->statusCode() >= 500) {
                return null;
            }

            if (!in_array($response->statusCode(), [403, 404, 419, 500, 503], true)) {
                return null;
            }

            return $response->render('Error', [
                'status' => $response->statusCode(),
            ]);
        });
    }

    /** Check for updates. */
    private function checkForUpdates(): void
    {
        if ($this->app->runningInConsole()) {
            return;
        }

        $autoUpdateCheck = $this->app->make(Setting::class)->auto_update_check;
        $cachedLatestVersion = Cache::get('app:latest_version');

        if (!$autoUpdateCheck || $cachedLatestVersion !== null) {
            return;
        }

        defer(function (): void {
            $githubApiUrl = 'https://api.github.com/repos/brufdev/many-notes/releases/latest';
            $defaultVersion = '0.0.0';

            try {
                $response = Http::retry(3, 100)->get($githubApiUrl);
                /** @var string $latestVersion */
                $latestVersion = $response->successful()
                    ? $response->json('tag_name', $defaultVersion)
                    : $defaultVersion;
            } catch (Exception) {
                $latestVersion = $defaultVersion;
            }

            Cache::put('app:latest_version', mb_ltrim($latestVersion, 'v'), now()->addHours(24));
        });
    }
}

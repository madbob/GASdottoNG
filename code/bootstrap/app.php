<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
    )

    ->withEvents(discover: false)
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->use([
            \App\Http\Middleware\CheckInstall::class,
            \Illuminate\Foundation\Http\Middleware\InvokeDeferredCallbacks::class,
            \Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance::class,
            \Illuminate\Http\Middleware\ValidatePostSize::class,
            \App\Http\Middleware\TrimStrings::class,
        ]);

        $middleware->web(replace: [
            \Illuminate\Cookie\Middleware\EncryptCookies::class => \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class => \App\Http\Middleware\VerifyCsrfToken::class,
        ]);

        $middleware->group('jobs', [
            \App\Http\Middleware\SetLanguage::class,
        ]);

        $middleware->group('commonuser', [
            \App\Http\Middleware\MaintainanceMode::class,
            \App\Http\Middleware\SetLanguage::class,
            \App\Http\Middleware\InactiveUser::class,
            \App\Http\Middleware\EnforcePassword::class,
            \App\Http\Middleware\ActIntoGas::class,
        ]);

        $middleware->alias([
            'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
            'nodebugbar' => \App\Http\Middleware\DisableDebugBar::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withSchedule(function (Schedule $schedule) {
        /*
            Le istanze su gasdotto.net vengono gestite con l'apposito script
            cron_daily.sh per evitare sovrapposizioni sugli orari di esecuzione.
            Se si fa qualche modifica nell'elenco di questi comandi, apportare
            le stesse modifiche nel suddetto script
        */
        if (config('gasdotto.network', false) === false) {
            $schedule->command('check:fees')->daily();
            $schedule->command('close:orders')->daily();
            $schedule->command('open:orders')->daily();
            $schedule->command('remind:orders')->daily();
            $schedule->command('auth:clear-resets')->daily();

            $schedule->command('clean:caches')->monthly();
        }
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->context(function () {
            $url = request()->getRequestUri();
            return $url ? ['url' => $url] : [];
        });
    })->create();

if (global_multi_installation()) {
    $env_file = envFile();
    if (file_exists(base_path() . '/' . $env_file) == false) {
        exit('Non sembra esistere nessuna istanza con questo nome. Visita <a href="http://gasdotto.net">gasdotto.net</a> per registrarne gratuitamente una!');
    }

    $app->loadEnvironmentFrom($env_file);
}

return $app;

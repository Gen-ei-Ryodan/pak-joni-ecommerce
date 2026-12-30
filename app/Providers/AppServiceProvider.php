<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use App\Auth\GlobalPasswordResetProvider;
use App\Auth\GlobalUserProvider;
use Illuminate\Support\Facades\Auth;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Auth::provider('jomoto_global', fn ($app, array $config) => new GlobalUserProvider($app['hash'], $config['model']));
        Auth::provider('jomoto_global_reset', fn ($app, array $config) => new GlobalPasswordResetProvider($app['hash'], $config['model']));

        \Filament\Tables\Table::configureUsing(fn (\Filament\Tables\Table $table) => $table
            ->filtersFormColumns(1)->filtersFormMaxHeight('65vh'));

        Paginator::defaultView('pagination.simple-dark');

        $livewireTmp = Storage::disk('local')->path('livewire-tmp');
        if (! is_dir($livewireTmp)) {
            mkdir($livewireTmp, 0755, true);
        }

        RateLimiter::for('midtrans-webhook', function ($job) {
            return Limit::perMinute(60);
        });

        RateLimiter::for('auth', function ($job) {
            return Limit::perMinute(10)->by($job->ip());
        });

        // Endpoint status pembayaran di-poll tiap 3-5 detik (12-20/menit) dan
        // berbagi bucket dengan generate QR. Limit lama 10/menit membuat request
        // ke-11 balik 429 HTML -> JS `r.json()` gagal -> alert "Gagal terhubung
        // ke server" saat klik Bayar Sekarang.
        RateLimiter::for('payment-actions', function ($job) {
            return Limit::perMinute(60)->by($job->user()?->id ?: $job->ip());
        });

        // Catat aktivitas login pelanggan / user
        Event::listen(Login::class, function (Login $event) {
            if ($event->user instanceof User) {
                $event->user->recordLogin(request()?->ip());
            }
        });
    }
}

<?php

namespace App\Providers;

use App\Models\Pembayaran;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Support\ServiceProvider;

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
        ViewFacade::composer('admin.partials.sidebar', function (View $view): void {
            $view->with(
                'pendingPaymentCount',
                Pembayaran::query()->whereIn('status_verifikasi', Pembayaran::PENDING_STATUSES)->count(),
            );
        });
    }
}

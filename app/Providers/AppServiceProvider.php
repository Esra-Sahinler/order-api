<?php

namespace App\Providers;

use App\Payment\MockPaymentAdapter;
use App\Payment\PaymentAdapterInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            PaymentAdapterInterface::class,
            MockPaymentAdapter::class,
        );
    }

    public function boot(): void
    {
        //
    }
}

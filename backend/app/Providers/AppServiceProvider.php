<?php

namespace App\Providers;

use App\Models\Permintaan;
use App\Policies\PermintaanPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Permintaan::class, PermintaanPolicy::class);
        Paginator::useBootstrapFive();
    }
}

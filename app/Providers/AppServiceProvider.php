<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        Paginator::defaultView('components.pagination');

        Gate::define('kelola-inventaris', fn (User $user) => $user->can('kelola kamar'));
        Gate::define('kelola-tarif', fn (User $user) => $user->can('kelola tipe kamar'));
        Gate::define('kelola-konfigurasi', fn (User $user) => $user->can('kelola pengaturan hotel'));
        Gate::define('lihat-operasional-kamar', fn (User $user) => $user->can('kelola kamar') || $user->can('ubah status kamar'));
    }
}
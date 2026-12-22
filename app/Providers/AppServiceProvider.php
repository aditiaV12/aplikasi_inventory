<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\InventorySettings;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(InventorySettings::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Sesuai pemetaan otoritas: Petugas tidak memiliki akses ke konfigurasi sistem
        Gate::define('manage-settings', fn (User $user) => $user->role === UserRole::Admin);

        View::composer('layouts.app', function ($view) {
            $user = auth()->user();

            $view->with([
                'inventorySettings' => app(InventorySettings::class),
                'topbarNotifications' => $user
                    ? app(NotificationService::class)->forUser($user)
                    : collect(),
            ]);
        });
    }
}

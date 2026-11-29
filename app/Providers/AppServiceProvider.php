<?php

namespace App\Providers;

use App\Services\BillStore;
use App\Services\TableStore;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TableStore::class, function (): TableStore {
            return new TableStore((string) config('tables.storage_path'), true);
        });

        $this->app->singleton(BillStore::class, function (): BillStore {
            return new BillStore((string) config('tables.bills_storage_path'));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}

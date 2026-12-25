<?php

namespace App\Providers;

use App\Domain\Empresa\CurrentEmpresa;
use App\Domain\Face\FaceVerifier;
use App\Domain\Face\FakeFaceVerifier;
use App\Domain\Face\RemoteFaceVerifier;
use App\Domain\Geo\FakeLocationValidator;
use App\Domain\Geo\GeofenceLocationValidator;
use App\Domain\Geo\LocationValidator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CurrentEmpresa::class);

        if ($this->app->environment('testing')) {
            $this->app->singleton(FaceVerifier::class, FakeFaceVerifier::class);
            $this->app->singleton(LocationValidator::class, FakeLocationValidator::class);
        } else {
            $this->app->singleton(FaceVerifier::class, RemoteFaceVerifier::class);
            $this->app->singleton(LocationValidator::class, GeofenceLocationValidator::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}

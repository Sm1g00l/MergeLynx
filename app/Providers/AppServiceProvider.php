<?php

namespace App\Providers;

use App\Application\UseCases\ValidateDatasetsUseCase;
use App\Domain\Reports\ReportSerializer;
use App\Domain\Validation\MissingRecordsRule;
use App\Infrastructure\Services\DatasetLoader;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register ReportSerializer as singleton
        $this->app->singleton(ReportSerializer::class, function () {
            return new ReportSerializer();
        });

        // Register DatasetLoader as singleton
        $this->app->singleton(DatasetLoader::class, function () {
            return new DatasetLoader();
        });

        // Register ValidateDatasetsUseCase with default rules
        $this->app->bind(ValidateDatasetsUseCase::class, function () {
            return new ValidateDatasetsUseCase([
                new MissingRecordsRule(),
            ]);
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

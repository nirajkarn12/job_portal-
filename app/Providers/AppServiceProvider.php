<?php

namespace App\Providers;

use App\Models\JobCategory;
use App\Models\WebsiteSetting;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;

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
        ViewFacade::composer([
            'layouts.public',
            'contact',
            'jobs.home',
            'jobs.index',
            'jobs.show',
            'companies.index',
            'companies.show',
            'trainings.index',
            'trainings.show',
        ], function (View $view): void {
            $view->with('websiteSettings', WebsiteSetting::current());
        });

        ViewFacade::composer('layouts.public', function (View $view): void {
            $view->with('navigationCategories', JobCategory::query()
                ->whereHas('jobs', fn ($jobs) => $jobs
                    ->where('status', 'published')
                    ->whereHas('company', fn ($companies) => $companies->where('is_active', true)))
                ->orderBy('name')
                ->limit(8)
                ->get(['name', 'slug']));
        });
    }
}

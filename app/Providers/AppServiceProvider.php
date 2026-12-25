<?php

namespace App\Providers;

use App\Models\BlogPost;
use App\Models\JobCategory;
use App\Models\Training;
use App\Models\WebsiteSetting;
use App\Services\CareerPassport\CareerAssessmentProvider;
use App\Services\CareerPassport\OpenAiCareerAssessmentProvider;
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
        $this->app->bind(CareerAssessmentProvider::class, OpenAiCareerAssessmentProvider::class);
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
            'blogs.index',
            'trainings.index',
            'trainings.show',
        ], function (View $view): void {
            $view->with('websiteSettings', WebsiteSetting::current());
        });

        ViewFacade::composer('layouts.public', function (View $view): void {
            $view->with([
                'navigationCategories' => JobCategory::query()
                    ->whereHas('jobs', fn ($jobs) => $jobs
                        ->where('status', 'published')
                        ->whereHas('company', fn ($companies) => $companies->where('is_active', true)))
                    ->orderBy('name')
                    ->limit(8)
                    ->get(['name', 'slug']),
                'navigationTrainings' => Training::query()
                    ->where('status', 'published')
                    ->whereDate('ends_on', '>=', today())
                    ->with('media')
                    ->orderBy('starts_on')
                    ->limit(4)
                    ->get(),
                'navigationBlogPosts' => BlogPost::published()
                    ->with('media')
                    ->orderByDesc('published_at')
                    ->orderByDesc('created_at')
                    ->limit(4)
                    ->get(),
            ]);
        });
    }
}

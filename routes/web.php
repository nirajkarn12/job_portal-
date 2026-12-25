<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccountNotificationController;
use App\Http\Controllers\AccountProfileController;
use App\Http\Controllers\CareerPassportController;
use App\Http\Controllers\Admin\AdminSessionController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\BlogPostController as AdminBlogPostController;
use App\Http\Controllers\Admin\CompanyController;
use App\Http\Controllers\Admin\JobApplicationController;
use App\Http\Controllers\Admin\JobCategoryController;
use App\Http\Controllers\Admin\JobController;
use App\Http\Controllers\Admin\LocationImageController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\SponsoredAdvertisementController;
use App\Http\Controllers\Admin\TrainerController;
use App\Http\Controllers\Admin\TrainingController;
use App\Http\Controllers\Admin\TrainingRegistrationController as AdminTrainingRegistrationController;
use App\Http\Controllers\Admin\WebsiteSettingController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\JobPortalController;
use App\Http\Controllers\SavedJobController;
use App\Http\Controllers\TrainingCatalogController;
use App\Http\Controllers\TrainingRegistrationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [JobPortalController::class, 'home'])->name('home');
Route::get('/footer-logo', [JobPortalController::class, 'footerLogo'])->name('website.footer-logo');
Route::get('/favicon.png', [JobPortalController::class, 'favicon'])->name('website.favicon');
Route::view('/contact', 'contact')->name('contact');
Route::get('/contact-banner', [WebsiteSettingController::class, 'contactBanner'])->name('website.contact-banner');
Route::get('/jobs', [JobPortalController::class, 'index'])->name('jobs.index');
Route::get('/jobs/{job:slug}', [JobPortalController::class, 'show'])->name('jobs.show');
Route::get('/job-categories/{jobCategory}/image', [JobPortalController::class, 'categoryImage'])->name('job-categories.image');
Route::get('/location-images/{locationImage}/image', [JobPortalController::class, 'locationImage'])->name('location-images.image');
Route::get('/sponsored-advertisements/{sponsoredAdvertisement}/image', [JobPortalController::class, 'sponsoredAdvertisementImage'])->name('sponsored-advertisements.image');
Route::middleware('auth')->group(function (): void {
    Route::post('/jobs/{job:slug}/save', [SavedJobController::class, 'store'])->name('jobs.save');
    Route::delete('/jobs/{job:slug}/save', [SavedJobController::class, 'destroy'])->name('jobs.unsave');
});
Route::get('/companies', [JobPortalController::class, 'companies'])->name('companies.index');
Route::get('/companies/{company:slug}/logo', [JobPortalController::class, 'companyLogo'])->name('companies.logo');
Route::get('/companies/{company:slug}', [JobPortalController::class, 'company'])->name('companies.show');
Route::get('/blogs', [BlogController::class, 'index'])->name('blogs.index');
Route::get('/blog-index-banner', [WebsiteSettingController::class, 'blogIndexBanner'])->name('website.blog-index-banner');
Route::get('/blogs/{blog:slug}/banner', [BlogController::class, 'banner'])->name('blogs.banner');
Route::get('/blogs/{blog:slug}', [BlogController::class, 'show'])->name('blogs.show');
Route::get('/site-logo', [JobPortalController::class, 'websiteLogo'])->name('website.logo');
Route::get('/homepage-banner', [WebsiteSettingController::class, 'heroBanner'])->name('website.hero-banner');
Route::get('/homepage-hero-foreground', [WebsiteSettingController::class, 'heroForeground'])->name('website.hero-foreground');
Route::get('/sitemap.xml', [JobPortalController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [JobPortalController::class, 'robots'])->name('robots');

Route::middleware('guest')->prefix('account')->name('account.')->group(function (): void {
    Route::get('/login', [AccountController::class, 'login'])->name('login');
    Route::post('/login', [AccountController::class, 'authenticate'])
        ->middleware('throttle:6,1')
        ->name('login.store');
    Route::get('/register', [AccountController::class, 'register'])->name('register');
    Route::post('/register', [AccountController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('register.store');
});

Route::middleware('auth')->prefix('account')->name('account.')->group(function (): void {
    Route::get('/dashboard', [AccountController::class, 'dashboard'])->name('dashboard');
    Route::get('/profile', [AccountProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [AccountProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/photo', [AccountProfileController::class, 'photo'])->name('profile.photo');
    Route::get('/resume', [AccountProfileController::class, 'resume'])->name('profile.resume');
    Route::get('/notifications', [AccountNotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [AccountNotificationController::class, 'markAsRead'])
        ->whereUuid('notification')
        ->name('notifications.read');
    Route::post('/logout', [AccountController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'candidate'])->prefix('account')->name('account.')->group(function (): void {
    Route::get('/career-passport', [CareerPassportController::class, 'index'])->name('career-passport');
    Route::post('/career-passport/consent', [CareerPassportController::class, 'updateConsent'])
        ->name('career-passport.consent');
    Route::post('/career-passport/assessments', [CareerPassportController::class, 'store'])
        ->middleware('throttle:3,60')
        ->name('career-passport.assessments.store');
    Route::delete('/career-passport/assessments/{assessment}', [CareerPassportController::class, 'destroy'])
        ->whereNumber('assessment')
        ->name('career-passport.assessments.destroy');
});

Route::middleware('guest')->prefix('admin')->group(function (): void {
    Route::get('/login', [AdminAuthController::class, 'create'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'store'])->name('admin.login.store');
});

Route::get('/trainings', [TrainingCatalogController::class, 'index'])->name('trainings.index');
Route::get('/trainings/{training:slug}', [TrainingCatalogController::class, 'show'])->name('trainings.show');
Route::post('/trainings/{training:slug}/register', [TrainingRegistrationController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('trainings.register');
Route::get('/trainings/{training:slug}/banner', [TrainingCatalogController::class, 'banner'])->name('trainings.banner');
Route::get('/trainers/{trainer:slug}/photo', [TrainingCatalogController::class, 'trainerPhoto'])->name('trainers.photo');

Route::middleware(['auth', 'panel'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::post('/logout', [AdminAuthController::class, 'destroy'])->name('logout');
    Route::get('/jobs', [JobController::class, 'index'])->name('jobs.index');
    Route::get('/applications', [JobApplicationController::class, 'index'])->name('applications.index');
    Route::post('/jobs/{job}/apply', [JobApplicationController::class, 'apply'])
        ->middleware('candidate')
        ->name('jobs.apply');
    Route::middleware('job-manager')->group(function (): void {
        Route::resource('jobs', JobController::class)->except(['index', 'show']);
    });
    Route::get('/jobs/{job}', [JobController::class, 'show'])->name('jobs.show');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/settings', [WebsiteSettingController::class, 'edit'])->name('website-settings.edit');
    Route::put('/settings', [WebsiteSettingController::class, 'update'])->name('website-settings.update');
    Route::get('/settings/logo', [WebsiteSettingController::class, 'logo'])->name('website-settings.logo');
    Route::get('/media', [MediaController::class, 'index'])->name('media.index');
    Route::post('/media', [MediaController::class, 'store'])->name('media.store');
    Route::put('/media/{media}', [MediaController::class, 'update'])->name('media.update');
    Route::delete('/media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');
    Route::get('/media/{media}/preview', [MediaController::class, 'preview'])->name('media.preview');
    Route::get('/media/{media}/download', [MediaController::class, 'download'])->name('media.download');

    Route::resource('companies', CompanyController::class);
    Route::resource('blogs', AdminBlogPostController::class);
    Route::get('/blogs/{blog}/banner', [AdminBlogPostController::class, 'banner'])->name('blogs.banner');
    Route::get('/companies/{company}/logo', [CompanyController::class, 'logo'])->name('companies.logo');
    Route::resource('trainers', TrainerController::class);
    Route::get('/trainers/{trainer}/photo', [TrainerController::class, 'photo'])->name('trainers.photo');
    Route::resource('trainings', TrainingController::class);
    Route::get('/trainings/{training}/banner', [TrainingController::class, 'banner'])->name('trainings.banner');
    Route::resource('training-registrations', AdminTrainingRegistrationController::class)
        ->parameters(['training-registrations' => 'trainingRegistration']);
    Route::resource('job-categories', JobCategoryController::class)
        ->parameters(['job-categories' => 'jobCategory']);
    Route::resource('location-images', LocationImageController::class)
        ->except('show')
        ->parameters(['location-images' => 'locationImage']);
    Route::resource('sponsored-advertisements', SponsoredAdvertisementController::class)
        ->except('show')
        ->parameters(['sponsored-advertisements' => 'sponsoredAdvertisement']);
    Route::resource('applications', JobApplicationController::class)->except(['index', 'show']);
    Route::resource('users', AdminUserController::class);
    Route::get('/users/{user}/resume', [AdminUserController::class, 'resume'])->name('users.resume');
    Route::get('/sessions', [AdminSessionController::class, 'index'])->name('sessions.index');
    Route::delete('/sessions/{session}', [AdminSessionController::class, 'destroy'])->name('sessions.destroy');
});

Route::middleware(['auth', 'panel'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/applications/{application}', [JobApplicationController::class, 'show'])->name('applications.show');
    Route::get('/applications/{application}/resume', [JobApplicationController::class, 'resume'])->name('applications.resume');
});

Route::middleware(['auth', 'trainer'])->prefix('trainer')->name('trainer.')->group(function (): void {
    Route::get('/', [AccountController::class, 'trainerDashboard'])->name('dashboard');
    Route::resource('trainings', TrainingController::class);
    Route::get('/trainings/{training}/banner', [TrainingController::class, 'banner'])->name('trainings.banner');
});

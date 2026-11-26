<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'userCount' => User::count(),
            'adminCount' => User::where('is_admin', true)->count(),
            'companyCount' => Company::count(),
            'vacancyCount' => Job::count(),
            'publishedVacancyCount' => Job::where('status', 'published')->count(),
            'applicationCount' => JobApplication::count(),
            'recentUsers' => User::latest()->limit(8)->get(['name', 'email', 'created_at']),
            'recentJobs' => Job::with('company')->latest()->limit(5)->get(),
        ]);
    }
}

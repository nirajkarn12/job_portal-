<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        if ($user->isEmployer()) {
            $company = $user->company;

            return view('admin.employer-dashboard', [
                'company' => $company,
                'jobCount' => $company?->jobs()->count() ?? 0,
                'publishedJobCount' => $company?->jobs()->where('status', 'published')->count() ?? 0,
                'applicationCount' => $company
                    ? JobApplication::whereHas('job', fn ($query) => $query->where('company_id', $company->id))->count()
                    : 0,
                'recentJobs' => $company?->jobs()->latest()->limit(8)->get() ?? collect(),
            ]);
        }

        if ($user->isCandidate()) {
            return view('admin.candidate-dashboard', [
                'applications' => $user->applications()->with('job.company')->latest('submitted_at')->limit(8)->get(),
                'savedJobs' => $user->savedJobs()->with('company')->latest('saved_jobs.created_at')->limit(8)->get(),
            ]);
        }

        return view('admin.dashboard', [
            'userCount' => User::count(),
            'adminCount' => User::where('is_admin', true)->orWhere('role_id', User::ROLE_ADMIN)->count(),
            'companyCount' => Company::count(),
            'vacancyCount' => Job::count(),
            'publishedVacancyCount' => Job::where('status', 'published')->count(),
            'applicationCount' => JobApplication::count(),
            'recentUsers' => User::latest()->limit(8)->get(['name', 'email', 'created_at']),
            'recentJobs' => Job::with('company')->latest()->limit(5)->get(),
        ]);
    }
}

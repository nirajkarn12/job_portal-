<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccountRegistrationRequest;
use App\Models\Company;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function login(): Response
    {
        return $this->uncachedFormView('account.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:191'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        $request->session()->regenerate();
        $user = $request->user();

        $destination = $user->isTrainer() && $user->trainer?->is_active
            ? route('trainer.dashboard')
            : ($user->isTrainer() ? route('account.dashboard') : route('admin.dashboard'));

        return redirect()->intended($destination);
    }

    public function register(Request $request): Response
    {
        return $this->uncachedFormView('account.register', [
            'accountType' => $request->query('type') === 'employer' ? 'employer' : 'candidate',
        ]);
    }

    public function store(AccountRegistrationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = DB::transaction(function () use ($data): User {
            $company = null;
            if ($data['account_type'] === 'employer') {
                $company = Company::create([
                    'name' => $data['company_name'],
                    'slug' => $this->uniqueCompanySlug($data['company_name']),
                    'email' => $data['email'],
                    'phone' => $data['company_phone'] ?? $data['phone'] ?? null,
                    'website' => $data['company_website'] ?? null,
                    'industry' => $data['company_industry'] ?? null,
                    'location' => $data['company_location'] ?? null,
                    'is_active' => false,
                ]);
            }

            return User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role_id' => $data['account_type'] === 'employer' ? User::ROLE_EMPLOYER : User::ROLE_USER,
                'account_type' => $data['account_type'],
                'company_id' => $company?->id,
                'phone' => $data['phone'] ?? null,
            ]);
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('account.dashboard');
    }

    public function dashboard(Request $request): View|RedirectResponse
    {
        $account = $request->user();
        if (! $account->isTrainer()) {
            return redirect()->route('admin.dashboard');
        }

        $account->load(['company', 'trainer']);
        if ($account->account_type === 'trainer' && $account->trainer?->is_active) {
            return redirect()->route('trainer.dashboard');
        }

        $applications = $account->account_type === 'candidate'
            ? $account->applications()->with('job.company')->latest('submitted_at')->limit(5)->get()
            : collect();
        $savedJobs = $account->account_type === 'candidate'
            ? $account->savedJobs()->with('company')->latest('saved_jobs.created_at')->limit(10)->get()
            : collect();

        return view('account.dashboard', [
            'account' => $account,
            'applications' => $applications,
            'savedJobs' => $savedJobs,
            'contactEmail' => WebsiteSetting::current()->contact_email,
        ]);
    }

    public function trainerDashboard(Request $request): View
    {
        $trainer = $request->user()->trainer;
        $trainings = $trainer->trainings()
            ->withCount('registrations')
            ->latest()
            ->limit(5)
            ->get();

        return view('trainer.dashboard', [
            'trainer' => $trainer,
            'trainings' => $trainings,
            'trainingCount' => $trainer->trainings()->count(),
            'publishedCount' => $trainer->trainings()->where('status', 'published')->count(),
        ]);
    }
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('account.login');
    }

    private function uniqueCompanySlug(string $name): string
    {
        $baseSlug = Str::slug($name) ?: 'employer';
        $slug = $baseSlug;
        $suffix = 2;

        while (Company::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }

        return $slug;
    }

    private function uncachedFormView(string $view, array $data = []): Response
    {
        return response()->view($view, $data)
            ->header('Cache-Control', 'no-store, private, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }
}

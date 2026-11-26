<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SavedJobController extends Controller
{
    public function store(Request $request, Job $job): RedirectResponse
    {
        $user = $this->candidate($request);

        abort_unless(
            $job->status === 'published'
                && $job->company()->where('is_active', true)->exists()
                && (! $job->published_at || $job->published_at->lte(now()))
                && (! $job->application_deadline || $job->application_deadline->gte(today())),
            404,
        );

        $user->savedJobs()->syncWithoutDetaching([$job->getKey()]);

        return back()->with('status', 'Job saved to your account.');
    }

    public function destroy(Request $request, Job $job): RedirectResponse
    {
        $this->candidate($request)->savedJobs()->detach($job->getKey());

        return back()->with('status', 'Job removed from your saved jobs.');
    }

    private function candidate(Request $request): User
    {
        $user = $request->user();
        abort_unless($user && ! $user->is_admin && $user->account_type === 'candidate', 404);

        return $user;
    }
}

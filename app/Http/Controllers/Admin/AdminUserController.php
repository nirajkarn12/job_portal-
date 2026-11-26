<?php

namespace App\Http\Controllers\Admin;

use App\Grids\AdminUserGrid;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminUserRequest;
use App\Models\Company;
use App\Models\User;
use App\Services\MediaLibraryStorage;
use App\Services\ResumeAttachmentStorage;
use App\Support\AdminTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminUserController extends Controller
{
    public function index(Request $request, AdminTable $table): View
    {
        $tableData = $table->paginate(
            $request,
            User::with('company'),
            ['name', 'email', 'phone', 'headline', 'company.name'],
            [
                'account_type' => [
                    'label' => 'Account type',
                    'options' => ['candidate' => 'Candidate', 'employer' => 'Employer', 'trainer' => 'Trainer'],
                ],
                'is_admin' => [
                    'label' => 'Admin access',
                    'options' => ['1' => 'Administrator', '0' => 'Standard user'],
                ],
            ],
            ['name' => 'Name', 'email' => 'Email', 'account_type' => 'Account type', 'created_at' => 'Joined'],
            'created_at',
        );

        return view('admin.users.index', [
            ...$tableData,
            'headers' => AdminUserGrid::headers(),
            'routeName' => 'admin.users',
        ]);
    }

    public function show(User $user): View
    {
        $user->load('company');

        return view('admin.partials.resource-show', [
            'record' => $user,
            'headers' => AdminUserGrid::headers(),
            'routeName' => 'admin.users',
            'resourceTitle' => 'User account',
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', [
            'account' => new User(['account_type' => 'candidate']),
            'companies' => Company::orderBy('name')->get(),
        ]);
    }

    public function store(AdminUserRequest $request, MediaLibraryStorage $media): RedirectResponse
    {
        $data = $request->safe()->except(['resume_file', 'remove_resume']);
        $isAdmin = (bool) $data['is_admin'];
        unset($data['is_admin'], $data['password_confirmation']);

        $account = User::create($data);
        $account->forceFill(['is_admin' => $isAdmin])->save();
        if ($file = $request->file('resume_file')) {
            $media->store($account, $file, 'resume', 'private');
        }

        return redirect()->route('admin.users.index')->with('status', 'User created.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', [
            'account' => $user,
            'companies' => Company::orderBy('name')->get(),
        ]);
    }

    public function update(
        AdminUserRequest $request,
        User $user,
        ResumeAttachmentStorage $attachments,
        MediaLibraryStorage $media,
    ): RedirectResponse {
        $data = $request->safe()->except(['resume_file', 'remove_resume']);
        $isAdmin = (bool) $data['is_admin'];

        if ($user->is($request->user()) && ! $isAdmin) {
            return back()->withInput()->withErrors(['is_admin' => 'You cannot remove your own administrator access.']);
        }

        if ($user->trainer && $data['account_type'] !== 'trainer') {
            return back()->withInput()->withErrors(['account_type' => 'Unlink this account from its trainer profile before changing its role.']);
        }

        if ($user->is_admin && ! $isAdmin && User::where('is_admin', true)->count() === 1) {
            return back()->withInput()->withErrors(['is_admin' => 'At least one administrator account must remain.']);
        }

        unset($data['is_admin'], $data['password_confirmation']);
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $oldResumePath = $user->resume_path;
        $user->update($data);
        $user->forceFill(['is_admin' => $isAdmin])->save();

        if ($user->account_type === 'trainer' && $user->trainer) {
            $user->trainer->forceFill([
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ])->save();
        }

        if ($file = $request->file('resume_file')) {
            $media->store($user, $file, 'resume', 'private');
            $user->forceFill(['resume_path' => null, 'resume_original_name' => null])->save();
        } elseif ($request->boolean('remove_resume')) {
            $media->clear($user, 'resume');
            $user->forceFill(['resume_path' => null, 'resume_original_name' => null])->save();
        }

        if ($oldResumePath && ($request->hasFile('resume_file') || $request->boolean('remove_resume'))) {
            $attachments->delete($oldResumePath, 'users');
        }

        return redirect()->route('admin.users.index')->with('status', 'User updated.');
    }

    public function destroy(
        User $user,
        ResumeAttachmentStorage $attachments,
        MediaLibraryStorage $media,
    ): RedirectResponse {
        if ($user->is(auth()->user())) {
            return back()->withErrors(['resource' => 'You cannot delete your own account.']);
        }

        if ($user->is_admin && User::where('is_admin', true)->count() === 1) {
            return back()->withErrors(['resource' => 'The last administrator account cannot be deleted.']);
        }

        if ($user->applications()->exists()) {
            return back()->withErrors(['resource' => 'This user has applications. Delete or reassign them before deleting the account.']);
        }

        if ($user->trainer?->trainings()->exists()) {
            return back()->withErrors(['resource' => 'This trainer account owns trainings. Reassign them before deleting the account.']);
        }

        $resumePath = $user->resume_path;
        $media->clear($user, 'resume');
        $user->delete();
        $attachments->delete($resumePath, 'users');

        return redirect()->route('admin.users.index')->with('status', 'User deleted.');
    }

    public function resume(
        User $user,
        ResumeAttachmentStorage $attachments,
        MediaLibraryStorage $mediaStorage,
    ): StreamedResponse {
        if ($resume = $user->resumeMedia()) {
            return $mediaStorage->download($resume);
        }

        abort_unless($user->resume_path && $user->resume_original_name, 404);

        return $attachments->download($user->resume_path, 'users', $user->resume_original_name);
    }
}

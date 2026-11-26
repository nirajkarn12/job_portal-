<?php

namespace App\Http\Controllers\Admin;

use App\Grids\UserSessionGrid;
use App\Http\Controllers\Controller;
use App\Models\UserSession;
use App\Support\AdminTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminSessionController extends Controller
{
    public function index(Request $request, AdminTable $table): View
    {
        $tableData = $table->paginate(
            $request,
            UserSession::with('user'),
            ['user.name', 'ip_address'],
            [],
            ['last_activity' => 'Last activity', 'ip_address' => 'IP address'],
            'last_activity',
        );

        return view('admin.sessions.index', [
            ...$tableData,
            'headers' => UserSessionGrid::headers(),
            'routeName' => 'admin.sessions',
        ]);
    }

    public function destroy(Request $request, string $session): RedirectResponse
    {
        if ($request->session()->getId() === $session) {
            return back()->withErrors(['resource' => 'You cannot revoke the session you are currently using.']);
        }

        UserSession::query()->findOrFail($session)->delete();

        return redirect()->route('admin.sessions.index')->with('status', 'Session revoked.');
    }
}

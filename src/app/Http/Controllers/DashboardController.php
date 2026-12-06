<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $summary = null;
        if ($user->isSuperadmin()) {
            $summary = [
                'active_users' => User::query()->active()->count(),
                'active_managers' => User::query()->managers()->active()->count(),
                'audit_entries' => AuditLog::query()->count(),
            ];
        }

        return view('dashboard', [
            'user' => $user,
            'summary' => $summary,
        ]);
    }
}

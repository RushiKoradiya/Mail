<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\UserApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserApprovalController extends Controller
{
    public function __construct(private readonly UserApprovalService $approvalService) {}

    public function index(): View
    {
        $users = User::query()
            ->orderByRaw('approved_at is not null')
            ->latest()
            ->paginate(25);

        return view('admin.users', ['users' => $users]);
    }

    public function approve(Request $request, User $user): RedirectResponse
    {
        $this->approvalService->approve($user, $request->user());

        return back()->with('status', "{$user->email} can now use MailMind.");
    }

    public function revoke(Request $request, User $user): RedirectResponse
    {
        $this->approvalService->revoke($user, $request->user());

        return back()->with('status', "Access revoked for {$user->email}.");
    }
}

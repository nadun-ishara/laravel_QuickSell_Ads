<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'role' => 'nullable|integer',
            'status' => 'nullable|in:active,suspended',
        ]);

        $users = User::with('role')
            ->withCount('advertisements')
            ->search($filters['q'] ?? null)
            ->when($filters['role'] ?? null, fn ($query, $id) => $query->where('role_id', $id))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest()->latest('id')
            ->paginate(20)
            ->withQueryString();

        $roles = Role::orderBy('id')->get();

        return view('admin.users.index', compact('users', 'roles'));
    }

    public function updateRole(Request $request, User $user)
    {
        $this->denyOwnAccount($request, $user);

        $user->update($request->validate(['role_id' => 'required|integer|exists:role,id']));

        return back()->with('success', "{$user->name} is now: {$user->role->name}.");
    }

    public function updateStatus(Request $request, User $user)
    {
        $this->denyOwnAccount($request, $user);

        // The wanted status is sent by the form, so a double click can't undo it
        $user->update($request->validate(['status' => 'required|in:active,suspended']));

        return back()->with('success', "{$user->name} is now {$user->status}.");
    }

    /** Admins can't lock themselves out, so there is always at least one admin. */
    private function denyOwnAccount(Request $request, User $user): void
    {
        abort_if($request->user()->is($user), 403, 'You cannot change your own account here.');
    }
}

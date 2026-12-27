<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveStaffRequest;
use App\Mail\StaffInvitationMail;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'role' => 'nullable|in:admin,moderator',
            'status' => 'nullable|in:active,suspended',
        ]);

        $members = User::with(['role', 'staff', 'oauthIdentities'])
            ->whereHas('role', fn ($query) => $query->whereIn('slug', isset($filters['role']) ? [$filters['role']] : ['admin', 'moderator']))
            ->search($filters['q'] ?? null)
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('role_id')->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.staff.index', compact('members'));
    }

    public function create()
    {
        return view('admin.staff.form');
    }

    public function store(SaveStaffRequest $request)
    {
        $member = DB::transaction(function () use ($request) {
            if ($request->promotesExistingUser()) {
                $member = User::firstWhere('email', $request->validated('email'));
                $member->changeRole(Role::firstWhere('slug', $request->validated('role')));
            } else {
                $member = User::create($request->userData() + ['status' => 'active']);
            }

            $member->saveStaffDetails($request->staffData());

            return $member;
        });

        if ($member->isInvited()) {
            return $this->sendInvitation($member);
        }

        return redirect()->route('admin.staff.index')->with('success', "{$member->name} was added to the staff.");
    }

    public function edit(User $user)
    {
        abort_unless($user->isStaff(), 404);

        return view('admin.staff.form', ['member' => $user->load('staff')]);
    }

    public function update(SaveStaffRequest $request, User $user)
    {
        abort_unless($user->isStaff(), 404);

        DB::transaction(function () use ($request, $user) {
            $user->fill($request->userData());

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $user->save();
            $user->saveStaffDetails($request->staffData());
        });

        // The link in the first email stops working when the address changes
        if ($user->wasChanged('email') && $user->isInvited() && ! $user->isSuspended()) {
            return $this->sendInvitation($user);
        }

        return redirect()->route('admin.staff.index')->with('success', "{$user->name} was updated.");
    }

    public function resendInvitation(User $user)
    {
        abort_unless($user->isInvited() && ! $user->isSuspended(), 404);

        return $this->sendInvitation($user);
    }

    /** Sent right away, not queued, so the admin sees at once if it failed. */
    private function sendInvitation(User $member)
    {
        $response = redirect()->route('admin.staff.index');

        try {
            Mail::to($member->email)->send(new StaffInvitationMail($member));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return $response->with('error', "{$member->name} is saved, but the email could not be sent. Try \"Resend invitation\".");
        }

        return $response->with('success', "Invitation sent to {$member->email}.");
    }

    /** Remove from staff: the account, its ads and its moderation history are kept. */
    public function destroy(Request $request, User $user)
    {
        abort_unless($user->isStaff(), 404);
        abort_if($request->user()->is($user), 403, 'You cannot remove yourself from the staff.');

        $user->changeRole(Role::firstWhere('slug', 'user'));

        return redirect()->route('admin.staff.index')->with('success', "{$user->name} is no longer staff and is now a normal user.");
    }
}

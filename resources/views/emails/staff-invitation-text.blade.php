Hello {!! $member->name !!},

You were added to the QuickSell staff as {!! $member->role->name !!}. Open this link to create your password:

{!! $url !!}

After that, log in with {!! $member->email !!} and your new password. The link works for {{ \App\Models\User::INVITATION_DAYS }} days and can be used once.

If you did not expect this email, you can ignore it.

<!DOCTYPE html>
<html lang="en">
<body style="margin:0;padding:32px 16px;background:#f1f5f9;font-family:Arial,sans-serif;color:#1e293b;">
    <div style="max-width:480px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;padding:32px;">
        <p style="margin:0 0 24px;font-size:20px;font-weight:bold;">Quick<span style="color:#4f46e5;">Sell</span></p>
        <h1 style="margin:0 0 16px;font-size:22px;">Hello {{ $member->name }},</h1>
        <p style="margin:0 0 24px;font-size:15px;line-height:1.6;">You were added to the QuickSell staff as <strong>{{ $member->role->name }}</strong>. Create your password to start using your account.</p>
        <p style="margin:0 0 24px;">
            <a href="{{ $url }}" style="display:inline-block;background:#4f46e5;color:#ffffff;text-decoration:none;font-weight:bold;font-size:15px;padding:14px 24px;border-radius:12px;">Create my password</a>
        </p>
        <p style="margin:0 0 16px;font-size:13px;line-height:1.6;color:#64748b;">After that, log in with <strong>{{ $member->email }}</strong> and your new password. This link works for {{ \App\Models\User::INVITATION_DAYS }} days and can be used once.</p>
        <p style="margin:0 0 16px;font-size:13px;line-height:1.6;color:#64748b;word-break:break-all;">Button not working? Open this link:<br><a href="{{ $url }}" style="color:#4f46e5;">{{ $url }}</a></p>
        <p style="margin:0;font-size:13px;color:#64748b;">If you did not expect this email, you can ignore it.</p>
    </div>
</body>
</html>

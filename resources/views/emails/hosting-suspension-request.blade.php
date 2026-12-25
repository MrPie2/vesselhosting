<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hosting suspension request</title>
</head>
<body style="margin:0;padding:24px;background:#f5f6fa;font-family:Arial,sans-serif;color:#24233a;">
    <div style="max-width:640px;margin:0 auto;background:#ffffff;border-radius:12px;padding:28px;">
        <h2 style="margin:0 0 12px;color:#393185;">
            {{ $adminCopy ? 'New hosting suspension request' : 'We received your suspension request' }}
        </h2>
        <p style="line-height:1.6;">
            @if($adminCopy)
                A customer has submitted a request to suspend a hosting account. Please review the request before taking any action.
            @else
                Your hosting suspension request has been received. This email is your copy for record purposes. Your hosting account remains active while the request is being reviewed.
            @endif
        </p>

        <table role="presentation" style="width:100%;border-collapse:collapse;margin:22px 0;">
            <tr><td style="padding:9px 0;color:#777;width:38%;">Request reference</td><td style="padding:9px 0;font-weight:bold;">#{{ $ticket->id }}</td></tr>
            <tr><td style="padding:9px 0;color:#777;">Customer</td><td style="padding:9px 0;">{{ $ticket->user?->name ?: 'Customer' }}</td></tr>
            <tr><td style="padding:9px 0;color:#777;">Registered email</td><td style="padding:9px 0;">{{ $ticket->user?->email ?: 'Not available' }}</td></tr>
            <tr><td style="padding:9px 0;color:#777;">Hosting domain</td><td style="padding:9px 0;">{{ $ticket->hosting?->domain ?: 'Not available' }}</td></tr>
            <tr><td style="padding:9px 0;color:#777;">Hosting plan</td><td style="padding:9px 0;">{{ $ticket->hosting?->plan?->name ?: ($ticket->hosting?->plan_id ?: 'Not available') }}</td></tr>
            <tr><td style="padding:9px 0;color:#777;">Submitted</td><td style="padding:9px 0;">{{ $ticket->created_at?->format('M d, Y · g:i A') }}</td></tr>
            <tr><td style="padding:9px 0;color:#777;vertical-align:top;">Reason</td><td style="padding:9px 0;white-space:pre-wrap;">{{ $ticket->message }}</td></tr>
        </table>

        @if($adminCopy)
            <p style="line-height:1.6;">Please review this request and take the appropriate action from the hosting account controls.</p>
            @if($ticket->hosting)
                @php($actionUrl = url('/admin/hosting?focus_hosting=' . $ticket->hosting->id . '#suspend-button-' . $ticket->hosting->id))
                <p style="margin:24px 0;">
                    <a href="{{ $actionUrl }}" style="display:inline-block;padding:12px 20px;background:#393185;color:#ffffff;text-decoration:none;border-radius:7px;font-weight:bold;">
                        Take Action — Suspend this Account
                    </a>
                </p>
            @endif
        @else
            <p style="line-height:1.6;">No action has been taken on your hosting account yet. Our team will review your request.</p>
        @endif

        <p style="margin-top:28px;color:#777;font-size:12px;">Vesselhost · Conveying your imagination to reality</p>
    </div>
</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $title }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:Arial,Helvetica,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;padding:24px 12px;">
  <tr>
    <td align="center">
      <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background-color:#ffffff;border-radius:8px;overflow:hidden;">
        <tr>
          <td style="background-color:#4f46e5;padding:20px 28px;">
            <span style="color:#ffffff;font-size:20px;font-weight:bold;">Scholarship Portal</span>
            <span style="color:#c7d2fe;font-size:13px;display:block;margin-top:4px;">Scholarship Management System</span>
          </td>
        </tr>
        <tr>
          <td style="padding:28px;color:#1e293b;font-size:15px;line-height:1.6;">
            <h1 style="font-size:20px;margin:0 0 14px;color:#0f172a;">{{ $title }}</h1>
            <p style="margin:0 0 8px;">Dear {{ $recipientName }},</p>
            <p style="margin:0 0 16px;">{{ $bodyText }}</p>
            @yield('note')
            @if (!empty($details))
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e2e8f0;border-radius:6px;margin:0 0 20px;">
              @foreach ($details as $label => $value)
              <tr>
                <td style="padding:8px 14px;background-color:#f8fafc;font-weight:bold;color:#334155;width:38%;border-bottom:1px solid #e2e8f0;">{{ $label }}</td>
                <td style="padding:8px 14px;color:#1e293b;border-bottom:1px solid #e2e8f0;">{{ $value }}</td>
              </tr>
              @endforeach
            </table>
            @endif
            @if (!empty($url))
            <p style="margin:0 0 8px;">
              <a href="{{ $url }}" style="display:inline-block;background-color:#4f46e5;color:#ffffff;text-decoration:none;padding:11px 22px;border-radius:6px;font-weight:bold;">View in Scholarship Portal</a>
            </p>
            <p style="font-size:12px;color:#64748b;margin:6px 0 0;">If the button does not work, open this link: {{ $url }}</p>
            @endif
          </td>
        </tr>
        <tr>
          <td style="padding:16px 28px;background-color:#f8fafc;color:#64748b;font-size:12px;line-height:1.5;border-top:1px solid #e2e8f0;">
            This is an automated notification from the Scholarship Portal. Please do not reply to this email.
            Documents and personal records are never attached to notification emails; sign in to the portal to view them securely.
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>
</body>
</html>

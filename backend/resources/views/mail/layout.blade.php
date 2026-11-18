<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
</head>
<body style="margin:0;background:#f1f5f9;color:#0f172a;font-family:Arial,Helvetica,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border:1px solid #dbeafe;border-radius:16px;overflow:hidden;">
                <tr>
                    <td style="background:#0f766e;padding:24px 32px;color:#ffffff;">
                        <div style="font-size:22px;font-weight:700;letter-spacing:.2px;">Budget Planner</div>
                        <div style="margin-top:4px;font-size:13px;color:#ccfbf1;">Plan clearly. Spend confidently.</div>
                    </td>
                </tr>
                <tr>
                    <td style="padding:32px;">
                        @yield('content')
                    </td>
                </tr>
                <tr>
                    <td style="border-top:1px solid #e2e8f0;padding:20px 32px;color:#64748b;font-size:12px;line-height:1.6;">
                        This automated message was sent by Budget Planner. Please do not reply.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>

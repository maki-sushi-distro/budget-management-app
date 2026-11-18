@extends('mail.layout')

@section('title', 'Reset your access')

@section('content')
    <h1 style="margin:0 0 12px;font-size:26px;line-height:1.25;color:#0f172a;">Reset your access</h1>
    <p style="margin:0 0 24px;color:#475569;font-size:16px;line-height:1.6;">
        Enter this code in Budget Planner to continue to the secure reset screen.
    </p>
    <div style="margin:0 0 20px;padding:18px 16px;border:1px solid #bfdbfe;border-radius:12px;background:#eff6ff;text-align:center;font-size:32px;font-weight:700;letter-spacing:8px;color:#1e40af;">
        {{ $otp }}
    </div>
    <p style="margin:0 0 12px;color:#334155;font-size:14px;line-height:1.6;">
        This code expires in 10 minutes and can be used only once.
    </p>
    <p style="margin:0;color:#64748b;font-size:14px;line-height:1.6;">
        If you did not request this change, ignore this email. Your account remains unchanged.
    </p>
@endsection

@extends('mail.layout')

@section('title', 'Verify your email')

@section('content')
    <h1 style="margin:0 0 12px;font-size:26px;line-height:1.25;color:#0f172a;">Verify your email</h1>
    <p style="margin:0 0 24px;color:#475569;font-size:16px;line-height:1.6;">
        Enter this verification code in Budget Planner to finish setting up your account.
    </p>
    <div style="margin:0 0 20px;padding:18px 16px;border:1px solid #99f6e4;border-radius:12px;background:#f0fdfa;text-align:center;font-size:32px;font-weight:700;letter-spacing:8px;color:#115e59;">
        {{ $otp }}
    </div>
    <p style="margin:0 0 12px;color:#334155;font-size:14px;line-height:1.6;">
        This code expires in 10 minutes and can be used only once.
    </p>
    <p style="margin:0;color:#64748b;font-size:14px;line-height:1.6;">
        If you did not create a Budget Planner account, you can safely ignore this email.
    </p>
@endsection

@extends('mail.layout')

@section('title', 'Email confirmed')

@section('content')
    <div style="display:inline-block;margin-bottom:18px;padding:8px 12px;border-radius:999px;background:#dcfce7;color:#166534;font-size:13px;font-weight:700;">
        Confirmed
    </div>
    <h1 style="margin:0 0 12px;font-size:26px;line-height:1.25;color:#0f172a;">Your email is ready</h1>
    <p style="margin:0 0 14px;color:#475569;font-size:16px;line-height:1.6;">
        Your email address was successfully confirmed. You can now use all Budget Planner features.
    </p>
    <p style="margin:0;color:#64748b;font-size:14px;line-height:1.6;">
        If you did not perform this action, contact the application administrator.
    </p>
@endsection

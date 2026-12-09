<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
</head>
<body style="margin:0;padding:24px;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#111827;">
    <div style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:8px;padding:32px;">
        <h2 style="margin-top:0;font-size:20px;">{{ $mailing->subject }}</h2>

        <div style="font-size:15px;line-height:1.6;">
            {!! nl2br(e($mailing->body)) !!}
        </div>

        <hr style="border:none;border-top:1px solid #e5e7eb;margin:24px 0;">

        <p style="margin:0;font-size:12px;color:#6b7280;">
            {{ $client->name }}@if($client->email) · {{ $client->email }}@endif<br>
            {{ config('app.name') }}
        </p>
    </div>
</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'License Locked' }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #0f172a;
            color: #e2e8f0;
        }
        .box {
            width: 100%;
            max-width: 460px;
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 14px;
            padding: 32px 28px;
            text-align: center;
            box-shadow: 0 12px 40px rgba(0, 0, 0, .35);
        }
        .icon {
            width: 56px;
            height: 56px;
            margin: 0 auto 16px;
            border-radius: 50%;
            background: #7f1d1d;
            color: #fecaca;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
        }
        h1 { font-size: 22px; margin-bottom: 10px; color: #f8fafc; }
        p.msg { font-size: 15px; line-height: 1.6; color: #cbd5e1; margin-bottom: 18px; }
        .dates {
            font-size: 13px;
            color: #94a3b8;
            line-height: 1.9;
            border-top: 1px solid #334155;
            padding-top: 14px;
        }
        .contact { margin-top: 12px; font-size: 14px; color: #93c5fd; }
    </style>
</head>
<body>
    <div class="box">
        <div class="icon">&#128274;</div>
        <h1>{{ $title ?? 'License Locked' }}</h1>
        <p class="msg">{{ $message ?? '' }}</p>
        <div class="dates">
            @if (!empty($starts_at))
                <div>Start: {{ $starts_at }}</div>
            @endif
            @if (!empty($expires_at))
                <div>Expires: {{ $expires_at }}</div>
            @endif
            @if (!empty($contact))
                <div class="contact">Contact: {{ $contact }}</div>
            @endif
        </div>
    </div>
</body>
</html>

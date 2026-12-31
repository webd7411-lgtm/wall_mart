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
            max-width: 500px;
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
        .machine {
            background: #0f172a;
            border: 1px dashed #475569;
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 18px;
        }
        .machine .label { font-size: 11px; letter-spacing: .08em; text-transform: uppercase; color: #94a3b8; margin-bottom: 6px; }
        .machine .code { font-size: 18px; font-weight: 700; letter-spacing: .06em; color: #f8fafc; user-select: all; }
        .machine .hint { font-size: 12px; color: #94a3b8; margin-top: 6px; }
        .upload { display: flex; flex-direction: column; gap: 10px; margin-top: 10px; }
        .upload input[type=file] {
            width: 100%;
            font-size: 13px;
            color: #cbd5e1;
            background: #0f172a;
            border: 1px solid #475569;
            border-radius: 8px;
            padding: 8px;
        }
        .upload button {
            border: 0;
            border-radius: 8px;
            padding: 11px 16px;
            font-size: 14px;
            font-weight: 600;
            color: #fff;
            background: #2563eb;
            cursor: pointer;
        }
        .upload button:hover { background: #1d4ed8; }
        .dates {
            font-size: 13px;
            color: #94a3b8;
            line-height: 1.9;
            border-top: 1px solid #334155;
            padding-top: 14px;
            margin-top: 18px;
        }
        .contact { margin-top: 12px; font-size: 14px; color: #93c5fd; }
        .status-link { display: inline-block; margin-top: 14px; font-size: 13px; color: #93c5fd; text-decoration: none; }
        .status-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="box">
        <div class="icon">&#128274;</div>
        <h1>{{ $title ?? 'License Locked' }}</h1>
        <p class="msg">{{ $message ?? '' }}</p>

        @if (!empty($machine_code))
            <div class="machine">
                <div class="label">This PC Machine ID</div>
                <div class="code">{{ $machine_code }}</div>
                <div class="hint">Send this Machine ID to support to get your license file.</div>
            </div>
        @endif

        @if (($license_mode ?? 'env') === 'file')
            <form method="POST" action="{{ route('license.upload') }}" enctype="multipart/form-data" class="upload">
                @csrf
                <input type="file" name="license_file" accept=".lic,.txt" required>
                <button type="submit">Upload License File</button>
            </form>
        @endif

        <a class="status-link" href="{{ route('license.status') }}">License status &amp; update</a>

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

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>License Status</title>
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
            max-width: 560px;
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 14px;
            padding: 28px;
            box-shadow: 0 12px 40px rgba(0, 0, 0, .35);
        }
        h1 { font-size: 22px; margin-bottom: 6px; color: #f8fafc; }
        .state {
            display: inline-block;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            border-radius: 999px;
            padding: 4px 10px;
            margin-bottom: 16px;
        }
        .state-ok { background: #14532d; color: #bbf7d0; }
        .state-warn { background: #78350f; color: #fde68a; }
        .state-lock { background: #7f1d1d; color: #fecaca; }
        .alert {
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 13px;
            margin-bottom: 14px;
            line-height: 1.5;
        }
        .alert-success { background: #14532d; color: #bbf7d0; border: 1px solid #166534; }
        .alert-error { background: #7f1d1d; color: #fecaca; border: 1px solid #991b1b; }
        .alert-warning { background: #78350f; color: #fde68a; border: 1px solid #92400e; }
        .row { font-size: 14px; line-height: 1.7; color: #cbd5e1; padding: 8px 0; border-bottom: 1px solid #334155; }
        .row:last-child { border-bottom: 0; }
        .row .label { color: #94a3b8; display: inline-block; min-width: 120px; }
        .code {
            font-size: 18px;
            font-weight: 700;
            letter-spacing: .06em;
            color: #f8fafc;
            user-select: all;
        }
        .machine {
            background: #0f172a;
            border: 1px dashed #475569;
            border-radius: 10px;
            padding: 12px;
            margin: 16px 0;
        }
        .machine .label { font-size: 11px; letter-spacing: .08em; text-transform: uppercase; color: #94a3b8; margin-bottom: 6px; }
        .machine .hint { font-size: 12px; color: #94a3b8; margin-top: 6px; }
        .upload { margin-top: 18px; padding-top: 18px; border-top: 1px solid #334155; }
        .upload h2 { font-size: 16px; margin-bottom: 8px; color: #f8fafc; }
        .upload p { font-size: 13px; color: #94a3b8; margin-bottom: 10px; line-height: 1.5; }
        .upload form { display: flex; flex-direction: column; gap: 10px; }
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
        .links { margin-top: 18px; display: flex; gap: 16px; font-size: 13px; }
        .links a { color: #93c5fd; text-decoration: none; }
        .links a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="box">
        <h1>{{ $title ?? 'License Status' }}</h1>
        <span class="state {{ $locked ? 'state-lock' : ($warning || $state === 'grace' ? 'state-warn' : 'state-ok') }}">
            {{ $state }}
        </span>

        @if (session('license_success'))
            <div class="alert alert-success">{{ session('license_success') }}</div>
        @endif

        @if (session('license_error'))
            <div class="alert alert-error">{{ session('license_error') }}</div>
        @endif

        @if (isset($errors) && $errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        @if (!empty($message))
            <div class="alert {{ $locked ? 'alert-error' : 'alert-warning' }}">{{ $message }}</div>
        @endif

        @if (!empty($warning) && !empty($warning_text))
            <div class="alert alert-warning">{{ $warning_text }}</div>
        @endif

        <div class="row"><span class="label">Mode</span> {{ $license_mode === 'file' ? 'Signed license file' : 'Server managed' }}</div>
        @if (!empty($client))
            <div class="row"><span class="label">Licensed to</span> {{ $client }}</div>
        @endif
        @if (!empty($starts_at))
            <div class="row"><span class="label">Starts</span> {{ $starts_at }}</div>
        @endif
        @if (!empty($expires_at))
            <div class="row"><span class="label">Expires</span> {{ $expires_at }}</div>
        @endif
        @if (!empty($grace_until))
            <div class="row"><span class="label">Grace ends</span> {{ $grace_until }}</div>
        @endif
        @if (!empty($contact))
            <div class="row"><span class="label">Contact</span> {{ $contact }}</div>
        @endif

        <div class="machine">
            <div class="label">This PC Machine ID</div>
            <div class="code">{{ $machine_code }}</div>
            <div class="hint">Share this Machine ID with support to get a license for this PC.</div>
        </div>

        @if ($can_upload)
            <div class="upload">
                <h2>Update License File</h2>
                <p>Select the new <strong>license.lic</strong> file sent by support. The software unlocks immediately, and your data is not touched.</p>
                <form method="POST" action="{{ route('license.upload') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="file" name="license_file" accept=".lic,.txt" required>
                    <button type="submit">Upload License File</button>
                </form>
            </div>
        @else
            <div class="upload">
                <p>This installation's license is managed on the server. Contact support if you need it extended or changed.</p>
            </div>
        @endif

        <div class="links">
            <a href="{{ route('software') }}">Back to software</a>
        </div>
    </div>
</body>
</html>

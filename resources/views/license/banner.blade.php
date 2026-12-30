@if (!empty($licenseWarningText))
    <div style="background:#fef3c7;color:#92400e;border-bottom:1px solid #fcd34d;padding:6px 12px;font-size:12px;font-weight:600;text-align:center;line-height:1.4;">
        {{ $licenseWarningText }}
        @if (!empty($licenseExpiresAt))
            <span style="font-weight:400;opacity:.8;"> (expires {{ $licenseExpiresAt }})</span>
        @endif
        <a href="{{ route('license.status') }}" style="font-weight:500;color:#92400e;text-decoration:underline;margin-left:6px;">Update License</a>
    </div>
@endif

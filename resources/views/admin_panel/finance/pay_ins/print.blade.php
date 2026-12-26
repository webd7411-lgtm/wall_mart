<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Receipt - {{ $payIn->receipt_no }}</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 24px;
            background: #f8fafc;
            color: #1e293b;
        }
        .slip {
            max-width: 420px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 24px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        .header {
            text-align: center;
            border-bottom: 2px dashed #cbd5e1;
            padding-bottom: 14px;
            margin-bottom: 16px;
        }
        .header h2 {
            margin: 0;
            font-size: 20px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .header p {
            margin: 4px 0 0;
            font-size: 12px;
            color: #64748b;
        }
        .row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
        }
        .label {
            color: #64748b;
            font-weight: 600;
        }
        .value {
            font-weight: 600;
            text-align: right;
        }
        .amount-box {
            margin: 16px 0;
            padding: 12px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 16px;
            font-weight: 700;
            color: #047857;
        }
        .desc {
            border-top: 1px dashed #cbd5e1;
            padding-top: 12px;
            margin-top: 12px;
            font-size: 13px;
            color: #475569;
        }
        .actions {
            text-align: center;
            margin-top: 18px;
        }
        .btn-print {
            background: #0f172a;
            color: #fff;
            border: none;
            padding: 8px 18px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .slip { box-shadow: none; border: none; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
    <div class="slip">
        <div class="header">
            <h2>Payment Receipt</h2>
            <p>{{ $payIn->receipt_no }}</p>
        </div>

        <div class="row">
            <span class="label">Date:</span>
            <span class="value">{{ $payIn->receipt_date ? $payIn->receipt_date->format('d M Y') : '-' }}</span>
        </div>
        <div class="row">
            <span class="label">Received From:</span>
            <span class="value">{{ $payIn->received_from }}</span>
        </div>
        <div class="row">
            <span class="label">Category:</span>
            <span class="value">{{ $payIn->category }}</span>
        </div>
        <div class="row">
            <span class="label">Account / Method:</span>
            <span class="value">{{ $payIn->account->title ?? $payIn->payment_method }}</span>
        </div>
        <div class="row">
            <span class="label">Recorded By:</span>
            <span class="value">{{ $payIn->creator->name ?? 'System' }}</span>
        </div>

        <div class="amount-box">
            <span>Total Received</span>
            <span>Rs. {{ number_format((float) $payIn->amount, 2) }}</span>
        </div>

        @if(!empty($payIn->description))
            <div class="desc">
                <strong>Remarks:</strong><br>
                {{ $payIn->description }}
            </div>
        @endif

        <div class="actions">
            <button type="button" class="btn-print" onclick="window.print()">Print Receipt</button>
        </div>
    </div>
</body>
</html>

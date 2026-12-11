<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pay Out Slip - {{ $payOut->payout_no }}</title>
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
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 16px;
            font-weight: 700;
            color: #b91c1c;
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
            <h2>Pay Out Voucher</h2>
            <p>{{ $payOut->payout_no }}</p>
        </div>

        <div class="row">
            <span class="label">Date:</span>
            <span class="value">{{ $payOut->payout_date ? $payOut->payout_date->format('d M Y') : '-' }}</span>
        </div>
        <div class="row">
            <span class="label">Paid To:</span>
            <span class="value">{{ $payOut->paid_to }}</span>
        </div>
        <div class="row">
            <span class="label">Category:</span>
            <span class="value">{{ $payOut->category }}</span>
        </div>
        <div class="row">
            <span class="label">Method:</span>
            <span class="value">{{ $payOut->payment_method }}</span>
        </div>
        <div class="row">
            <span class="label">Recorded By:</span>
            <span class="value">{{ $payOut->creator->name ?? 'System' }}</span>
        </div>

        <div class="amount-box">
            <span>Amount Paid</span>
            <span>Rs. {{ number_format($payOut->amount, 2) }}</span>
        </div>

        @if($payOut->description)
            <div class="desc">
                <strong>Remarks:</strong><br>
                {{ $payOut->description }}
            </div>
        @endif

        <div class="actions">
            <button class="btn-print" onclick="window.print()">Print Slip</button>
        </div>
    </div>
</body>
</html>

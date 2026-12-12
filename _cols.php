<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=wall_mart;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT=>10]);
$tables = ['sales','purchases','products','warehouse_stocks','sale_returns','sale_return_items','customer_payments','vendor_payments','expense_vouchers','receipts_vouchers','payment_vouchers','voucher_masters','customers','vendors','stock_adjustments','ecommerce_orders'];
foreach ($tables as $t) {
  try {
    $cols = [];
    foreach ($pdo->query("SHOW COLUMNS FROM `$t`") as $r) $cols[] = $r['Field'];
    $idx = [];
    foreach ($pdo->query("SHOW INDEX FROM `$t`") as $r) { $idx[$r['Key_name']] = ($idx[$r['Key_name']] ?? '').($idx[$r['Key_name']] ? ',' : '').$r['Column_name']; }
    echo "=== $t ===\n  cols: ".implode(', ', $cols)."\n  idx: ".json_encode($idx)."\n";
  } catch (Throwable $e) { echo "=== $t === ERROR ".$e->getMessage()."\n"; }
}

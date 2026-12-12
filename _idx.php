<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=wall_mart;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT=>10]);
foreach (['sales','sale_items','journal_entries','purchases','products'] as $t) {
  echo "=== $t ===\n";
  foreach ($pdo->query("SHOW INDEX FROM `$t`") as $r) echo $r['Key_name'].' | '.$r['Column_name'].' | seq '.$r['Seq_in_index']."\n";
}

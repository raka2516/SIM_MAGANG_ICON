<?php
require 'config/app.php';
$db = getDB();

$stmt = $db->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m-%d %H:%i:%s') as batch_time, aktivitas
    FROM activity_master
    WHERE DATE_FORMAT(created_at, '%Y-%m-%d %H:%i:%s') = '2026-05-14 20:22:45'
");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Rows in Cable batch (20:22:45):\n";
foreach($rows as $r) {
    if (strpos(strtoupper($r['aktivitas']), 'SPL') !== false || strpos(strtoupper($r['aktivitas']), 'SPLITTER') !== false) {
        echo "FOUND SPLITTER IN CABLE BATCH: " . $r['aktivitas'] . "\n";
    }
}
echo "Total rows in Cable batch: " . count($rows) . "\n";

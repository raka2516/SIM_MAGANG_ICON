<?php
require 'config/app.php';
$db = getDB();

$batchTime = '2026-05-14 20:23:12'; // The splitter one from earlier

$stmt = $db->prepare("
    SELECT p.id, m.aktivitas, DATE_FORMAT(m.created_at, '%Y-%m-%d %H:%i:%s') as batch_time, m.deskripsi
    FROM user_activity_progress p
    JOIN activity_master m ON p.master_id = m.id
    WHERE DATE_FORMAT(m.created_at, '%Y-%m-%d %H:%i:%s') = ?
");
$stmt->execute([$batchTime]);
$activities = $stmt->fetchAll();

$allDynCols = [];
foreach ($activities as $act) {
    $json = json_decode($act['deskripsi'], true);
    if (is_array($json)) {
        foreach(array_keys($json) as $k) {
            $allDynCols[$k] = true;
        }
    }
}
echo "Batch: $batchTime<br>";
echo "Rows: " . count($activities) . "<br>";
echo "Unique columns: " . implode(', ', array_keys($allDynCols)) . "<br><br>";

$batchTime2 = '2026-05-14 20:22:45'; // The cable one
$stmt->execute([$batchTime2]);
$activities2 = $stmt->fetchAll();
$allDynCols2 = [];
foreach ($activities2 as $act) {
    $json = json_decode($act['deskripsi'], true);
    if (is_array($json)) {
        foreach(array_keys($json) as $k) {
            $allDynCols2[$k] = true;
        }
    }
}
echo "Batch: $batchTime2<br>";
echo "Rows: " . count($activities2) . "<br>";
echo "Unique columns: " . implode(', ', array_keys($allDynCols2)) . "<br><br>";


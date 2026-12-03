<?php
require 'config/app.php';
$db = getDB();

$stmt = $db->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m-%d %H:%i:%s') as batch_time, COUNT(*) as total, MIN(aktivitas) as sample_act
    FROM activity_master 
    GROUP BY batch_time 
    ORDER BY batch_time DESC
");
$batches = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "BATCHES:\n";
print_r($batches);

echo "\nACTIVITIES:\n";
$stmt = $db->query("
    SELECT id, aktivitas, DATE_FORMAT(created_at, '%Y-%m-%d %H:%i:%s') as batch_time
    FROM activity_master
    ORDER BY created_at DESC
    LIMIT 10
");
$acts = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($acts);

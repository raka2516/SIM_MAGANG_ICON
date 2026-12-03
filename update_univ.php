<?php
require 'config/app.php';
$db = getDB();

$universities = [
    'Universitas Negeri Makassar',
    'Universitas Hasanuddin',
    'Politeknik Ujung Pandang'
];

$stmt = $db->query("SELECT id FROM users WHERE role = 'user'");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$updated = 0;
foreach ($users as $u) {
    $univ = $universities[array_rand($universities)];
    $updateStmt = $db->prepare("UPDATE users SET university = ? WHERE id = ?");
    $updateStmt->execute([$univ, $u['id']]);
    $updated++;
}

echo "Berhasil mengupdate $updated data universitas user di database.\n";

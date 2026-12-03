<?php
require 'config/app.php';
$db = getDB();

$stmt = $db->prepare("UPDATE users SET university = 'Politeknik Negeri Ujung Pandang' WHERE university = 'Politeknik Ujung Pandang'");
$stmt->execute();
$count = $stmt->rowCount();

echo "Berhasil memperbaiki nama universitas pada $count baris data di database.";

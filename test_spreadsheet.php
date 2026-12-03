<?php
session_start();
require 'config/app.php';
$db = getDB();
$userStmt = $db->query("SELECT id FROM users WHERE role='user' LIMIT 1");
$_SESSION['user_id'] = $userStmt->fetchColumn();

// Mock GET batch
$_GET['batch'] = '2026-05-14 20:23:12';
include 'user/spreadsheet.php';

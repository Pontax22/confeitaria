<?php
session_start();
require '../db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$key = $_GET['key'] ?? '';
$allowed = ['logo_image', 'banner_image', 'fundo_image'];

if (in_array($key, $allowed)) {
    $current = getSetting($pdo, $key);
    if ($current && file_exists('../uploads/' . $current)) {
        unlink('../uploads/' . $current);
    }
    $stmt = $pdo->prepare("UPDATE site_settings SET setting_value = '' WHERE setting_key = ?");
    $stmt->execute([$key]);
}

header('Location: settings.php?msg=' . urlencode('Imagem removida!'));
exit;

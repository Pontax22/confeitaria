<?php
session_start();
require '../db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$id = $_GET['id'] ?? null;

if ($id) {
    // Buscar a imagem para deletar o arquivo do servidor
    $stmt = $pdo->prepare("SELECT image FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();

    if ($product) {
        if ($product['image'] && file_exists('../uploads/' . $product['image'])) {
            unlink('../uploads/' . $product['image']);
        }
        
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);
    }
}

// Redirecionar de volta para onde veio (site principal ou painel admin)
$referer = $_SERVER['HTTP_REFERER'] ?? '';
if (strpos($referer, 'index.php') !== false && strpos($referer, 'admin') === false) {
    header('Location: ../index.php');
} else {
    header('Location: index.php?msg=' . urlencode('Produto excluído com sucesso!'));
}
exit;

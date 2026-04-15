<?php
session_start();
require '../db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$msg = '';
$uploadDir = '../uploads/';

// Adicionar nova imagem
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['new_image'])) {
    if ($_FILES['new_image']['error'] == UPLOAD_ERR_OK) {
        $fileName = 'carousel_' . time() . '_' . preg_replace('/[^a-zA-Z0-9.\-_]/', '', basename($_FILES['new_image']['name']));
        if (move_uploaded_file($_FILES['new_image']['tmp_name'], $uploadDir . $fileName)) {
            $stmt = $pdo->prepare("INSERT INTO carousel_images (image_name) VALUES (?)");
            $stmt->execute([$fileName]);
            $msg = 'Imagem adicionada ao carrossel!';
        }
    }
}

// Atualizar tempo
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['carousel_time'])) {
    $time = (int) $_POST['carousel_time'];
    if ($time < 1) $time = 1;
    $stmt = $pdo->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = 'carousel_time'");
    $stmt->execute([$time]);
    $msg = 'Tempo de transição atualizado!';
}

// Remover imagem
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("SELECT image_name FROM carousel_images WHERE id = ?");
    $stmt->execute([$id]);
    $img = $stmt->fetchColumn();
    if ($img) {
        if (file_exists($uploadDir . $img)) {
            unlink($uploadDir . $img);
        }
        $pdo->prepare("DELETE FROM carousel_images WHERE id = ?")->execute([$id]);
        $msg = 'Imagem removida!';
    }
}

$images = $pdo->query("SELECT * FROM carousel_images ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$time = getSetting($pdo, 'carousel_time');
if (!$time) $time = 2; // fallback
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Carrossel - Laura Forstes</title>
    <link rel="stylesheet" href="admin_style.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        .carousel-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        .carousel-item {
            background: #f9fafb;
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #eee;
            text-align: center;
        }
        .carousel-item img {
            width: 100%;
            height: 100px;
            object-fit: cover;
            border-radius: 4px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <div class="header-flex">
                <h1>Carrossel de Imagens</h1>
            </div>

            <?php if ($msg): ?>
                <div class="alert"><?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>

            <div class="card" style="margin-bottom: 20px; display:flex; gap:20px; flex-wrap:wrap;">
                
                <form method="POST" enctype="multipart/form-data" style="flex:1; min-width:300px; background:#f9fafb; padding:20px; border-radius:8px;">
                    <h3 style="margin-bottom:15px; color:var(--primary);">Adicionar Nova Imagem</h3>
                    <div class="form-group">
                        <label>Selecione a Imagem (Tamanho recomendado 600x300 ou similar)</label>
                        <input type="file" name="new_image" class="form-control" accept="image/*" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Adicionar ao Carrossel</button>
                </form>

                <form method="POST" style="flex:1; min-width:300px; background:#f9fafb; padding:20px; border-radius:8px;">
                    <h3 style="margin-bottom:15px; color:var(--primary);">Tempo de Transição</h3>
                    <div class="form-group">
                        <label>Trocar imagem a cada (segundos)</label>
                        <input type="number" name="carousel_time" class="form-control" value="<?= htmlspecialchars($time) ?>" min="1" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Salvar Tempo</button>
                </form>

            </div>

            <div class="card">
                <h3 style="margin-bottom:10px; color:var(--dark);">Imagens Atuais</h3>
                <?php if (empty($images)): ?>
                    <p style="color:#777;">Nenhuma imagem no carrossel. O carrossel não aparecerá no site até você adicionar uma imagem.</p>
                <?php else: ?>
                    <div class="carousel-grid">
                        <?php foreach($images as $img): ?>
                            <div class="carousel-item">
                                <img src="../uploads/<?= htmlspecialchars($img['image_name']) ?>" alt="Banner">
                                <a href="carousel.php?delete=<?= $img['id'] ?>" class="btn btn-danger" style="padding: 5px 10px; font-size: 0.8rem; width:100%; display:block; text-align:center;" onclick="return confirm('Tem certeza?');">Remover</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>

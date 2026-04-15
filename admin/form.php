<?php
session_start();
require '../db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$id = $_GET['id'] ?? null;
$product = [
    'name' => '',
    'description' => '',
    'price' => '',
    'category' => 'Bolos',
    'image' => '',
    'quantity' => 0
];

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch() ?: $product;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    // Limpar o preço: remover 'R$', espaços e pontos de milhar, trocar vírgula por ponto
    $rawPrice = $_POST['price'] ?? '0';
    $cleanPrice = preg_replace('/[^\d,]/', '', $rawPrice);
    $price = str_replace(',', '.', $cleanPrice);
    $category = $_POST['category'] ?? 'Outros';
    $quantity = (int)($_POST['quantity'] ?? 0);
    
    $imageName = $product['image'];

    // Upload de imagem
    if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
        $tmpName = $_FILES['image']['tmp_name'];
        $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9.\-_]/', '', basename($_FILES['image']['name']));
        $uploadDir = '../uploads/';
        
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        if (move_uploaded_file($tmpName, $uploadDir . $fileName)) {
            // Remove a imagem antiga se existir e for diferente
            if ($imageName && file_exists($uploadDir . $imageName)) {
                unlink($uploadDir . $imageName);
            }
            $imageName = $fileName;
        } else {
            $error = 'Erro ao fazer upload da imagem.';
        }
    }

    if (!$error) {
        if ($id) {
            $stmt = $pdo->prepare("UPDATE products SET name=?, description=?, price=?, category=?, image=?, quantity=? WHERE id=?");
            $stmt->execute([$name, $description, $price, $category, $imageName, $quantity, $id]);
            $msg = "Produto atualizado com sucesso!";
        } else {
            $stmt = $pdo->prepare("INSERT INTO products (name, description, price, category, image, quantity) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $description, $price, $category, $imageName, $quantity]);
            $msg = "Produto adicionado com sucesso!";
        }
        header("Location: index.php?msg=" . urlencode($msg));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title><?= $id ? 'Editar' : 'Novo' ?> Produto - Doces Sonhos</title>
    <link rel="stylesheet" href="admin_style.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
</head>
<body>
    <div class="admin-layout">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <div class="header-flex">
                <h1><?= $id ? 'Editar' : 'Novo' ?> Produto</h1>
                <a href="index.php" class="btn">Voltar</a>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="card">
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Nome do Produto</label>
                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($product['name']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label style="display:flex; justify-content:space-between; align-items:center;">
                            Categoria 
                            <a href="categories.php" style="font-size:0.75rem; text-decoration:none; color:var(--primary);"><i class="material-icons" style="font-size:12px; vertical-align:middle;">add</i> Criar Nova Categoria</a>
                        </label>
                        <select name="category" class="form-control" required>
                            <?php 
                            $categorias_db = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
                            foreach ($categorias_db as $c): 
                            ?>
                                <option value="<?= htmlspecialchars($c['name']) ?>" <?= $product['category'] == $c['name'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Preço (R$)</label>
                        <input type="text" name="price" id="price_input" class="form-control" 
                               value="<?= !empty($product['price']) ? number_format($product['price'], 2, ',', '.') : '' ?>" 
                               placeholder="R$ 0,00" required>
                    </div>

                    <div class="form-group">
                        <label>Quantidade em Estoque</label>
                        <input type="number" name="quantity" class="form-control" value="<?= htmlspecialchars($product['quantity']) ?>" required min="0">
                    </div>

                    <div class="form-group">
                        <label>Descrição</label>
                        <textarea name="description" class="form-control" rows="4"><?= htmlspecialchars($product['description']) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Imagem da Galeria (deixe em branco para manter a atual)</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                        <?php if ($product['image']): ?>
                            <br>
                            <img src="../uploads/<?= htmlspecialchars($product['image']) ?>" alt="Atual" style="width: 100px; border-radius:5px; margin-top:10px;">
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary">Salvar Produto</button>
                </form>
            </div>
        </main>
    </div>
    <script>
    const priceInput = document.getElementById('price_input');
    if (priceInput) {
        priceInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            value = (value / 100).toFixed(2) + '';
            value = value.replace(".", ",");
            value = value.replace(/(\d)(\d{3})(\d{3}),/g, "$1.$2.$3,");
            value = value.replace(/(\d)(\d{3}),/g, "$1.$2,");
            e.target.value = "R$ " + value;
        });

        // Formatar valor inicial
        if (priceInput.value && !priceInput.value.includes('R$')) {
            let val = priceInput.value.replace('.', ',');
            if (!val.includes(',')) val += ',00';
            priceInput.value = 'R$ ' + val;
        }
    }
    </script>
</body>
</html>

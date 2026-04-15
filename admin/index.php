<?php
session_start();
require '../db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

// Filtros
$search = $_GET['search'] ?? '';
$categoryFilter = $_GET['category'] ?? '';

$sql = "SELECT * FROM products WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (name LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($categoryFilter) {
    $sql .= " AND category = ?";
    $params[] = $categoryFilter;
}

$sql .= " ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Painel - Doces Sonhos</title>
    <link rel="stylesheet" href="admin_style.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
</head>
<body>
    <div class="admin-layout">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <div class="header-flex">
                <div>
                    <h1><i class="material-icons" style="color:var(--primary); font-size:1.4rem;">inventory_2</i> Gerenciar Produtos</h1>
                    <p>Você tem <strong><?= count($products) ?></strong> produto(s) cadastrado(s).</p>
                </div>
                <a href="form.php" class="btn btn-primary"><i class="material-icons" style="font-size:18px;">add</i> Novo Produto</a>
            </div>

            <!-- FILTROS -->
            <div class="card" style="margin-bottom: 2rem; padding: 1.5rem;">
                <form method="GET" style="display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap;">
                    <div style="flex: 2; min-width: 250px;">
                        <label style="display:block; margin-bottom:5px; font-size:0.85rem; font-weight:600;">Buscar Produtos</label>
                        <input type="text" name="search" class="form-control" placeholder="Nome ou descrição..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div style="flex: 1; min-width: 150px;">
                        <label style="display:block; margin-bottom:5px; font-size:0.85rem; font-weight:600;">Categoria</label>
                        <select name="category" class="form-control">
                            <option value="">Todas</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= htmlspecialchars($cat['name']) ?>" <?= $categoryFilter === $cat['name'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary" style="padding: 0.8rem 1.5rem;">Filtrar</button>
                    <?php if ($search || $categoryFilter): ?>
                        <a href="index.php" class="btn" style="background:#eee; color:#333;">Limpar</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <?php if (isset($_GET['msg'])): ?>
                <div class="alert"><?= htmlspecialchars($_GET['msg']) ?></div>
            <?php endif; ?>

            <div class="card">
                <table>
                    <thead>
                        <tr>
                            <th>Imagem</th>
                            <th>Nome</th>
                            <th>Categoria</th>
                            <th>Preço</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                        <tr>
                            <td>
                                <?php if ($p['image'] && file_exists('../uploads/' . $p['image'])): ?>
                                    <img src="../uploads/<?= htmlspecialchars($p['image']) ?>" class="thumb">
                                <?php else: ?>
                                    <div class="thumb" style="background:#eee; display:flex; align-items:center; justify-content:center;font-size:10px;">Sem Img</div>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($p['name']) ?></td>
                            <td><?= htmlspecialchars($p['category']) ?></td>
                            <td>R$ <?= number_format($p['price'], 2, ',', '.') ?></td>
                            <td class="action-links">
                                <a href="form.php?id=<?= $p['id'] ?>" class="btn btn-sm" style="background:var(--info);"><i class="material-icons" style="font-size:15px;">edit</i> Editar</a>
                                <a href="delete.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Tem certeza?')"><i class="material-icons" style="font-size:15px;">delete</i> Excluir</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="5" style="text-align:center;">Nenhum produto cadastrado.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>

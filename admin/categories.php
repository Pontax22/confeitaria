<?php
session_start();
require '../db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$msg = '';

// Adicionar nova categoria
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $name = trim($_POST['name'] ?? '');
        if (!empty($name)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
                $stmt->execute([$name]);
                $msg = 'Categoria adicionada com sucesso!';
            } catch (Exception $e) {
                $msg = 'Erro: Esta categoria pode já existir.';
            }
        }
    } elseif ($_POST['action'] === 'edit') {
        $id = $_POST['id'] ?? null;
        $name = trim($_POST['name'] ?? '');
        if ($id && !empty($name)) {
            $stmt = $pdo->prepare("UPDATE categories SET name=? WHERE id=?");
            $stmt->execute([$name, $id]);
            $msg = 'Categoria atualizada!';
        }
    }
}

// Deletar categoria
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header('Location: categories.php?msg=' . urlencode('Categoria removida!'));
    exit;
}

if (isset($_GET['msg'])) {
    $msg = $_GET['msg'];
}

// Buscar área para edição
$editCat = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $editCat = $stmt->fetch();
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Categorias - Laura Forstes</title>
    <link rel="stylesheet" href="admin_style.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        .delivery-form {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 1rem;
            align-items: end;
            margin-bottom: 2rem;
        }
        .area-row {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 1rem;
            padding: 0.8rem 1rem;
            border-bottom: 1px solid #f0f0f0;
            align-items: center;
        }
        .area-row:hover { background: #fafafa; }
        .area-actions a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            margin-left: 4px;
            color: white;
            text-decoration: none;
        }
        .area-actions .edit-btn { background: #3498db; }
        .area-actions .delete-btn { background: #e74c3c; }
        .area-actions a i { font-size: 16px; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <div class="header-flex">
                <h1><i class="material-icons" style="vertical-align:middle; margin-right:8px;">category</i> Categorias de Produtos</h1>
            </div>

            <?php if ($msg): ?>
                <div class="alert"><?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>

            <div class="card" style="margin-bottom: 2rem; max-width: 600px;">
                <h3 style="margin-bottom: 1rem;"><?= $editCat ? 'Editar Categoria' : 'Adicionar Nova Categoria' ?></h3>
                <form method="POST">
                    <input type="hidden" name="action" value="<?= $editCat ? 'edit' : 'add' ?>">
                    <?php if ($editCat): ?>
                        <input type="hidden" name="id" value="<?= $editCat['id'] ?>">
                    <?php endif; ?>
                    <div class="delivery-form">
                        <div class="form-group" style="margin:0;">
                            <label>Nome da Categoria</label>
                            <input type="text" name="name" class="form-control" placeholder="Ex: Bebidas" 
                                   value="<?= htmlspecialchars($editCat['name'] ?? '') ?>" required>
                        </div>
                        <div>
                            <button type="submit" class="btn btn-success" style="height:42px;">
                                <i class="material-icons" style="font-size:18px; vertical-align:middle;"><?= $editCat ? 'save' : 'add' ?></i>
                                <?= $editCat ? 'Salvar' : 'Adicionar' ?>
                            </button>
                            <?php if ($editCat): ?>
                                <a href="categories.php" class="btn" style="height:42px; display:inline-flex; align-items:center; margin-left:5px;">Cancelar</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>

            <div class="card" style="max-width: 600px;">
                <h3 style="margin-bottom: 1rem;">Categorias Cadastradas</h3>
                <?php if (empty($categories)): ?>
                    <p style="text-align:center; color:#999; padding: 2rem;">Nenhuma categoria cadastrada ainda.</p>
                <?php else: ?>
                    <?php foreach ($categories as $cat): 
                        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category = ?");
                        $countStmt->execute([$cat['name']]);
                        $productCount = $countStmt->fetchColumn();
                    ?>
                        <div class="area-row">
                            <div>
                                <strong><?= htmlspecialchars($cat['name']) ?></strong>
                                <span style="font-size:0.8rem; color:#888; margin-left:10px;">(<?= $productCount ?> produtos)</span>
                            </div>
                            <div class="area-actions">
                                <a href="categories.php?edit=<?= $cat['id'] ?>" class="edit-btn" title="Editar"><i class="material-icons">edit</i></a>
                                <a href="categories.php?delete=<?= $cat['id'] ?>" class="delete-btn" title="Remover" onclick="return confirm('Tem certeza que quer remover esta categoria? Tudo que estiver nela continuará no site mas sem o vínculo desta categoria oficial.');"><i class="material-icons">delete</i></a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>

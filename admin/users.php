<?php
session_start();
require '../db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'operator';
    $perms = $_POST['permissions'] ?? [];

    if ($username === '' || $password === '') {
        $error = 'Por favor, preencha todos os campos.';
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'Esse usuário já existe!';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $perms_json = json_encode($perms);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role, permissions) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$username, $hash, $role, $perms_json])) {
                $success = 'Usuário cadastrado com sucesso!';
            } else {
                $error = 'Erro ao cadastrar usuário.';
            }
        }
    }
}

$stmt = $pdo->query("SELECT id, username, role, permissions FROM users ORDER BY username ASC");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Usuários - Admin</title>
    <link rel="stylesheet" href="admin_style.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        .users-layout { display: flex; gap: 2rem; }
        .users-list { flex: 1; }
        .user-form { flex: 0 0 350px; background: #fff; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); height: max-content; }
        .perm-group { margin-top: 10px; border: 1px solid #eee; padding: 10px; border-radius: 4px; }
        .perm-item { display: flex; align-items: center; gap: 8px; margin-bottom: 5px; cursor: pointer; }
        .perm-item input { cursor: pointer; }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: bold; }
        .badge-admin { background: #e3f2fd; color: #1976d2; }
        .badge-operator { background: #f5f5f5; color: #616161; }
        .perm-badge { background: #e8f5e9; color: #2e7d32; margin-right: 4px; border: 1px solid #c8e6c9; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <div class="header-flex">
                <h1>Gerenciar Acessos & Permissões</h1>
            </div>
            
            <?php if (isset($_GET['msg'])): ?>
                <div class="alert"><?= htmlspecialchars($_GET['msg']) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <div class="users-layout">
                <div class="users-list card">
                    <table>
                        <thead>
                            <tr>
                                <th>Usuário</th>
                                <th>Nível</th>
                                <th>Acessos</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($u['username']) ?></strong>
                                </td>
                                <td>
                                    <span class="badge badge-<?= $u['role'] ?>">
                                        <?= $u['role'] === 'admin' ? 'Administrador' : 'Operador' ?>
                                    </span>
                                </td>
                                <td>
                                    <?php 
                                    $perms = json_decode($u['permissions'] ?? '[]', true);
                                    if (empty($perms)) echo '<small style="color:#999">Nenhum acesso</small>';
                                    foreach ($perms as $p) {
                                        echo '<span class="badge perm-badge">' . ucfirst($p) . '</span>';
                                    }
                                    ?>
                                </td>
                                <td class="action-links">
                                    <?php if ($u['username'] !== 'admin'): ?>
                                    <a href="delete_user.php?id=<?= $u['id'] ?>" class="btn btn-danger" style="padding:0.4rem 0.8rem;" onclick="return confirm('Tem certeza que deseja excluir este usuário?');">Excluir</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="user-form">
                    <h3>Novo Acesso</h3>
                    <br>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="add">
                        <div class="form-group">
                            <label>Nome de Usuário</label>
                            <input type="text" name="username" class="form-control" required placeholder="Ex: joao_vendas">
                        </div>
                        <div class="form-group">
                            <label>Senha</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Tipo de Conta</label>
                            <select name="role" class="form-control" onchange="togglePerms(this.value)">
                                <option value="operator">Operador (Limitado)</option>
                                <option value="admin">Administrador (Total)</option>
                            </select>
                        </div>

                        <div id="permissions-section">
                            <label>Limitar Recursos (Módulos)</label>
                            <div class="perm-group">
                                <label class="perm-item">
                                    <input type="checkbox" name="permissions[]" value="vendas" checked>
                                    Vendas (Pedidos e Relatórios)
                                </label>
                                <label class="perm-item">
                                    <input type="checkbox" name="permissions[]" value="catalogo">
                                    Catálogo (Produtos, Categorias)
                                </label>
                                <label class="perm-item">
                                    <input type="checkbox" name="permissions[]" value="logistica">
                                    Logística (Taxas de Entrega)
                                </label>
                                <label class="perm-item">
                                    <input type="checkbox" name="permissions[]" value="sistema">
                                    Sistema (Configurações, Usuários)
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success" style="width: 100%; margin-top: 1rem;">Criar Acesso</button>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script>
    function togglePerms(role) {
        const perms = document.getElementById('permissions-section');
        const checkboxes = perms.querySelectorAll('input[type="checkbox"]');
        if (role === 'admin') {
            checkboxes.forEach(cb => {
                cb.checked = true;
                cb.disabled = true;
            });
        } else {
            checkboxes.forEach(cb => {
                cb.disabled = false;
            });
        }
    }
    togglePerms('operator');
    </script>
</body>
</html>

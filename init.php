<?php
require 'db.php';

if (!file_exists(__DIR__ . '/uploads')) {
    mkdir(__DIR__ . '/uploads', 0777, true);
}

$pdo->exec("
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL,
    password TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    description TEXT,
    price REAL NOT NULL,
    image TEXT,
    category TEXT
);
");

$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = 'admin'");
$stmt->execute();
if ($stmt->fetchColumn() == 0) {
    $password = password_hash('admin', PASSWORD_DEFAULT);
    $pdo->exec("INSERT INTO users (username, password) VALUES ('admin', '$password')");
    $message = "Banco de dados inicializado! Usuário: admin | Senha: admin";
} else {
    $message = "Banco de dados já inicializado.";
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Inicialização</title>
    <style>body{font-family:sans-serif;text-align:center;padding:50px;}</style>
</head>
<body>
    <h1>Iniciando Sistema da Confeitaria</h1>
    <p><?= htmlspecialchars($message) ?></p>
    <br>
    <a href="index.php">Ir para a Loja</a> | <a href="admin/login.php">Ir para o Painel Admin</a>
</body>
</html>

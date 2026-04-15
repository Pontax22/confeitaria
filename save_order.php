<?php
error_reporting(0);
ini_set('display_errors', 0);
require 'db.php';

header('Content-Type: application/json');
if (ob_get_length()) ob_clean();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Método inválido']);
    exit;
}

$clienteNome     = trim($_POST['cliente_nome']     ?? '');
$clienteTelefone = trim($_POST['cliente_telefone'] ?? '');
$itens           = trim($_POST['itens']            ?? '');
$total           = floatval($_POST['total']         ?? 0);
$taxaEntrega     = floatval($_POST['taxa_entrega']  ?? 0);
$tipoEntrega     = trim($_POST['tipo_entrega']     ?? 'entrega');
$endereco        = trim($_POST['endereco']          ?? '');
$pagamento       = trim($_POST['pagamento']        ?? '');
$observacoes     = trim($_POST['observacoes']      ?? '');
$pedidoCompleto  = trim($_POST['pedido_completo']  ?? '');

// Flexibilizando para permitir rascunhos durante a geração instantânea do Pix
if (empty($itens)) {
    echo json_encode(['error' => 'O carrinho está vazio.']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO orders 
            (cliente_nome, cliente_telefone, itens, total, taxa_entrega, tipo_entrega, endereco, pagamento, observacoes, pedido_completo)
        VALUES 
            (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $clienteNome,
        $clienteTelefone,
        $itens,
        $total,
        $taxaEntrega,
        $tipoEntrega,
        $endereco,
        $pagamento,
        $observacoes,
        $pedidoCompleto,
    ]);

    $orderId = $pdo->lastInsertId();
    echo json_encode(['success' => true, 'order_id' => $orderId]);

} catch (PDOException $e) {
    echo json_encode(['error' => 'Erro ao salvar pedido: ' . $e->getMessage()]);
}

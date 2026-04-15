<?php
require 'db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Método inválido']);
    exit;
}

$nome = $_POST['nome'] ?? '';
$telefone = $_POST['telefone'] ?? '';
$pedidoCompleto = $_POST['pedido_completo'] ?? '';

if (empty($nome) || empty($telefone)) {
    echo json_encode(['error' => 'Dados incompletos']);
    exit;
}

// Limpar telefone (apenas números)
$cleanTelefone = preg_replace('/\D/', '', $telefone);
if (strlen($cleanTelefone) > 0 && substr($cleanTelefone, 0, 2) !== '55') {
    $cleanTelefone = '55' . $cleanTelefone;
}

// Buscar configurações do banco
$token = getSetting($pdo, 'superbot_token');
$template = getSetting($pdo, 'superbot_message', 'Olá {cliente}! Recebemos seu pedido com sucesso.');
$groupName = getSetting($pdo, 'superbot_group_name', '(Confeitaria)');
$groupId = getSetting($pdo, 'superbot_group_id', '');

if (empty($token)) {
    echo json_encode(['error' => 'Token da API não configurado']);
    exit;
}

$results = [];

// 1. Enviar Confirmação para o Cliente
$mensagemCliente = str_replace('{cliente}', $nome, $template);

// Se o pagamento for via PIX, solicita o comprovante
$tipoPagamento = $_POST['pagamento'] ?? '';
if ($tipoPagamento === 'pix') {
    $mensagemCliente .= "\n\n*⚠️ Por favor, envie o comprovante do PIX aqui para agilizarmos seu pedido!*";
}

$payloadCliente = [
    'number' => $cleanTelefone,
    'message' => $mensagemCliente,
    'isWhisper' => false,
    'forceSend' => true,
    'verifyContact' => true
];

$results['cliente'] = sendSuperBot($token, $payloadCliente, 'chats/send-text');

// 2. Enviar Resumo Completo para o Grupo
if (!empty($pedidoCompleto)) {
    // Tenta obter o Group ID se não tivermos
    if (empty($groupId)) {
        $groupId = discoverGroupId($token, $groupName, $pdo);
    }

    if (!empty($groupId)) {
        $payloadGrupo = [
            'contactId' => $groupId,
            'message' => $pedidoCompleto,
            'isWhisper' => false,
            'forceSend' => true,
            'verifyContact' => false,
            'linkPreview' => true
        ];
        $results['grupo'] = sendSuperBot($token, $payloadGrupo, 'chats/send-text');
    } else {
        $results['grupo'] = ['error' => "Grupo '$groupName' não encontrado."];
    }
}

echo json_encode($results);

// --- FUNÇÕES AUXILIARES ---

function sendSuperBot($token, $payload, $endpoint) {
    $url = "https://api.superbotchat.com/core/v2/api/$endpoint";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'access-token: ' . $token
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        'success' => $httpCode >= 200 && $httpCode < 300,
        'status' => $httpCode,
        'response' => json_decode($response, true)
    ];
}

function discoverGroupId($token, $targetName, $pdo) {
    $url = "https://api.superbotchat.com/core/v2/api/groups/list";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'access-token: ' . $token
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode >= 200 && $httpCode < 300) {
        $data = json_decode($response, true);
        if (is_array($data)) {
            foreach ($data as $group) {
                if (isset($group['name']) && $group['name'] === $targetName) {
                    $newId = $group['id'];
                    // Salvar no banco para a próxima vez
                    $stmt = $pdo->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = 'superbot_group_id'");
                    $stmt->execute([$newId]);
                    return $newId;
                }
            }
        }
    }
    return null;
}

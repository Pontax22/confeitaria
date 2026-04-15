<?php
header('Content-Type: application/json');
require 'db.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || empty($data['whatsapp'])) {
    echo json_encode(['success' => false, 'error' => 'Missing data']);
    exit;
}

$clientPhone = preg_replace('/[^0-9]/', '', $data['whatsapp']);
$clientName = trim($data['nome'] ?? 'Cliente');

if (empty($clientPhone)) {
    echo json_encode(['success' => false, 'error' => 'Invalid phone']);
    exit;
}

// Garantir formato 55XXXXXXXXXXX
if (strlen($clientPhone) <= 11) {
    if (substr($clientPhone, 0, 2) !== '55') {
        $clientPhone = '55' . $clientPhone;
    }
}

$s = getAllSettings($pdo);
// Usar o token fornecido pelo usuário como prioridade ou fallback
$token = '69d8053c2b58d8288f1c5032';

$message = "Olá {$clientName}! ✨\n\nAgradecemos imensamente pela sua compra na nossa confeitaria! 🧁\nO seu pedido já foi recebido e estamos preparando tudo com muito carinho para você.\n\nQualquer dúvida, estamos à disposição por aqui!";

$deliveryType = $data['delivery_type'] ?? '';
if ($deliveryType === 'retirada') {
    $pickupAddr = $s['ponto_retirada_endereco'] ?? '';
    if (!empty($pickupAddr)) {
        $message .= "\n\n📍 *Lembrete de Retirada:* " . $pickupAddr;
    }
}

$payload = [
    'number' => $clientPhone,
    'contactId' => null,
    'message' => $message,
    'isWhisper' => false,
    'forceSend' => true,
    'verifyContact' => true,
    'delayInSeconds' => 0,
    'linkPreview' => true
];

$ch = curl_init('https://api.superbotchat.com/core/v2/api/chats/send-text');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'access-token: ' . trim($token)
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($httpCode >= 200 && $httpCode < 300) {
    echo json_encode(['success' => true, 'response' => json_decode($response)]);
} else {
    echo json_encode([
        'success' => false, 
        'error' => "HTTP $httpCode", 
        'details' => json_decode($response), 
        'curl_error' => $error,
        'payload_sent' => $payload
    ]);
}

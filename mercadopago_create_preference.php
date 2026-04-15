<?php
require 'db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Método inválido']);
    exit;
}

$accessToken = getSetting($pdo, 'mercadopago_access_token');
if (empty($accessToken)) {
    echo json_encode(['error' => 'Mercado Pago não configurado.']);
    exit;
}

// Receber dados do pedido
$orderId = $_POST['order_id'] ?? 0;
$total = floatval($_POST['total'] ?? 0);
$clienteNome = $_POST['cliente_nome'] ?? 'Cliente';

if (!$orderId || $total <= 0) {
    echo json_encode(['error' => 'Dados do pedido inválidos.']);
    exit;
}

// Protocolo e Host para Back URLs
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];
$baseDir = str_replace(basename($_SERVER['SCRIPT_NAME']), '', $_SERVER['SCRIPT_NAME']);
$returnUrl = $protocol . "://" . $host . $baseDir . "payment_return.php?order_id=" . $orderId;

// Criar preferência na API do Mercado Pago
$url = "https://api.mercadopago.com/checkout/preferences";
$data = [
    "items" => [
        [
            "title" => "Pedido #" . $orderId . " - " . getSetting($pdo, 'site_name'),
            "quantity" => 1,
            "unit_price" => $total,
            "currency_id" => "BRL"
        ]
    ],
    "back_urls" => [
        "success" => $returnUrl,
        "failure" => $returnUrl,
        "pending" => $returnUrl
    ],
    "auto_return" => "approved",
    "payment_methods" => [
        "included_payment_methods" => [
            ["id" => "pix"]
        ],
        "installments" => 1
    ],
    "external_reference" => (string)$orderId
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $accessToken
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode >= 200 && $httpCode < 300) {
    $result = json_decode($response, true);
    echo json_encode(['success' => true, 'init_point' => $result['init_point']]);
} else {
    echo json_encode(['error' => 'Erro ao criar preferência: ' . $response]);
}
?>

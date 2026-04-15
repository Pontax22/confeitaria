<?php
error_reporting(0);
ini_set('display_errors', 0);
require_once 'db.php';

header('Content-Type: application/json');
if (ob_get_length()) ob_clean();

if ($action === 'create') {
    $orderId = $_POST['order_id'] ?? '';
    $total = $_POST['total'] ?? 0;
    $email = $_POST['email'] ?? 'test@example.com';
    $firstName = $_POST['first_name'] ?? 'Comprador';

    $accessToken = $s['mercadopago_access_token'] ?? '';

    if (!$accessToken) {
        echo json_encode(['success' => false, 'error' => 'Mercado Pago Access Token não configurado.']);
        exit;
    }

    $url = "https://api.mercadopago.com/v1/payments";
    
    $data = [
        "transaction_amount" => (float)$total,
        "description" => "Pedido #$orderId - Laura Forstes Confeitaria",
        "payment_method_id" => "pix",
        "payer" => [
            "email" => $email,
            "first_name" => $firstName,
            "identification" => [
                "type" => "CPF",
                "number" => "00000000000" // Placeholder ou capturar do cliente
            ]
        ]
    ];

    $headers = [
        "Authorization: Bearer $accessToken",
        "Content-Type: application/json",
        "X-Idempotency-Key: " . uniqid()
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $res = json_decode($response, true);

    if ($httpCode === 201 || $httpCode === 200) {
        $paymentId = $res['id'];
        
        // Salvar o ID do pagamento no pedido (opcional, mas recomendado)
        $stmt = $pdo->prepare("UPDATE orders SET payment_id = ? WHERE id = ?");
        $stmt->execute([$paymentId, $orderId]);

        echo json_encode([
            'success' => true,
            'payment_id' => $paymentId,
            'qr_code' => $res['point_of_interaction']['transaction_data']['qr_code'],
            'qr_code_base64' => $res['point_of_interaction']['transaction_data']['qr_code_base64']
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => $res['message'] ?? 'Erro desconhecido', 'details' => $res]);
    }
    exit;
}

if ($action === 'check') {
    $orderId = $_GET['order_id'] ?? '';
    
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();

    if (!$order || !$order['payment_id']) {
        echo json_encode(['success' => false, 'error' => 'Pagamento não encontrado']);
        exit;
    }

    $paymentId = $order['payment_id'];
    $accessToken = $s['mercadopago_access_token'] ?? '';

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://api.mercadopago.com/v1/payments/$paymentId");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Bearer $accessToken"]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    $response = curl_exec($ch);
    curl_close($ch);

    $res = json_decode($response, true);
    $status = $res['status'] ?? 'pending';

    if ($status === 'approved' && $order['status'] !== 'pago') {
        // Atulizar status no banco
        $stmt = $pdo->prepare("UPDATE orders SET status = 'pago' WHERE id = ?");
        $stmt->execute([$orderId]);

        // DISPARAR NOTIFICAÇÃO WHATSAPP (SuperBotChat)
        $token = $s['superbot_token'] ?? '';
        $groupName = $s['superbot_group_name'] ?? '';
        
        if ($token && $groupName) {
            $msgGrupo = "*💰 PAGAMENTO APROVADO (PIX)*\n\n" . $order['pedido_completo'];
            
            // Enviar para o grupo
            $urlGroup = "https://superbotchat.com/api/whatsapp/send-group";
            $dataGroup = [
                "token" => $token,
                "group_name" => $groupName,
                "message" => $msgGrupo
            ];

            $ch = curl_init($urlGroup);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($dataGroup));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_exec($ch);
            curl_close($ch);

            // Enviar para o cliente
            $urlClient = "https://superbotchat.com/api/whatsapp/send-message";
            $msgCliente = "✅ *Pagamento Confirmado!*\n\nOlá *" . $order['cliente_nome'] . "*, recebemos seu pagamento via PIX para o pedido *#" . $orderId . "*. Ele já entrou em produção! 🎂";
            
            $dataClient = [
                "token" => $token,
                "phone" => preg_replace('/\D/', '', $order['cliente_telefone']),
                "message" => $msgCliente
            ];

            $ch = curl_init($urlClient);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($dataClient));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_exec($ch);
            curl_close($ch);
        }
    }

    echo json_encode(['success' => true, 'status' => $status]);
    exit;
}

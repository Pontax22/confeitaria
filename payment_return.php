<?php
require 'db.php';

$orderId = $_GET['order_id'] ?? ($_GET['external_reference'] ?? 0);
$paymentId = $_GET['payment_id'] ?? '';
$status = $_GET['status'] ?? ''; // approved, pending, failure

$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    die("Pedido não encontrado.");
}

// Opcional: Verificar status real via API para garantir que não foi burlado
$isPaid = ($status === 'approved');

// Buscar configurações para WhatsApp
$s = getAllSettings($pdo);
$whatsapp = $s['whatsapp'] ?? '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagamento - <?= htmlspecialchars($s['site_name']) ?></title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        .return-card {
            max-width: 500px;
            margin: 50px auto;
            padding: 30px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            text-align: center;
        }
        .status-icon {
            font-size: 80px;
            margin-bottom: 20px;
        }
        .status-success { color: #2ecc71; }
        .status-pending { color: #f1c40f; }
        .status-error { color: #e74c3c; }
        
        .btn-whatsapp {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: #25D366;
            color: white;
            padding: 15px 25px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: bold;
            font-size: 1.1rem;
            margin-top: 20px;
            transition: transform 0.2s;
        }
        .btn-whatsapp:hover {
            transform: scale(1.05);
        }
    </style>
</head>
<body style="background: #fdf2f7; display: flex; align-items: center; min-height: 100vh;">

    <div class="return-card">
        <?php if ($status === 'approved'): ?>
            <div class="status-icon status-success">
                <i class="material-icons" style="font-size: 80px;">check_circle</i>
            </div>
            <h2>Pagamento Confirmado!</h2>
            <p>Recebemos seu pagamento com sucesso. Agora só falta enviar os detalhes para o nosso WhatsApp para começarmos a preparar seu pedido.</p>
        <?php elseif ($status === 'pending'): ?>
            <div class="status-icon status-pending">
                <i class="material-icons" style="font-size: 80px;">schedule</i>
            </div>
            <h2>Pagamento Pendente</h2>
            <p>Seu pagamento está sendo processado. Assim que for confirmado, avisaremos você.</p>
        <?php else: ?>
            <div class="status-icon status-error">
                <i class="material-icons" style="font-size: 80px;">error</i>
            </div>
            <h2>Ops! Algo deu errado.</h2>
            <p>Não conseguimos processar seu pagamento. Por favor, tente novamente ou entre em contato conosco.</p>
            <a href="index.php" class="btn" style="background:#666; color:white; padding:10px 20px; text-decoration:none; border-radius:5px; display:inline-block; margin-top:10px;">Voltar ao Início</a>
        <?php endif; ?>

        <?php if ($status === 'approved' || $status === 'pending'): ?>
            <hr style="margin: 25px 0; border: 0; border-top: 1px solid #eee;">
            <p style="font-size: 0.9rem; color: #666;">Clique no botão abaixo para nos avisar sobre o seu pedido:</p>
            
            <?php
            $msgWhatsapp = $order['pedido_completo'];
            $msgWhatsapp .= "\n\n*✅ PAGAMENTO CONFIRMADO VIA PIX AUTOMÁTICO*";
            $msgWhatsapp .= "\n*ID do Pagamento:* " . $paymentId;
            $waUrl = "https://api.whatsapp.com/send?phone=" . $whatsapp . "&text=" . urlencode($msgWhatsapp);
            ?>

            <a href="<?= $waUrl ?>" class="btn-whatsapp">
                <i class="material-icons">whatsapp</i> Enviar Pedido via WhatsApp
            </a>
            
            <script>
                // Notificar a API do SuperBot se estiver configurado
                // Como isso acontece no backend via api_notification.php, podemos disparar aqui também via AJAX se necessário
                // Mas o envio manual via WhatsApp é o principal.
            </script>
        <?php endif; ?>
    </div>

</body>
</html>

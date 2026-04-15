<?php
session_start();
require '../db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    header("Location: orders.php?msg=Pedido não encontrado");
    exit;
}

$statuses = [
    'novo' => ['label' => 'Novo', 'color' => 'var(--danger)'],
    'preparando' => ['label' => 'Preparando', 'color' => '#f39c12'],
    'enviado' => ['label' => 'Saiu p/ Entrega', 'color' => 'var(--info)'],
    'concluido' => ['label' => 'Concluído', 'color' => 'var(--success)'],
    'cancelado' => ['label' => 'Cancelado', 'color' => '#888']
];

$statusInfo = $statuses[$order['status']] ?? ['label' => 'Desconhecido', 'color' => '#888'];

function formatDate($dateStr) {
    $date = new DateTime($dateStr);
    return $date->format('d/m/Y H:i:s');
}

// Decodificar itens (que estão como string)
// Como o frontend manda os itens? Vamos checar como estão formatados.
// O ideal é mostrar a string $order['itens'] se for texto plano, ou parsear se for JSON.
$itensTexto = nl2br(htmlspecialchars($order['itens']));

// Pedido completo inclui os detalhes formatados para WhatsApp que podem ser úteis para log.
$pedidoCompleto = nl2br(htmlspecialchars($order['pedido_completo']));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Detalhes do Pedido #<?= $order['id'] ?> - Painel Admin</title>
    <link rel="stylesheet" href="admin_style.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .detail-box {
            background: #fafafa;
            border: 1px solid #eee;
            padding: 15px;
            border-radius: 8px;
        }
        .detail-box h3 {
            margin-top: 0;
            font-size: 1.1rem;
            color: var(--primary);
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .info-line {
            margin-bottom: 10px;
            font-size: 0.95rem;
        }
        .info-line strong {
            color: #444;
        }
        .badge-status {
            padding: 6px 12px;
            border-radius: 20px;
            color: #fff;
            font-weight: bold;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <div class="header-flex">
                <div>
                    <h1><i class="material-icons" style="color:var(--primary); font-size:1.4rem;">receipt_long</i> Detalhes do Pedido #<?= $order['id'] ?></h1>
                    <p>Realizado em <?= formatDate($order['created_at']) ?></p>
                </div>
                <a href="orders.php" class="btn btn-primary" style="background:#666;"><i class="material-icons" style="font-size:18px;">arrow_back</i> Voltar</a>
            </div>

            <div class="card" style="margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                    <div>
                        <span style="font-size: 1.1rem; margin-right: 15px;">Status Atual:</span>
                        <span class="badge-status" style="background: <?= $statusInfo['color'] ?>;">
                            <?= $statusInfo['label'] ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="details-grid">
                <!-- Cliente e Contato -->
                <div class="detail-box">
                    <h3><i class="material-icons">person</i> Cliente</h3>
                    <div class="info-line"><strong>Nome:</strong> <?= htmlspecialchars($order['cliente_nome']) ?></div>
                    <div class="info-line"><strong>Telefone (WhatsApp):</strong> 
                        <a href="https://wa.me/55<?= preg_replace('/[^0-9]/', '', $order['cliente_telefone']) ?>" target="_blank" style="color: #25D366; text-decoration: none; font-weight: bold;">
                            <?= htmlspecialchars($order['cliente_telefone']) ?> <i class="material-icons" style="font-size: 14px; vertical-align: middle;">open_in_new</i>
                        </a>
                    </div>
                </div>

                <!-- Entrega -->
                <div class="detail-box">
                    <h3><i class="material-icons">local_shipping</i> Tipo de Entrega</h3>
                    <div class="info-line"><strong>Tipo:</strong> <span style="text-transform: capitalize;"><?= htmlspecialchars($order['tipo_entrega']) ?></span></div>
                    <?php if ($order['tipo_entrega'] === 'entrega'): ?>
                        <div class="info-line"><strong>Endereço:</strong> <?= nl2br(htmlspecialchars($order['endereco'])) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Pagamento -->
                <div class="detail-box">
                    <h3><i class="material-icons">payment</i> Pagamento</h3>
                    <div class="info-line"><strong>Forma de Pagamento:</strong> <?= htmlspecialchars($order['pagamento']) ?></div>
                    <div class="info-line"><strong>Subtotal dos Itens:</strong> R$ <?= number_format($order['total'], 2, ',', '.') ?></div>
                    <div class="info-line"><strong>Taxa de Entrega:</strong> R$ <?= number_format($order['taxa_entrega'], 2, ',', '.') ?></div>
                    <hr style="border: 0; border-top: 1px dashed #ccc; margin: 10px 0;">
                    <div class="info-line" style="font-size: 1.2rem; color: var(--primary);">
                        <strong>Total Geral:</strong> R$ <?= number_format($order['total'] + $order['taxa_entrega'], 2, ',', '.') ?>
                    </div>

                    <?php if (strtolower($order['pagamento']) === 'pix'): ?>
                        <?php 
                        $pixKey = getSetting($pdo, 'pix_key');
                        $pixNome = getSetting($pdo, 'pix_nome', 'LAURA FORSTES');
                        $pixCidade = getSetting($pdo, 'pix_cidade', 'BRASIL');
                        
                        if ($pixKey): 
                        ?>
                            <div style="margin-top: 15px; padding: 10px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; text-align: center;">
                                <strong style="color: #166534; display: block; margin-bottom: 5px;">QR Code PIX para Recebimento</strong>
                                <script>
                                    // Funcao simples para gerar BRCode no lado do cliente
                                    function generatePixPayload(chave, nome, cidade, valor) {
                                        function add(id, val) { 
                                            return id + String(val.length).padStart(2, '0') + val; 
                                        }
                                        function getCRC16(payload) {
                                            let res = 0xFFFF;
                                            for (let i = 0; i < payload.length; i++) {
                                                res ^= (payload.charCodeAt(i) << 8);
                                                for (let b = 0; b < 8; b++) {
                                                    if ((res <<= 1) & 0x10000) res ^= 0x1021;
                                                    res &= 0xFFFF;
                                                }
                                            }
                                            return res.toString(16).toUpperCase().padStart(4, '0');
                                        }
                                        
                                        let p = add('00', '01');
                                        p += add('26', add('00', 'br.gov.bcb.pix') + add('01', chave));
                                        p += add('52', '0000');
                                        p += add('53', '986');
                                        if (valor > 0) p += add('54', valor.toFixed(2));
                                        p += add('58', 'BR');
                                        p += add('59', nome.substring(0, 25).toUpperCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ""));
                                        p += add('60', cidade.substring(0, 15).toUpperCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ""));
                                        p += add('62', add('05', '***'));
                                        p += '6304';
                                        return p + getCRC16(p);
                                    }

                                    document.addEventListener('DOMContentLoaded', function() {
                                        const payload = generatePixPayload("<?= $pixKey ?>", "<?= $pixNome ?>", "<?= $pixCidade ?>", <?= $order['total'] + $order['taxa_entrega'] ?>);
                                        const url = `https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=${encodeURIComponent(payload)}`;
                                        document.getElementById('order-pix-qr').src = url;
                                        document.getElementById('order-pix-payload').innerText = payload;
                                    });
                                </script>
                                <img id="order-pix-qr" src="" style="max-width: 150px; border: 1px solid #ccc; border-radius: 4px; background: #fff;">
                                <div style="margin-top: 5px; font-size: 0.8rem; color: #666;">
                                    <strong>Copia e Cola:</strong><br>
                                    <div id="order-pix-payload" style="max-width: 250px; margin: 5px auto; overflow-wrap: break-word; font-family: monospace; background: #fff; padding: 5px; border: 1px dashed #ccc;">Gerando...</div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <!-- Itens -->
                <div class="detail-box">
                    <h3><i class="material-icons">shopping_basket</i> Itens do Pedido</h3>
                    <div style="background: #fff; padding: 10px; border: 1px solid #eee; border-radius: 5px; font-family: monospace; white-space: pre-wrap; font-size: 0.9rem;"><?= $itensTexto ?></div>
                    
                    <?php if ($order['observacoes']): ?>
                        <div style="margin-top: 15px;">
                            <strong>Observações:</strong>
                            <p style="background: #fffbf0; padding: 10px; border-left: 3px solid #f39c12; margin-top: 5px; border-radius: 0 4px 4px 0;">
                                <?= nl2br(htmlspecialchars($order['observacoes'])) ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Registro Completo (Opcional - Debug/Log) -->
            <div class="card" style="margin-top: 20px;">
                <details>
                    <summary style="cursor: pointer; font-weight: bold; padding: 10px 0;">Ver Log Completo Enviado (WhatsApp Formato)</summary>
                    <div style="background: #f4f4f4; padding: 15px; border-radius: 5px; font-family: monospace; font-size: 0.85rem; margin-top: 10px; white-space: pre-wrap;">
                        <?= $pedidoCompleto ?>
                    </div>
                </details>
            </div>
        </main>
    </div>
</body>
</html>

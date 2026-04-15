<?php
session_start();
require '../db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

// Filtros e Ordenação
$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$timeSort = $_GET['sort'] ?? 'desc';
$sortOrder = strtoupper($timeSort) === 'ASC' ? 'ASC' : 'DESC';
$newSortMode = ($sortOrder === 'DESC') ? 'asc' : 'desc';
$sortIcon = ($sortOrder === 'DESC') ? 'arrow_downward' : 'arrow_upward';

// Atualizar Status
if (isset($_POST['update_status']) && isset($_POST['order_id']) && isset($_POST['new_status'])) {
    $order_id = $_POST['order_id'];
    $new_status = $_POST['new_status'];
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$new_status, $order_id]);

    // Buscar dados do pedido para notificar cliente
    $stmtOrder = $pdo->prepare("SELECT cliente_nome, cliente_telefone FROM orders WHERE id = ?");
    $stmtOrder->execute([$order_id]);
    $orderData = $stmtOrder->fetch();

    if ($orderData) {
        $token = getSetting($pdo, 'superbot_token');
        if (!empty($token)) {
            $msgConcluido = getSetting($pdo, 'superbot_msg_concluido', 'foi concluído com sucesso. Agradecemos a preferência! ❤️');
            $msgCancelado = getSetting($pdo, 'superbot_msg_cancelado', 'foi cancelado. Se tiver alguma dúvida, entre em contato conosco.');
            


            $statusLabels = [
                'preparando' => 'está sendo preparado na nossa cozinha 👩‍🍳',
                'pronto' => 'está pronto aguardando retirada! 🛍️',
                'enviado' => 'saiu para entrega e está a caminho! 🚚',
                'concluido' => $msgConcluido,
                'cancelado' => $msgCancelado
            ];
            
            if (isset($statusLabels[$new_status])) {
                $msgStr = "Olá *{$orderData['cliente_nome']}*!\nSeu pedido *#{$order_id}* {$statusLabels[$new_status]}";
                
                $cleanTelefone = preg_replace('/\D/', '', $orderData['cliente_telefone']);
                if (strlen($cleanTelefone) > 0 && substr($cleanTelefone, 0, 2) !== '55') {
                    $cleanTelefone = '55' . $cleanTelefone;
                }
                
                $payload = [
                    'number' => $cleanTelefone,
                    'message' => $msgStr,
                    'isWhisper' => false,
                    'forceSend' => true,
                    'verifyContact' => true
                ];
                
                $ch = curl_init("https://api.superbotchat.com/core/v2/api/chats/send-text");
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Content-Type: application/json',
                    'access-token: ' . $token
                ]);
                curl_exec($ch);
                curl_close($ch);
            }
        }
    }

    header("Location: orders.php?msg=" . urlencode("Status do pedido #{$order_id} atualizado. O cliente foi notificado!"));
    exit;
}

// Enviar Localização (Retirada)
if (isset($_POST['send_location']) && isset($_POST['order_id'])) {
    $order_id = $_POST['order_id'];
    
    $stmtOrder = $pdo->prepare("SELECT cliente_nome, cliente_telefone, tipo_entrega FROM orders WHERE id = ?");
    $stmtOrder->execute([$order_id]);
    $orderData = $stmtOrder->fetch();

    if ($orderData && $orderData['tipo_entrega'] === 'retirada') {
        $token = getSetting($pdo, 'superbot_token');
        $endRetirada = getSetting($pdo, 'ponto_retirada_endereco');
        $mapsRetirada = getSetting($pdo, 'ponto_retirada_maps');
        
        if (!empty($token) && !empty($endRetirada)) {
            $msgStr = "Olá *{$orderData['cliente_nome']}*!\n\nAqui está a localização para retirada do seu pedido *#{$order_id}*:\n\n*📍 Local de Retirada:*\n{$endRetirada}";
            
            if (!empty($mapsRetirada)) {
                $msgStr .= "\n*Google Maps:* {$mapsRetirada}";
            }
            
            $cleanTelefone = preg_replace('/\D/', '', $orderData['cliente_telefone']);
            if (strlen($cleanTelefone) > 0 && substr($cleanTelefone, 0, 2) !== '55') {
                $cleanTelefone = '55' . $cleanTelefone;
            }
            
            $payload = [
                'number' => $cleanTelefone,
                'message' => $msgStr,
                'isWhisper' => false,
                'forceSend' => true,
                'verifyContact' => true
            ];
            
            $ch = curl_init("https://api.superbotchat.com/core/v2/api/chats/send-text");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'access-token: ' . $token
            ]);
            curl_exec($ch);
            curl_close($ch);
        }
    }
    header("Location: orders.php?msg=" . urlencode("Localização enviada para o cliente do pedido #{$order_id}!"));
    exit;
}

$sql = "SELECT * FROM orders WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (cliente_nome LIKE ? OR cliente_telefone LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($statusFilter) {
    // Se selecionou 'abertos', filtra todos que não são concluido/cancelado
    if ($statusFilter === 'abertos') {
        $sql .= " AND status NOT IN ('concluido', 'cancelado')";
    } else {
        $sql .= " AND status = ?";
        $params[] = $statusFilter;
    }
}

$sql .= " ORDER BY created_at $sortOrder";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$statuses = [
    'novo' => ['label' => 'Novo (Recebido)', 'color' => 'var(--danger)'],
    'preparando' => ['label' => 'Preparando', 'color' => '#f39c12'],
    'pronto' => ['label' => 'Pedido Pronto', 'color' => '#20c997'],
    'enviado' => ['label' => 'Saiu p/ Entrega', 'color' => 'var(--info)'],
    'concluido' => ['label' => 'Finalizado', 'color' => 'var(--success)'],
    'cancelado' => ['label' => 'Cancelado', 'color' => '#888']
];

function formatDate($dateStr) {
    $date = new DateTime($dateStr);
    return $date->format('d/m/Y H:i');
}

// Separar em duas listas se não houver filtro travado
$abertos = [];
$finalizados = [];

foreach ($orders as $o) {
    if ($o['status'] === 'concluido' || $o['status'] === 'cancelado') {
        $finalizados[] = $o;
    } else {
        $abertos[] = $o;
    }
}

// Gerar query de volta para manter filtros ao ordenar
$queryUrl = $_GET;
$queryUrl['sort'] = $newSortMode;
$sortUrl = '?' . http_build_query($queryUrl);

// Pegar o max ID atual para o auto-reload
$stmtMax = $pdo->query("SELECT MAX(id) as max_id FROM orders");
$maxResult = $stmtMax->fetch();
$current_max_id = $maxResult['max_id'] ?? 0;

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Pedidos - Painel Admin</title>
    <link rel="stylesheet" href="admin_style.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        .badge-status {
            padding: 4px 10px;
            border-radius: 12px;
            color: #fff;
            font-size: 0.8rem;
            font-weight: bold;
            display: inline-block;
        }
        .status-form {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .status-form select {
            padding: 5px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 0.85rem;
        }
        .status-form button {
            padding: 5px 10px;
            font-size: 0.85rem;
        }
        .sec-title {
            margin: 2rem 0 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #eee;
            font-size: 1.2rem;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        th a {
            color: inherit;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        th a:hover {
            color: var(--primary);
        }
        .table-wrap {
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <div class="header-flex">
                <div>
                    <h1><i class="material-icons" style="color:var(--primary); font-size:1.4rem;">receipt_long</i> Gerenciar Pedidos</h1>
                    <p>Total de <strong><?= count($orders) ?></strong> pedido(s) encontrado(s).</p>
                </div>
            </div>

            <!-- FILTROS -->
            <div class="card" style="margin-bottom: 2rem; padding: 1.5rem;">
                <form method="GET" style="display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap;">
                    <input type="hidden" name="sort" value="<?= htmlspecialchars($timeSort) ?>">
                    <div style="flex: 2; min-width: 250px;">
                        <label style="display:block; margin-bottom:5px; font-size:0.85rem; font-weight:600;">Buscar Cliente</label>
                        <input type="text" name="search" class="form-control" placeholder="Nome ou telefone..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div style="flex: 1; min-width: 150px;">
                        <label style="display:block; margin-bottom:5px; font-size:0.85rem; font-weight:600;">Status</label>
                        <select name="status" class="form-control">
                            <option value="">Todos</option>
                            <option value="abertos" <?= $statusFilter === 'abertos' ? 'selected' : '' ?>>Somente Abertos</option>
                            <?php foreach ($statuses as $key => $s): ?>
                                <option value="<?= $key ?>" <?= $statusFilter === $key ? 'selected' : '' ?>>
                                    <?= $s['label'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary" style="padding: 0.8rem 1.5rem;">Filtrar</button>
                    <?php if ($search || $statusFilter): ?>
                        <a href="orders.php" class="btn" style="background:#eee; color:#333;">Limpar</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <?php if (isset($_GET['msg'])): ?>
                <div class="alert" style="background: var(--success); color: white; padding: 10px; border-radius: 5px; margin-bottom: 1rem;">
                    <?= htmlspecialchars($_GET['msg']) ?>
                </div>
            <?php endif; ?>

            <?php if (empty($orders)): ?>
                <div class="card" style="text-align:center; padding: 3rem;">
                    <p>Nenhum pedido encontrado com os filtros atuais.</p>
                </div>
            <?php else: ?>

                <!-- PEDIDOS EM ABERTO -->
                <?php if (!empty($abertos)): ?>
                <h2 class="sec-title"><i class="material-icons">pending_actions</i> Pedidos em Aberto / Andamento (<?= count($abertos) ?>)</h2>
                <div class="card table-wrap">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>
                                    <a href="<?= $sortUrl ?>" title="Ordenar por tempo">
                                        Data/Hora <i class="material-icons" style="font-size:16px;"><?= $sortIcon ?></i>
                                    </a>
                                </th>
                                <th>Cliente</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($abertos as $o): ?>
                            <?php $statusInfo = $statuses[$o['status']] ?? ['label' => 'Desconhecido', 'color' => '#888']; ?>
                            <tr>
                                <td>#<?= $o['id'] ?></td>
                                <td><?= formatDate($o['created_at']) ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($o['cliente_nome']) ?></strong><br>
                                    <span style="font-size: 0.85rem; color: #666;"><?= htmlspecialchars($o['cliente_telefone']) ?></span>
                                </td>
                                <td>R$ <?= number_format($o['total'] + $o['taxa_entrega'], 2, ',', '.') ?></td>
                                <td>
                                    <span class="badge-status" style="background: <?= $statusInfo['color'] ?>;">
                                        <?= $statusInfo['label'] ?>
                                    </span>
                                </td>
                                <td class="action-links">
                                    <a href="order_details.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-primary">
                                        <i class="material-icons" style="font-size:15px;">visibility</i> Ver
                                    </a>
                                    
                                    <form method="POST" class="status-form" style="display:inline-flex;">
                                        <input type="hidden" name="update_status" value="1">
                                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                        <select name="new_status">
                                            <?php foreach ($statuses as $key => $s): ?>
                                                <?php if ($key === 'novo' && $o['status'] !== 'novo') continue; // Esconde 'novo' das opções caso não seja ele ?>
                                                <option value="<?= $key ?>" <?= $o['status'] === $key ? 'selected' : '' ?>>
                                                    <?= $s['label'] ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm" style="background:#ddd; color:#333;">Atualizar</button>
                                    </form>
                                    <?php if ($o['tipo_entrega'] === 'retirada'): ?>
                                    <form method="POST" style="display:inline-flex; margin-left:5px;">
                                        <input type="hidden" name="send_location" value="1">
                                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                        <button type="submit" class="btn btn-sm" style="background:var(--success); color:#fff;" title="Enviar Localização" onclick="return confirm('Deseja enviar a localização da loja para o WhatsApp do cliente?');">
                                            <i class="material-icons" style="font-size:15px;">location_on</i> Localização
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

                <!-- PEDIDOS FINALIZADOS -->
                <?php if (!empty($finalizados)): ?>
                <h2 class="sec-title" style="color: #666;"><i class="material-icons">task_alt</i> Pedidos Finalizados / Cancelados (<?= count($finalizados) ?>)</h2>
                <div class="card table-wrap" style="opacity: 0.9;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>
                                    <a href="<?= $sortUrl ?>" title="Ordenar por tempo">
                                        Data/Hora <i class="material-icons" style="font-size:16px;"><?= $sortIcon ?></i>
                                    </a>
                                </th>
                                <th>Cliente</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($finalizados as $o): ?>
                            <?php $statusInfo = $statuses[$o['status']] ?? ['label' => 'Desconhecido', 'color' => '#888']; ?>
                            <tr>
                                <td>#<?= $o['id'] ?></td>
                                <td><?= formatDate($o['created_at']) ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($o['cliente_nome']) ?></strong><br>
                                    <span style="font-size: 0.85rem; color: #666;"><?= htmlspecialchars($o['cliente_telefone']) ?></span>
                                </td>
                                <td>R$ <?= number_format($o['total'] + $o['taxa_entrega'], 2, ',', '.') ?></td>
                                <td>
                                    <span class="badge-status" style="background: <?= $statusInfo['color'] ?>;">
                                        <?= $statusInfo['label'] ?>
                                    </span>
                                </td>
                                <td class="action-links">
                                    <a href="order_details.php?id=<?= $o['id'] ?>" class="btn btn-sm" style="background:#ccc;">
                                        <i class="material-icons" style="font-size:15px;">visibility</i> Ver
                                    </a>
                                    
                                    <form method="POST" class="status-form" style="display:inline-flex;">
                                        <input type="hidden" name="update_status" value="1">
                                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                        <select name="new_status">
                                            <?php foreach ($statuses as $key => $s): ?>
                                                <?php if ($key === 'novo') continue; ?>
                                                <option value="<?= $key ?>" <?= $o['status'] === $key ? 'selected' : '' ?>>
                                                    <?= $s['label'] ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm" style="background:#ddd; color:#333;">Atualizar</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

            <?php endif; ?>
        </main>
    </div>
    
    <script>
    let currentMaxId = parseInt(<?= json_encode($current_max_id) ?>) || 0;

    // Verificar novos pedidos a cada 1 segundo
    setInterval(() => {
        fetch('api_check_orders.php')
            .then(response => response.json())
            .then(data => {
                if (data.max_id && parseInt(data.max_id) > currentMaxId) {
                    // Se nenhum select/input estiver focado (para não atrapalhar o admin)
                    if (!document.querySelector('select:focus') && !document.querySelector('input:focus')) {
                        location.reload();
                    }
                }
            })
            .catch(err => console.error('Erro ao buscar novos pedidos', err));
    }, 1000);
    </script>
</body>
</html>

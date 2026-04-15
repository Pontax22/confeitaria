<?php
session_start();
require '../db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$msg = '';

// Buscar configurações globais de entrega
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_global') {
    $fields = ['delivery_fee_type', 'delivery_fee_fixed', 'taxa_entrega'];
    $stmtUpdate = $pdo->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = ?");
    foreach ($fields as $f) {
        if (isset($_POST[$f])) {
            $stmtUpdate->execute([trim($_POST[$f]), $f]);
        }
    }
    $msg = 'Configurações globais salvas!';
}

$s = getAllSettings($pdo);

// Adicionar nova área
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $city = trim($_POST['city'] ?? '');
        $neighborhood = trim($_POST['neighborhood'] ?? '');
        // Limpar o preço: remover 'R$', espaços e pontos de milhar, trocar vírgula por ponto
        $rawPrice = $_POST['delivery_price'] ?? '0';
        $cleanPrice = preg_replace('/[^\d,]/', '', $rawPrice);
        $price = str_replace(',', '.', $cleanPrice);
        $time = trim($_POST['delivery_time'] ?? '');

        if (!empty($city)) {
            $stmt = $pdo->prepare("INSERT INTO delivery_areas (city, neighborhood, delivery_price, delivery_time) VALUES (?, ?, ?, ?)");
            $stmt->execute([$city, $neighborhood, $price, $time]);
            $msg = 'Área de entrega adicionada!';
        }
    } elseif ($_POST['action'] === 'edit') {
        $id = $_POST['id'] ?? null;
        $city = trim($_POST['city'] ?? '');
        $neighborhood = trim($_POST['neighborhood'] ?? '');

        // Limpar o preço: remover 'R$', espaços e pontos de milhar, trocar vírgula por ponto
        $rawPrice = $_POST['delivery_price'] ?? '0';
        $cleanPrice = preg_replace('/[^\d,]/', '', $rawPrice);
        $price = str_replace(',', '.', $cleanPrice);

        $time = trim($_POST['delivery_time'] ?? '');

        if ($id && !empty($city)) {
            $stmt = $pdo->prepare("UPDATE delivery_areas SET city=?, neighborhood=?, delivery_price=?, delivery_time=? WHERE id=?");
            $stmt->execute([$city, $neighborhood, $price, $time, $id]);
            $msg = 'Área atualizada!';
        }
    }
}

// Deletar área
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM delivery_areas WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header('Location: delivery.php?msg=' . urlencode('Área removida!'));
    exit;
}

if (isset($_GET['msg'])) {
    $msg = $_GET['msg'];
}

// Buscar área para edição
$editArea = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM delivery_areas WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $editArea = $stmt->fetch();
}

// Listar todas as áreas
$areas = $pdo->query("SELECT * FROM delivery_areas ORDER BY city, neighborhood")->fetchAll();

// Agrupar por cidade
$groupedAreas = [];
foreach ($areas as $a) {
    $groupedAreas[$a['city']][] = $a;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Áreas de Entrega - Laura Forstes</title>
    <link rel="stylesheet" href="admin_style.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        .delivery-form {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr 1fr auto;
            gap: 1rem;
            align-items: end;
            margin-bottom: 2rem;
        }
        .area-group {
            margin-bottom: 2rem;
        }
        .area-group-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark);
            padding: 0.8rem 1rem;
            background: #f0f2f5;
            border-radius: 8px 8px 0 0;
            border-left: 4px solid var(--primary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .area-group-title i { color: var(--primary); }
        .area-row {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto;
            gap: 1rem;
            padding: 0.8rem 1rem;
            border-bottom: 1px solid #f0f0f0;
            align-items: center;
        }
        .area-row:hover { background: #fafafa; }
        .area-price {
            font-weight: 600;
            color: #27ae60;
        }
        .area-time {
            color: #777;
            font-size: 0.9rem;
        }
        .area-actions a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            margin-left: 4px;
            color: white;
        }
        .area-actions .edit-btn { background: #3498db; }
        .area-actions .delete-btn { background: #e74c3c; }
        .area-actions a i { font-size: 16px; }
        .maps-link {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            color: #4285F4;
            font-size: 0.85rem;
            text-decoration: none;
        }
        .maps-link:hover { text-decoration: underline; }
        @media (max-width: 768px) {
            .delivery-form { grid-template-columns: 1fr; }
            .area-row { grid-template-columns: 1fr 1fr; }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <div class="header-flex">
                <h1><i class="material-icons" style="vertical-align:middle; margin-right:8px;">local_shipping</i> Áreas de Entrega</h1>
            </div>

            <?php if ($msg): ?>
                <div class="alert"><?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>

            <!-- CONFIGURAÇÕES GLOBAIS DE ENTREGA -->
            <div class="card" style="margin-bottom: 2rem; border-left: 5px solid var(--magenta);">
                <h3 style="margin-bottom: 1rem;"><i class="material-icons" style="vertical-align:bottom; font-size:20px;">settings</i> Configurações de Cobrança</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="save_global">
                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:1.5rem;">
                        <div class="form-group">
                            <label>Tipo de Cobrança</label>
                            <select name="delivery_fee_type" class="form-control" onchange="toggleFeeConfig(this.value)">
                                <option value="neighborhood" <?= ($s['delivery_fee_type'] ?? '') == 'neighborhood' ? 'selected' : '' ?>>Cobrar por Bairro (Dinâmico)</option>
                                <option value="fixed" <?= ($s['delivery_fee_type'] ?? '') == 'fixed' ? 'selected' : '' ?>>Taxa Única (Valorixo)</option>
                            </select>
                        </div>
                        <div class="form-group" id="fixed_fee_container" style="display: <?= ($s['delivery_fee_type'] ?? '') == 'fixed' ? 'block' : 'none' ?>;">
                            <label>Valor da Taxa Única (R$)</label>
                            <input type="number" step="0.01" name="delivery_fee_fixed" class="form-control" value="<?= htmlspecialchars($s['delivery_fee_fixed'] ?? '0.00') ?>">
                        </div>
                        <div class="form-group" id="neighborhood_fee_hint" style="display: <?= ($s['delivery_fee_type'] ?? '') == 'neighborhood' ? 'block' : 'none' ?>;">
                            <label>Mensagem Informativa (Frontend)</label>
                            <input type="text" name="taxa_entrega" class="form-control" value="<?= htmlspecialchars($s['taxa_entrega'] ?? '') ?>">
                            <p class="hint">Ex: A partir de R$ 10,00</p>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary" style="margin-top:1rem;">Salvar Configurações Globais</button>
                </form>
            </div>

            <!-- Formulário de Adição/Edição -->
            <div class="card" style="margin-bottom: 2rem;">
                <h3 style="margin-bottom: 1rem;"><?= $editArea ? 'Editar Área' : 'Adicionar Nova Área de Entrega' ?></h3>
                <form method="POST">
                    <input type="hidden" name="action" value="<?= $editArea ? 'edit' : 'add' ?>">
                    <?php if ($editArea): ?>
                        <input type="hidden" name="id" value="<?= $editArea['id'] ?>">
                    <?php endif; ?>
                    <div class="delivery-form">
                        <div class="form-group" style="margin:0;">
                            <label>Cidade</label>
                            <input type="text" name="city" class="form-control" placeholder="Ex: Lauro de Freitas" 
                                   value="<?= htmlspecialchars($editArea['city'] ?? '') ?>" required>
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label>Bairro</label>
                            <input type="text" name="neighborhood" class="form-control" placeholder="Ex: Vilas do Atlântico" 
                                   value="<?= htmlspecialchars($editArea['neighborhood'] ?? '') ?>">
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label>Taxa (R$)</label>
                            <input type="text" name="delivery_price" id="delivery_price_input" class="form-control" placeholder="R$ 15,00" 
                                   value="<?= !empty($editArea['delivery_price']) ? 'R$ ' . number_format($editArea['delivery_price'], 2, ',', '.') : '' ?>" required>
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label>Tempo estimado</label>
                            <input type="text" name="delivery_time" class="form-control" placeholder="40-60 min" 
                                   value="<?= htmlspecialchars($editArea['delivery_time'] ?? '') ?>">
                        </div>
                        <div>
                            <button type="submit" class="btn btn-success" style="height:42px;">
                                <i class="material-icons" style="font-size:18px; vertical-align:middle;"><?= $editArea ? 'save' : 'add' ?></i>
                                <?= $editArea ? 'Salvar' : 'Adicionar' ?>
                            </button>
                            <?php if ($editArea): ?>
                                <a href="delivery.php" class="btn" style="height:42px; display:inline-flex; align-items:center; margin-left:5px;">Cancelar</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Lista de Áreas -->
            <div class="card">
                <h3 style="margin-bottom: 1rem;">Áreas Cadastradas (<?= count($areas) ?>)</h3>

                <?php if (empty($groupedAreas)): ?>
                    <p style="text-align:center; color:#999; padding: 2rem;">Nenhuma área de entrega cadastrada ainda.</p>
                <?php else: ?>
                    <?php foreach ($groupedAreas as $city => $cityAreas): ?>
                        <div class="area-group">
                            <div class="area-group-title">
                                <i class="material-icons">location_city</i>
                                <?= htmlspecialchars($city) ?>
                                <span style="font-weight:400; font-size:0.85rem; color:#777;">(<?= count($cityAreas) ?> <?= count($cityAreas) == 1 ? 'bairro' : 'bairros' ?>)</span>
                                <a href="https://www.google.com/maps/search/?api=1&query=<?= urlencode($city) ?>" target="_blank" class="maps-link" style="margin-left:auto;">
                                    <i class="material-icons" style="font-size:16px;">map</i> Ver no Maps
                                </a>
                            </div>
                            <?php foreach ($cityAreas as $area): ?>
                                <div class="area-row">
                                    <div>
                                        <strong><?= htmlspecialchars($area['neighborhood'] ?: 'Centro / Toda a cidade') ?></strong>
                                        <br>
                                        <a href="https://www.google.com/maps/search/?api=1&query=<?= urlencode(($area['neighborhood'] ? $area['neighborhood'] . ', ' : '') . $area['city']) ?>" 
                                           target="_blank" class="maps-link">
                                            <i class="material-icons" style="font-size:14px;">place</i> Abrir no Google Maps
                                        </a>
                                    </div>
                                    <div class="area-price">R$ <?= number_format($area['delivery_price'], 2, ',', '.') ?></div>
                                    <div class="area-time"><?= htmlspecialchars($area['delivery_time'] ?: '-') ?></div>
                                    <div class="area-actions">
                                        <a href="delivery.php?edit=<?= $area['id'] ?>" class="edit-btn" title="Editar"><i class="material-icons">edit</i></a>
                                        <a href="delivery.php?delete=<?= $area['id'] ?>" class="delete-btn" title="Remover" onclick="return confirm('Remover esta área?');"><i class="material-icons">delete</i></a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
<script>
function toggleFeeConfig(val) {
    document.getElementById('fixed_fee_container').style.display = (val === 'fixed') ? 'block' : 'none';
    document.getElementById('neighborhood_fee_hint').style.display = (val === 'neighborhood') ? 'block' : 'none';
}

const delPriceInput = document.getElementById('delivery_price_input');
if (delPriceInput) {
    delPriceInput.addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        value = (value / 100).toFixed(2) + '';
        value = value.replace(".", ",");
        value = value.replace(/(\d)(\d{3})(\d{3}),/g, "$1.$2.$3,");
        value = value.replace(/(\d)(\d{3}),/g, "$1.$2,");
        e.target.value = "R$ " + value;
    });
}
</script>
</html>

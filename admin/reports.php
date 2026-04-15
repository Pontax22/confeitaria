<?php
session_start();
require '../db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

// Valores padrão: últimos 30 dias se nada for selecionado
$defaultStart = date('Y-m-d', strtotime('-30 days'));
$defaultEnd = date('Y-m-d');

$start_date = $_GET['start'] ?? $defaultStart;
$end_date = $_GET['end'] ?? $defaultEnd;

// Extraimos data, quantidade e receita agrupados pelo dia de criação (exclusivo para "concluido")
$sql = "SELECT DATE(created_at) as data_venda, COUNT(id) as qtd, SUM(total + taxa_entrega) as receita FROM orders WHERE status = 'concluido' AND DATE(created_at) >= ? AND DATE(created_at) <= ? GROUP BY DATE(created_at) ORDER BY data_venda ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$start_date, $end_date]);
$resultados = $stmt->fetchAll();

// Somatórios Livres
$totalFaturamento = 0;
$totalPedidos = 0;

$labelsStr = [];
$receitasStr = [];

foreach($resultados as $r) {
    $totalFaturamento += $r['receita'];
    $totalPedidos += $r['qtd'];
    
    // Preparar para o eixo X e Y do Gŕafico JS: Format "dd/mm"
    $d = new DateTime($r['data_venda']);
    $labelsStr[] = "'" . $d->format('d/m') . "'";
    $receitasStr[] = number_format($r['receita'], 2, '.', '');
}

$ticketMedio = $totalPedidos > 0 ? ($totalFaturamento / $totalPedidos) : 0;

// Buscar agrupamento por forma de pagamento
$sqlPagamentos = "SELECT pagamento, COUNT(id) as qtd, SUM(total + taxa_entrega) as receita FROM orders WHERE status = 'concluido' AND DATE(created_at) >= ? AND DATE(created_at) <= ? GROUP BY pagamento ORDER BY receita DESC";
$stmtPag = $pdo->prepare($sqlPagamentos);
$stmtPag->execute([$start_date, $end_date]);
$pagamentos = $stmtPag->fetchAll();

$pagLabels = [];
$pagData = [];
foreach($pagamentos as $p) {
    $n = empty($p['pagamento']) ? 'Não Informado' : ucfirst($p['pagamento']);
    $pagLabels[] = "'" . $n . "'";
    $pagData[] = number_format($p['receita'], 2, '.', '');
}

// Arrays javascript
$chartLabels = implode(',', $labelsStr);
$chartData = implode(',', $receitasStr);
$chartPagLabels = implode(',', $pagLabels);
$chartPagData = implode(',', $pagData);

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Relatórios - Painel Admin</title>
    <link rel="stylesheet" href="admin_style.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .cards-row {
            display: flex; gap: 20px; margin-bottom: 25px; flex-wrap: wrap;
        }
        .stat-card {
            flex: 1; min-width: 200px;
            background: #fff; padding: 25px 20px; border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.04); border-left: 5px solid var(--primary);
        }
        .stat-card.success { border-left-color: var(--success); }
        .stat-card.info { border-left-color: var(--info); }
        .stat-title { font-size: 0.9rem; color: #888; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px;}
        .stat-value { font-size: 2rem; color: #333; font-weight: 800; display:flex; align-items: center; gap: 10px;}
        .stat-icon { opacity: 0.2; font-size: 2.5rem; }
        
        .filters {
            background:#fff; padding: 15px 20px; border-radius: 8px; margin-bottom:25px;
            display:flex; gap:15px; align-items: flex-end; box-shadow: 0 2px 10px rgba(0,0,0,0.02);
            flex-wrap: wrap;
        }
        .filters input[type="date"] {
            padding: 10px; border: 1px solid #ddd; border-radius: 6px; outline:none; font-family: inherit;
        }
        .chart-container {
            background: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.04);
            margin-bottom: 30px; position: relative; height: 350px;
        }
        .charts-wrapper {
            display: flex; gap: 20px; flex-wrap: wrap; margin-bottom: 30px;
        }
        .main-chart { flex: 2; min-width: 350px; }
        .side-chart { flex: 1; min-width: 250px; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include 'sidebar.php'; ?>

        <main class="admin-content">
            <h1 class="page-title"><i class="material-icons">analytics</i> Relatório de Vendas (Caixa)</h1>

            <!-- Filtros -->
            <form method="GET" class="filters">
                <div>
                    <label style="display:block; font-size:0.8rem; color:#666; margin-bottom:4px;">Data Inicial</label>
                    <input type="date" name="start" value="<?= htmlspecialchars($start_date) ?>" required>
                </div>
                <div>
                    <label style="display:block; font-size:0.8rem; color:#666; margin-bottom:4px;">Data Final</label>
                    <input type="date" name="end" value="<?= htmlspecialchars($end_date) ?>" required>
                </div>
                <div>
                    <button type="submit" class="btn btn-primary" style="padding: 10px 20px; border:none; border-radius:6px; cursor:pointer; color:#fff;">
                        <i class="material-icons" style="font-size:16px; vertical-align:middle;">search</i> Filtrar
                    </button>
                    <!-- Atalhos Dinâmicos -->
                    <a href="reports.php?start=<?= date('Y-m-d') ?>&end=<?= date('Y-m-d') ?>" class="btn" style="background:#eee; color:#333; padding: 10px 15px; border-radius:6px; text-decoration:none;">Hoje</a>
                    <a href="reports.php?start=<?= date('Y-m-01') ?>&end=<?= date('Y-m-t') ?>" class="btn" style="background:#eee; color:#333; padding: 10px 15px; border-radius:6px; text-decoration:none;">Este Mês</a>
                </div>
            </form>

            <div class="cards-row">
                <div class="stat-card success">
                    <div class="stat-title">Faturamento Retido</div>
                    <div class="stat-value">
                        R$ <?= number_format($totalFaturamento, 2, ',', '.') ?>
                        <i class="material-icons stat-icon" style="margin-left:auto;">attach_money</i>
                    </div>
                </div>
                <div class="stat-card info">
                    <div class="stat-title">Pedidos Finalizados</div>
                    <div class="stat-value">
                        <?= $totalPedidos ?>
                        <i class="material-icons stat-icon" style="margin-left:auto;">shopping_bag</i>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-title">Ticket Médio diário</div>
                    <div class="stat-value">
                        R$ <?= number_format($ticketMedio, 2, ',', '.') ?>
                        <i class="material-icons stat-icon" style="margin-left:auto;">receipt</i>
                    </div>
                </div>
            </div>

            <!-- Gráficos Visuais WebApp Style -->
            <div class="charts-wrapper">
                <div class="chart-container main-chart" style="margin-bottom:0;">
                    <canvas id="salesChart"></canvas>
                </div>
                
                <div class="chart-container side-chart" style="margin-bottom:0; display:flex; flex-direction:column;">
                    <h2 class="sec-title" style="font-size:1rem; margin-bottom: 10px;">Formas de Pagamento (R$)</h2>
                    <div style="flex:1; position:relative;">
                        <canvas id="pagChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Tabela detalhada -->
            <div class="card table-wrap" style="box-shadow: 0 4px 15px rgba(0,0,0,0.04);">
                <h2 class="sec-title" style="margin-bottom: 20px; font-size:1.1rem; color:#444;">Detalhamento Diário</h2>
                <?php if (empty($resultados)): ?>
                    <p style="color:#888; padding-bottom: 20px;">Nenhuma venda **finalizada** encontrada no sistema para este período.</p>
                <?php else: ?>
                <table style="width:100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background:#f9f9f9; text-align:left;">
                            <th style="padding:15px; border-bottom:1px solid #eee;">Data</th>
                            <th style="padding:15px; border-bottom:1px solid #eee;">Nº Pedidos</th>
                            <th style="padding:15px; border-bottom:1px solid #eee;">Fechamento (R$)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_reverse($resultados) as $r): ?>
                        <tr>
                            <td style="padding:15px; border-bottom:1px solid #eee;">
                                <?= date('d/m/Y', strtotime($r['data_venda'])) ?>
                            </td>
                            <td style="padding:15px; border-bottom:1px solid #eee;">
                                <?= $r['qtd'] ?> pedidos
                            </td>
                            <td style="padding:15px; border-bottom:1px solid #eee; color: var(--success);">
                                <strong>R$ <?= number_format($r['receita'], 2, ',', '.') ?></strong>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>

        </main>
    </div>

    <!-- Script de Configuração Chart.JS Dinamico -->
    <script>
        const ctx = document.getElementById('salesChart').getContext('2d');
        
        const labels = [<?= $chartLabels ?>];
        const data = [<?= $chartData ?>];

        // Criar um gradiente de preenchimento premium para o gráfico
        const gradient = ctx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(40, 167, 69, 0.4)');
        gradient.addColorStop(1, 'rgba(40, 167, 69, 0)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Faturamento de Vendas (R$)',
                    data: data,
                    fill: true,
                    backgroundColor: gradient,
                    borderColor: 'rgba(40, 167, 69, 1)',
                    borderWidth: 3,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: 'rgba(40, 167, 69, 1)',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    tension: 0.3 // Deixa a curva suave
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'R$ ' + value.toLocaleString('pt-BR', {minimumFractionDigits: 2});
                            }
                        },
                        grid: { borderDash: [5, 5], color: '#f0f0f0' }
                    },
                    x: {
                        grid: { display: false }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'index',
                },
            }
        });

        // Gráfico de Pagamentos (Doughnut)
        const ctxPag = document.getElementById('pagChart').getContext('2d');
        const pagLabels = [<?= $chartPagLabels ?>];
        const pagData = [<?= $chartPagData ?>];

        new Chart(ctxPag, {
            type: 'doughnut',
            data: {
                labels: pagLabels,
                datasets: [{
                    data: pagData,
                    backgroundColor: [
                        '#e74c3c', '#3498db', '#2ecc71', '#f1c40f', '#9b59b6', '#34495e', '#e67e22'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12 } }
                },
                cutout: '65%'
            }
        });
    </script>
</body>
</html>

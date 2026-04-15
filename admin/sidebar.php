<?php
$currentPage = basename($_SERVER['PHP_SELF']);

function isSectionActive($pages, $currentPage) {
    return in_array($currentPage, $pages) ? 'open' : '';
}

function isSubActive($page, $currentPage) {
    return $page === $currentPage ? 'active' : '';
}

$newOrdersStmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'novo'");
$newOrdersCount = $newOrdersStmt ? $newOrdersStmt->fetchColumn() : 0;

$userRole = $_SESSION['admin_role'] ?? 'operator';
$userPerms = $_SESSION['admin_permissions'] ?? [];

function hasPermission($module) {
    global $userRole, $userPerms;
    if ($userRole === 'admin') return true;
    return in_array($module, $userPerms);
}

// Bloqueio de acesso direto via URL
$permissionMapping = [
    'index.php' => 'catalogo',
    'categories.php' => 'catalogo',
    'form.php' => 'catalogo',
    'carousel.php' => 'catalogo',
    'delivery.php' => 'logistica',
    'orders.php' => 'vendas',
    'order_details.php' => 'vendas',
    'reports.php' => 'vendas',
    'settings.php' => 'sistema',
    'users.php' => 'sistema'
];

if (isset($permissionMapping[$currentPage])) {
    if (!hasPermission($permissionMapping[$currentPage])) {
        echo "<script>window.location.href='index.php?msg=Acesso negado.';</script>";
        exit;
    }
}
?>
<aside class="sidebar">

    <div class="sidebar-brand">
        <span class="sidebar-brand-icon">🍰</span>
        <div>
            <div class="sidebar-brand-name">Laura Forstes</div>
            <div class="sidebar-brand-sub">Painel Admin</div>
        </div>
    </div>

    <nav class="sidebar-nav">

        <!-- VENDAS -->
        <?php if (hasPermission('vendas')): ?>
        <div class="nav-group <?= isSectionActive(['orders.php', 'order_details.php', 'reports.php'], $currentPage) ?>">
            <button class="nav-category-btn <?= isSectionActive(['orders.php', 'order_details.php', 'reports.php'], $currentPage) ?>"
                    onclick="toggleSection('vend-menu', this)">
                <span class="nav-cat-left">
                    <span class="nav-cat-icon material-icons">receipt_long</span>
                    <span class="nav-cat-label">Vendas
                        <?php if ($newOrdersCount > 0): ?>
                            <style>
                            @keyframes pulse-animation {
                              0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(231, 76, 60, 0.7); }
                              70% { transform: scale(1.1); box-shadow: 0 0 0 6px rgba(231, 76, 60, 0); }
                              100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(231, 76, 60, 0); }
                            }
                            .pulse-badge {
                              display: inline-block;
                              animation: pulse-animation 1.5s infinite;
                            }
                            </style>
                            <span class="pulse-badge" style="background: var(--danger); color: white; font-size: 0.75rem; padding: 2px 6px; border-radius: 10px; margin-left: 5px;"><?= $newOrdersCount ?></span>
                        <?php endif; ?>
                    </span>
                </span>
                <span class="material-icons nav-chevron">expand_more</span>
            </button>
            <div id="vend-menu" class="nav-submenu <?= isSectionActive(['orders.php', 'order_details.php', 'reports.php'], $currentPage) ?>">
                <a href="orders.php" class="nav-sub-item <?= isSubActive('orders.php', $currentPage) ?>"><span class="material-icons">list_alt</span> Pedidos</a>
                <a href="reports.php" class="nav-sub-item <?= isSubActive('reports.php', $currentPage) ?>"><span class="material-icons">analytics</span> Relatório/Caixa</a>
            </div>
        </div>
        <?php endif; ?>

        <!-- CATÁLOGO -->
        <?php if (hasPermission('catalogo')): ?>
        <div class="nav-group <?= isSectionActive(['index.php','categories.php','form.php','carousel.php'], $currentPage) ?>">
            <button class="nav-category-btn <?= isSectionActive(['index.php','categories.php','form.php','carousel.php'], $currentPage) ?>"
                    onclick="toggleSection('cat-menu', this)">
                <span class="nav-cat-left">
                    <span class="nav-cat-icon material-icons">storefront</span>
                    <span class="nav-cat-label">Catálogo</span>
                </span>
                <span class="material-icons nav-chevron">expand_more</span>
            </button>
            <div id="cat-menu" class="nav-submenu <?= isSectionActive(['index.php','categories.php','form.php','carousel.php'], $currentPage) ?>">
                <a href="index.php"      class="nav-sub-item <?= isSubActive('index.php',      $currentPage) ?>"><span class="material-icons">inventory_2</span> Listar Produtos</a>
                <a href="categories.php" class="nav-sub-item <?= isSubActive('categories.php', $currentPage) ?>"><span class="material-icons">category</span> Categorias</a>
                <a href="form.php"       class="nav-sub-item <?= isSubActive('form.php',       $currentPage) ?>"><span class="material-icons">add_circle_outline</span> Novo Produto</a>
                <a href="carousel.php"   class="nav-sub-item <?= isSubActive('carousel.php',   $currentPage) ?>"><span class="material-icons">view_carousel</span> Carrossel</a>
            </div>
        </div>
        <?php endif; ?>

        <!-- LOGÍSTICA -->
        <?php if (hasPermission('logistica')): ?>
        <div class="nav-group <?= isSectionActive(['delivery.php'], $currentPage) ?>">
            <button class="nav-category-btn <?= isSectionActive(['delivery.php'], $currentPage) ?>"
                    onclick="toggleSection('del-menu', this)">
                <span class="nav-cat-left">
                    <span class="nav-cat-icon material-icons">local_shipping</span>
                    <span class="nav-cat-label">Logística</span>
                </span>
                <span class="material-icons nav-chevron">expand_more</span>
            </button>
            <div id="del-menu" class="nav-submenu <?= isSectionActive(['delivery.php'], $currentPage) ?>">
                <a href="delivery.php" class="nav-sub-item <?= isSubActive('delivery.php', $currentPage) ?>"><span class="material-icons">map</span> Áreas de Entrega</a>
            </div>
        </div>
        <?php endif; ?>

        <!-- SISTEMA -->
        <?php if (hasPermission('sistema')): ?>
        <div class="nav-group <?= isSectionActive(['settings.php','users.php'], $currentPage) ?>">
            <button class="nav-category-btn <?= isSectionActive(['settings.php','users.php'], $currentPage) ?>"
                    onclick="toggleSection('sys-menu', this)">
                <span class="nav-cat-left">
                    <span class="nav-cat-icon material-icons">settings</span>
                    <span class="nav-cat-label">Sistema</span>
                </span>
                <span class="material-icons nav-chevron">expand_more</span>
            </button>
            <div id="sys-menu" class="nav-submenu <?= isSectionActive(['settings.php','users.php'], $currentPage) ?>">
                <a href="settings.php" class="nav-sub-item <?= isSubActive('settings.php', $currentPage) ?>"><span class="material-icons">tune</span> Configurações</a>
                <a href="users.php"    class="nav-sub-item <?= isSubActive('users.php',    $currentPage) ?>"><span class="material-icons">group</span> Usuários</a>
            </div>
        </div>
        <?php endif; ?>

    </nav>

    <div class="sidebar-footer">
        <a href="../index.php" target="_blank" class="sidebar-footer-link">
            <span class="material-icons">open_in_new</span> Ver Site
        </a>
        <a href="logout.php" class="sidebar-footer-link danger">
            <span class="material-icons">logout</span> Sair
        </a>
        <div style="padding: 15px; font-size: 0.75rem; color: #999; text-align: center; border-top: 1px solid #eee; margin-top: 10px;">
            Versão do Sistema: <?= SYSTEM_VERSION ?>
        </div>
    </div>

</aside>

<script>
function toggleSection(id, btn) {
    const menu = document.getElementById(id);
    const group = btn.closest('.nav-group');
    const isOpen = menu.classList.contains('open');

    if (isOpen) {
        menu.classList.remove('open');
        btn.classList.remove('open');
        group.classList.remove('open');
    } else {
        menu.classList.add('open');
        btn.classList.add('open');
        group.classList.add('open');
    }
}
</script>

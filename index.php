<?php
require 'db.php';

// Carregar configurações do site
$s = getAllSettings($pdo);

$stmt = $pdo->query("SELECT * FROM products ORDER BY category, id DESC");
$products = $stmt->fetchAll();

// Buscar todas as categorias cadastradas no admin
$catTable = $pdo->query("SELECT name FROM categories ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
$categories = $catTable ?: []; // Se não tiver no banco, inicia vazio

$groupedProducts = [];

// Garantir que todas as categorias do banco apareçam, mesmo vazias
foreach ($categories as $cat) {
    $groupedProducts[$cat] = [];
}

foreach ($products as $p) {
    $cat = !empty($p['category']) ? $p['category'] : 'Outros';
    
    // Se a categoria do produto não estiver na lista oficial, adiciona
    if (!isset($groupedProducts[$cat])) {
        $groupedProducts[$cat] = [];
        $categories[] = $cat;
    }
    
    $groupedProducts[$cat][] = $p;
}

// Carregar áreas de entrega do banco
$deliveryAreas = $pdo->query("SELECT * FROM delivery_areas ORDER BY city, neighborhood")->fetchAll();
$groupedDelivery = [];
foreach ($deliveryAreas as $da) {
    $groupedDelivery[$da['city']][] = $da;
}

// Variáveis de configuração com fallback
$siteName      = $s['site_name'] ?? 'Laura Forstes';
$siteSubtitle  = $s['site_subtitle'] ?? 'Confeitaria Afetiva';
$siteDesc      = $s['site_description'] ?? '';
$logoImage     = $s['logo_image'] ?? '';
$bannerImage   = $s['banner_image'] ?? '';
$taxaEntrega   = $s['taxa_entrega'] ?? 'A partir de R$ 15,00';
$formasEntrega = $s['formas_entrega'] ?? 'Delivery ou Retirada';
$funcionamento = $s['funcionamento'] ?? 'Agende seu pedido';
$cardapioLink  = $s['cardapio_link'] ?? '#';
$cashbackTexto = $s['cashback_texto'] ?? '';
$cashbackLink  = $s['cashback_link'] ?? '#';
$whatsapp      = $s['whatsapp'] ?? '';
$telefone      = $s['telefone'] ?? '';
$email         = $s['email'] ?? '';
$endereco      = $s['endereco'] ?? '';
$instagram     = $s['instagram'] ?? '';
$facebook      = $s['facebook'] ?? '';

// Buscar imagens do carrossel
$carouselImages = $pdo->query("SELECT * FROM carousel_images ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$carouselTime = (int) ($s['carousel_time'] ?? 2) * 1000;

// Definir imagem do banner e do fundo
$bannerStyle = '';
if ($bannerImage && file_exists(__DIR__ . '/uploads/' . $bannerImage)) {
    $bannerStyle = "background-image: url('uploads/" . htmlspecialchars($bannerImage) . "');";
} else {
    $bannerStyle = "background: linear-gradient(135deg, #AA0E57 0%, #d4588a 50%, #f0a0b8 100%);";
}

$fundoStyle = '';
if (!empty($s['fundo_image']) && file_exists(__DIR__ . '/uploads/' . $s['fundo_image'])) {
    $fundoStyle = "background-image: url('uploads/" . htmlspecialchars($s['fundo_image']) . "'); background-repeat: repeat; background-attachment: fixed; background-size: 400px; /* ajustar tamanho ao gosto do cliente */";
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($siteName) ?> - <?= htmlspecialchars($siteSubtitle) ?></title>
    <meta name="description" content="<?= htmlspecialchars($siteDesc) ?>">
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <!-- Modal PIX Automático -->
    <div id="pix-auto-modal">
        <div class="pix-modal-content">
            <h2 style="color: #009EE3; margin-top: 0;">Pagamento via PIX</h2>
            <p style="color: #666; font-size: 0.9rem;">Escaneie o QR Code abaixo ou copie o código para pagar.</p>
            
            <div id="pix-qrcode-container">
                <img id="pix-qrcode-img" src="" alt="QR Code PIX">
            </div>

            <div class="pix-copy-box" id="pix-copy-text" style="background: #f8f9fa; padding: 10px; border: 1px dashed #009EE3; border-radius: 8px; font-family: monospace; word-break: break-all; margin: 15px 0; font-size: 0.8rem; max-height: 80px; overflow-y: auto;">Aguardando...</div>
            
            <button class="btn-copy-pix" id="copy-pix-btn">
                <i class="material-icons">content_copy</i> Copiar Código
            </button>

            <div style="margin-top: 25px; padding: 10px; background: #e3f2fd; border-radius: 8px;">
                <p style="margin: 0; color: #0277bd; font-weight: bold; font-size: 0.9rem;">
                    <i class="material-icons rotating" style="vertical-align: middle; font-size: 1.2rem;">sync</i> 
                    Aguardando pagamento...
                </p>
            </div>
            
            <p style="margin-top: 15px; font-size: 0.8rem; color: #999;">Após o pagamento, o sistema confirmará automaticamente.</p>
        </div>
    </div>
</head>
<body style="<?= $fundoStyle ?>">

<header class="topbar" style="display: flex; justify-content: space-between; align-items: center;">
    <div>
        <?php if (!empty($instagram)): ?>
        <a href="<?= htmlspecialchars($instagram) ?>" target="_blank" class="topbar-item" style="display: inline-flex; align-items: center; gap: 6px; text-decoration: none; color: #333; font-weight: 500;">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="url(#ig-grad)" xmlns="http://www.w3.org/2000/svg">
              <defs>
                <linearGradient id="ig-grad" x1="2" y1="22" x2="22" y2="2" gradientUnits="userSpaceOnUse">
                  <stop offset="0" stop-color="#f09433"/>
                  <stop offset="0.25" stop-color="#e6683c"/>
                  <stop offset="0.5" stop-color="#dc2743"/>
                  <stop offset="0.75" stop-color="#cc2366"/>
                  <stop offset="1" stop-color="#bc1888"/>
                </linearGradient>
              </defs>
              <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm3.98-10.98a1.44 1.44 0 100 2.88 1.44 1.44 0 000-2.88z"/>
            </svg>
            Instagram
        </a>
        <?php endif; ?>
    </div>
    <a href="#" class="topbar-item cart-icon" style="display: inline-flex; align-items: center; gap: 5px; text-decoration: none;">
        <i class="material-icons" style="font-size: 1.5rem;">shopping_cart</i>
        <span class="cart-badge" style="position:relative; top:-5px;">0</span>
    </a>
</header>

<div class="banner" style="<?= $bannerStyle ?>">
    <div class="logo-box">
        <?php if ($logoImage && file_exists(__DIR__ . '/uploads/' . $logoImage)): ?>
            <img src="uploads/<?= htmlspecialchars($logoImage) ?>" alt="<?= htmlspecialchars($siteName) ?>" style="max-height: 80px; margin-bottom: 10px;">
        <?php endif; ?>
        <h1><?= htmlspecialchars(strtoupper($siteName)) ?></h1>
        <p><?= htmlspecialchars(strtoupper($siteSubtitle)) ?></p>
    </div>
</div>

<div class="container">
    <aside class="sidebar">
        <div class="store-info">
            <h2><?= htmlspecialchars($siteName) ?></h2>
            <p style="margin-bottom: 20px;"><?= htmlspecialchars($siteDesc) ?></p>

            <div style="background:#f9fafb; padding:15px; border-radius:8px; margin-bottom: 25px; border:1px solid #eee;">
                <h3 style="color:var(--magenta); font-size:1.05rem; margin-bottom:10px; display:flex; align-items:center; gap:5px;">
                    <i class="material-icons" style="font-size:18px;">schedule</i> Horários
                </h3>
                <ul style="list-style:none; font-size:0.85rem; color:var(--text-dark);">
                    <li style="display:flex; justify-content:space-between; margin-bottom:6px; border-bottom:1px dashed #ddd; padding-bottom:3px;">
                        <span>Seg:</span> <strong><?= htmlspecialchars($s['horario_seg'] ?? '09:00 às 18:00') ?></strong>
                    </li>
                    <li style="display:flex; justify-content:space-between; margin-bottom:6px; border-bottom:1px dashed #ddd; padding-bottom:3px;">
                        <span>Ter:</span> <strong><?= htmlspecialchars($s['horario_ter'] ?? '09:00 às 18:00') ?></strong>
                    </li>
                    <li style="display:flex; justify-content:space-between; margin-bottom:6px; border-bottom:1px dashed #ddd; padding-bottom:3px;">
                        <span>Qua:</span> <strong><?= htmlspecialchars($s['horario_qua'] ?? '09:00 às 18:00') ?></strong>
                    </li>
                    <li style="display:flex; justify-content:space-between; margin-bottom:6px; border-bottom:1px dashed #ddd; padding-bottom:3px;">
                        <span>Qui:</span> <strong><?= htmlspecialchars($s['horario_qui'] ?? '09:00 às 18:00') ?></strong>
                    </li>
                    <li style="display:flex; justify-content:space-between; margin-bottom:6px; border-bottom:1px dashed #ddd; padding-bottom:3px;">
                        <span>Sex:</span> <strong><?= htmlspecialchars($s['horario_sex'] ?? '09:00 às 18:00') ?></strong>
                    </li>
                    <li style="display:flex; justify-content:space-between; margin-bottom:6px; border-bottom:1px dashed #ddd; padding-bottom:3px;">
                        <span>Sáb:</span> <strong><?= htmlspecialchars($s['horario_sab'] ?? 'Fechado') ?></strong>
                    </li>
                    <li style="display:flex; justify-content:space-between;">
                        <span>Dom:</span> <strong><?= htmlspecialchars($s['horario_dom'] ?? 'Fechado') ?></strong>
                    </li>
                </ul>
            </div>
        </div>
        <div class="category-list">
            <?php foreach($categories as $cat): ?>
                <a href="javascript:void(0)" onclick="showCategory('<?= md5($cat) ?>')" class="category-item"><?= htmlspecialchars($cat) ?></a>
            <?php endforeach; ?>
            <a href="javascript:void(0)" onclick="showCategories()" class="category-item" style="border-top: 1px solid #eee; margin-top: 10px; color: var(--magenta);">Ver todas categorias</a>
        </div>
    </aside>

    <main class="main-content">
        <div class="info-bar">
            <div class="info-items">
                <div class="info-item">
                    Taxa de entrega
                    <strong><?= htmlspecialchars($taxaEntrega) ?></strong>
                </div>
                <div class="info-item">
                    Formas de entrega
                    <strong><?= htmlspecialchars($formasEntrega) ?></strong>
                </div>
            </div>
            <div class="search-bar">
                <input type="text" placeholder="Pesquisar..." id="searchInput" onkeyup="filterProducts()">
                <i class="material-icons">search</i>
            </div>
        </div>

        <!-- View: Categorias -->
        <div id="view-categories">
            <?php if (!empty($carouselImages)): ?>
            <div class="carousel-container" style="position:relative; width:100%; height:250px; overflow:hidden; border-radius:12px; margin-bottom:2.5rem; background: transparent;">
                <div id="image-carousel" style="display:flex; transition: transform 0.6s cubic-bezier(0.4, 0, 0.2, 1); width:100%; height:100%;">
                    <?php foreach($carouselImages as $index => $cImg): ?>
                        <div class="carousel-item" data-index="<?= $index ?>" style="min-width:33.3333%; height:100%; padding:0 8px; box-sizing:border-box; transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1);">
                            <div style="width:100%; height:100%; position:relative; display:flex; justify-content:center; align-items:center; overflow:hidden; border-radius:12px; box-shadow:0 4px 15px rgba(0,0,0,0.08);">
                                <!-- Fundo da mesma imagem embaçada -->
                                <div style="position:absolute; top:0; left:0; width:100%; height:100%; background-image:url('uploads/<?= htmlspecialchars($cImg['image_name']) ?>'); background-size:cover; background-position:center; filter:blur(15px); opacity:0.6; transform:scale(1.1); background-color: var(--white);"></div>
                                
                                <!-- A imagem real centralizada -->
                                <img src="uploads/<?= htmlspecialchars($cImg['image_name']) ?>" style="max-width:100%; max-height:100%; object-fit:contain; border-radius:8px; position:relative; z-index:1; box-shadow: 0 4px 10px rgba(0,0,0,0.2);">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if (count($carouselImages) > 1): ?>
                    <!-- Indicadores sempre aparecem -->
                    <div style="position:absolute; bottom:5px; left:50%; transform:translateX(-50%); display:flex; gap:8px; z-index:2;">
                        <?php foreach($carouselImages as $i => $cImg): ?>
                            <div class="carousel-dot <?= $i===0 ? 'active' : '' ?>" style="width:10px; height:10px; border-radius:50%; background:<?= $i===0 ? 'var(--magenta)' : 'rgba(200,200,200,0.8)' ?>; box-shadow:0 1px 4px rgba(0,0,0,0.2); transition:background 0.3s;"></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <script>
                (function(){
                    const slideTime = <?= $carouselTime ?>;
                    const carousel = document.getElementById('image-carousel');
                    const slidesCount = <?= count($carouselImages) ?>;
                    const maxSlide = slidesCount - 1;
                    let currentSlide = 0;
                    let slideInterval;

                    function updateCarousel() {
                        let percentage = (1 - currentSlide) * 33.3333;
                        carousel.style.transform = `translateX(${percentage}%)`;
                        
                        const items = carousel.querySelectorAll('.carousel-item');
                        items.forEach((item, index) => {
                            if (index === currentSlide) {
                                item.style.filter = 'blur(0px)';
                                item.style.opacity = '1';
                                item.style.transform = 'scale(1.05)';
                                item.style.zIndex = '5';
                            } else {
                                item.style.filter = 'blur(3px)';
                                item.style.opacity = '0.5';
                                item.style.transform = 'scale(0.85)';
                                item.style.zIndex = '1';
                            }
                        });

                        const dots = document.querySelectorAll('.carousel-dot');
                        if(dots.length > 0) {
                            dots.forEach((dot, index) => {
                                dot.style.background = index === currentSlide ? 'var(--magenta)' : 'rgba(200,200,200,0.8)';
                            });
                        }
                    }

                    function resetInterval() {
                        if (maxSlide > 0) {
                            clearInterval(slideInterval);
                            slideInterval = setInterval(() => {
                                currentSlide = (currentSlide >= maxSlide) ? 0 : currentSlide + 1;
                                updateCarousel();
                            }, slideTime);
                        }
                    }
                    
                    if (maxSlide > 0) {
                        updateCarousel();
                        resetInterval();
                        const container = document.querySelector('.carousel-container');
                        container.addEventListener('mouseenter', () => clearInterval(slideInterval));
                        container.addEventListener('mouseleave', () => resetInterval());
                    } else if (slidesCount === 1) {
                        carousel.style.transform = `translateX(33.3333%)`;
                    }
                })();
            </script>
            <?php endif; ?>

            <h2 style="margin-bottom: 2rem; color: var(--text-dark); font-weight: 700;">Categorias</h2>
            <div class="category-grid">
                <?php foreach ($groupedProducts as $category => $items): ?>
                    <?php if (!empty($items)): 
                        // Tenta pegar a primeira imagem de um produto desta categoria
                        $catImg = '';
                        foreach($items as $it) {
                            if($it['image'] && file_exists(__DIR__ . '/uploads/' . $it['image'])) {
                                $catImg = 'uploads/' . $it['image'];
                                break;
                            }
                        }
                        $cardStyle = $catImg ? "background-image: url('$catImg'); background-size: cover; background-position: center;" : "background: linear-gradient(135deg, var(--magenta) 0%, #d4588a 100%);";
                    ?>
                        <div class="category-card" onclick="showCategory('<?= md5($category) ?>')" style="<?= $cardStyle ?>">
                            <div class="category-card-overlay">
                                <h3><?= htmlspecialchars($category) ?></h3>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- View: Produtos -->
        <div id="view-products" class="hidden">
            <button class="back-btn" onclick="showCategories()">
                <i class="material-icons">arrow_back</i> Voltar para Categorias
            </button>

            <?php if (empty($groupedProducts)): ?>
                <div style="text-align:center; padding: 3rem; background: var(--white); border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                    <h3 style="color: var(--text-dark); margin-bottom:1rem;">Nenhum produto cadastrado</h3>
                    <p>Em breve teremos nosso cardápio completo!</p>
                </div>
            <?php else: ?>
                <?php foreach ($groupedProducts as $category => $items): ?>
                    <?php if (!empty($items)): ?>
                    <div class="category-section hidden" id="cat-<?= md5($category) ?>">
                        <h3 class="category-title"><?= htmlspecialchars($category) ?></h3>
                        <div class="products-grid">
                            <?php foreach ($items as $item): ?>
                                <div class="product-card" data-name="<?= htmlspecialchars(strtolower($item['name'])) ?>">
                                    <?php if ($item['image'] && file_exists(__DIR__ . '/uploads/' . $item['image'])): ?>
                                        <img src="uploads/<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="product-img">
                                    <?php else: ?>
                                        <div class="product-img" style="display:flex; align-items:center; justify-content:center; color:#999; font-style:italic;">Sem Img</div>
                                    <?php endif; ?>
                                    
                                    <div class="product-details">
                                        <div class="product-name"><?= htmlspecialchars($item['name']) ?></div>
                                        <div class="product-desc"><?= htmlspecialchars($item['description']) ?></div>
                                        
                                        <div class="product-actions" style="margin-top:auto; display:flex; align-items:center; gap:10px;">
                                            <div class="qty-selector" style="display:flex; align-items:center; background:#f0f0f0; border-radius:20px; padding:2px 8px;">
                                                <button type="button" class="qty-btn minus" style="background:none; border:none; color:var(--magenta); font-weight:bold; cursor:pointer; padding:5px 10px;">-</button>
                                                <span class="qty-val" style="min-width:25px; text-align:center; font-weight:600;">1</span>
                                                <button type="button" class="qty-btn plus" style="background:none; border:none; color:var(--magenta); font-weight:bold; cursor:pointer; padding:5px 10px;">+</button>
                                            </div>
                                            <button class="buy-btn" onclick="const q = this.parentElement.querySelector('.qty-val').innerText; addToCart('<?= addslashes($item['name']) ?>', <?= $item['price'] ?>, parseInt(q))" style="flex:1;">
                                                R$ <?= number_format($item['price'], 2, ',', '.') ?>
                                                <i class="material-icons" style="font-size: 18px;">shopping_cart</i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if (!empty($categories) && empty($products)): ?>
            <div style="text-align:center; padding: 3rem; background: var(--white); border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                <h3 style="color: var(--text-dark); margin-bottom:1rem;">Nenhum produto em destaque</h3>
                <p>Navegue pelas categorias acima para ver nossas delícias!</p>
            </div>
        <?php endif; ?>

        <!-- Seções Inferiores Removidas a pedido do usuário -->
    </main>
</div>

<footer class="site-footer">
    <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($siteName) ?>. Todos os direitos reservados.</p>
</footer>

<div class="fab-cart">
    <i class="material-icons">shopping_cart</i>
    <span class="fab-badge">0</span>
</div>

<!-- Modal do Carrinho -->
<div id="cart-modal" class="modal" style="display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5);">
    <div class="modal-content" style="background:#fff; margin:5% auto; padding:20px; width:90%; max-width:500px; border-radius:12px; position:relative; box-shadow: 0 5px 15px rgba(0,0,0,0.3); max-height: 90vh; overflow-y: auto;">
        <span class="close-modal" style="position:absolute; right:20px; top:15px; font-size:28px; cursor:pointer; color:#666;">&times;</span>
        <h2 style="margin-top:0; color:var(--magenta, #AA0E57);"><i class="material-icons" style="vertical-align:bottom;">shopping_cart</i> Seu Carrinho</h2>
        <div id="cart-step-1">
            <div id="cart-items" style="margin:10px 0; max-height:250px; overflow-y:auto; padding-right:10px;">
                <p>Seu carrinho está vazio.</p>
            </div>
            <div style="text-align:right; font-size:1.3rem; margin-bottom:20px; border-top: 1px solid #eee; padding-top:10px;">
                <strong>Total: R$ <span id="cart-total">0,00</span></strong>
            </div>
            
            <div style="display:flex; flex-direction:column; gap:10px;">
                <button onclick="document.getElementById('cart-modal').style.display='none'" style="width:100%; padding:12px; background:#f0f0f0; color:#333; border:none; border-radius:8px; font-weight:600; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px;">
                    <i class="material-icons">shopping_bag</i> Continuar Comprando
                </button>
                <button onclick="goToStep2()" id="btn-go-to-step-2" style="width:100%; padding:15px; background:var(--magenta, #AA0E57); color:#fff; border:none; border-radius:8px; font-size:1.1rem; cursor:pointer; display:flex; justify-content:center; align-items:center; gap:10px; font-weight:bold; transition: background 0.3s;">
                    Finalizar Compra <i class="material-icons">chevron_right</i>
                </button>
            </div>
        </div>

        <div id="cart-step-2" style="display:none;">
            <button onclick="goToStep1()" style="background:none; border:none; color:var(--magenta); display:flex; align-items:center; gap:5px; cursor:pointer; margin-bottom:15px; font-weight:600; padding:0;">
                <i class="material-icons">chevron_left</i> Voltar para o resumo
            </button>

            <div style="background:#fdfdfd; padding:15px; border-radius:8px; margin-bottom:20px; border:1px solid #eee;">
                <div style="margin-bottom:10px;">
                    <label style="font-weight:bold; display:block; margin-bottom:5px; color:#333;">Seu Nome:</label>
                    <input type="text" id="cart-cliente-nome" placeholder="Como podemos te chamar?" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:1rem; box-sizing:border-box;">
                </div>
                <div style="margin-bottom:10px;">
                    <label style="font-weight:bold; display:block; margin-bottom:5px; color:#333;">Seu WhatsApp:</label>
                    <input type="tel" id="cart-cliente-zap" placeholder="(11) 99999-9999" maxlength="15" oninput="maskCartPhone(this)" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:1rem; box-sizing:border-box;">
                </div>
            </div>

            <div style="background:#f9f9f9; padding:15px; border-radius:8px; margin-bottom:20px;">
                <div style="margin-bottom:15px;">
                    <label style="font-weight:bold; display:block; margin-bottom:5px; color:#333;">Forma de Entrega:</label>
                    <select id="cart-delivery-type" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:1rem;">
                        <option value="entrega">Entrega no Endereço</option>
                        <option value="retirada">Retirada no Local</option>
                    </select>
                </div>
                <div id="cart-area-container" style="display:none;">
                    <select id="cart-delivery-area">
                        <option value="" data-price="0">Nenhum</option>
                        <?php foreach ($deliveryAreas as $area): ?>
                            <option value="<?= htmlspecialchars($area['neighborhood'] ?: 'Centro') ?>" data-price="<?= $area['delivery_price'] ?>">
                                <?= htmlspecialchars($area['neighborhood']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div id="cart-fee-display-container" style="display:none; margin-bottom:15px; padding:15px; background:#fffbe6; border:1px solid #ffe58f; border-radius:8px; font-size:1rem; color:#856404; display: flex; align-items: center; gap: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                    <div style="background:#faad14; color:#fff; width:36px; height:36px; border-radius:50%; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                        <i class="material-icons">local_shipping</i>
                    </div>
                    <div style="flex:1;">
                        <span id="cart-delivery-fee-display" style="font-weight:600;">Calculando taxa...</span>
                    </div>
                </div>
                <div id="cart-address-container" style="display:block; margin-bottom:15px;">
                    <div style="display: flex; gap: 10px; margin-bottom: 10px;">
                        <div style="flex: 1;">
                            <label style="display:block; margin-bottom:5px; font-size:0.85rem; color:#555;">CEP:</label>
                            <input type="text" id="cart-cep" maxlength="9" placeholder="00000-000" onkeyup="if(this.value.length==8 || this.value.length==9) buscaCep()" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:1rem; box-sizing: border-box;">
                        </div>
                        <div style="flex: 2;">
                            <label style="display:block; margin-bottom:5px; font-size:0.85rem; color:#555;">Bairro:</label>
                            <input type="text" id="cart-bairro" placeholder="Bairro" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:1rem; box-sizing: border-box;">
                        </div>
                    </div>
                    <div style="margin-bottom: 10px;">
                        <label style="display:block; margin-bottom:5px; font-size:0.85rem; color:#555;">Rua:</label>
                        <input type="text" id="cart-rua" placeholder="Nome da rua" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:1rem; box-sizing: border-box;">
                    </div>
                    <div style="display: flex; gap: 10px; margin-bottom: 10px;">
                        <div style="flex: 1;">
                            <label style="display:block; margin-bottom:5px; font-size:0.85rem; color:#555;">Número:</label>
                            <input type="text" id="cart-numero" placeholder="Nº" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:1rem; box-sizing: border-box;">
                        </div>
                        <div style="flex: 2;">
                            <label style="display:block; margin-bottom:5px; font-size:0.85rem; color:#555;">Complemento:</label>
                            <input type="text" id="cart-complemento" placeholder="Apt, bloco..." style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:1rem; box-sizing: border-box;">
                        </div>
                    </div>
                </div>
                
                <div id="cart-pickup-info" style="display:none; margin-bottom:15px; padding:12px; background:#e8f4fd; border-left:4px solid #3498db; border-radius:4px;">
                    <label style="display:block; margin-bottom:5px; font-weight:bold; color:#0e5a8f;"><i class="material-icons" style="vertical-align:bottom; font-size:18px;">store</i> Retirada no Local:</label>
                    <div style="font-size:0.95rem; color:#333; margin-bottom:8px;">
                        <?= nl2br(htmlspecialchars($s['ponto_retirada_endereco'] ?? 'Endereço não informado.')) ?>
                    </div>
                    <?php if (!empty($s['ponto_retirada_maps'])): ?>
                    <a href="<?= htmlspecialchars($s['ponto_retirada_maps']) ?>" target="_blank" style="display:inline-flex; align-items:center; gap:5px; color:#3498db; text-decoration:none; font-weight:bold; font-size:0.9rem;">
                        <i class="material-icons" style="font-size:18px;">map</i> Abrir no Google Maps
                    </a>
                    <?php endif; ?>
                </div>

                <div style="margin-bottom:15px;">
                    <label style="font-weight:bold; display:block; margin-bottom:5px; color:#333;">Observações do Pedido:</label>
                    <textarea id="cart-obs" placeholder="Ex: Retirar cebola, adicionar canela, etc..." style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:1rem; box-sizing:border-box; resize:vertical; min-height:60px;"></textarea>
                </div>

                <div id="cart-change-container" style="display:none; margin-bottom:10px;">
                    <label style="display:block; margin-bottom:5px; font-size:0.9rem; color:#555;">Precisa de troco?</label>
                    <input type="text" id="cart-change-amount" oninput="formatCurrency(this)" placeholder="R$ 0,00" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:1rem; box-sizing: border-box;">
                </div>

                <!-- INFO PIX MANUAL (v1.0) -->
                <div id="cart-pix-info" style="display:none; margin-top:15px; padding:15px; background:#f2fcfa; border:1px solid #d1f4ec; border-radius:8px; text-align:center;">
                    <p style="margin-bottom:10px; font-weight:bold; color:#0d8f72;">Pagamento via PIX</p>
                    <img id="pix-qr-code" src="" alt="QR Code PIX" style="max-width:200px; border-radius:8px; margin-bottom:10px; border:2px solid #fff; box-shadow:0 2px 5px rgba(0,0,0,0.1); display:none;">
                    <p style="font-size:0.9rem; color:#555; margin-bottom:5px;">PIX Copia e Cola:</p>
                    <div style="background:#fff; padding:8px 15px; border-radius:4px; border:1px dashed #ccc; display:flex; align-items:center; justify-content:center; gap: 10px; margin-bottom:10px; flex-wrap:wrap;">
                        <span id="pix-key-text" style="font-size:0.75rem; font-family:monospace; line-height:1.2; word-break:break-all; text-align:left; color:#333; max-width:100%; max-height:60px; overflow-y:auto; display:inline-block;">Gerando...</span>
                        <button type="button" onclick="copyPix()" style="background:#0d8f72; color:#fff; border:none; padding:6px 12px; border-radius:4px; cursor:pointer; font-size:0.8rem; display:flex; align-items:center; gap:5px; transition: background 0.2s; white-space:nowrap;">
                            <i class="material-icons" style="font-size:16px;">content_copy</i> Copiar Código
                        </button>
                    </div>
                </div>

                <div style="margin-bottom:10px;">
                    <label style="font-weight:bold; display:block; margin-bottom:5px; color:#333;">Forma de Pagamento:</label>
                    <select id="cart-payment-type" style="width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; font-size:1rem;">
                        <option value="" disabled selected>Selecionar meio de pagamento</option>
                        <?php if (($s['pix_system_version'] ?? '1') == '1'): ?>
                            <option value="pix">PIX</option>
                        <?php else: ?>
                            <option value="pix_auto">PIX</option>
                        <?php endif; ?>
                        <option value="cartao">Cartão (Crédito/Débito)</option>
                        <option value="dinheiro">Dinheiro</option>
                    </select>
                </div>

            </div>

            <button id="checkout-btn" style="width:100%; padding:15px; background:var(--magenta, #AA0E57); color:#fff; border:none; border-radius:8px; font-size:1.1rem; cursor:pointer; display:flex; justify-content:center; align-items:center; gap:10px; font-weight:bold; transition: background 0.3s;">
                <i class="material-icons">shopping_bag</i> Finalizar Pedido
            </button>
        </div>
    </div>
</div>

<script>
// Pix Payload Generator (v1.0)
window.copyPix = function() {
    const text = document.getElementById('pix-key-text').innerText;
    navigator.clipboard.writeText(text).then(() => {
        alert("✅ Código PIX Copia e Cola copiado com sucesso!");
    }).catch(err => {
        alert("❌ Erro ao copiar. Selecione o texto manualmente.");
    });
}

class PixPayload {
    constructor(chave, nome, cidade) {
        this.chave = chave;
        this.nome = nome.substring(0, 25).toUpperCase().normalize('NFD').replace(/[\u0300-\u036f]/g, "");
        this.cidade = cidade.substring(0, 15).toUpperCase().normalize('NFD').replace(/[\u0300-\u036f]/g, "");
        this.txid = '***';
        this.valor = null;
    }
    setValor(valor) {
        if(valor > 0) this.valor = valor.toFixed(2);
    }
    _add(id, value) {
        const length = String(value.length).padStart(2, '0');
        return `${id}${length}${value}`;
    }
    getPayload() {
        let payload = '';
        payload += this._add('00', '01');
        const merchInfo = this._add('00', 'br.gov.bcb.pix') + this._add('01', this.chave);
        payload += this._add('26', merchInfo);
        payload += this._add('52', '0000');
        payload += this._add('53', '986');
        if (this.valor) payload += this._add('54', this.valor);
        payload += this._add('58', 'BR');
        payload += this._add('59', this.nome);
        payload += this._add('60', this.cidade);
        const txidTpl = this._add('05', this.txid);
        payload += this._add('62', txidTpl);
        payload += '6304';
        return payload + this._getCRC16(payload);
    }
    _getCRC16(payload) {
        let result = 0xFFFF;
        const polynomial = 0x1021;
        for (let i = 0; i < payload.length; i++) {
            result ^= (payload.charCodeAt(i) << 8);
            for (let bitwise = 0; bitwise < 8; bitwise++) {
                if ((result <<= 1) & 0x10000) result ^= polynomial;
                result &= 0xFFFF;
            }
        }
        return result.toString(16).toUpperCase().padStart(4, '0');
    }
}


// Navegação de Categorias
function showCategory(catId) {
    document.getElementById('view-categories').classList.add('hidden');
    document.getElementById('view-products').classList.remove('hidden');
    
    // Esconder todas as seções e mostrar apenas a selecionada
    document.querySelectorAll('.category-section').forEach(sec => sec.classList.add('hidden'));
    const target = document.getElementById('cat-' + catId);
    if(target) target.classList.remove('hidden');
    
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function showCategories() {
    document.getElementById('view-categories').classList.remove('hidden');
    document.getElementById('view-products').classList.add('hidden');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// Removido o seletor fixo, use delegação abaixo
function filterProducts() {
    const query = document.getElementById('searchInput').value.toLowerCase();
    
    if (query.trim() !== '') {
        // Se estiver pesquisando, mostra todos os produtos que batem e oculta as categorias
        document.getElementById('view-categories').classList.add('hidden');
        document.getElementById('view-products').classList.remove('hidden');
        document.querySelectorAll('.category-section').forEach(sec => sec.classList.remove('hidden'));
        
        document.querySelectorAll('.product-card').forEach(card => {
            const name = card.getAttribute('data-name');
            if (name.includes(query)) {
                card.style.display = 'flex';
                card.closest('.category-section').style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
        
        // Esconder seções vazias na pesquisa
        document.querySelectorAll('.category-section').forEach(sec => {
            const visibleCards = sec.querySelectorAll('.product-card[style="display: flex;"]');
            sec.style.display = visibleCards.length > 0 ? 'block' : 'none';
        });

    } else {
        // Se limpar o campo, volta para a vista de categorias
        showCategories();
        // Resetar displays
        document.querySelectorAll('.product-card').forEach(card => card.style.display = 'flex');
        document.querySelectorAll('.category-section').forEach(sec => sec.style.display = 'block');
    }
}

// Lógica do Carrinho - Global
let cart = [];
let currentDeliveryFee = 0;
const deliveryFeeType = "<?= $s['delivery_fee_type'] ?? 'neighborhood' ?>";
const deliveryFeeFixed = <?= floatval($s['delivery_fee_fixed'] ?? 0) ?>;
let cartModal; // Será definido no init

function updateCartUI() {
    const badges = document.querySelectorAll('.cart-badge, .fab-badge');
    const cartItemsContainer = document.getElementById('cart-items');
    const cartTotalSpan = document.getElementById('cart-total');
    if (!cartItemsContainer || !cartTotalSpan) return;
    
    let totalItems = 0;
    let totalPrice = 0;
    
    cartItemsContainer.innerHTML = '';
    
    cart.forEach((item, index) => {
        totalItems += item.qty;
        totalPrice += item.price * item.qty;
        
        cartItemsContainer.innerHTML += `
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; border-bottom:1px solid #eee; padding-bottom:10px;">
                <div style="flex: 1;">
                    <strong style="color:var(--text-dark, #333); font-size:1.1rem;">${item.name}</strong><br>
                    <small style="color:#666;">R$ ${item.price.toFixed(2).replace('.', ',')} / unid.</small>
                    <div style="display:flex; align-items:center; gap:12px; margin-top: 8px;">
                        <button onclick="changeQty(${index}, -1)" style="width:28px; height:28px; border-radius:50%; border:none; background:#eee; cursor:pointer; color:#333; display:flex; align-items:center; justify-content:center; font-weight:bold;">-</button>
                        <span style="font-weight:600; font-size:1.1rem; width:20px; text-align:center;">${item.qty}</span>
                        <button onclick="changeQty(${index}, 1)" style="width:28px; height:28px; border-radius:50%; border:none; background:var(--green, #4CAF50); cursor:pointer; color:white; display:flex; align-items:center; justify-content:center; font-weight:bold;">+</button>
                    </div>
                </div>
                <div style="display:flex; flex-direction:column; align-items:flex-end;">
                    <strong style="font-size:1.1rem; color:var(--magenta, #AA0E57); margin-bottom:10px;">R$ ${(item.price * item.qty).toFixed(2).replace('.', ',')}</strong>
                    <button onclick="removeFromCart(${index})" style="background:transparent; color:#e74c3c; border:none; padding:4px; cursor:pointer; display:flex; align-items:center;" title="Remover tudo">
                        <i class="material-icons" style="font-size:20px;">delete_outline</i>
                    </button>
                </div>
            </div>
        `;
    });
    
    if (cart.length === 0) {
        cartItemsContainer.innerHTML = '<p style="text-align:center; color:#999; margin:30px 0;">Seu carrinho está vazio.</p>';
    }
    
    badges.forEach(b => {
        b.innerText = totalItems;
        b.style.display = totalItems > 0 ? 'flex' : 'none';
    });
    
    const delTypeEl = document.getElementById('cart-delivery-type');
    if (delTypeEl && delTypeEl.value === 'entrega') {
        totalPrice += currentDeliveryFee;
    }
    
    cartTotalSpan.innerText = totalPrice.toFixed(2).replace('.', ',');

    const btnGoToStep2 = document.getElementById('btn-go-to-step-2');
    if (btnGoToStep2) {
        btnGoToStep2.style.display = cart.length > 0 ? 'flex' : 'none';
    }

    // Se o valor total mudou e o Pix estava selecionado, limpa para evitar erro de valor
    const oldPayment = document.getElementById('cart-payment-type').value;
    if (oldPayment === 'pix_auto') {
        document.getElementById('cart-payment-type').value = '';
        const pixInfo = document.getElementById('cart-pix-info');
        if (pixInfo) {
            pixInfo.style.display = 'none';
            pixInfo.innerHTML = '';
        }
        window.currentOrderId = null;
        if (window.pixCheckInterval) clearInterval(window.pixCheckInterval);
    }

    // Regerador de PIX Manual (v1.0)
    const pixSystemVersion = "<?= $s['pix_system_version'] ?? '1' ?>";
    if (pixSystemVersion === '1') {
        const pixKey = "<?= $s['pix_key'] ?? '' ?>";
        const pixNome = "<?= $s['pix_nome'] ?? 'LAURA FORSTES' ?>";
        const pixCidade = "<?= $s['pix_cidade'] ?? 'BRASIL' ?>";
        
        if (pixKey) {
            const pix = new PixPayload(pixKey, pixNome, pixCidade);
            pix.setValor(totalPrice);
            const pixCopiaCola = pix.getPayload();
            const pixTextEl = document.getElementById('pix-key-text');
            if (pixTextEl) pixTextEl.innerText = pixCopiaCola;
            
            const qrCodeImg = document.getElementById('pix-qr-code');
            if (qrCodeImg) {
                qrCodeImg.src = `https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=${encodeURIComponent(pixCopiaCola)}`;
                qrCodeImg.style.display = 'inline-block';
            }
        }
    }
}

window.addToCart = function(name, price, qty = 1) {
    console.log('Adding to cart:', name, price, qty);
    const existingRow = cart.find(item => item.name === name);
    if (existingRow) {
        existingRow.qty += qty;
    } else {
        cart.push({ name, price, qty: qty });
    }
    updateCartUI();
    openCart();
};

window.removeFromCart = function(index) {
    cart.splice(index, 1);
    updateCartUI();
};

window.changeQty = function(index, delta) {
    if (cart[index]) {
        cart[index].qty += delta;
        if (cart[index].qty <= 0) {
            cart.splice(index, 1);
        }
        updateCartUI();
    }
};

window.formatCurrency = function(i) {
    let v = i.value.replace(/\D/g,'');
    v = (v/100).toFixed(2) + '';
    v = v.replace(".", ",");
    v = v.replace(/(\d)(\d{3})(\d{3}),/g, "$1.$2.$3,");
    v = v.replace(/(\d)(\d{3}),/g, "$1.$2,");
    i.value = "R$ " + v;
};

window.goToStep1 = function() {
    document.getElementById('cart-step-1').style.display = 'block';
    document.getElementById('cart-step-2').style.display = 'none';
};

window.goToStep2 = function() {
    if (cart.length === 0) {
        alert('Adicione itens ao carrinho primeiro!');
        return;
    }
    document.getElementById('cart-step-1').style.display = 'none';
    document.getElementById('cart-step-2').style.display = 'block';
    // Scroll modal to top
    document.querySelector('.modal-content').scrollTop = 0;
};

function openCart() {
    const modal = document.getElementById('cart-modal');
    if (modal) {
        modal.style.display = 'block';
        goToStep1();
    }
}

// Delegar cliques para botões de quantidade e compra (Global)
document.addEventListener('click', function(e) {
    // Botões de mais/menos
    const qtyBtn = e.target.closest('.qty-btn');
    if (qtyBtn) {
        const qtySpan = qtyBtn.parentElement.querySelector('.qty-val');
        if (qtySpan) {
            let currentQty = parseInt(qtySpan.innerText);
            if (qtyBtn.classList.contains('plus')) currentQty++;
            else if (qtyBtn.classList.contains('minus') && currentQty > 1) currentQty--;
            qtySpan.innerText = currentQty;
        }
        return;
    }
    
    // Ícones de carrinho (Top e Flutuante)
    if (e.target.closest('.cart-icon') || e.target.closest('.fab-cart')) {
        e.preventDefault();
        openCart();
    }
});

document.addEventListener('DOMContentLoaded', function() {
    cartModal = document.getElementById('cart-modal');
    const closeBtn = document.querySelector('.close-modal');

document.getElementById('cart-delivery-area').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    currentDeliveryFee = parseFloat(selectedOption.getAttribute('data-price')) || 0;
    updateCartUI();
});

// Removido o conteúdo daqui, pois foi para o global acima

// Removido daqui (movido para global)

// Handlers foram movidos para o nível global acima

closeBtn.addEventListener('click', () => {
    cartModal.style.display = 'none';
});
cartModal.addEventListener('click', (e) => {
    if (e.target === cartModal) {
        cartModal.style.display = 'none';
    }
});

// Interações dos camposExtras do Modal
document.getElementById('cart-delivery-type').addEventListener('change', function() {
    if (this.value === 'entrega') {
        document.getElementById('cart-address-container').style.display = 'block';
        document.getElementById('cart-pickup-info').style.display = 'none';
        document.getElementById('cart-fee-display-container').style.display = 'block';
    } else {
        document.getElementById('cart-address-container').style.display = 'none';
        document.getElementById('cart-fee-display-container').style.display = 'none';
        // Limpar campos de endereço se for retirada
        document.getElementById('cart-cep').value = '';
        document.getElementById('cart-rua').value = '';
        document.getElementById('cart-numero').value = '';
        document.getElementById('cart-bairro').value = '';
        document.getElementById('cart-complemento').value = '';
        document.getElementById('cart-pickup-info').style.display = 'block';
        
        // Zera a taxa
        currentDeliveryFee = 0;
    }
    updateCartUI(); // recarrega o total (com ou sem taxa)
});

window.buscaCep = async function() {
    let cep = document.getElementById('cart-cep').value.replace(/\D/g, '');
    if (cep.length !== 8) return;

    const feeSpan = document.getElementById('cart-delivery-fee-display');
    const displayContainer = document.getElementById('cart-fee-display-container');
    
    if (feeSpan) feeSpan.innerHTML = "Buscando CEP...";
    if (displayContainer) displayContainer.style.display = 'flex';

    if (deliveryFeeType === 'fixed') {
        currentDeliveryFee = deliveryFeeFixed;
        updateCartUI();
    }

    try {
        const response = await fetch(`https://viacep.com.br/ws/${cep}/json/`);
        const data = await response.json();

        if (data.erro) {
            alert('CEP não encontrado.');
            document.getElementById('cart-delivery-fee-display').innerHTML = "CEP inválido.";
            return;
        }

        document.getElementById('cart-rua').value = data.logradouro;
        document.getElementById('cart-bairro').value = data.bairro;

        if (deliveryFeeType === 'fixed') {
            if (feeSpan) feeSpan.innerHTML = `Taxa de entrega única: <strong>R$ ${currentDeliveryFee.toFixed(2).replace('.', ',')}</strong>`;
            return; 
        }

        // Tentar selecionar o bairro automaticamente no dropdown de taxas
        const areaSelect = document.getElementById('cart-delivery-area');
        const bairroBuscado = data.bairro.toLowerCase(); // Tratamento para acentos
        const bairroLimpo = bairroBuscado.normalize('NFD').replace(/[\u0300-\u036f]/g, "");
        let encontrado = false;

        for (let i = 0; i < areaSelect.options.length; i++) {
            const optionValue = areaSelect.options[i].value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, "");
            
            if (optionValue === bairroLimpo || optionValue.includes(bairroLimpo) || bairroLimpo.includes(optionValue)) {
                areaSelect.selectedIndex = i;
                encontrado = true;
                break;
            }
        }

        displayContainer.style.display = 'flex';

        if (encontrado) {
            // Disparar evento de mudança para atualizar a taxa
            areaSelect.dispatchEvent(new Event('change'));
            document.getElementById('cart-delivery-fee-display').innerHTML = `Taxa para o bairro <strong>${data.bairro}</strong>: R$ ${currentDeliveryFee.toFixed(2).replace('.', ',')}`;
        } else {
            currentDeliveryFee = 0;
            areaSelect.selectedIndex = 0;
            areaSelect.dispatchEvent(new Event('change'));
            document.getElementById('cart-delivery-fee-display').innerHTML = `<span style="color:#d9534f;">Bairro <strong>${data.bairro}</strong> não possui taxa fixa. Entrega a combinar.</span>`;
        }

    } catch (error) {
        console.error('Erro ao buscar CEP:', error);
        document.getElementById('cart-delivery-fee-display').innerHTML = "Erro ao calcular taxa.";
    }
};


document.getElementById('cart-payment-type').addEventListener('change', function() {
    const pixInfo = document.getElementById('cart-pix-info');
    const changeContainer = document.getElementById('cart-change-container');
    
    // Esconder tudo primeiro
    pixInfo.style.display = 'none';
    changeContainer.style.display = 'none';
    document.getElementById('cart-change-amount').value = '';

    if (this.value === 'dinheiro') {
        changeContainer.style.display = 'block';
    } else if (this.value === 'pix') {
        // Versão Manual (v1.0)
        pixInfo.style.display = 'block';
    } else if (this.value === 'pix_auto') {
        // Versão Automática (v2.0) - GERAÇÃO INSTANTÂNEA
        pixInfo.innerHTML = `
            <div id="pix-loading" style="text-align: center; padding: 20px;">
                <div class="spinner" style="margin: 0 auto 10px;"></div>
                <p style="font-size: 0.85rem; color: #666;">Gerando QR Code PIX com o Mercado Pago...</p>
            </div>
            <div id="pix-auto-content" style="display:none; text-align: center; padding: 15px; background: #f8f9fa; border-radius: 12px; border: 1px solid #eee;">
                <img id="cart-pix-qrcode" src="" style="width: 200px; height: 200px; margin-bottom: 10px; border-radius: 8px;">
                <p style="font-size: 0.8rem; color: #777; margin-bottom: 10px;">Aproxime a câmera do seu celular para pagar</p>
                <div style="background: #fff; padding: 10px; border-radius: 8px; border: 1px dashed #ccc; margin-bottom: 10px;">
                    <code id="cart-pix-copy-text" style="display: block; font-size: 0.75rem; word-break: break-all; color: #333; max-height: 50px; overflow-y: auto;"></code>
                </div>
                <button onclick="copyCartPix()" style="width: 100%; padding: 10px; background: #009ee3; color: white; border: none; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; font-weight: 600;">
                    <i class="material-icons" style="font-size: 18px;">content_copy</i> Copiar Código PIX
                </button>
            </div>
        `;
        pixInfo.style.display = 'block';

        // Disparar geração
        generateInstantPix();
    }
});

// Função para copiar Pix do Carrinho
window.copyCartPix = function() {
    const text = document.getElementById('cart-pix-copy-text').innerText;
    navigator.clipboard.writeText(text).then(() => {
        alert('✅ Código PIX copiado com sucesso!');
    });
};

// Função para gerar o Pix assim que clica na opção
async function generateInstantPix() {
    const clientName = document.getElementById('cart-cliente-nome').value.trim() || 'Cliente';
    const clientPhone = document.getElementById('cart-cliente-zap').value.trim() || 'N/A';
    const totalGeral = parseFloat(document.getElementById('cart-total').innerText.replace(',', '.'));
    
    try {
        // 1. Criar pedido temporário/rascunho para ter um ID
        const orderData = new FormData();
        orderData.append('cliente_nome', clientName);
        orderData.append('cliente_telefone', clientPhone);
        orderData.append('itens', JSON.stringify(cart));
        orderData.append('total', totalGeral);
        orderData.append('pagamento', 'pix_auto');
        orderData.append('status', 'pendente');

        const orderRes = await fetch('save_order.php', { method: 'POST', body: orderData }).then(r => r.json());
        
        if (!orderRes.success) throw new Error('Erro ao registrar rascunho do pedido.');

        const orderId = orderRes.order_id;
        window.currentOrderId = orderId; // Salvar globalmente para o botão finalizar

        // 2. Gerar Pix no Mercado Pago
        const mpData = new FormData();
        mpData.append('order_id', orderId);
        mpData.append('total', totalGeral);
        mpData.append('first_name', clientName);
        mpData.append('email', 'cliente@confeitaria.com');

        const pixRes = await fetch('mercadopago_pix_handler.php?action=create', { method: 'POST', body: mpData }).then(r => r.json());

        if (pixRes.success) {
            document.getElementById('cart-pix-qrcode').src = `data:image/png;base64,${pixRes.qr_code_base64}`;
            document.getElementById('cart-pix-copy-text').innerText = pixRes.qr_code;
            document.getElementById('pix-loading').style.display = 'none';
            document.getElementById('pix-auto-content').style.display = 'block';

            // Iniciar Polling de verificação
            startPixPolling(orderId);
        } else {
            document.getElementById('pix-loading').innerHTML = `<p style="color: red; padding: 10px;">❌ Erro ao gerar Pix: ${pixRes.error}</p>`;
        }
    } catch (error) {
        console.error('Erro na geração instantânea:', error);
        document.getElementById('pix-loading').innerHTML = `<p style="color: red; padding: 10px;">❌ Erro na conexão: ${error.message}. <br><small>Tente selecionar novamente ou clique em Finalizar.</small></p>`;
    }
}

function startPixPolling(orderId) {
    if (window.pixCheckInterval) clearInterval(window.pixCheckInterval);
    
    window.pixCheckInterval = setInterval(async () => {
        try {
            const res = await fetch(`mercadopago_pix_handler.php?action=check&order_id=${orderId}`).then(r => r.json());
            if (res.status === 'approved') {
                clearInterval(window.pixCheckInterval);
                document.getElementById('pix-auto-content').innerHTML = `
                    <div style="background: #e8f5e9; color: #2e7d32; padding: 20px; border-radius: 12px; border: 1px solid #c8e6c9;">
                        <i class="material-icons" style="font-size: 48px; margin-bottom: 10px;">check_circle</i>
                        <h3 style="margin-bottom: 5px;">Pagamento Confirmado!</h3>
                        <p style="font-size: 0.9rem;">Já recebemos seu pagamento. Clique em <strong>Finalizar Pedido</strong> abaixo para enviar os detalhes pelo WhatsApp.</p>
                    </div>
                `;
                window.pixPaid = true;
            }
        } catch (e) {
            console.error('Erro no polling:', e);
        }
    }, 5000);
}

// Envio para WhatsApp
document.getElementById('checkout-btn').addEventListener('click', () => {
    if (cart.length === 0) {
        alert('Adicione itens ao carrinho primeiro!');
        return;
    }
    
    let message = '*NOVO PEDIDO*\n\n';
    cart.forEach(item => {
        message += `*${item.qty}x* ${item.name} (R$ ${(item.price * item.qty).toFixed(2).replace('.', ',')})\n`;
    });

    const totalGeral = cart.reduce((acc, it) => acc + (it.price * it.qty), 0) + currentDeliveryFee;
    const pagamento = document.getElementById('cart-payment-type').value;

    if (!pagamento) {
        alert('Por favor, selecione uma forma de pagamento.');
        return;
    }



    // Fluxo normal para outras formas de pagamento
    let formData = new FormData();
    formData.append('cliente_nome', document.getElementById('cart-cliente-nome').value);
    formData.append('cliente_telefone', document.getElementById('cart-cliente-zap').value);
    // ... resta das pendências de envio manual ...
    
    const totalPrice = document.getElementById('cart-total').innerText;
    message += `\n*Valor dos Produtos:* R$ ${totalPrice}\n`;
    
    const deliveryType = document.getElementById('cart-delivery-type').value;
    if (deliveryType === 'entrega') {
        const areaSelect = document.getElementById('cart-delivery-area');
        const areaName = areaSelect.value;
        const areaPrice = parseFloat(areaSelect.options[areaSelect.selectedIndex]?.getAttribute('data-price')) || 0;
        
        if (!areaName && currentDeliveryFee === 0) {
            // Permite continuar mesmo se não encontrou o bairro, pois diz "Entrega a combinar"
        }

        const cep = document.getElementById('cart-cep').value.trim();
        const rua = document.getElementById('cart-rua').value.trim();
        const num = document.getElementById('cart-numero').value.trim();
        const bairro = document.getElementById('cart-bairro').value.trim();
        const comp = document.getElementById('cart-complemento').value.trim();

        if (!cep || !rua || !num || !bairro) {
            alert('Por favor, preencha o endereço completo (CEP, Rua, Número e Bairro).');
            return;
        }

        message += `\n*Entrega:* 📦 Entrega`;
        message += `\n*Taxa de Entrega: 🚚 R$ ${currentDeliveryFee > 0 ? currentDeliveryFee.toFixed(2).replace('.', ',') : 'A Combinar'}*`;
        message += `\n*Endereço:* ${rua}, ${num}`;
        if (comp) message += ` - ${comp}`;
        message += `\n*Bairro:* ${bairro}`;
        message += `\n*CEP:* ${cep}\n`;
    } else {
        message += `\n*Entrega:* 🏠 Retirada`;
        const pickupAddr = <?= json_encode($s['ponto_retirada_endereco'] ?? '') ?>;
        const pickupMaps = <?= json_encode($s['ponto_retirada_maps'] ?? '') ?>;
        if (pickupAddr) {
            message += `\n*Onde Retirar:* ${pickupAddr}`;
        }
        if (pickupMaps) {
            message += `\n*Google Maps:* ${pickupMaps}`;
        }
        message += `\n`;
    }

    const paymentType = document.getElementById('cart-payment-type').value;

    if (!paymentType) {
        alert('Por favor, selecione uma forma de pagamento antes de finalizar o pedido.');
        return;
    }

    let paymentStr = (paymentType === 'pix' || paymentType === 'pix_auto') ? '💠 PIX' : (paymentType === 'cartao' ? '💳 Cartão' : '💵 Dinheiro');
    
    // Observações
    const obs = document.getElementById('cart-obs').value.trim();
    if (obs) {
        message += `\n*Observações:* ⚠️ ${obs}\n`;
    }

    message += `\n*Pagamento:* ${paymentStr}`;

    if (paymentType === 'dinheiro') {
        const change = document.getElementById('cart-change-amount').value.trim();
        if (change) {
            message += `\n*Troco para:* ${change}`;
        } else {
            message += `\n*Troco:* 💵 Não precisa de troco`;
        }
    }
    
    const whatsappNumber = "<?= preg_replace('/[^0-9]/', '', $whatsapp) ?>";
    
    if (!whatsappNumber) {
        alert('O número de WhatsApp não foi configurado pelo administrador.');
        return;
    }
    
    const clientName = document.getElementById('cart-cliente-nome').value.trim();
    const clientPhone = document.getElementById('cart-cliente-zap').value.trim();

    if (!clientName || !clientPhone || clientPhone.length < 14) {
        alert('Por favor, preencha o seu Nome e WhatsApp corretamente antes de enviar o pedido.');
        return;
    }

    message = `*Cliente:* ${clientName}\n*Contato:* ${clientPhone}\n` + message;

    // Montar dados estruturados do pedido para salvar no banco
    const cartItemsStr = cart.map(i => `${i.qty}x ${i.name} (R$ ${(i.price*i.qty).toFixed(2).replace('.',',')})`).join('\n');
    const totalNum = cart.reduce((s,i) => s + i.price*i.qty, 0) + currentDeliveryFee;
    const orderData = new FormData();
    orderData.append('cliente_nome', clientName);
    orderData.append('cliente_telefone', clientPhone);
    orderData.append('itens', JSON.stringify(cart));
    orderData.append('total', totalGeral);
    orderData.append('taxa_entrega', currentDeliveryFee);
    orderData.append('tipo_entrega', deliveryType);
    orderData.append('endereco', `${document.getElementById('cart-rua').value}, ${document.getElementById('cart-numero').value} - ${document.getElementById('cart-bairro').value}`);
    orderData.append('pagamento', paymentType);
    orderData.append('observacoes', obs);
    orderData.append('pedido_completo', message);

    // Disparar notificação automática via API (SuperBotChat)
    const apiData = new FormData();
    apiData.append('nome', clientName);
    apiData.append('telefone', clientPhone);
    apiData.append('pagamento', paymentType);
    apiData.append('pedido_completo', message);


    // SE FOR PIX AUTOMÁTICO (v2.0)
    if (paymentType === 'pix_auto') {
        const orderId = window.currentOrderId;
        if (!orderId) {
            alert('Por favor, aguarde a geração do PIX ou tente selecionar a forma de pagamento novamente.');
            return;
        }

        // Se o Pix já foi pago (detectado pelo polling), apenas confirmamos
        if (window.pixPaid) {
            alert('✅ Seu pagamento já foi confirmado! Enviando pedido via WhatsApp...');
        }

        // Atualizar o rascunho do pedido com os dados finais (endereço, observações, etc.)
        fetch('save_order.php', { method: 'POST', body: orderData });
    }

    // Fluxo normal: Mensagem para o WhatsApp e confirmar no site
    const waUrl = `https://api.whatsapp.com/send?phone=${whatsappNumber}&text=${encodeURIComponent(message)}`;
    
    // Abrir WhatsApp primeiro
    window.open(waUrl, '_blank');

    Promise.allSettled([
        fetch('save_order.php',      { method: 'POST', body: orderData, keepalive: true }),
        fetch('api_notification.php', { method: 'POST', body: apiData,  keepalive: true })
    ]).then(() => {
        alert('✅ Pedido enviado com sucesso! Em breve entraremos em contato com você.');
        localStorage.removeItem('cart');
        location.reload();
    }).catch(err => {
        console.error('Erro ao processar pedido:', err);
        alert('Houve um problema ao processar seu pedido. Por favor, entre em contato conosco.');
    });
});

// Inicialização: ocultar os crachás (badges) se estiver zerado
updateCartUI();

}); // fim DOMContentLoaded
</script>
    <footer style="padding: 20px; text-align: center; color: #777; font-size: 0.8rem; background: #fff; border-top: 1px solid #eee;">
        <p>&copy; <?= date('Y') ?> Laura Forstes Confeitaria. Todos os direitos reservados.</p>
        <p style="margin-top: 5px; color: #aaa;">Versão: <?= SYSTEM_VERSION ?></p>
    </footer>
</body>
</html>

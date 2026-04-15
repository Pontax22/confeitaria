<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
define('SYSTEM_VERSION', '1.2.5');
$db_file = __DIR__ . '/database.sqlite';
try {
    $pdo = new PDO("sqlite:" . $db_file);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Auto-cria as tabelas se elas não existirem
    $pdo->exec("
    CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL,
        password TEXT NOT NULL,
        role TEXT DEFAULT 'operator',
        permissions TEXT
    );
    CREATE TABLE IF NOT EXISTS products (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        description TEXT,
        price REAL NOT NULL,
        image TEXT,
        category TEXT
    );
    CREATE TABLE IF NOT EXISTS site_settings (
        setting_key TEXT PRIMARY KEY,
        setting_value TEXT
    );
    CREATE TABLE IF NOT EXISTS delivery_areas (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        city TEXT NOT NULL,
        neighborhood TEXT,
        delivery_price REAL NOT NULL DEFAULT 0,
        delivery_time TEXT
    );
    CREATE TABLE IF NOT EXISTS categories (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL UNIQUE
    );
    CREATE TABLE IF NOT EXISTS carousel_images (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        image_name TEXT NOT NULL
    );
    CREATE TABLE IF NOT EXISTS orders (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        cliente_nome TEXT NOT NULL,
        cliente_telefone TEXT NOT NULL,
        itens TEXT NOT NULL,
        total REAL NOT NULL DEFAULT 0,
        taxa_entrega REAL NOT NULL DEFAULT 0,
        tipo_entrega TEXT DEFAULT 'entrega',
        endereco TEXT,
        pagamento TEXT,
        observacoes TEXT,
        status TEXT DEFAULT 'novo',
        pedido_completo TEXT,
        payment_id TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
    ");

    // Garantir que a coluna payment_id existe na tabela orders (Migração Automática)
    try {
        $pdo->exec("ALTER TABLE orders ADD COLUMN payment_id TEXT");
    } catch (Exception $e) {}

    // Migrações para a tabela users
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN role TEXT DEFAULT 'operator'");
    } catch (Exception $e) {}

    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN permissions TEXT");
    } catch (Exception $e) {}

    try {
        $pdo->exec("ALTER TABLE products ADD COLUMN quantity INTEGER DEFAULT 0");
    } catch (PDOException $e) {}

    // Popular defaults de categoria se vazio
    $stmtCheckCat = $pdo->prepare("SELECT COUNT(*) FROM categories");
    $stmtCheckCat->execute();
    if ($stmtCheckCat->fetchColumn() == 0) {
        $pdo->exec("INSERT OR IGNORE INTO categories (name) VALUES ('Bolos'), ('Brigadeiros'), ('Doces Finos'), ('Outros')");
    }

    // Configurações padrão do site
    $defaults = [
        'site_name'        => 'Laura Forstes',
        'site_subtitle'    => 'Confeitaria Afetiva',
        'site_description' => 'Confeitaria Afetiva genuinamente Brasileira',
        'logo_image'       => '',
        'banner_image'     => '',
        'taxa_entrega'     => 'A partir de R$ 15,00',
        'delivery_fee_type' => 'neighborhood', // 'fixed' or 'neighborhood'
        'delivery_fee_fixed' => '0',
        'formas_entrega'   => 'Delivery ou Retirada',
        'horario_seg'      => '09:00 às 18:00',
        'horario_ter'      => '09:00 às 18:00',
        'horario_qua'      => '09:00 às 18:00',
        'horario_qui'      => '09:00 às 18:00',
        'horario_sex'      => '09:00 às 18:00',
        'horario_sab'      => 'Apenas sob encomenda',
        'horario_dom'      => 'Fechado',
        'cardapio_link'    => '#',
        'areas_entrega'    => '',
        'cashback_texto'   => 'Ganhe 5% de volta em cada pedido!',
        'cashback_link'    => '#',
        'whatsapp'         => '',
        'telefone'         => '',
        'email'            => '',
        'endereco'         => '',
        'instagram'        => '',
        'facebook'         => '',
        'ponto_retirada_endereco' => '',
        'ponto_retirada_maps'     => '',
        'fundo_image'      => '',
        'carousel_time'    => '2',
        'superbot_token'   => '69d8053c2b58d8288f1c5032',
        'superbot_message' => 'Olá! Seu pedido na Laura Forstes foi recebido com sucesso. Em breve entraremos em contato.',
        'superbot_group_name' => 'Confeitaria',
        'superbot_group_id'   => '',
        'pix_key'            => '',
        'pix_nome'           => 'LAURA FORSTES',
        'pix_cidade'         => 'BRASIL',
        'mercadopago_access_token' => 'APP_USR-8344429095648569-041215-97e4e4f61133e166e610aed7dfb26cf9-3330256429',
        'mercadopago_public_key'   => 'APP_USR-05ef6cd1-c78a-4364-b6cc-34f1b13d7ee7',
        'pix_system_version'       => '1', // 1 = Manual, 2 = Automático
    ];

    $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM site_settings WHERE setting_key = ?");
    $stmtInsert = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)");
    foreach ($defaults as $key => $value) {
        $stmtCheck->execute([$key]);
        if ($stmtCheck->fetchColumn() == 0) {
            $stmtInsert->execute([$key, $value]);
        }
    }

    // Cria o usuário admin se não existir
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = 'admin'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $password = password_hash('admin', PASSWORD_DEFAULT);
        $all_perms = json_encode(['vendas', 'catalogo', 'logistica', 'sistema']);
        $pdo->exec("INSERT INTO users (username, password, role, permissions) VALUES ('admin', '$password', 'admin', '$all_perms')");
    } else {
        // Garante que o admin existente tenha permissões totais
        $all_perms = json_encode(['vendas', 'catalogo', 'logistica', 'sistema']);
        $pdo->exec("UPDATE users SET role = 'admin', permissions = '$all_perms' WHERE username = 'admin' AND role IS NOT 'admin'");
    }

    // Cria o diretório uploads se não existir
    if (!file_exists(__DIR__ . '/uploads')) {
        mkdir(__DIR__ . '/uploads', 0777, true);
    }

} catch (PDOException $e) {
    die("Erro na conexão com o banco de dados: " . $e->getMessage());
}

// Função utilitária para buscar configurações
function getSetting($pdo, $key, $default = '') {
    $stmt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['setting_value'] : $default;
}

function getAllSettings($pdo) {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
    $settings = [];
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    return $settings;
}

// Inicializa a variável $s globalmente para que todos os arquivos a utilizem
$s = getAllSettings($pdo);
?>

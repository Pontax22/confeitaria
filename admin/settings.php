<?php
session_start();
require '../db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$msg = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $uploadDir = '../uploads/';

    // Campos de texto
    $textFields = [
        'site_name', 'site_subtitle', 'site_description',
        'taxa_entrega', 'formas_entrega', 
        'cardapio_link', 'areas_entrega',
        'cashback_texto', 'cashback_link',
        'whatsapp', 'telefone', 'email', 'endereco',
        'instagram', 'facebook',
        'ponto_retirada_endereco', 'ponto_retirada_maps',
        'horario_seg', 'horario_ter', 'horario_qua', 'horario_qui', 'horario_sex', 'horario_sab', 'horario_dom',
        'superbot_token', 'superbot_message', 'superbot_group_name',
        'superbot_msg_concluido', 'superbot_msg_cancelado',
        'delivery_fee_type', 'delivery_fee_fixed',
        'mercadopago_access_token', 'mercadopago_public_key',
        'pix_key', 'pix_nome', 'pix_cidade', 'pix_system_version'
    ];

    $stmtUpdate = $pdo->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = ?");

    foreach ($textFields as $field) {
        if (isset($_POST[$field])) {
            $value = trim($_POST[$field]);
            // Limpar WhatsApp e telefone para apenas números
            if ($field === 'whatsapp') {
                $value = preg_replace('/[^0-9]/', '', $value);
                // Adicionar 55 se não começar com 55
                if (!empty($value) && substr($value, 0, 2) !== '55') {
                    $value = '55' . $value;
                }
            }
            $stmtUpdate->execute([$value, $field]);
        }
    }

    // Upload da Logo
    if (isset($_FILES['logo_image']) && $_FILES['logo_image']['error'] == UPLOAD_ERR_OK) {
        $oldLogo = getSetting($pdo, 'logo_image');
        if ($oldLogo && file_exists($uploadDir . $oldLogo)) {
            unlink($uploadDir . $oldLogo);
        }
        $fileName = 'logo_' . time() . '_' . preg_replace('/[^a-zA-Z0-9.\-_]/', '', basename($_FILES['logo_image']['name']));
        move_uploaded_file($_FILES['logo_image']['tmp_name'], $uploadDir . $fileName);
        $stmtUpdate->execute([$fileName, 'logo_image']);
    }

    // Upload do Banner
    if (isset($_FILES['banner_image']) && $_FILES['banner_image']['error'] == UPLOAD_ERR_OK) {
        $oldBanner = getSetting($pdo, 'banner_image');
        if ($oldBanner && file_exists($uploadDir . $oldBanner)) {
            unlink($uploadDir . $oldBanner);
        }
        $fileName = 'banner_' . time() . '_' . preg_replace('/[^a-zA-Z0-9.\-_]/', '', basename($_FILES['banner_image']['name']));
        move_uploaded_file($_FILES['banner_image']['tmp_name'], $uploadDir . $fileName);
        $stmtUpdate->execute([$fileName, 'banner_image']);
    }

    // Upload do Fundo Atrás dos Produtos
    if (isset($_FILES['fundo_image']) && $_FILES['fundo_image']['error'] == UPLOAD_ERR_OK) {
        $oldFundo = getSetting($pdo, 'fundo_image');
        if ($oldFundo && file_exists($uploadDir . $oldFundo)) {
            unlink($uploadDir . $oldFundo);
        }
        $fileName = 'fundo_' . time() . '_' . preg_replace('/[^a-zA-Z0-9.\-_]/', '', basename($_FILES['fundo_image']['name']));
        move_uploaded_file($_FILES['fundo_image']['tmp_name'], $uploadDir . $fileName);
        $stmtUpdate->execute([$fileName, 'fundo_image']);
    }

    $msg = 'Configurações salvas com sucesso!';
}

$s = getAllSettings($pdo);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Configurações do Site - Laura Forstes</title>
    <link rel="stylesheet" href="admin_style.css">
    <style>
        .settings-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }
        .settings-grid .form-group.full-width {
            grid-column: 1 / -1;
        }
        .section-title {
            grid-column: 1 / -1;
            font-size: 1.2rem;
            font-weight: 600;
            padding: 1rem 0 0.5rem;
            border-bottom: 2px solid var(--primary);
            margin-bottom: 0.5rem;
            color: var(--dark);
        }
        .section-title i {
            color: var(--primary);
            margin-right: 0.5rem;
            vertical-align: middle;
        }
        .preview-img {
            max-width: 200px;
            max-height: 100px;
            border-radius: 8px;
            margin-top: 10px;
            border: 1px solid #eee;
            object-fit: cover;
        }
        .hint {
            font-size: 0.8rem;
            color: #999;
            margin-top: 4px;
        }
        .remove-img {
            display: inline-block;
            margin-top: 5px;
            color: var(--danger);
            font-size: 0.85rem;
            cursor: pointer;
            text-decoration: underline;
        }
    </style>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
</head>
<body>
    <div class="admin-layout">
        <?php include 'sidebar.php'; ?>
        
        <main class="content">
            <div class="header-flex">
                <h1>Configurações do Site</h1>
                <a href="../index.php" target="_blank" class="btn btn-primary">Visualizar Site</a>
            </div>

            <?php if ($msg): ?>
                <div class="alert"><?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>

            <div class="card">
                <form method="POST" enctype="multipart/form-data">
                    <div class="settings-grid">

                        <!-- IDENTIDADE -->
                        <div class="section-title"><i class="material-icons">storefront</i>Identidade da Loja</div>

                        <div class="form-group">
                            <label>Nome da Loja</label>
                            <input type="text" name="site_name" class="form-control" value="<?= htmlspecialchars($s['site_name'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Subtítulo</label>
                            <input type="text" name="site_subtitle" class="form-control" value="<?= htmlspecialchars($s['site_subtitle'] ?? '') ?>">
                        </div>
                        <div class="form-group full-width">
                            <label>Descrição do Site (SEO)</label>
                            <textarea name="site_description" class="form-control" rows="2"><?= htmlspecialchars($s['site_description'] ?? '') ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>Logo da Loja</label>
                            <input type="file" name="logo_image" class="form-control" accept="image/*">
                            <p class="hint">Recomendado: imagem quadrada, fundo transparente (PNG)</p>
                            <?php if (!empty($s['logo_image']) && file_exists('../uploads/' . $s['logo_image'])): ?>
                                <img src="../uploads/<?= htmlspecialchars($s['logo_image']) ?>" class="preview-img">
                                <a href="remove_setting_image.php?key=logo_image" class="remove-img" onclick="return confirm('Remover logo?')">Remover logo</a>
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label>Imagem de Fundo (Banner)</label>
                            <input type="file" name="banner_image" class="form-control" accept="image/*">
                            <p class="hint">Recomendado: 1920x400px para melhor resultado</p>
                            <?php if (!empty($s['banner_image']) && file_exists('../uploads/' . $s['banner_image'])): ?>
                                <img src="../uploads/<?= htmlspecialchars($s['banner_image']) ?>" class="preview-img" style="max-width:400px;">
                                <a href="remove_setting_image.php?key=banner_image" class="remove-img" onclick="return confirm('Remover banner?')">Remover banner</a>
                            <?php endif; ?>
                        </div>
                        <div class="form-group full-width">
                            <label>Imagem de Fundo do Site (Padrão Repetitivo)</label>
                            <input type="file" name="fundo_image" class="form-control" accept="image/*">
                            <p class="hint">Aquela mesma imagem estampada, ela vai ficar de fundo nos produtos. Se não enviar, ficará claro.</p>
                            <?php if (!empty($s['fundo_image']) && file_exists('../uploads/' . $s['fundo_image'])): ?>
                                <div style="margin-top:10px; border:1px solid #ccc; width: 100px; height: 100px; background: url('../uploads/<?= htmlspecialchars($s['fundo_image']) ?>');"></div>
                                <a href="remove_setting_image.php?key=fundo_image" class="remove-img" onclick="return confirm('Remover imagem de fundo?')">Remover fundo</a>
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label>Formas de Entrega (Texto Informativo)</label>
                            <input type="text" name="formas_entrega" class="form-control" value="<?= htmlspecialchars($s['formas_entrega'] ?? '') ?>">
                            <p class="hint">Ex: Delivery ou Retirada</p>
                        </div>
                        <div class="form-group full-width">
                            <label style="font-weight:bold; color:var(--magenta); border-bottom:1px solid #eee; padding-bottom:10px; margin-bottom:10px; display:block;">Dias e Horários de Atendimento</label>
                            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px; background:#f9fafb; padding:15px; border-radius:8px;">
                                <div><small>Segunda-feira</small> <input type="text" name="horario_seg" class="form-control" value="<?= htmlspecialchars($s['horario_seg'] ?? '') ?>" placeholder="Ex: 09:00 às 18:00 ou Fechado"></div>
                                <div><small>Terça-feira</small> <input type="text" name="horario_ter" class="form-control" value="<?= htmlspecialchars($s['horario_ter'] ?? '') ?>"></div>
                                <div><small>Quarta-feira</small> <input type="text" name="horario_qua" class="form-control" value="<?= htmlspecialchars($s['horario_qua'] ?? '') ?>"></div>
                                <div><small>Quinta-feira</small> <input type="text" name="horario_qui" class="form-control" value="<?= htmlspecialchars($s['horario_qui'] ?? '') ?>"></div>
                                <div><small>Sexta-feira</small> <input type="text" name="horario_sex" class="form-control" value="<?= htmlspecialchars($s['horario_sex'] ?? '') ?>"></div>
                                <div><small>Sábado</small> <input type="text" name="horario_sab" class="form-control" value="<?= htmlspecialchars($s['horario_sab'] ?? '') ?>"></div>
                                <div><small>Domingo</small> <input type="text" name="horario_dom" class="form-control" value="<?= htmlspecialchars($s['horario_dom'] ?? '') ?>"></div>
                            </div>
                        </div>
                        
                        <!-- PONTO DE RETIRADA -->
                        <div class="section-title"><i class="material-icons">store</i>Ponto de Retirada</div>
                        
                        <div class="form-group full-width">
                            <label>Endereço de Retirada (com ponto de ref.)</label>
                            <input type="text" name="ponto_retirada_endereco" class="form-control" value="<?= htmlspecialchars($s['ponto_retirada_endereco'] ?? '') ?>" placeholder="Ex: Rua das Flores, 123 - Centro (Em frente à praça)">
                        </div>
                        <div class="form-group full-width">
                            <label>Link do Google Maps</label>
                            <input type="url" name="ponto_retirada_maps" class="form-control" value="<?= htmlspecialchars($s['ponto_retirada_maps'] ?? '') ?>" placeholder="Ex: https://maps.app.goo.gl/...">
                        </div>

                        <!-- CARDÁPIO E CASHBACK -->
                        <div class="section-title"><i class="material-icons">restaurant_menu</i>Cardápio e Cashback</div>

                        <div class="form-group">
                            <label>Link do Cardápio</label>
                            <input type="text" name="cardapio_link" class="form-control" value="<?= htmlspecialchars($s['cardapio_link'] ?? '') ?>">
                            <p class="hint">Link externo ou # para cardápio na mesma página</p>
                        </div>
                        <div class="form-group">
                            <label>Link do Cashback</label>
                            <input type="text" name="cashback_link" class="form-control" value="<?= htmlspecialchars($s['cashback_link'] ?? '') ?>">
                        </div>
                        <div class="form-group full-width">
                            <label>Texto do Cashback</label>
                            <input type="text" name="cashback_texto" class="form-control" value="<?= htmlspecialchars($s['cashback_texto'] ?? '') ?>">
                            <p class="hint">Ex: Ganhe 5% de volta em cada pedido!</p>
                        </div>

                        <!-- CONTATO -->
                        <div class="section-title"><i class="material-icons">contact_phone</i>Fale Conosco</div>

                        <div class="form-group">
                            <label>WhatsApp</label>
                            <input type="tel" name="whatsapp" id="whatsapp_input" class="form-control" 
                                   value="<?= htmlspecialchars($s['whatsapp'] ?? '') ?>"
                                   placeholder="(71) 98888-7777">
                            <p class="hint">Digite o número com DDD. O código do país (55) é adicionado automaticamente.<br>
                            <?php if (!empty($s['whatsapp'])): ?>
                                <strong style="color: var(--dark);">Número salvo:</strong> +<?= htmlspecialchars($s['whatsapp']) ?>
                                &nbsp;|&nbsp;
                                <a href="https://api.whatsapp.com/send?phone=<?= htmlspecialchars($s['whatsapp']) ?>" target="_blank" style="color: #25D366; font-weight:600;">Testar link do WhatsApp</a>
                            <?php endif; ?>
                            </p>
                        </div>
                        <div class="form-group">
                            <label>Telefone</label>
                            <input type="text" name="telefone" class="form-control" value="<?= htmlspecialchars($s['telefone'] ?? '') ?>">
                            <p class="hint">Ex: (11) 3333-4444</p>
                        </div>
                        <div class="form-group">
                            <label>E-mail</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($s['email'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Endereço</label>
                            <input type="text" name="endereco" class="form-control" value="<?= htmlspecialchars($s['endereco'] ?? '') ?>">
                        </div>

                        <!-- REDES SOCIAIS -->
                        <div class="section-title"><i class="material-icons">share</i>Redes Sociais</div>

                        <div class="form-group">
                            <label>Instagram (URL)</label>
                            <input type="text" name="instagram" class="form-control" value="<?= htmlspecialchars($s['instagram'] ?? '') ?>">
                            <p class="hint">Ex: https://instagram.com/sualoja</p>
                        </div>
                        <div class="form-group">
                            <label>Facebook (URL)</label>
                            <input type="text" name="facebook" class="form-control" value="<?= htmlspecialchars($s['facebook'] ?? '') ?>">
                        </div>

                        <!-- SUPERBOT API -->
                        <div class="section-title"><i class="material-icons">smart_toy</i>Notificações via WhatsApp (API)</div>
                        <div class="form-group full-width">
                            <label>Token da API (SuperBotChat)</label>
                            <input type="text" name="superbot_token" class="form-control" value="<?= htmlspecialchars($s['superbot_token'] ?? '') ?>">
                        </div>
                        <div class="form-group full-width">
                            <label>Mensagem de Confirmação (Cliente - Novo Pedido)</label>
                            <textarea name="superbot_message" class="form-control" rows="2"><?= htmlspecialchars($s['superbot_message'] ?? 'Olá {cliente}! Recebemos seu pedido com sucesso.') ?></textarea>
                            <p class="hint">Disparada assim que finaliza. Use <strong>{cliente}</strong>, <strong>{pedido}</strong>.</p>
                        </div>
                        <div class="form-group full-width">
                            <label>Mensagem de Pedido Finalizado</label>
                            <textarea name="superbot_msg_concluido" class="form-control" rows="2"><?= htmlspecialchars($s['superbot_msg_concluido'] ?? 'foi concluído com sucesso. Agradecemos a preferência! ❤️') ?></textarea>
                            <p class="hint">Disparada ao alterar status para Finalizado. Completará a frase: "Seu pedido #{pedido} [MENSAGEM AQUI]".</p>
                        </div>
                        <div class="form-group full-width">
                            <label>Mensagem de Pedido Cancelado</label>
                            <textarea name="superbot_msg_cancelado" class="form-control" rows="2"><?= htmlspecialchars($s['superbot_msg_cancelado'] ?? 'foi cancelado. Se tiver alguma dúvida, entre em contato conosco.') ?></textarea>
                            <p class="hint">Disparada ao alterar status para Cancelado. Completará a frase: "Seu pedido #{pedido} [MENSAGEM AQUI]".</p>
                        </div>
                        <div class="form-group full-width">
                            <label>Nome do Grupo (WhatsApp)</label>
                            <input type="text" name="superbot_group_name" class="form-control" value="<?= htmlspecialchars($s['superbot_group_name'] ?? '') ?>" placeholder="Ex: (Confeitaria)">
                            <p class="hint">O sistema enviará o resumo completo do pedido para este grupo automaticamente.</p>
                        </div>                        <!-- VERSÃO DO SISTEMA -->
                        <div class="section-title"><i class="material-icons">system_update</i>Versão do Sistema (PIX)</div>
                        <div class="form-group full-width">
                            <label>Modo de Funcionamento do PIX</label>
                            <select name="pix_system_version" class="form-control">
                                <option value="1" <?= ($s['pix_system_version'] ?? '1') == '1' ? 'selected' : '' ?>>PIX (Manual)</option>
                                <option value="2" <?= ($s['pix_system_version'] ?? '1') == '2' ? 'selected' : '' ?>>PIX (Automático)</option>
                            </select>
                            <p class="hint">Escolha a versão que deseja utilizar para as vendas via PIX.</p>
                        </div>

                        <!-- CONFIGURAÇÃO PIX MANUAL -->
                        <div class="section-title"><i class="material-icons">qr_code_2</i>Configuração PIX (Manual - v1.0)</div>
                        <div class="form-group full-width">
                            <label>Chave PIX</label>
                            <input type="text" name="pix_key" class="form-control" value="<?= htmlspecialchars($s['pix_key'] ?? '') ?>" placeholder="CPF, CNPJ, E-mail, Telefone ou Chave Aleatória">
                        </div>
                        <div class="form-group">
                            <label>Nome do Beneficiário</label>
                            <input type="text" name="pix_nome" class="form-control" value="<?= htmlspecialchars($s['pix_nome'] ?? '') ?>" placeholder="Ex: LAURA FORSTES">
                        </div>
                        <div class="form-group">
                            <label>Cidade</label>
                            <input type="text" name="pix_cidade" class="form-control" value="<?= htmlspecialchars($s['pix_cidade'] ?? '') ?>" placeholder="Ex: BRASIL">
                        </div>

                        <!-- CONFIGURAÇÃO MERCADO PAGO -->
                        <div class="section-title" style="color: #009EE3; border-bottom-color: #009EE3;"><i class="material-icons">payment</i>Mercado Pago (PIX Dinâmico - v2.0)</div>
                        <div class="form-group full-width">
                            <label>Access Token</label>
                            <input type="password" name="mercadopago_access_token" class="form-control" value="<?= htmlspecialchars($s['mercadopago_access_token'] ?? '') ?>" placeholder="APP_USR-...">
                        </div>
                        <div class="form-group full-width">
                            <label>Public Key</label>
                            <input type="text" name="mercadopago_public_key" class="form-control" value="<?= htmlspecialchars($s['mercadopago_public_key'] ?? '') ?>" placeholder="APP_USR-...">
                            <p class="hint">Obtenha em: <a href="https://www.mercadopago.com.br/developers/panel" target="_blank">Painel do Desenvolvedor > Sua Aplicação > Credenciais</a>.</p>
                        </div>

                        <!-- INFORMAÇÕES DO SISTEMA -->
                        <div class="section-title"><i class="material-icons">info</i>Informações do Sistema</div>
                        <div class="form-group full-width">
                            <label>Versão Atual</label>
                            <div style="background: #f8f9fa; padding: 10px; border-radius: 6px; border: 1px solid #eee; font-family: monospace; color: #555;">
                                <strong>v<?= SYSTEM_VERSION ?></strong>
                            </div>
                            <p class="hint">Esta é a versão atual da sua plataforma de vendas.</p>
                        </div>

                    </div>

                    <br>
                    <button type="submit" class="btn btn-success" style="font-size: 1rem; padding: 0.8rem 2.5rem;">Salvar Configurações</button>
                </form>
            </div>
        </main>
    </div>
</body>
<script>
function toggleFeeConfig(val) {
    document.getElementById('fixed_fee_container').style.display = (val === 'fixed') ? 'block' : 'none';
    document.getElementById('neighborhood_fee_hint').style.display = (val === 'neighborhood') ? 'block' : 'none';
}

// Máscara de telefone brasileiro para WhatsApp
const whatsInput = document.getElementById('whatsapp_input');
if (whatsInput) {
    whatsInput.addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        // Remover 55 do início se o usuário digitou
        if (value.startsWith('55') && value.length > 2) {
            value = value.substring(2);
        }
        // Aplicar máscara (XX) XXXXX-XXXX
        if (value.length <= 2) {
            value = value.replace(/(\d{0,2})/, '($1');
        } else if (value.length <= 7) {
            value = value.replace(/(\d{2})(\d{0,5})/, '($1) $2');
        } else {
            value = value.replace(/(\d{2})(\d{5})(\d{0,4})/, '($1) $2-$3');
        }
        e.target.value = value;
    });

    // Formatar o valor inicial se for apenas números
    let initial = whatsInput.value.replace(/\D/g, '');
    if (initial.startsWith('55') && initial.length > 2) {
        initial = initial.substring(2);
    }
    if (initial.length >= 10) {
        whatsInput.value = initial.replace(/(\d{2})(\d{5})(\d{0,4})/, '($1) $2-$3');
    }
}
</script>
</html>

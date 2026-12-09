<?php

/* Funções procedurais compartilhadas pelo QR Float. */

function iniciar_sessao_qr()
{
    if (session_id() == '') {
        session_start();
    }
}

function h($valor)
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function requisicao_ajax()
{
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
}

function tratar_sessao_expirada($url_login, $mensagem)
{
    if (requisicao_ajax()) {
        header('HTTP/1.1 401 Unauthorized');
        header('Content-Type: text/html; charset=utf-8');
        echo '<div class="cliente-mensagem cliente-erro">';
        echo h($mensagem) . ' <a href="' . h($url_login) . '">Entrar novamente</a>.';
        echo '</div>';
        exit;
    }

    header('Location: ' . $url_login);
    exit;
}

function csrf_token()
{
    iniciar_sessao_qr();

    if (empty($_SESSION['csrf_qr'])) {
        $bytes = '';
        if (function_exists('openssl_random_pseudo_bytes')) {
            $forte = false;
            $bytes = openssl_random_pseudo_bytes(32, $forte);
        }
        if (!$bytes) {
            $bytes = hash('sha256', uniqid(mt_rand(), true) . session_id(), true);
        }
        $_SESSION['csrf_qr'] = bin2hex($bytes);
    }

    return $_SESSION['csrf_qr'];
}

function csrf_valido($token)
{
    iniciar_sessao_qr();

    return isset($_SESSION['csrf_qr']) && is_string($token) &&
        function_exists('hash_equals') &&
        hash_equals($_SESSION['csrf_qr'], $token);
}

function moeda($valor)
{
    return 'R$ ' . number_format((float)$valor, 2, ',', '.');
}

function html_inicio($titulo, $prefixo)
{
    echo '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/html4/loose.dtd">' . "\n";
    echo '<html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>' . h($titulo) . ' - QR Float</title>';
    echo '<link rel="stylesheet" type="text/css" href="' . h($prefixo) . 'estilo.css?v=20261119">';
    echo '<script type="text/javascript" src="' . h($prefixo) . 'javascript.js"></script>';
    echo '</head><body><div class="pagina">';
}

function html_fim()
{
    echo '<div class="rodape">QR Float &mdash; Float Pub</div></div></body></html>';
}

function cabecalho_admin($titulo, $prefixo)
{
    html_inicio($titulo, $prefixo);
    echo '<div class="topo"><div class="marca"><a href="' . h($prefixo) . 'admin/painel.php">QR <strong>FLOAT</strong></a></div>';
    echo '<div class="usuario-topo">Olá, ' . h(isset($_SESSION['usuario_nome']) ? $_SESSION['usuario_nome'] : 'Administrador') . ' | <a href="' . h($prefixo) . 'logout.php">Sair</a></div></div>';
    echo '<div class="menu">';
    echo '<a href="' . h($prefixo) . 'admin/painel.php">Painel</a>';
    echo '<a href="' . h($prefixo) . 'admin/mesas.php">Mesas</a>';
    echo '<a href="' . h($prefixo) . 'admin/categorias.php">Categorias</a>';
    echo '<a href="' . h($prefixo) . 'admin/produtos.php">Produtos</a>';
    echo '<a href="' . h($prefixo) . 'admin/pedidos.php">Pedidos</a>';
    echo '<a href="' . h($prefixo) . 'cozinha/kds.php">Cozinha</a>';
    echo '<a href="' . h($prefixo) . 'admin/funcionarios.php">Funcionários</a>';
    echo '<a href="' . h($prefixo) . 'admin/configuracoes.php">Configurações</a>';
    echo '<a href="' . h($prefixo) . 'admin/relatorios.php">Relatórios</a>';
    echo '<a href="' . h($prefixo) . 'admin/alterar_senha.php">Alterar senha</a>';
    echo '</div>';
    echo '<h1>' . h($titulo) . '</h1>';
}

function flash_mostrar()
{
    if (!empty($_SESSION['flash_qr'])) {
        $aviso = $_SESSION['flash_qr'];
        $classe = isset($aviso['tipo']) ? $aviso['tipo'] : 'aviso';
        echo '<div class="mensagem ' . h($classe) . '">' . h($aviso['texto']) . '</div>';
        unset($_SESSION['flash_qr']);
    }
}

function flash_definir($tipo, $texto)
{
    iniciar_sessao_qr();
    $_SESSION['flash_qr'] = array('tipo' => $tipo, 'texto' => $texto);
}

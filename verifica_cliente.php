<?php

require_once dirname(__FILE__) . '/funcoes.php';
require_once dirname(__FILE__) . '/conexao.php';
iniciar_sessao_qr();

function url_login_cliente()
{
    $script = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '';
    $raiz = dirname(dirname($script));
    if ($raiz == '.' || $raiz == '/') {
        $raiz = '';
    }
    return rtrim($raiz, '/') . '/clientes/login.php';
}

if (empty($_SESSION['cliente_id'])) {
    tratar_sessao_expirada(url_login_cliente(), 'Entre para consultar seus pedidos.');
}

$cliente_id_sessao = (int)$_SESSION['cliente_id'];
$stmt_cliente = mysqli_prepare($conexao, 'SELECT nome, ativo FROM clientes WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt_cliente, 'i', $cliente_id_sessao);
mysqli_stmt_execute($stmt_cliente);
mysqli_stmt_bind_result($stmt_cliente, $cliente_nome_atual, $cliente_ativo_atual);
$cliente_autenticado = mysqli_stmt_fetch($stmt_cliente);
mysqli_stmt_close($stmt_cliente);

if (!$cliente_autenticado || !(int)$cliente_ativo_atual) {
    unset($_SESSION['cliente_id']);
    unset($_SESSION['cliente_nome']);
    tratar_sessao_expirada(url_login_cliente(), 'Sua sessão de cliente expirou.');
}

$_SESSION['cliente_nome'] = $cliente_nome_atual;

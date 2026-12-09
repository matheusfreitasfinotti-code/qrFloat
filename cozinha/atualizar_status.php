<?php

require_once '../verifica_acesso.php';
exigir_acesso(array('admin', 'cozinha'));
header('Content-Type: text/html; charset=utf-8');

function resposta_status($mensagem, $classe, $codigo)
{
    if ($codigo == 405) {
        header('HTTP/1.1 405 Method Not Allowed');
    } elseif ($codigo == 403) {
        header('HTTP/1.1 403 Forbidden');
    } elseif ($codigo == 409) {
        header('HTTP/1.1 409 Conflict');
    } elseif ($codigo == 400) {
        header('HTTP/1.1 400 Bad Request');
    }

    echo '<div class="mensagem ' . h($classe) . '">' . h($mensagem) . '</div>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    resposta_status('Método não permitido.', 'erro', 405);
}

if (!csrf_valido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
    resposta_status('Sessão expirada. Recarregue o painel.', 'erro', 403);
}

$pedido_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$novo_status = isset($_POST['status']) ? $_POST['status'] : '';
$estados_permitidos = array('Aceito', 'Preparando', 'Pronto');

if ($pedido_id < 1 || !in_array($novo_status, $estados_permitidos, true)) {
    resposta_status('Dados inválidos.', 'erro', 400);
}

if ($novo_status == 'Aceito') {
    $stmt = mysqli_prepare($conexao, "UPDATE pedidos SET status = 'Aceito' WHERE id = ? AND status IN ('Pendente', 'Novo')");
} elseif ($novo_status == 'Preparando') {
    $stmt = mysqli_prepare($conexao, "UPDATE pedidos SET status = 'Preparando' WHERE id = ? AND status = 'Aceito'");
} else {
    $stmt = mysqli_prepare($conexao, "UPDATE pedidos SET status = 'Pronto' WHERE id = ? AND status = 'Preparando'");
}

mysqli_stmt_bind_param($stmt, 'i', $pedido_id);
$executou = mysqli_stmt_execute($stmt);
$alteradas = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);

if (!$executou || $alteradas != 1) {
    resposta_status('O pedido mudou de status ou não existe. Atualize o painel.', 'erro', 409);
}

resposta_status('Status atualizado.', 'sucesso', 200);
